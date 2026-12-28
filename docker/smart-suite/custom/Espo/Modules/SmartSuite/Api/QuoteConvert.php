<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\DocumentService;

class QuoteConvert implements Action
{
    public function __construct(private DocumentService $documentService) {}

    public function process(Request $request): Response
    {
        $order = $this->documentService->convertQuoteToSalesOrder((string) $request->getRouteParam('id'));

        return ResponseComposer::json([
            'success' => true,
            'entityType' => 'SrSalesOrder',
            'id' => $order->getId(),
            'name' => $order->get('name'),
        ]);
    }
}
