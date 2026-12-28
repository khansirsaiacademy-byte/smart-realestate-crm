<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Core\Exceptions\BadRequest;
use Espo\Modules\SmartSuite\Classes\Service\AsteriskService;

class AsteriskTest implements Action
{
    public function __construct(private AsteriskService $asteriskService) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();
        $id = (string) ($data->id ?? $data->serverId ?? '');

        if ($id === '') {
            throw new BadRequest("Server id is required.");
        }

        $server = $this->asteriskService->getServerOrFail($id);

        return ResponseComposer::json($this->asteriskService->testConnection($server));
    }
}
