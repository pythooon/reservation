<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Dto\ResourceListItemData;
use App\Reservation\Entity\Resource;
use App\Reservation\Mapper\ResourceMapper;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;
use Tests\TestCase;

final class ResourceMapperTest extends TestCase
{
    private const string RID2 = 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a03';

    public function testToListItemMapsPersistedResourcesInSequence(): void
    {
        $mapper = new ResourceMapper();

        $r1 = new Resource(['name' => 'B']);
        $r1->forceFill(['id' => 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380f01']);
        $r2 = new Resource(['name' => 'A']);
        $r2->forceFill(['id' => 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380f02']);

        $items = [
            $mapper->toListItem($r1),
            $mapper->toListItem($r2),
        ];

        $this->assertTrue($items[0]->getId()->equals(Uuid::fromString('f0eebc99-9c0b-4ef8-bb6d-6bb9bd380f01')));
        $this->assertSame('B', $items[0]->getName());
        $this->assertTrue($items[1]->getId()->equals(Uuid::fromString('f0eebc99-9c0b-4ef8-bb6d-6bb9bd380f02')));
        $this->assertSame('A', $items[1]->getName());
    }

    public function testToListItemThrowsWhenResourceIsNotPersisted(): void
    {
        $mapper = new ResourceMapper();
        $resource = new Resource(['name' => 'Bez id']);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Persisted resource expected for API list mapping.');

        $mapper->toListItem($resource);
    }

    public function testResourceListMapsDtos(): void
    {
        $mapper = new ResourceMapper();
        $response = $mapper->resourceList([
            new ResourceListItemData(id: Uuid::fromString(self::RID2), name: 'Apartament'),
        ]);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(['data' => [['id' => self::RID2, 'name' => 'Apartament']]], $response->getData(true));
    }
}
