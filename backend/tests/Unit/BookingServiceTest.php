<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Dto\CreateBookingData;
use App\Reservation\Exception\BookingSlotConflictException;
use App\Reservation\Mapper\BookingMapper;
use App\Reservation\Repository\BookingRepositoryInterface;
use App\Reservation\Repository\ResourceRepositoryInterface;
use App\Reservation\Service\BookingService;
use App\Reservation\Entity\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Uid\Uuid;
use Tests\TestCase;

final class BookingServiceTest extends TestCase
{
    private const string RESOURCE_ID = 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11';

    private const string BOOKING_ID = 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380b22';

    public function testThrowsConflictWhenRepositoryDetectsOverlap(): void
    {
        $resourceRepo = $this->createMock(ResourceRepositoryInterface::class);
        $bookingRepo = $this->createMock(BookingRepositoryInterface::class);

        $resourceRepo->expects($this->once())->method('lockByIdOrFail')->with(
            $this->equalTo(Uuid::fromString(self::RESOURCE_ID)),
        );
        $bookingRepo->expects($this->once())->method('existsOverlappingForResource')->willReturn(true);
        $bookingRepo->expects($this->never())->method('create');

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(static function (callable $callback): mixed {
                return $callback();
            });

        $service = new BookingService($resourceRepo, $bookingRepo, new BookingMapper());

        $this->expectException(BookingSlotConflictException::class);

        $service->create(new CreateBookingData(
            resourceId: Uuid::fromString(self::RESOURCE_ID),
            startAt: Carbon::parse('2026-03-10 10:00:00'),
            endAt: Carbon::parse('2026-03-10 12:00:00'),
            customerName: 'Test',
        ));
    }

    public function testPersistsWhenSlotIsFree(): void
    {
        $resourceRepo = $this->createMock(ResourceRepositoryInterface::class);
        $bookingRepo = $this->createMock(BookingRepositoryInterface::class);

        $resourceRepo->expects($this->once())->method('lockByIdOrFail')->with(
            $this->equalTo(Uuid::fromString(self::RESOURCE_ID)),
        );
        $bookingRepo->expects($this->once())->method('existsOverlappingForResource')->willReturn(false);

        $saved = new Booking([
            'resource_id' => self::RESOURCE_ID,
            'customer_name' => 'X',
            'start_at' => Carbon::parse('2026-04-01 10:00:00'),
            'end_at' => Carbon::parse('2026-04-01 11:00:00'),
        ]);
        $saved->forceFill(['id' => self::BOOKING_ID]);

        $bookingRepo->expects($this->once())->method('create')->willReturn($saved);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(static function (callable $callback): mixed {
                return $callback();
            });

        $service = new BookingService($resourceRepo, $bookingRepo, new BookingMapper());
        $result = $service->create(new CreateBookingData(
            resourceId: Uuid::fromString(self::RESOURCE_ID),
            startAt: Carbon::parse('2026-04-01 10:00:00'),
            endAt: Carbon::parse('2026-04-01 11:00:00'),
            customerName: 'X',
        ));

        $this->assertTrue($result->getId()->equals(Uuid::fromString(self::BOOKING_ID)));
        $this->assertSame('X', $result->getCustomerName());
    }
}
