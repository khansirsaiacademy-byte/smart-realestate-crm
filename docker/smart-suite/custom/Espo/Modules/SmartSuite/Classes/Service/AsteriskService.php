<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\Core\Exceptions\BadRequest;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

class AsteriskService
{
    public function __construct(private EntityManager $entityManager) {}

    public function getServerOrFail(string $id): Entity
    {
        $server = $this->entityManager->getEntityById('SrAsteriskServer', $id);

        if (!$server) {
            throw new BadRequest("Asterisk server not found.");
        }

        return $server;
    }

    /**
     * @return array<string, mixed>
     */
    public function testConnection(Entity $server): array
    {
        $host = trim((string) $server->get('host'));
        $port = (int) ($server->get('port') ?: 5038);
        $username = trim((string) ($server->get('username') ?? ''));
        $secret = (string) ($server->get('secret') ?? '');

        if ($host === '' || $username === '') {
            $message = "Host and username are required.";
            $this->persistStatus($server, 'Error', $message);

            return ['success' => false, 'message' => $message];
        }

        $connection = null;

        try {
            $connection = $this->connect($host, $port, $username, $secret);
            $this->sendAction($connection, [
                'Action' => 'Logoff',
            ]);
            fclose($connection);

            $this->persistStatus($server, 'Connected', null);

            return [
                'success' => true,
                'message' => "Connected to Asterisk at {$host}:{$port}.",
                'status' => 'Connected',
                'lastCheckedAt' => $server->get('lastCheckedAt'),
            ];
        } catch (\Throwable $e) {
            if (is_resource($connection)) {
                @fclose($connection);
            }

            $message = $e->getMessage();
            $this->persistStatus($server, 'Error', $message);

            return [
                'success' => false,
                'message' => $message,
                'status' => 'Error',
                'lastCheckedAt' => $server->get('lastCheckedAt'),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function originate(Entity $server, string $extension, ?string $channel = null, ?string $context = null, ?string $callerId = null): array
    {
        $extension = trim($extension);

        if ($extension === '') {
            throw new BadRequest("Extension or channel is required.");
        }

        $host = trim((string) $server->get('host'));
        $port = (int) ($server->get('port') ?: 5038);
        $username = trim((string) ($server->get('username') ?? ''));
        $secret = (string) ($server->get('secret') ?? '');

        if ($host === '' || $username === '') {
            throw new BadRequest("Asterisk server host and username are not configured.");
        }

        $channel = $channel !== null && trim($channel) !== '' ? trim($channel) : null;

        if ($channel === null) {
            $channel = 'PJSIP/' . $extension;
        } elseif (!str_contains($channel, '/')) {
            $channel = 'PJSIP/' . $channel;
        }

        $context = $context !== null && trim($context) !== '' ? trim($context) : ((string) ($server->get('context') ?: 'from-internal'));
        $callerId = $callerId !== null && trim($callerId) !== '' ? trim($callerId) : 'SmartRealEstate CRM';
        $actionId = 'smart-suite-' . bin2hex(random_bytes(6));

        $connection = null;

        try {
            $connection = $this->connect($host, $port, $username, $secret);

            $response = $this->sendAction($connection, [
                'Action' => 'Originate',
                'Channel' => $channel,
                'Exten' => $extension,
                'Context' => $context,
                'Priority' => '1',
                'CallerID' => $callerId,
                'Async' => 'true',
                'ActionID' => $actionId,
            ]);

            try {
                $this->sendAction($connection, ['Action' => 'Logoff']);
            } catch (\Throwable) {
            }

            fclose($connection);

            $success = str_contains($response, 'Response: Success');
            $message = $this->extractMessage($response);

            $this->persistStatus($server, 'Connected', null);

            return [
                'success' => $success,
                'message' => $message !== '' ? $message : ($success ? 'Call queued.' : 'Asterisk rejected the call.'),
                'actionId' => $actionId,
                'channel' => $channel,
                'extension' => $extension,
            ];
        } catch (\Throwable $e) {
            if (is_resource($connection)) {
                @fclose($connection);
            }

            $this->persistStatus($server, 'Error', $e->getMessage());

            throw new BadRequest($e->getMessage());
        }
    }

    /**
     * @return resource
     */
    private function connect(string $host, int $port, string $username, string $secret)
    {
        $errno = 0;
        $errstr = '';

        $connection = @fsockopen($host, $port, $errno, $errstr, 5);

        if ($connection === false) {
            throw new BadRequest("Could not connect to Asterisk at {$host}:{$port}: " . ($errstr ?: 'connection failed'));
        }

        stream_set_timeout($connection, 5);

        // Read the AMI banner.
        $banner = $this->readResponse($connection, 1.5);

        if (stripos($banner, 'Asterisk Call Manager') === false && stripos($banner, 'Response:') === false) {
            // Some proxies do not show a banner; continue and let login determine the result.
        }

        $loginResponse = $this->sendAction($connection, [
            'Action' => 'Login',
            'Username' => $username,
            'Secret' => $secret,
            'Events' => 'off',
        ]);

        if (
            stripos($loginResponse, 'Response: Error') !== false ||
            stripos($loginResponse, 'Authentication failed') !== false ||
            stripos($loginResponse, 'Response: Success') === false
        ) {
            $reason = $this->extractMessage($loginResponse);

            throw new BadRequest("Asterisk authentication failed: " . ($reason ?: 'invalid credentials'));
        }

        return $connection;
    }

    /**
     * @param resource $connection
     * @param array<string, string> $fields
     */
    private function sendAction($connection, array $fields): string
    {
        $payload = '';

        foreach ($fields as $key => $value) {
            $value = str_replace(["\r", "\n"], ' ', (string) $value);
            $payload .= $key . ': ' . $value . "\r\n";
        }

        $payload .= "\r\n";

        $written = @fwrite($connection, $payload);

        if ($written === false) {
            throw new BadRequest("Could not write to Asterisk connection.");
        }

        return $this->readResponse($connection, 5.0);
    }

    /**
     * @param resource $connection
     */
    private function readResponse($connection, float $timeoutSeconds): string
    {
        $buffer = '';
        $deadline = microtime(true) + $timeoutSeconds;
        $sawContent = false;

        while (microtime(true) < $deadline) {
            $line = fgets($connection, 4096);

            if ($line === false) {
                $meta = stream_get_meta_data($connection);

                if (!empty($meta['timed_out']) || feof($connection)) {
                    break;
                }

                usleep(50000);

                continue;
            }

            $sawContent = true;
            $buffer .= $line;

            if (rtrim($line, "\r\n") === '') {
                // End of a message block. If we already have a Response line, return it.
                if (str_contains($buffer, 'Response:')) {
                    return $buffer;
                }
            }
        }

        return $buffer;
    }

    private function extractMessage(string $response): string
    {
        if (preg_match('/^Message:\s*(.+)$/mi', $response, $matches)) {
            return trim($matches[1]);
        }

        return trim($response);
    }

    private function persistStatus(Entity $server, string $status, ?string $error): void
    {
        try {
            $server->set('status', $status);
            $server->set('lastCheckedAt', gmdate('Y-m-d H:i:s'));
            $server->set('lastError', $error);
            $this->entityManager->saveEntity($server, ['skipWorkflow' => true]);
        } catch (\Throwable) {
        }
    }
}
