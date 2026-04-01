<?php

declare(strict_types=1);

namespace App\Reservation\Repository;

use App\Reservation\Dto\CreateBookingData;
use App\Reservation\Entity\Booking;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\Uid\Uuid;

final readonly class BookingRepository implements BookingRepositoryInterface
{
    public function existsOverlappingForResource(
        Uuid $resourceId,
        CarbonInterface $start,
        CarbonInterface $end,
    ): bool {
        return Booking::query()
            ->where('resource_id', (string) $resourceId)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();
    }

    public function create(CreateBookingData $data): Booking
    {
        return Booking::query()->create([
            'resource_id' => (string) $data->getResourceId(),
            'start_at' => $data->getStartAt(),
            'end_at' => $data->getEndAt(),
            'customer_name' => $data->getCustomerName(),
        ]);
    }

    public function allWithResourceOrderedByStartDesc(): Collection
    {
        return Booking::query()
            ->with('resource')
            ->orderByDesc('start_at')
            ->orderByDesc('id')
            ->get();
    }
}
