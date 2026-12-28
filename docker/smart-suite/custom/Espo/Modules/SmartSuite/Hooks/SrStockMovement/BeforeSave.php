<?php

namespace Espo\Modules\SmartSuite\Hooks\SrStockMovement;

use Espo\Core\Hook\Hook\BeforeSave as BeforeSaveInterface;
use Espo\Modules\SmartSuite\Classes\Service\StockService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

class BeforeSave implements BeforeSaveInterface
{
    public function __construct(private StockService $stockService) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $this->stockService->prepareMovement($entity);
    }
}
