<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Booking;
use App\Reservation\Entity\Resource;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class BookingConcurrencyTest extends TestCase
{
    private string $dbPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dbPath = sys_get_temp_dir().'/laravel_booking_concurrent_'.uniqid('', true).'.sqlite';
        touch($this->dbPath);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->dbPath,
        ]);

        DB::purge('sqlite');

        $this->artisan('migrate', ['--force' => true]);

        DB::connection('sqlite')->statement('PRAGMA journal_mode=WAL;');

        Resource::factory()->create(['name' => 'Apartament 101']);
    }

    protected function tearDown(): void
    {
        @unlink($this->dbPath);
        parent::tearDown();
    }

    public function testOnlyOneBookingSucceedsWhenFiveProcessesTargetSameEmptySlot(): void
    {
        $resourceId = Resource::query()->value('id');
        $this->assertNotNull($resourceId);

        $payload = [
            'resource_id' => $resourceId,
            'start_at' => '2026-07-01 10:00:00',
            'end_at' => '2026-07-01 14:00:00',
            'customer_name' => 'Concurrent client',
        ];

        $statusCodes = $this->runParallelBookingPostRequests($payload, 5);

        $this->assertSame(1, count(array_filter($statusCodes, fn (int $c) => $c === Response::HTTP_CREATED)));
        $this->assertSame(4, count(array_filter($statusCodes, fn (int $c) => $c === Response::HTTP_CONFLICT)));

        $this->assertSame(1, Booking::query()->count(), 'Dokładnie jedna rezerwacja ma trafić do bazy (brak podwójnej rezerwacji / overbookingu).');
    }

    public function testFiveParallelRequestsForAlreadyBookedSlotAllReturnConflict(): void
    {
        $resourceId = Resource::query()->value('id');
        $this->assertNotNull($resourceId);

        Booking::query()->create([
            'resource_id' => $resourceId,
            'start_at' => '2026-08-01 09:00:00',
            'end_at' => '2026-08-01 12:00:00',
            'customer_name' => 'Pierwszy',
        ]);

        $payload = [
            'resource_id' => $resourceId,
            'start_at' => '2026-08-01 10:00:00',
            'end_at' => '2026-08-01 11:00:00',
            'customer_name' => 'Równoległy',
        ];

        $statusCodes = $this->runParallelBookingPostRequests($payload, 5);

        $this->assertSame(0, count(array_filter($statusCodes, fn (int $c) => $c === Response::HTTP_CREATED)));
        $this->assertSame(5, count(array_filter($statusCodes, fn (int $c) => $c === Response::HTTP_CONFLICT)));

        $this->assertSame(1, Booking::query()->count(), 'Żadna z równoległych prób nie może dodać drugiej rezerwacji na ten sam przedział.');
    }

    private function runParallelBookingPostRequests(array $payload, int $workerCount): array
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $script = base_path('tests/Support/booking-worker.php');
        $php = PHP_BINARY;

        $processes = [];
        for ($i = 0; $i < $workerCount; $i++) {
            $process = new Process([$php, $script, $json], base_path(), [
                'APP_ENV' => 'testing',
                'APP_KEY' => (string) config('app.key'),
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $this->dbPath,
            ]);
            $process->start();
            $processes[] = $process;
        }

        $statusCodes = [];
        foreach ($processes as $process) {
            $process->wait();
            $statusCodes[] = (int) trim($process->getOutput());
        }

        return $statusCodes;
    }
}
