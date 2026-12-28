<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\ReportService;

class ReportRun implements Action
{
    public function __construct(private ReportService $reportService) {}

    public function process(Request $request): Response
    {
        return ResponseComposer::json($this->reportService->run((string) $request->getRouteParam('id')));
    }
}
