<?php

declare(strict_types=1);

namespace Tests\E2E;

use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ReservationApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function testResourcesListBookingCreateAndBookingsListRoundTrip(): void
    {
        $rA = Resource::factory()->create(['name' => 'Apartament E2E A']);
        Resource::factory()->create(['name' => 'Apartament E2E B']);

        $resources = $this->getJson('/api/resources');
        $this->assertApiJson($resources);
        $resources->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name']]])
            ->assertJsonPath('data.0.name', 'Apartament E2E A')
            ->assertJsonPath('data.1.name', 'Apartament E2E B');

        $store = $this->postJson('/api/bookings', [
            'resource_id' => (string) $rA->getKey(),
            'start_at' => '2026-08-10 09:00:00',
            'end_at' => '2026-08-10 17:00:00',
            'customer_name' => 'Klient E2E',
        ]);
        $this->assertApiJson($store);
        $store->assertStatus(Response::HTTP_CREATED)
            ->assertJsonStructure(['data' => ['id', 'resource_id', 'start_at', 'end_at', 'customer_name', 'created_at']])
            ->assertJsonPath('data.customer_name', 'Klient E2E')
            ->assertJsonPath('data.resource_id', (string) $rA->getKey());

        $bookingId = $store->json('data.id');
        $this->assertIsString($bookingId);
        $this->assertNotSame('', $bookingId);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'customer_name' => 'Klient E2E',
        ]);

        $list = $this->getJson('/api/bookings');
        $this->assertApiJson($list);
        $list->assertOk()
            ->assertJsonStructure(['data' => [['id', 'resource_id', 'resource_name', 'start_at', 'end_at', 'customer_name']]])
            ->assertJsonPath('data.0.id', $bookingId)
            ->assertJsonPath('data.0.resource_name', 'Apartament E2E A')
            ->assertJsonPath('data.0.customer_name', 'Klient E2E');
    }

    public function testPostBookingsReturns409WhenSlotTaken(): void
    {
        $resource = Resource::factory()->create();

        Booking::query()->create([
            'resource_id' => (string) $resource->getKey(),
            'start_at' => '2026-09-01 10:00:00',
            'end_at' => '2026-09-01 14:00:00',
            'customer_name' => 'Zajęte',
        ]);

        $response = $this->postJson('/api/bookings', [
            'resource_id' => (string) $resource->getKey(),
            'start_at' => '2026-09-01 11:00:00',
            'end_at' => '2026-09-01 12:00:00',
            'customer_name' => 'Kolizja',
        ]);

        $this->assertApiJson($response);
        $response->assertStatus(Response::HTTP_CONFLICT)
            ->assertJsonStructure(['message']);
    }

    public function testGetEndpointsSupportHeadForHealthStyleChecks(): void
    {
        Resource::factory()->create();

        $this->head('/api/resources')->assertOk();
        $this->head('/api/bookings')->assertOk();
    }

    private function assertApiJson(TestResponse $response): void
    {
        $response->assertHeader('Content-Type', 'application/json');
    }
}
