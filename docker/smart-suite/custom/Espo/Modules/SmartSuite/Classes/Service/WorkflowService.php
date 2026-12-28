<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\Core\Utils\Metadata;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

class WorkflowService
{
    public function __construct(
        private EntityManager $entityManager,
        private Metadata $metadata,
    ) {}

    public function process(Entity $entity, SaveOptions $options): void
    {
        if ($options->get('skipWorkflow')) {
            return;
        }

        $isNew = false;

        try {
            $isNew = $options->getContext()->isNew();
        } catch (\Throwable) {
            $isNew = $entity->isNew();
        }

        $entityType = $entity->getEntityType();

        $workflows = $this->entityManager->getRDBRepository('SrWorkflow')
            ->where(['isActive' => true, 'entityType' => $entityType])
            ->find();

        foreach ($workflows as $workflow) {
            try {
                $event = (string) $workflow->get('event');

                $eventMatch = ($isNew && in_array($event, ['On Create', 'On Create or Update'], true))
                    || (!$isNew && in_array($event, ['On Update', 'On Create or Update'], true));

                if (!$eventMatch) {
                    continue;
                }

                if (!$this->checkCondition($workflow, $entity)) {
                    continue;
                }

                $this->executeAction($workflow, $entity);

                $workflow->set('runCount', (int) $workflow->get('runCount') + 1);
                $workflow->set('lastRunAt', date('Y-m-d H:i:s'));
                $this->entityManager->saveEntity($workflow, ['skipWorkflow' => true]);
            } catch (\Throwable) {
                // A workflow failure must not block saving the record.
            }
        }
    }

    public function checkCondition(Entity $workflow, Entity $entity): bool
    {
        $field = (string) $workflow->get('conditionField');

        if ($field === '') {
            return true;
        }

        $operator = (string) $workflow->get('conditionOperator');
        $expected = $workflow->get('conditionValue');
        $current = $entity->get($field);

        $cur = $this->normalize($current);
        $exp = $this->normalize($expected);

        return match ($operator) {
            'equals' => strcasecmp($cur, $exp) === 0,
            'notEquals' => strcasecmp($cur, $exp) !== 0,
            'contains' => $exp !== '' && stripos($cur, $exp) !== false,
            'changedTo' => $this->changedTo($entity, $field, $exp),
            'greaterThan' => is_numeric($cur) && is_numeric($exp) && (float) $cur > (float) $exp,
            'isEmpty' => trim($cur) === '',
            'notEmpty' => trim($cur) !== '',
            default => true,
        };
    }

    private function changedTo(Entity $entity, string $field, string $expected): bool
    {
        try {
            if (!$entity->isAttributeChanged($field)) {
                return false;
            }

            $previous = $entity->hasFetched($field) ? $this->normalize($entity->getFetched($field)) : '';

            if (strcasecmp($previous, $expected) === 0) {
                return false;
            }
        } catch (\Throwable) {
        }

        return strcasecmp($this->normalize($entity->get($field)), $expected) === 0;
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

    public function executeAction(Entity $workflow, ?Entity $entity): void
    {
        $actionType = (string) $workflow->get('actionType');
        $actionField = (string) $workflow->get('actionField');
        $actionValue = (string) ($workflow->get('actionValue') ?? '');

        if ($actionType === 'Update Field' && $entity && $actionField !== '') {
            $fieldDef = $this->metadata->get(['entityDefs', $entity->getEntityType(), 'fields', $actionField]);

            if (!$fieldDef) {
                return;
            }

            $type = $fieldDef['type'] ?? 'varchar';
            $value = $actionValue;

            if ($type === 'bool') {
                $value = in_array(strtolower($actionValue), ['1', 'true', 'yes', 'on'], true);
            } elseif ($type === 'int') {
                $value = (int) $actionValue;
            } elseif ($type === 'float' || $type === 'currency') {
                $value = (float) $actionValue;
            } elseif ($type === 'link' || $type === 'linkParent') {
                $entity->set($actionField . 'Id', $actionValue !== '' ? $actionValue : null);
                $this->entityManager->saveEntity($entity, ['skipWorkflow' => true]);

                return;
            }

            $entity->set($actionField, $value);
            $this->entityManager->saveEntity($entity, ['skipWorkflow' => true]);

            return;
        }

        if ($actionType === 'Create Task') {
            $name = $actionValue !== '' ? $actionValue : ('Workflow: ' . $workflow->get('name'));
            $assignedUserId = $entity?->get('assignedUserId') ?: $workflow->get('assignedUserId');

            if (!$assignedUserId) {
                $user = $this->entityManager->getRDBRepository('User')
                    ->where(['isActive' => true])
                    ->findOne();
                $assignedUserId = $user?->getId();
            }

            $task = $this->entityManager->getNewEntity('Task');
            $task->setMultiple([
                'name' => $name,
                'status' => 'Not Started',
                'priority' => 'Normal',
                'assignedUserId' => $assignedUserId,
                'description' => 'Created by workflow: ' . $workflow->get('name'),
            ]);

            if ($entity) {
                $task->set('parentType', $entity->getEntityType());
                $task->set('parentId', $entity->getId());
            }

            $this->entityManager->saveEntity($task);

            return;
        }

        if ($actionType === 'Create Note' && $entity) {
            $note = $this->entityManager->getNewEntity('Note');
            $note->setMultiple([
                'type' => 'Post',
                'post' => $actionValue !== '' ? $actionValue : ('Workflow: ' . $workflow->get('name')),
                'parentType' => $entity->getEntityType(),
                'parentId' => $entity->getId(),
            ]);
            $this->entityManager->saveEntity($note);

            return;
        }

        if ($actionType === 'Webhook' && $actionValue !== '') {
            $payload = $entity ? $entity->getValueMap() : new \stdClass();
            $ch = curl_init($actionValue);

            if ($ch === false) {
                return;
            }

            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}
