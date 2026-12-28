<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\BpmService;

class BpmRun implements Action
{
    public function __construct(private BpmService $bpmService) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();

        return ResponseComposer::json($this->bpmService->run(
            (string) $request->getRouteParam('id'),
            isset($data->entityType) && $data->entityType !== '' ? (string) $data->entityType : null,
            isset($data->entityId) && $data->entityId !== '' ? (string) $data->entityId : null
        ));
    }
}
