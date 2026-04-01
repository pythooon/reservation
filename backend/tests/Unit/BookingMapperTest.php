<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Dto\BookingListItemData;
use App\Reservation\Dto\BookingResponseData;
use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use App\Reservation\Mapper\BookingMapper;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;
use Tests\TestCase;

final class BookingMapperTest extends TestCase
{
    private const string BOOKING_ID = 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380c11';

    private const string RESOURCE_ID_A = 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380d22';

    private const string RESOURCE_ID_B = 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380e33';

    private const string BID = 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a01';

    private const string RID1 = 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a02';

    public function testMapsBookingModelToResponseDto(): void
    {
        $mapper = new BookingMapper();

        $booking = new Booking([
            'resource_id' => self::RESOURCE_ID_A,
            'customer_name' => 'Anna',
            'start_at' => Carbon::parse('2026-02-01T09:00:00'),
            'end_at' => Carbon::parse('2026-02-01T11:00:00'),
        ]);
        $booking->forceFill([
            'id' => self::BOOKING_ID,
            'created_at' => Carbon::parse('2026-01-01T12:00:00'),
        ]);

        $dto = $mapper->toResponseData($booking);

        $this->assertTrue($dto->getId()->equals(Uuid::fromString(self::BOOKING_ID)));
        $this->assertTrue($dto->getResourceId()->equals(Uuid::fromString(self::RESOURCE_ID_A)));
        $this->assertSame('Anna', $dto->getCustomerName());
        $this->assertStringContainsString('2026-02-01', $dto->getStartAt());
    }

    public function testListItemIncludesResourceName(): void
    {
        $mapper = new BookingMapper();
        $resource = new Resource(['name' => 'Apartament']);
        $resource->forceFill(['id' => self::RESOURCE_ID_B]);

        $booking = new Booking([
            'resource_id' => self::RESOURCE_ID_B,
            'customer_name' => 'Klient',
            'start_at' => Carbon::parse('2026-03-01 10:00:00'),
            'end_at' => Carbon::parse('2026-03-01 12:00:00'),
        ]);
        $booking->forceFill(['id' => self::BOOKING_ID]);
        $booking->setRelation('resource', $resource);

        $row = $mapper->toListItemData($booking);

        $this->assertTrue($row->getId()->equals(Uuid::fromString(self::BOOKING_ID)));
        $this->assertTrue($row->getResourceId()->equals(Uuid::fromString(self::RESOURCE_ID_B)));
        $this->assertSame('Apartament', $row->getResourceName());
        $this->assertSame('Klient', $row->getCustomerName());
    }

    public function testToResponseDataThrowsWhenBookingIsNotPersisted(): void
    {
        $mapper = new BookingMapper();
        $booking = new Booking([
            'resource_id' => self::RESOURCE_ID_A,
            'customer_name' => 'X',
            'start_at' => Carbon::parse('2026-02-01 09:00:00'),
            'end_at' => Carbon::parse('2026-02-01 11:00:00'),
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Persisted booking expected for API response mapping.');

        $mapper->toResponseData($booking);
    }

    public function testToListItemDataThrowsWhenResourceRelationIsNotLoaded(): void
    {
        $mapper = new BookingMapper();
        $booking = new Booking([
            'resource_id' => self::RESOURCE_ID_B,
            'customer_name' => 'Y',
            'start_at' => Carbon::parse('2026-03-01 10:00:00'),
            'end_at' => Carbon::parse('2026-03-01 12:00:00'),
        ]);
        $booking->forceFill(['id' => self::BOOKING_ID]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The resource relation must be loaded.');

        $mapper->toListItemData($booking);
    }

    public function testBookingListMapsDtosToJsonShape(): void
    {
        $mapper = new BookingMapper();
        $response = $mapper->bookingList([
            new BookingListItemData(
                id: Uuid::fromString(self::BID),
                resourceId: Uuid::fromString(self::RID1),
                resourceName: 'A',
                startAt: '2026-01-01T10:00:00+00:00',
                endAt: '2026-01-01T11:00:00+00:00',
                customerName: 'X',
            ),
        ]);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame([
            'data' => [[
                'id' => self::BID,
                'resource_id' => self::RID1,
                'resource_name' => 'A',
                'start_at' => '2026-01-01T10:00:00+00:00',
                'end_at' => '2026-01-01T11:00:00+00:00',
                'customer_name' => 'X',
            ]],
        ], $response->getData(true));
    }

    public function testBookingCreatedMapsDto(): void
    {
        $mapper = new BookingMapper();
        $response = $mapper->bookingCreated(new BookingResponseData(
            id: Uuid::fromString(self::BID),
            resourceId: Uuid::fromString(self::RID1),
            startAt: 'a',
            endAt: 'b',
            customerName: 'C',
            createdAt: null,
        ));

        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $this->assertSame([
            'data' => [
                'id' => self::BID,
                'resource_id' => self::RID1,
                'start_at' => 'a',
                'end_at' => 'b',
                'customer_name' => 'C',
                'created_at' => null,
            ],
        ], $response->getData(true));
    }
}
