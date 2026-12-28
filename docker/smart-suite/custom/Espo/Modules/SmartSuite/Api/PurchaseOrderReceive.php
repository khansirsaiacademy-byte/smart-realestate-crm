<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\DocumentService;

class PurchaseOrderReceive implements Action
{
    public function __construct(private DocumentService $documentService) {}

    public function process(Request $request): Response
    {
        $count = $this->documentService->receivePurchaseOrder((string) $request->getRouteParam('id'));

        return ResponseComposer::json([
            'success' => true,
            'stockMovements' => $count,
            'status' => 'Received',
            'message' => $count > 0 ? "Received {$count} stock movement(s)." : "Purchase order marked as received.",
        ]);
    }
}
