<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use App\Reservation\Exception\BookingSlotConflictException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class BookingStoreEndpointTest extends TestCase
{
    use RefreshDatabase;

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = Resource::factory()->create(['name' => 'Apartament Store']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-10-01 10:00:00',
            'end_at' => '2026-10-01 14:00:00',
            'customer_name' => 'Jan Kowalski',
        ], $overrides);
    }

    public function testReturnsCreatedWithExpectedJsonShapeAndPersistsRow(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload());

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'resource_id',
                    'start_at',
                    'end_at',
                    'customer_name',
                    'created_at',
                ],
            ])
            ->assertJsonPath('data.resource_id', (string) $this->resource->getKey())
            ->assertJsonPath('data.customer_name', 'Jan Kowalski');

        $id = $response->json('data.id');
        $this->assertIsString($id);
        $this->assertDatabaseHas('bookings', [
            'id' => $id,
            'customer_name' => 'Jan Kowalski',
        ]);
    }

    public function testReturnsCreatedWhenDatetimesAreIso8601(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'start_at' => '2026-10-02T08:00:00+00:00',
            'end_at' => '2026-10-02T18:00:00+00:00',
        ]));

        $response->assertCreated();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function testReturnsCreatedWhenCustomerNameIsExactly255Characters(): void
    {
        $name = str_repeat('a', 255);

        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'customer_name' => $name,
        ]));

        $response->assertCreated();
        $this->assertDatabaseHas('bookings', ['customer_name' => $name]);
    }

    public function testUnprocessableWhenCustomerNameExceeds255Characters(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'customer_name' => str_repeat('b', 256),
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testUnprocessableWhenEndEqualsStart(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'start_at' => '2026-10-03 12:00:00',
            'end_at' => '2026-10-03 12:00:00',
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testUnprocessableWhenStartAtIsNotParseableDate(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'start_at' => 'nie-jest-data',
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testUnprocessableWhenEndAtIsNotParseableDate(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'end_at' => 'also-bad',
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public static function missingRequiredFieldProvider(): iterable
    {
        yield 'resource_id' => ['resource_id'];
        yield 'start_at' => ['start_at'];
        yield 'end_at' => ['end_at'];
        yield 'customer_name' => ['customer_name'];
    }

    #[DataProvider('missingRequiredFieldProvider')]
    public function testUnprocessableWhenRequiredFieldIsAbsent(string $omit): void
    {
        $payload = $this->validPayload();
        unset($payload[$omit]);

        $response = $this->postJson(route('api.bookings.store'), $payload);

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testUnprocessableWhenResourceIdIsNullInJson(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'resource_id' => null,
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testConflictIncludesMessageAndDoesNotPersistSecondRow(): void
    {
        Booking::query()->create([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => '2026-11-01 09:00:00',
            'end_at' => '2026-11-01 17:00:00',
            'customer_name' => 'Pierwszy',
        ]);

        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'start_at' => '2026-11-01 12:00:00',
            'end_at' => '2026-11-01 13:00:00',
            'customer_name' => 'Drugi',
        ]));

        $response->assertStatus(Response::HTTP_CONFLICT)
            ->assertJsonStructure(['message'])
            ->assertJsonFragment(['message' => BookingSlotConflictException::DEFAULT_MESSAGE]);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseMissing('bookings', ['customer_name' => 'Drugi']);
    }

    public function testUnprocessableWhenCustomerNameIsWhitespaceOnly(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'customer_name' => " \t  ",
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function testUnprocessableWhenCustomerNameIsNotAString(): void
    {
        $response = $this->postJson(route('api.bookings.store'), $this->validPayload([
            'customer_name' => ['nested' => 'x'],
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseCount('bookings', 0);
    }
}
