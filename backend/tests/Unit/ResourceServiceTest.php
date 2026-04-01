<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Dto\ResourceListItemData;
use App\Reservation\Entity\Resource;
use App\Reservation\Mapper\ResourceMapper;
use App\Reservation\Repository\ResourceRepositoryInterface;
use App\Reservation\Service\ResourceService;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\Uid\Uuid;
use Tests\TestCase;

final class ResourceServiceTest extends TestCase
{
    public function testListResourcesOrderedDelegatesToRepositoryAndMapper(): void
    {
        $collection = new Collection([
            tap(new Resource(['name' => 'B']), static function (Resource $r): void {
                $r->forceFill(['id' => 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380d01']);
            }),
        ]);

        $repo = $this->createMock(ResourceRepositoryInterface::class);
        $repo->expects($this->once())
            ->method('allOrderedByName')
            ->willReturn($collection);

        $service = new ResourceService($repo, new ResourceMapper());

        $result = $service->listResourcesOrdered();

        $this->assertCount(1, $result);
        $this->assertInstanceOf(ResourceListItemData::class, $result[0]);
        $this->assertTrue($result[0]->getId()->equals(Uuid::fromString('d0eebc99-9c0b-4ef8-bb6d-6bb9bd380d01')));
        $this->assertSame('B', $result[0]->getName());
    }
}
