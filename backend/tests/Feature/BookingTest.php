<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use App\Reservation\Exception\BookingSlotConflictException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = Resource::factory()->create(['name' => 'Apartament 101']);
    }

    public function testCreatesBookingWhenSlotIsFree(): void
    {
        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 14:00:00',
            'customer_name' => 'Jan Kowalski',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.customer_name', 'Jan Kowalski');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function testRejectsWhenNewStartFallsInsideExistingBooking(): void
    {
        Booking::query()->create([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 14:00:00',
            'customer_name' => 'Existing',
        ]);

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 12:00:00',
            'end_at' => '2026-06-01 13:00:00',
            'customer_name' => 'Overlap start',
        ]);

        $response->assertStatus(Response::HTTP_CONFLICT)
            ->assertJsonFragment(['message' => BookingSlotConflictException::DEFAULT_MESSAGE]);

        $this->assertDatabaseCount('bookings', 1);
    }

    public function testRejectsWhenNewEndFallsInsideExistingBooking(): void
    {
        Booking::query()->create([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 14:00:00',
            'customer_name' => 'Existing',
        ]);

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 09:00:00',
            'end_at' => '2026-06-01 11:00:00',
            'customer_name' => 'Overlap end',
        ]);

        $response->assertStatus(Response::HTTP_CONFLICT);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function testRejectsWhenNewBookingFullyCoversExisting(): void
    {
        Booking::query()->create([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 12:00:00',
            'customer_name' => 'Existing',
        ]);

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 09:00:00',
            'end_at' => '2026-06-01 15:00:00',
            'customer_name' => 'Covers all',
        ]);

        $response->assertStatus(Response::HTTP_CONFLICT);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function testAllowsAdjacentBackToBackSlots(): void
    {
        Booking::query()->create([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 12:00:00',
            'customer_name' => 'First',
        ]);

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 12:00:00',
            'end_at' => '2026-06-01 14:00:00',
            'customer_name' => 'Second',
        ]);

        $response->assertCreated();
        $this->assertDatabaseCount('bookings', 2);
    }
}
