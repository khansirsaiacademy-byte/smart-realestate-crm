<?php

namespace Espo\Modules\SmartSuite\Hooks\SrStockMovement;

use Espo\Core\Hook\Hook\AfterSave as AfterSaveInterface;
use Espo\Modules\SmartSuite\Classes\Service\StockService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

class AfterSave implements AfterSaveInterface
{
    public function __construct(private StockService $stockService) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($options->get('skipStock')) {
            return;
        }

        $isNew = true;

        try {
            $isNew = $options->getContext()->isNew();
        } catch (\Throwable) {
            $isNew = $entity->isNew();
        }

        if (!$isNew) {
            return;
        }

        $productId = $entity->get('productId');

        if ($productId) {
            $this->stockService->applyDelta((string) $productId, (float) $entity->get('signedQuantity'));
        }
    }
}
