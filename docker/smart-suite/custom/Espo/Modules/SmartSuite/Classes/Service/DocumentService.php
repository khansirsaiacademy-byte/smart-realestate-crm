<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\Core\Exceptions\Conflict;
use Espo\Core\Exceptions\NotFound;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

class DocumentService
{
    private const DOC_LINKS = [
        'SrQuote' => 'quote',
        'SrSalesOrder' => 'salesOrder',
        'SrInvoice' => 'invoice',
        'SrPurchaseOrder' => 'purchaseOrder',
    ];

    private const PREFIX = [
        'SrQuote' => 'QUO',
        'SrSalesOrder' => 'SO',
        'SrInvoice' => 'INV',
        'SrPurchaseOrder' => 'PO',
    ];

    public function __construct(private EntityManager $entityManager) {}

    public function prepareDocument(Entity $entity): void
    {
        $type = $entity->getEntityType();

        if (!isset(self::DOC_LINKS[$type])) {
            return;
        }

        if (!$entity->get('currency')) {
            $entity->set('currency', 'INR');
        }

        if (!$entity->get('name')) {
            $suffix = strtoupper(bin2hex(random_bytes(2)));
            $entity->set('name', (self::PREFIX[$type] ?? 'DOC') . '-' . date('Ymd') . '-' . $suffix);
        }

        $this->applyTotals($entity);
    }

    public function applyTotals(Entity $entity): void
    {
        $type = $entity->getEntityType();
        $link = self::DOC_LINKS[$type] ?? null;

        if (!$link) {
            return;
        }

        $subtotal = 0.0;
        $tax = 0.0;

        if ($entity->getId()) {
            $items = $this->entityManager->getRDBRepository('SrDocumentItem')
                ->where([$link . 'Id' => $entity->getId()])
                ->find();

            foreach ($items as $item) {
                $subtotal += (float) $item->get('lineTotal');
                $tax += (float) $item->get('taxAmount');
            }
        }

        $currency = (string) ($entity->get('currency') ?: 'INR');
        $discount = (float) $entity->get('discountAmount');
        $total = round($subtotal - $discount + $tax, 2);

        $entity->set('subtotal', round($subtotal, 2));
        $entity->set('subtotalCurrency', $currency);
        $entity->set('discountAmountCurrency', $currency);
        $entity->set('taxAmount', round($tax, 2));
        $entity->set('taxAmountCurrency', $currency);
        $entity->set('total', $total);
        $entity->set('totalCurrency', $currency);

        if ($type === 'SrInvoice') {
            $paid = (float) $entity->get('amountPaid');
            $entity->set('amountPaidCurrency', $currency);
            $entity->set('balanceDue', round($total - $paid, 2));
            $entity->set('balanceDueCurrency', $currency);
        }
    }

    public function recalculateParent(Entity $item): void
    {
        foreach (self::DOC_LINKS as $docType => $link) {
            $id = $item->get($link . 'Id');

            if (!$id) {
                continue;
            }

            $doc = $this->entityManager->getEntityById($docType, (string) $id);

            if ($doc) {
                $this->entityManager->saveEntity($doc, ['skipWorkflow' => true]);
            }

            return;
        }
    }

    public function copyItems(string $fromType, string $fromId, string $toType, string $toId): int
    {
        $fromLink = self::DOC_LINKS[$fromType] ?? null;
        $toLink = self::DOC_LINKS[$toType] ?? null;

        if (!$fromLink || !$toLink) {
            return 0;
        }

        $items = $this->entityManager->getRDBRepository('SrDocumentItem')
            ->where([$fromLink . 'Id' => $fromId])
            ->find();

        $count = 0;

        foreach ($items as $item) {
            $newItem = $this->entityManager->getNewEntity('SrDocumentItem');
            $newItem->setMultiple([
                'name' => $item->get('name'),
                'description' => $item->get('description'),
                'productId' => $item->get('productId'),
                'quantity' => $item->get('quantity'),
                'unitPrice' => $item->get('unitPrice'),
                'unitPriceCurrency' => $item->get('unitPriceCurrency') ?: $item->get('currency'),
                'discountPercent' => $item->get('discountPercent'),
                'taxRate' => $item->get('taxRate'),
                'currency' => $item->get('currency') ?: 'INR',
                $toLink . 'Id' => $toId,
            ]);
            $this->entityManager->saveEntity($newItem);
            $count++;
        }

        $doc = $this->entityManager->getEntityById($toType, $toId);

        if ($doc) {
            $this->entityManager->saveEntity($doc, ['skipWorkflow' => true]);
        }

        return $count;
    }

    public function convertQuoteToSalesOrder(string $quoteId): Entity
    {
        $quote = $this->entityManager->getEntityById('SrQuote', $quoteId);

        if (!$quote) {
            throw new NotFound("Quote not found.");
        }

        $existing = $this->entityManager->getRDBRepository('SrSalesOrder')
            ->where(['quoteId' => $quoteId])
            ->findOne();

        if ($existing) {
            throw new Conflict("This quote has already been converted to a sales order.");
        }

        $order = $this->entityManager->getNewEntity('SrSalesOrder');
        $order->setMultiple([
            'accountId' => $quote->get('accountId'),
            'contactId' => $quote->get('contactId'),
            'quoteId' => $quote->getId(),
            'currency' => $quote->get('currency') ?: 'INR',
            'discountAmount' => $quote->get('discountAmount') ?: 0,
            'description' => $quote->get('description'),
            'status' => 'Draft',
            'orderDate' => date('Y-m-d'),
            'assignedUserId' => $quote->get('assignedUserId'),
        ]);
        $this->entityManager->saveEntity($order);
        $this->copyItems('SrQuote', $quoteId, 'SrSalesOrder', $order->getId());

        return $this->entityManager->getEntityById('SrSalesOrder', $order->getId()) ?? $order;
    }

    public function convertSalesOrderToInvoice(string $orderId, bool $createStockMovements = true): Entity
    {
        $order = $this->entityManager->getEntityById('SrSalesOrder', $orderId);

        if (!$order) {
            throw new NotFound("Sales order not found.");
        }

        $existing = $this->entityManager->getRDBRepository('SrInvoice')
            ->where(['salesOrderId' => $orderId])
            ->findOne();

        if ($existing) {
            throw new Conflict("This sales order has already been invoiced.");
        }

        $invoice = $this->entityManager->getNewEntity('SrInvoice');
        $invoice->setMultiple([
            'accountId' => $order->get('accountId'),
            'contactId' => $order->get('contactId'),
            'salesOrderId' => $order->getId(),
            'currency' => $order->get('currency') ?: 'INR',
            'discountAmount' => $order->get('discountAmount') ?: 0,
            'description' => $order->get('description'),
            'status' => 'Draft',
            'invoiceDate' => date('Y-m-d'),
            'dueDate' => date('Y-m-d', strtotime('+15 days')),
            'amountPaid' => 0,
            'assignedUserId' => $order->get('assignedUserId'),
        ]);
        $this->entityManager->saveEntity($invoice);
        $this->copyItems('SrSalesOrder', $orderId, 'SrInvoice', $invoice->getId());

        if ($createStockMovements) {
            $items = $this->entityManager->getRDBRepository('SrDocumentItem')
                ->where(['salesOrderId' => $orderId])
                ->find();

            foreach ($items as $item) {
                $productId = $item->get('productId');

                if (!$productId) {
                    continue;
                }

                $product = $this->entityManager->getEntityById('SrProduct', (string) $productId);

                if (!$product || !$product->get('trackInventory')) {
                    continue;
                }

                $movement = $this->entityManager->getNewEntity('SrStockMovement');
                $movement->setMultiple([
                    'productId' => $productId,
                    'type' => 'Out',
                    'quantity' => (float) $item->get('quantity'),
                    'movementDate' => date('Y-m-d'),
                    'reference' => 'Invoice ' . ($invoice->get('name') ?: ''),
                    'description' => 'Stock out for ' . ($item->get('name') ?: 'item'),
                ]);
                $this->entityManager->saveEntity($movement);
            }
        }

        return $this->entityManager->getEntityById('SrInvoice', $invoice->getId()) ?? $invoice;
    }

    public function receivePurchaseOrder(string $orderId): int
    {
        $order = $this->entityManager->getEntityById('SrPurchaseOrder', $orderId);

        if (!$order) {
            throw new NotFound("Purchase order not found.");
        }

        if ($order->get('status') === 'Received') {
            throw new Conflict("This purchase order has already been received.");
        }

        $items = $this->entityManager->getRDBRepository('SrDocumentItem')
            ->where(['purchaseOrderId' => $orderId])
            ->find();

        $count = 0;

        foreach ($items as $item) {
            $productId = $item->get('productId');

            if (!$productId) {
                continue;
            }

            $product = $this->entityManager->getEntityById('SrProduct', (string) $productId);

            if (!$product || !$product->get('trackInventory')) {
                continue;
            }

            $movement = $this->entityManager->getNewEntity('SrStockMovement');
            $movement->setMultiple([
                'productId' => $productId,
                'type' => 'In',
                'quantity' => (float) $item->get('quantity'),
                'unitCost' => $item->get('unitPrice'),
                'unitCostCurrency' => $order->get('currency') ?: 'INR',
                'movementDate' => date('Y-m-d'),
                'reference' => 'PO ' . ($order->get('name') ?: ''),
                'description' => 'Stock in from purchase order',
            ]);
            $this->entityManager->saveEntity($movement);
            $count++;
        }

        $order->set('status', 'Received');
        $order->set('receivedDate', date('Y-m-d'));
        $this->entityManager->saveEntity($order);

        return $count;
    }
}
