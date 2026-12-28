<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Metadata;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

class BpmService
{
    public function __construct(
        private EntityManager $entityManager,
        private Metadata $metadata,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function run(string $processId, ?string $entityType = null, ?string $entityId = null): array
    {
        $process = $this->entityManager->getEntityById('SrBpmProcess', $processId);

        if (!$process) {
            throw new NotFound("BPM process not found.");
        }

        if ($process->get('status') === 'Archived') {
            throw new BadRequest("BPM process is archived.");
        }

        $entityType = $entityType ?: (string) $process->get('entityType');
        $entity = null;

        if ($entityId) {
            $entity = $this->entityManager->getEntityById($entityType, $entityId);

            if (!$entity) {
                throw new NotFound("Record not found.");
            }
        }

        $definition = trim((string) $process->get('definition'));

        if ($definition === '') {
            throw new BadRequest("Process definition is empty. Define a JSON array of steps.");
        }

        $decoded = json_decode($definition, true);

        if (!is_array($decoded)) {
            throw new BadRequest("Process definition must be valid JSON.");
        }

        $steps = $decoded['steps'] ?? $decoded;

        if (!is_array($steps)) {
            throw new BadRequest("Process steps must be an array.");
        }

        $log = [];

        foreach ($steps as $index => $step) {
            if (!is_array($step)) {
                continue;
            }

            $type = (string) ($step['type'] ?? '');

            if ($type === 'condition') {
                $field = (string) ($step['field'] ?? '');
                $operator = (string) ($step['operator'] ?? 'equals');
                $expected = (string) ($step['value'] ?? '');
                $current = $entity ? $this->normalize($entity->get($field)) : '';
                $ok = match ($operator) {
                    'equals' => strcasecmp($current, $expected) === 0,
                    'notEquals' => strcasecmp($current, $expected) !== 0,
                    'contains' => $expected !== '' && stripos($current, $expected) !== false,
                    default => true,
                };
                $log[] = ['step' => $index, 'type' => 'condition', 'result' => $ok ? 'passed' : 'stopped'];

                if (!$ok) {
                    break;
                }

                continue;
            }

            if ($type === 'updateField' && $entity) {
                $field = (string) ($step['field'] ?? '');
                $value = $step['value'] ?? '';

                if ($field !== '' && $this->metadata->get(['entityDefs', $entity->getEntityType(), 'fields', $field])) {
                    $entity->set($field, $value);
                    $this->entityManager->saveEntity($entity, ['skipWorkflow' => true]);
                    $log[] = ['step' => $index, 'type' => 'updateField', 'field' => $field, 'result' => 'updated'];
                } else {
                    $log[] = ['step' => $index, 'type' => 'updateField', 'result' => 'skipped'];
                }

                continue;
            }

            if ($type === 'createTask') {
                $name = (string) ($step['name'] ?? 'BPM task');
                $assignedUserId = $entity?->get('assignedUserId') ?: $process->get('assignedUserId');

                if (!$assignedUserId) {
                    $user = $this->entityManager->getRDBRepository('User')->where(['isActive' => true])->findOne();
                    $assignedUserId = $user?->getId();
                }

                $task = $this->entityManager->getNewEntity('Task');
                $task->setMultiple([
                    'name' => $name,
                    'status' => 'Not Started',
                    'priority' => 'Normal',
                    'assignedUserId' => $assignedUserId,
                    'description' => 'Created by BPM process: ' . $process->get('name'),
                ]);

                if ($entity) {
                    $task->set('parentType', $entity->getEntityType());
                    $task->set('parentId', $entity->getId());
                }

                $this->entityManager->saveEntity($task);
                $log[] = ['step' => $index, 'type' => 'createTask', 'name' => $name, 'result' => 'created'];

                continue;
            }

            if ($type === 'createNote' && $entity) {
                $note = $this->entityManager->getNewEntity('Note');
                $note->setMultiple([
                    'type' => 'Post',
                    'post' => (string) ($step['text'] ?? 'BPM note'),
                    'parentType' => $entity->getEntityType(),
                    'parentId' => $entity->getId(),
                ]);
                $this->entityManager->saveEntity($note);
                $log[] = ['step' => $index, 'type' => 'createNote', 'result' => 'created'];

                continue;
            }

            if ($type === 'webhook') {
                $url = (string) ($step['url'] ?? '');

                if ($url !== '' && function_exists('curl_init')) {
                    $ch = curl_init($url);
                    curl_setopt_array($ch, [
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => json_encode($entity ? $entity->getValueMap() : new \stdClass()),
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 5,
                        CURLOPT_CONNECTTIMEOUT => 3,
                    ]);
                    curl_exec($ch);
                    curl_close($ch);
                    $log[] = ['step' => $index, 'type' => 'webhook', 'result' => 'sent'];
                }

                continue;
            }

            if ($type === 'log') {
                $log[] = ['step' => $index, 'type' => 'log', 'message' => (string) ($step['message'] ?? '')];

                continue;
            }

            $log[] = ['step' => $index, 'type' => $type, 'result' => 'skipped'];
        }

        $process->set('runCount', (int) $process->get('runCount') + 1);
        $process->set('lastRunResult', json_encode($log));
        $this->entityManager->saveEntity($process, ['skipWorkflow' => true]);

        return ['success' => true, 'log' => $log];
    }

    private function normalize(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return json_encode($value) ?: '';
        }

        return trim((string) ($value ?? ''));
    }
}
