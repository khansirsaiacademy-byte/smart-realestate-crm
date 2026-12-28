<?php

namespace Espo\Modules\SmartSuite\Hooks\SrPurchaseOrder;

use Espo\Core\Hook\Hook\BeforeSave as BeforeSaveInterface;
use Espo\Modules\SmartSuite\Classes\Service\DocumentService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

class BeforeSave implements BeforeSaveInterface
{
    public function __construct(private DocumentService $documentService) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $this->documentService->prepareDocument($entity);
    }
}
