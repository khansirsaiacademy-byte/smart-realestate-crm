<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Modules\SmartSuite\Classes\Service\BookingService;

class BookingPageData implements Action
{
    public function __construct(private BookingService $bookingService) {}

    public function process(Request $request): Response
    {
        $page = $this->bookingService->getPageBySlugOrFail((string) $request->getRouteParam('slug'));
        $date = $request->getQueryParam('date');

        return ResponseComposer::json($this->bookingService->getPublicConfig($page, $date));
    }
}
