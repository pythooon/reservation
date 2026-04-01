<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Dto\BookingResponseData;
use App\Reservation\Dto\CreateBookingData;
use App\Reservation\Entity\Resource;
use App\Reservation\Exception\ResourceNotFoundException;
use App\Reservation\Service\BookingServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ApiResourceNotFoundTest extends TestCase
{
    use RefreshDatabase;

    public function testPostBookingsReturnsNotFoundWhenServiceThrowsResourceNotFound(): void
    {
        $resource = Resource::factory()->create();

        $this->instance(BookingServiceInterface::class, new class implements BookingServiceInterface
        {
            public function create(CreateBookingData $data): BookingResponseData
            {
                throw ResourceNotFoundException::forResourceId($data->getResourceId());
            }

            public function listBookingsForIndex(): array
            {
                return [];
            }
        });

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $resource->getKey(),
            'start_at' => '2026-06-01 10:00:00',
            'end_at' => '2026-06-01 12:00:00',
            'customer_name' => 'Test',
        ]);

        $response->assertStatus(Response::HTTP_NOT_FOUND)
            ->assertJsonFragment(['message' => 'Apartament nie został znaleziony.']);
    }
}
