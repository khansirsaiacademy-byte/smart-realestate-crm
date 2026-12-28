<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\DocumentService;

class SalesOrderInvoice implements Action
{
    public function __construct(private DocumentService $documentService) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();
        $createStockMovements = true;

        if (property_exists($data, 'createStockMovements')) {
            $createStockMovements = (bool) $data->createStockMovements;
        }

        $invoice = $this->documentService->convertSalesOrderToInvoice(
            (string) $request->getRouteParam('id'),
            $createStockMovements
        );

        return ResponseComposer::json([
            'success' => true,
            'entityType' => 'SrInvoice',
            'id' => $invoice->getId(),
            'name' => $invoice->get('name'),
        ]);
    }
}
