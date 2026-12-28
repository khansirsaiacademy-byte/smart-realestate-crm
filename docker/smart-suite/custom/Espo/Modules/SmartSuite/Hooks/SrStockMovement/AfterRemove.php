<?php

namespace Espo\Modules\SmartSuite\Hooks\SrStockMovement;

use Espo\Core\Hook\Hook\AfterRemove as AfterRemoveInterface;
use Espo\Modules\SmartSuite\Classes\Service\StockService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\RemoveOptions;

class AfterRemove implements AfterRemoveInterface
{
    public function __construct(private StockService $stockService) {}

    public function afterRemove(Entity $entity, RemoveOptions $options): void
    {
        $productId = $entity->get('productId');

        if ($productId) {
            try {
                $this->stockService->applyDelta((string) $productId, -(float) $entity->get('signedQuantity'));
            } catch (\Throwable) {
            }
        }
    }
}
