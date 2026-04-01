<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingListApiTest extends TestCase
{
    use RefreshDatabase;

    public function testReturnsEmptyList(): void
    {
        $this->getJson(route('api.bookings.index'))
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function testReturnsBookingsNewestStartFirstWithResourceName(): void
    {
        $r1 = Resource::factory()->create(['name' => 'Apartament Widok']);
        $r2 = Resource::factory()->create(['name' => 'Apartament Park']);

        Booking::query()->create([
            'resource_id' => (string) $r1->getKey(),
            'start_at' => '2026-07-01 10:00:00',
            'end_at' => '2026-07-01 12:00:00',
            'customer_name' => 'Starszy start',
        ]);
        Booking::query()->create([
            'resource_id' => (string) $r2->getKey(),
            'start_at' => '2026-07-02 15:00:00',
            'end_at' => '2026-07-02 16:00:00',
            'customer_name' => 'Nowszy start',
        ]);

        $response = $this->getJson(route('api.bookings.index'));

        $response->assertOk()
            ->assertJsonPath('data.0.customer_name', 'Nowszy start')
            ->assertJsonPath('data.0.resource_name', 'Apartament Park')
            ->assertJsonPath('data.1.customer_name', 'Starszy start')
            ->assertJsonPath('data.1.resource_name', 'Apartament Widok');
    }
}
