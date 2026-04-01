<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Entity\Resource;
use App\Reservation\Exception\ResourceNotFoundException;
use App\Reservation\Repository\ResourceRepository;
use Symfony\Component\Uid\Uuid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ResourceRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function testAllOrderedByName(): void
    {
        Resource::factory()->create(['name' => 'Z']);
        Resource::factory()->create(['name' => 'A']);

        $repo = new ResourceRepository();
        $names = $repo->allOrderedByName()->pluck('name')->all();

        $this->assertSame(['A', 'Z'], $names);
    }

    public function testLockByIdOrFailThrowsDomainExceptionWhenMissing(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        DB::transaction(function (): void {
            (new ResourceRepository())->lockByIdOrFail(
                Uuid::fromString('00000000-0000-0000-0000-000000000099'),
            );
        });
    }
}
