<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\AiService;

class AiFormula implements Action
{
    public function __construct(private AiService $aiService) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();

        return ResponseComposer::json($this->aiService->formula([
            'prompt' => (string) ($data->prompt ?? ''),
            'entityType' => (string) ($data->entityType ?? ''),
        ]));
    }
}
