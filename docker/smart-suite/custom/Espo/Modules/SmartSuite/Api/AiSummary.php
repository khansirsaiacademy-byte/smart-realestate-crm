<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\AiService;

class AiSummary implements Action
{
    public function __construct(private AiService $aiService) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();

        return ResponseComposer::json($this->aiService->summary(
            (string) ($data->entityType ?? ''),
            (string) ($data->entityId ?? ''),
            (string) ($data->text ?? '')
        ));
    }
}
