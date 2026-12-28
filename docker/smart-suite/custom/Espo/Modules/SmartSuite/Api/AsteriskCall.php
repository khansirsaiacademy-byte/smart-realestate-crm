<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Core\Exceptions\BadRequest;
use Espo\Modules\SmartSuite\Classes\Service\AsteriskService;

class AsteriskCall implements Action
{
    public function __construct(private AsteriskService $asteriskService) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();
        $id = (string) ($data->id ?? $data->serverId ?? '');

        if ($id === '') {
            throw new BadRequest("Server id is required.");
        }

        $extension = trim((string) ($data->extension ?? ''));
        $channel = trim((string) ($data->channel ?? ''));

        if ($extension === '' && $channel !== '') {
            $extension = $channel;
        }

        $server = $this->asteriskService->getServerOrFail($id);

        return ResponseComposer::json($this->asteriskService->originate(
            $server,
            $extension,
            $channel !== '' ? $channel : null,
            isset($data->context) && $data->context !== '' ? (string) $data->context : null,
            isset($data->callerId) && $data->callerId !== '' ? (string) $data->callerId : null
        ));
    }
}
