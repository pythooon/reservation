<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Dto\CreateBookingData;
use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use App\Reservation\Repository\BookingRepository;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function testExistsOverlappingDetectsTouchingRanges(): void
    {
        $resource = Resource::factory()->create();
        $resourceId = $resource->getId();
        $this->assertNotNull($resourceId);
        Booking::query()->create([
            'resource_id' => (string) $resourceId,
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 14:00:00',
            'customer_name' => 'A',
        ]);

        $repo = new BookingRepository();

        $this->assertTrue($repo->existsOverlappingForResource(
            $resourceId,
            Carbon::parse('2026-06-01 12:00:00'),
            Carbon::parse('2026-06-01 13:00:00'),
        ));

        $this->assertFalse($repo->existsOverlappingForResource(
            $resourceId,
            Carbon::parse('2026-06-01 14:00:00'),
            Carbon::parse('2026-06-01 16:00:00'),
        ));
    }

    public function testCreatePersistsRow(): void
    {
        $resource = Resource::factory()->create();
        $resourceId = $resource->getId();
        $this->assertNotNull($resourceId);
        $repo = new BookingRepository();

        $booking = $repo->create(new CreateBookingData(
            resourceId: $resourceId,
            startAt: Carbon::parse('2026-08-01 09:00:00'),
            endAt: Carbon::parse('2026-08-01 10:00:00'),
            customerName: 'Klient',
        ));

        $this->assertDatabaseHas('bookings', [
            'id' => (string) $booking->getId(),
            'customer_name' => 'Klient',
        ]);
    }

    public function testAllWithResourceOrderedByStartDesc(): void
    {
        $r = Resource::factory()->create();
        $rid = $r->getId();
        $this->assertNotNull($rid);
        Booking::query()->create([
            'resource_id' => (string) $rid,
            'start_at' => '2026-05-01 10:00:00',
            'end_at' => '2026-05-01 11:00:00',
            'customer_name' => 'A',
        ]);
        Booking::query()->create([
            'resource_id' => (string) $rid,
            'start_at' => '2026-05-02 10:00:00',
            'end_at' => '2026-05-02 11:00:00',
            'customer_name' => 'B',
        ]);

        $repo = new BookingRepository();
        $rows = $repo->allWithResourceOrderedByStartDesc();

        $this->assertSame('B', $rows->first()?->getCustomerName());
        $this->assertSame('A', $rows->last()?->getCustomerName());
        $this->assertTrue($rows->first()?->relationLoaded('resource'));
    }
}
