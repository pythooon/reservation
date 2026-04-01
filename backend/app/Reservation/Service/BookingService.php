<?php

declare(strict_types=1);

namespace App\Reservation\Service;

use App\Reservation\Dto\CreateBookingData;
use App\Reservation\Dto\BookingResponseData;
use App\Reservation\Entity\Booking;
use App\Reservation\Exception\BookingSlotConflictException;
use App\Reservation\Mapper\BookingMapper;
use App\Reservation\Repository\BookingRepositoryInterface;
use App\Reservation\Repository\ResourceRepositoryInterface;
use Illuminate\Support\Facades\DB;

final readonly class BookingService implements BookingServiceInterface
{
    public function __construct(
        private ResourceRepositoryInterface $resourceRepository,
        private BookingRepositoryInterface $bookingRepository,
        private BookingMapper $bookingMapper,
    ) {
    }

    public function create(CreateBookingData $data): BookingResponseData
    {
        $booking = DB::transaction(function () use ($data): Booking {
            $this->resourceRepository->lockByIdOrFail($data->getResourceId());

            if (
                $this->bookingRepository->existsOverlappingForResource(
                    $data->getResourceId(),
                    $data->getStartAt(),
                    $data->getEndAt(),
                )
            ) {
                throw BookingSlotConflictException::default();
            }

            return $this->bookingRepository->create($data);
        });

        return $this->bookingMapper->toResponseData($booking);
    }

    public function listBookingsForIndex(): array
    {
        $rows = [];
        foreach ($this->bookingRepository->allWithResourceOrderedByStartDesc() as $booking) {
            if (! $booking instanceof Booking) {
                throw new \LogicException('Expected Booking entity.');
            }
            $rows[] = $this->bookingMapper->toListItemData($booking);
        }

        return $rows;
    }
}
