<?php

declare(strict_types=1);

namespace App\Reservation\Mapper;

use App\Reservation\Dto\BookingListItemData;
use App\Reservation\Dto\BookingResponseData;
use App\Reservation\Entity\Booking;
use App\Reservation\Http\Response\BookingCreatedResponse;
use App\Reservation\Http\Response\BookingListResponse;
use Illuminate\Http\JsonResponse;

final readonly class BookingMapper
{
    public function toResponseData(Booking $booking): BookingResponseData
    {
        $id = $booking->getId();
        if ($id === null) {
            throw new \LogicException('Persisted booking expected for API response mapping.');
        }

        return new BookingResponseData(
            id: $id,
            resourceId: $booking->getResourceId(),
            startAt: $booking->getStartAt()->toIso8601String(),
            endAt: $booking->getEndAt()->toIso8601String(),
            customerName: $booking->getCustomerName(),
            createdAt: $booking->getCreatedAt()?->toIso8601String(),
        );
    }

    public function toListItemData(Booking $booking): BookingListItemData
    {
        $resource = $booking->getResourceWhenLoaded();
        $id = $booking->getId();
        if ($id === null) {
            throw new \LogicException('Persisted booking expected for list mapping.');
        }

        return new BookingListItemData(
            id: $id,
            resourceId: $booking->getResourceId(),
            resourceName: $resource->getName(),
            startAt: $booking->getStartAt()->toIso8601String(),
            endAt: $booking->getEndAt()->toIso8601String(),
            customerName: $booking->getCustomerName(),
        );
    }

    public function bookingList(array $items): JsonResponse
    {
        $out = [];
        foreach ($items as $row) {
            if (! $row instanceof BookingListItemData) {
                throw new \InvalidArgumentException('Expected BookingListItemData in list.');
            }
            $out[] = $this->listItemToArray($row);
        }

        return BookingListResponse::json($out);
    }

    public function bookingCreated(BookingResponseData $data): JsonResponse
    {
        return BookingCreatedResponse::json([
            'id' => $data->getId()->toRfc4122(),
            'resource_id' => $data->getResourceId()->toRfc4122(),
            'start_at' => $data->getStartAt(),
            'end_at' => $data->getEndAt(),
            'customer_name' => $data->getCustomerName(),
            'created_at' => $data->getCreatedAt(),
        ]);
    }

    private function listItemToArray(BookingListItemData $row): array
    {
        return [
            'id' => $row->getId()->toRfc4122(),
            'resource_id' => $row->getResourceId()->toRfc4122(),
            'resource_name' => $row->getResourceName(),
            'start_at' => $row->getStartAt(),
            'end_at' => $row->getEndAt(),
            'customer_name' => $row->getCustomerName(),
        ];
    }
}
