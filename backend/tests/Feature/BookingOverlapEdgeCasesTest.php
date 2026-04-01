<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class BookingOverlapEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private const EXISTING_START = '2026-06-01 10:00:00';

    private const EXISTING_END = '2026-06-01 14:00:00';

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = Resource::factory()->create(['name' => 'Resource A']);
        Booking::query()->create([
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => self::EXISTING_START,
            'end_at' => self::EXISTING_END,
            'customer_name' => 'Existing',
        ]);
    }

    public static function overlapMatrix(): iterable
    {
        $d = '2026-06-01';

        yield 'fully_inside_existing' => ["{$d} 12:00:00", "{$d} 13:00:00", Response::HTTP_CONFLICT];

        yield 'starts_before_crosses_into_existing_start' => ["{$d} 09:00:00", "{$d} 11:00:00", Response::HTTP_CONFLICT];

        yield 'starts_inside_ends_after_existing_end' => ["{$d} 13:00:00", "{$d} 15:00:00", Response::HTTP_CONFLICT];

        yield 'wraps_existing_entirely' => ["{$d} 09:00:00", "{$d} 15:00:00", Response::HTTP_CONFLICT];

        yield 'identical_interval' => [self::EXISTING_START, self::EXISTING_END, Response::HTTP_CONFLICT];

        yield 'adjacent_new_ends_when_existing_starts' => ["{$d} 08:00:00", self::EXISTING_START, Response::HTTP_CREATED];

        yield 'adjacent_new_starts_when_existing_ends' => [self::EXISTING_END, "{$d} 16:00:00", Response::HTTP_CREATED];

        yield 'completely_before' => ["{$d} 06:00:00", "{$d} 08:00:00", Response::HTTP_CREATED];

        yield 'completely_after' => ["{$d} 15:00:00", "{$d} 17:00:00", Response::HTTP_CREATED];

        yield 'minimal_overlap_at_existing_start_boundary' => ["{$d} 09:59:59", "{$d} 10:00:01", Response::HTTP_CONFLICT];

        yield 'minimal_overlap_at_existing_end_boundary' => ["{$d} 13:59:59", "{$d} 14:00:01", Response::HTTP_CONFLICT];

        yield 'from_middle_of_existing_to_existing_end' => ["{$d} 11:00:00", self::EXISTING_END, Response::HTTP_CONFLICT];

        yield 'from_existing_start_into_middle' => [self::EXISTING_START, "{$d} 11:00:00", Response::HTTP_CONFLICT];
    }

    #[DataProvider('overlapMatrix')]
    public function testOverlapPolicy(string $newStart, string $newEnd, int $expectedStatus): void
    {
        $before = Booking::query()->count();

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $this->resource->getKey(),
            'start_at' => $newStart,
            'end_at' => $newEnd,
            'customer_name' => 'New',
        ]);

        $response->assertStatus($expectedStatus);

        if ($expectedStatus === Response::HTTP_CREATED) {
            $this->assertSame($before + 1, Booking::query()->count());
        } else {
            $this->assertSame($before, Booking::query()->count());
        }
    }

    public function testSameIntervalOnDifferentResourceIsCreated(): void
    {
        $other = Resource::factory()->create(['name' => 'Resource B']);

        $response = $this->postJson(route('api.bookings.store'), [
            'resource_id' => (string) $other->getKey(),
            'start_at' => self::EXISTING_START,
            'end_at' => self::EXISTING_END,
            'customer_name' => 'On B',
        ]);

        $response->assertCreated();
        $this->assertSame(2, Booking::query()->count());
    }
}
