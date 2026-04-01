<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BookingValidationTest extends TestCase
{
    use RefreshDatabase;

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = Resource::factory()->create();
    }

    public function testRejectsWhenEndBeforeStart(): void
    {
        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 14:00:00',
            'end_at' => '2026-06-01 10:00:00',
            'customer_name' => 'Jan',
        ]);

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testRejectsUnknownResourceId(): void
    {
        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) Str::uuid(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 12:00:00',
            'customer_name' => 'Jan',
        ]);

        $response->assertUnprocessable();
    }

    public function testRejectsInvalidResourceIdFormat(): void
    {
        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => 'not-a-uuid',
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 12:00:00',
            'customer_name' => 'Jan',
        ]);

        $response->assertUnprocessable();
    }

    public function testRejectsMissingCustomerName(): void
    {
        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 12:00:00',
        ]);

        $response->assertUnprocessable();
    }
}
