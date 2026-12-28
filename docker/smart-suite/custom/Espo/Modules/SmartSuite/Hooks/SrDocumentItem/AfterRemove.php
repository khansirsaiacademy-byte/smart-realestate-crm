<?php

namespace Espo\Modules\SmartSuite\Hooks\SrDocumentItem;

use Espo\Core\Hook\Hook\AfterRemove as AfterRemoveInterface;
use Espo\Modules\SmartSuite\Classes\Service\DocumentService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\RemoveOptions;

class AfterRemove implements AfterRemoveInterface
{
    public function __construct(private DocumentService $documentService) {}

    public function afterRemove(Entity $entity, RemoveOptions $options): void
    {
        try {
            $this->documentService->recalculateParent($entity);
        } catch (\Throwable) {
        }
    }
}
