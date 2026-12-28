<?php

namespace Espo\Modules\SmartSuite\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;

use Espo\Core\Exceptions\BadRequest;
use Espo\Modules\SmartSuite\Classes\Service\BookingService;

class BookingBook implements Action
{
    public function __construct(private BookingService $bookingService) {}

    public function process(Request $request): Response
    {
        $data = (array) $request->getParsedBody();
        $slug = trim((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            throw new BadRequest("Booking page slug is required.");
        }

        $page = $this->bookingService->getPageBySlugOrFail($slug);
        $booking = $this->bookingService->book($page, $data);

        return ResponseComposer::json([
            'success' => true,
            'bookingId' => $booking->getId(),
            'message' => 'Your booking is confirmed.',
            'startDateTime' => $booking->get('startDateTime'),
            'endDateTime' => $booking->get('endDateTime'),
        ]);
    }
}
