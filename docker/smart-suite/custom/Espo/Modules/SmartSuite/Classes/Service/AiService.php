<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Metadata;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

class AiService
{
    private const DEFAULT_SYSTEM_PROMPT = 'You are an AI assistant inside a real estate CRM. Be accurate, concise and practical. Use only the data provided; say when information is missing.';

    private const CONTEXT_SKIP_FIELDS = [
        'createdAt', 'modifiedAt', 'createdBy', 'modifiedBy', 'teams', 'assignedUser',
        'password', 'apiKey', 'secret', 'token', 'authToken',
    ];

    public function __construct(
        private EntityManager $entityManager,
        private Metadata $metadata,
    ) {}

    /**
     * @return array<string, string>
     */
    private function getConfig(): array
    {
        $record = $this->entityManager->getRDBRepository('SrAiConfig')
            ->where(['isActive' => true])
            ->findOne();

        $apiKey = '';
        $baseUrl = 'https://api.openai.com/v1';
        $model = 'gpt-4.1-mini';
        $temperature = 0.3;
        $systemPrompt = self::DEFAULT_SYSTEM_PROMPT;

        if ($record) {
            $apiKey = trim((string) ($record->get('apiKey') ?? ''));
            $baseUrl = trim((string) ($record->get('baseUrl') ?: $baseUrl));
            $model = trim((string) ($record->get('model') ?: $model));
            $temperature = (float) ($record->get('temperature') ?? 0.3);
            $systemPrompt = trim((string) ($record->get('systemPrompt') ?: self::DEFAULT_SYSTEM_PROMPT));
        }

        if ($apiKey === '') {
            $apiKey = trim((string) (getenv('OPENAI_API_KEY') ?: ($_ENV['OPENAI_API_KEY'] ?? '')));
        }

        if (getenv('OPENAI_BASE_URL')) {
            $baseUrl = (string) getenv('OPENAI_BASE_URL');
        }

        if (getenv('OPENAI_MODEL')) {
            $model = (string) getenv('OPENAI_MODEL');
        }

        return [
            'apiKey' => $apiKey,
            'baseUrl' => rtrim($baseUrl, '/'),
            'model' => $model,
            'temperature' => (string) $temperature,
            'systemPrompt' => $systemPrompt,
        ];
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     */
    public function chat(array $messages, ?float $temperature = null): string
    {
        $config = $this->getConfig();

        if ($config['apiKey'] === '') {
            throw new BadRequest("AI is not configured. Create an active AI Configuration record (SrAiConfig) with an API key, or set the OPENAI_API_KEY environment variable.");
        }

        if (!function_exists('curl_init')) {
            throw new BadRequest("PHP cURL extension is required for AI features.");
        }

        $payload = [
            'model' => $config['model'],
            'messages' => $messages,
            'temperature' => $temperature ?? (float) $config['temperature'],
        ];

        $ch = curl_init($config['baseUrl'] . '/chat/completions');

        if ($ch === false) {
            throw new BadRequest("Could not initialize AI request.");
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $config['apiKey'],
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $raw === '') {
            throw new BadRequest("AI provider request failed: " . ($error ?: 'empty response'));
        }

        $data = json_decode((string) $raw, true);

        if ($status >= 400) {
            $message = is_array($data) ? ($data['error']['message'] ?? $raw) : $raw;
            throw new BadRequest("AI provider error: " . mb_substr((string) $message, 0, 500));
        }

        $content = $data['choices'][0]['message']['content'] ?? null;

        if (!is_string($content) || trim($content) === '') {
            throw new BadRequest("AI provider returned no content.");
        }

        return trim($content);
    }

    private function systemPrompt(): string
    {
        return $this->getConfig()['systemPrompt'];
    }

    public function buildContext(string $entityType, string $entityId): string
    {
        $entity = $this->entityManager->getEntityById($entityType, $entityId);

        if (!$entity) {
            throw new NotFound("Record not found.");
        }

        $fields = $this->metadata->get(['entityDefs', $entityType, 'fields']) ?? [];
        $lines = ['Record type: ' . $entityType];

        foreach ($fields as $field => $def) {
            if (in_array($field, self::CONTEXT_SKIP_FIELDS, true)) {
                continue;
            }

            $type = is_array($def) ? ($def['type'] ?? '') : '';

            if (!in_array($type, ['varchar', 'text', 'enum', 'currency', 'float', 'int', 'bool', 'date', 'datetime', 'email', 'phone', 'url', 'number', 'multiEnum'], true)) {
                continue;
            }

            $value = $entity->get($field);

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            if (is_bool($value)) {
                $value = $value ? 'Yes' : 'No';
            }

            if (is_array($value)) {
                $value = implode(', ', $value);
            }

            $lines[] = $this->humanize($field) . ': ' . $value;
        }

        $context = implode("\n", $lines);

        return mb_substr($context, 0, 6000);
    }

    private function humanize(string $key): string
    {
        return trim((string) preg_replace('/([A-Z])/', ' $1', $key));
    }

    private function log(string $type, string $entityType, string $entityId, string $prompt, string $response, string $status = 'Success'): void
    {
        try {
            $log = $this->entityManager->getNewEntity('SrAiLog');
            $log->setMultiple([
                'name' => $type . ' - ' . date('Y-m-d H:i:s'),
                'type' => $type,
                'entityType' => $entityType !== '' ? $entityType : null,
                'entityId' => $entityId !== '' ? $entityId : null,
                'prompt' => mb_substr($prompt, 0, 5000),
                'response' => mb_substr($response, 0, 10000),
                'status' => $status,
            ]);
            $this->entityManager->saveEntity($log, ['skipWorkflow' => true]);
        } catch (\Throwable) {
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(string $entityType = '', string $entityId = '', string $text = ''): array
    {
        $context = trim($text);

        if ($context === '') {
            if ($entityType === '' || $entityId === '') {
                throw new BadRequest("Provide text or entityType + entityId.");
            }

            $context = $this->buildContext($entityType, $entityId);
        }

        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => "Summarize the following CRM record for a busy sales team. Give a short overview, key facts, risks or next steps, as concise bullet points.\n\n" . $context],
        ];

        try {
            $summary = $this->chat($messages);
            $this->log('Summary', $entityType, $entityId, $context, $summary);

            return ['summary' => $summary];
        } catch (\Throwable $e) {
            $this->log('Summary', $entityType, $entityId, $context, $e->getMessage(), 'Error');
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function paste(string $text, string $targetType = ''): array
    {
        $text = trim($text);

        if ($text === '') {
            throw new BadRequest("Text is required.");
        }

        $fieldHints = [];

        if ($targetType !== '') {
            $fields = $this->metadata->get(['entityDefs', $targetType, 'fields']) ?? [];

            foreach ($fields as $field => $def) {
                if (in_array($field, ['createdAt', 'modifiedAt', 'createdBy', 'modifiedBy', 'teams', 'assignedUser'], true)) {
                    continue;
                }

                $type = is_array($def) ? ($def['type'] ?? '') : '';
                $fieldHints[] = $field . ' (' . $type . ')';
            }
        }

        $instruction = "Extract structured CRM record fields from the text below. Return ONLY a strict JSON object mapping field names to values."
            . ($fieldHints ? " Prefer these fields: " . implode(', ', array_slice($fieldHints, 0, 80)) . "." : " Use natural camelCase field names.")
            . " Omit fields that are not present. Do not wrap in markdown.";

        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt() . ' ' . $instruction],
            ['role' => 'user', 'content' => $text],
        ];

        try {
            $raw = $this->chat($messages, 0.1);
            $decoded = $this->extractJson($raw);
            $this->log('Paste', $targetType, '', $text, $raw);

            return [
                'fields' => is_array($decoded) ? $decoded : null,
                'raw' => $raw,
            ];
        } catch (\Throwable $e) {
            $this->log('Paste', $targetType, '', $text, $e->getMessage(), 'Error');
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function email(array $data): array
    {
        $entityType = (string) ($data['entityType'] ?? '');
        $entityId = (string) ($data['entityId'] ?? '');
        $recipientName = trim((string) ($data['recipientName'] ?? ''));
        $senderName = trim((string) ($data['senderName'] ?? ''));
        $tone = trim((string) ($data['tone'] ?? 'Professional'));
        $purpose = trim((string) ($data['purpose'] ?? 'Follow up'));

        $context = '';

        if ($entityType !== '' && $entityId !== '') {
            $context = $this->buildContext($entityType, $entityId);
        } elseif (!empty($data['context'])) {
            $context = (string) $data['context'];
        }

        if ($context === '') {
            throw new BadRequest("Provide entityType + entityId or context.");
        }

        $prompt = "Write a {$tone} email for the purpose: {$purpose}."
            . ($recipientName !== '' ? " Recipient name: {$recipientName}." : '')
            . ($senderName !== '' ? " Sender name: {$senderName}." : '')
            . "\nReturn ONLY strict JSON with keys \"subject\" and \"body\". Do not use markdown fences.\n\nRecord context:\n" . $context;

        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => $prompt],
        ];

        try {
            $raw = $this->chat($messages);
            $decoded = $this->extractJson($raw);
            $this->log('Email', $entityType, $entityId, $prompt, $raw);

            if (is_array($decoded) && isset($decoded['body'])) {
                return [
                    'subject' => (string) ($decoded['subject'] ?? $purpose),
                    'body' => (string) $decoded['body'],
                    'raw' => $raw,
                ];
            }

            return ['subject' => $purpose, 'body' => $raw, 'raw' => $raw];
        } catch (\Throwable $e) {
            $this->log('Email', $entityType, $entityId, $prompt, $e->getMessage(), 'Error');
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function formula(array $data): array
    {
        $prompt = trim((string) ($data['prompt'] ?? ''));
        $entityType = trim((string) ($data['entityType'] ?? ''));

        if ($prompt === '') {
            throw new BadRequest("Prompt is required.");
        }

        $system = $this->systemPrompt() . " You write EspoCRM formula scripts. EspoCRM formula syntax examples: `fieldName = string\\concatenate(firstName, ' ', lastName);`, `ifThen(condition, statement, ...);`, `record\\attribute('amount');`, `datetime\\now();`, `number\\format(value, 2, '.', ',');`, `entity\\isNew();`, `record\\isAttributeChanged('status');`, `if (condition) { ... } else { ... }`. Return ONLY the formula script, no explanation."
            . ($entityType !== '' ? " Target entity type: {$entityType}." : '');

        $messages = [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $prompt],
        ];

        try {
            $raw = $this->chat($messages, 0.2);
            $formula = $this->stripFences($raw);
            $this->log('Formula', $entityType, '', $prompt, $formula);

            return ['formula' => $formula, 'raw' => $raw];
        } catch (\Throwable $e) {
            $this->log('Formula', $entityType, '', $prompt, $e->getMessage(), 'Error');
            throw $e;
        }
    }

    private function stripFences(string $text): string
    {
        $text = trim($text);
        $text = preg_replace('/^```[a-zA-Z0-9_-]*\s*/', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;

        return trim($text);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJson(string $text): ?array
    {
        $cleaned = $this->stripFences($text);
        $decoded = json_decode($cleaned, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($cleaned, '{');
        $end = strrpos($cleaned, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($cleaned, $start, $end - $start + 1), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
