<?php

declare(strict_types=1);

namespace App\Reservation\Http\Controller\Api;

use App\Reservation\Mapper\BookingMapper;
use App\Reservation\Http\Request\StoreBookingRequest;
use App\Reservation\Service\BookingServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class BookingController extends Controller
{
    public function __construct(
        private readonly BookingServiceInterface $bookingService,
        private readonly BookingMapper $bookingMapper,
    ) {
    }

    public function index(): JsonResponse
    {
        return $this->bookingMapper->bookingList($this->bookingService->listBookingsForIndex());
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $dto = $this->bookingService->create($request->toCreateBookingData());

        return $this->bookingMapper->bookingCreated($dto);
    }
}
