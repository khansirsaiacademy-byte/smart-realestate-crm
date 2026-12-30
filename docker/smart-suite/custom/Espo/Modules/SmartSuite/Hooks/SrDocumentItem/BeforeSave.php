<?php

namespace Espo\Modules\SmartSuite\Hooks\SrDocumentItem;

use Espo\Core\Hook\Hook\BeforeSave as BeforeSaveInterface;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

class BeforeSave implements BeforeSaveInterface
{
    public function __construct(private EntityManager $entityManager) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $parentMap = [
            'quote' => 'SrQuote',
            'salesOrder' => 'SrSalesOrder',
            'invoice' => 'SrInvoice',
            'purchaseOrder' => 'SrPurchaseOrder',
        ];

        $parent = null;

        foreach ($parentMap as $field => $type) {
            $parentId = $entity->get($field . 'Id');

            if ($parentId) {
                $parent = $this->entityManager->getEntityById($type, (string) $parentId);
                break;
            }
        }

        $currency = $entity->get('currency') ?: ($parent?->get('currency') ?: 'INR');
        $entity->set('currency', $currency);

        $productId = $entity->get('productId');
        $unitPrice = $entity->get('unitPrice');
        $taxRate = $entity->get('taxRate');

        if ($productId) {
            $product = $this->entityManager->getEntityById('SrProduct', (string) $productId);

            if ($product) {
                if (!$entity->get('name')) {
                    $entity->set('name', (string) $product->get('name'));
                }

                if ($unitPrice === null) {
                    $unitPrice = (float) $product->get('price');
                    $entity->set('unitPrice', $unitPrice);
                    $entity->set('unitPriceCurrency', $product->get('priceCurrency') ?: $currency);
                }

                if (($taxRate === null || $taxRate === '') && (float) $product->get('taxRate') > 0) {
                    $taxRate = (float) $product->get('taxRate');
                    $entity->set('taxRate', $taxRate);
                }
            }
        }

        if ($unitPrice === null) {
            $unitPrice = 0.0;
            $entity->set('unitPrice', 0.0);
        }

        $entity->set('unitPriceCurrency', $entity->get('unitPriceCurrency') ?: $currency);

        $quantity = $entity->get('quantity');

        if ($quantity === null) {
            $quantity = 1.0;
            $entity->set('quantity', 1.0);
        }

        $discount = min(100.0, max(0.0, (float) ($entity->get('discountPercent') ?? 0)));
        $entity->set('discountPercent', $discount);
        $taxRate = max(0.0, (float) ($taxRate ?? 0));
        $entity->set('taxRate', $taxRate);

        $lineTotal = round((float) $quantity * (float) $unitPrice * (1 - $discount / 100), 2);
        $taxAmount = round($lineTotal * $taxRate / 100, 2);

        $entity->set('lineTotal', $lineTotal);
        $entity->set('lineTotalCurrency', $currency);
        $entity->set('taxAmount', $taxAmount);
        $entity->set('taxAmountCurrency', $currency);

        if (!$entity->get('name')) {
            $entity->set('name', 'Item');
        }
    }
}
