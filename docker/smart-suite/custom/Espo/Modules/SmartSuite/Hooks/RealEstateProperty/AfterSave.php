<?php

namespace Espo\Modules\SmartSuite\Hooks\RealEstateProperty;

use Espo\Core\Hook\Hook\AfterSave as AfterSaveInterface;
use Espo\Modules\SmartSuite\Classes\Service\WorkflowService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

class AfterSave implements AfterSaveInterface
{
    public function __construct(private WorkflowService $workflowService) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($options->get('skipWorkflow')) {
            return;
        }

        $this->workflowService->process($entity, $options);
    }
}
