<?php

declare(strict_types=1);

namespace App\Reservation\Service;

use App\Reservation\Dto\BookingResponseData;
use App\Reservation\Dto\CreateBookingData;

interface BookingServiceInterface
{
    public function create(CreateBookingData $data): BookingResponseData;

    public function listBookingsForIndex(): array;
}
