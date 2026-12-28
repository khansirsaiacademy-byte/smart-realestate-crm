<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

class StockService
{
    public function __construct(private EntityManager $entityManager) {}

    public function prepareMovement(Entity $movement): void
    {
        $quantity = (float) $movement->get('quantity');
        $type = (string) $movement->get('type');

        $delta = match ($type) {
            'Out' => -abs($quantity),
            'Adjustment' => $quantity,
            default => abs($quantity),
        };

        $movement->set('signedQuantity', $delta);

        if (!$movement->get('name')) {
            $movement->set('name', 'MOV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))));
        }

        if (!$movement->get('movementDate')) {
            $movement->set('movementDate', date('Y-m-d'));
        }
    }

    public function applyDelta(?string $productId, float $delta): void
    {
        if (!$productId) {
            return;
        }

        $product = $this->entityManager->getEntityById('SrProduct', $productId);

        if (!$product) {
            return;
        }

        $current = (float) $product->get('stockQuantity');
        $product->set('stockQuantity', round($current + $delta, 4));
        $this->entityManager->saveEntity($product, ['skipWorkflow' => true]);
    }
}
