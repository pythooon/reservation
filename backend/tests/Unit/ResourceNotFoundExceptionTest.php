<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Exception\ResourceNotFoundException;
use Symfony\Component\Uid\Uuid;
use Tests\TestCase;

final class ResourceNotFoundExceptionTest extends TestCase
{
    public function testForResourceIdMessageContainsRfc4122Id(): void
    {
        $id = Uuid::fromString('c0eebc99-9c0b-4ef8-bb6d-6bb9bd380c33');
        $e = ResourceNotFoundException::forResourceId($id);

        $this->assertStringContainsString($id->toRfc4122(), $e->getMessage());
        $this->assertStringContainsString('nie istnieje', $e->getMessage());
    }
}
