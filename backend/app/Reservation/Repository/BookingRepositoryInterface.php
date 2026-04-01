<?php

declare(strict_types=1);

namespace App\Reservation\Repository;

use App\Reservation\Dto\CreateBookingData;
use App\Reservation\Entity\Booking;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\Uid\Uuid;

interface BookingRepositoryInterface
{
    public function existsOverlappingForResource(
        Uuid $resourceId,
        CarbonInterface $start,
        CarbonInterface $end,
    ): bool;

    public function create(CreateBookingData $data): Booking;

    public function allWithResourceOrderedByStartDesc(): Collection;
}
