<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Reservation\Entity\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ResourceApiTest extends TestCase
{
    use RefreshDatabase;

    public function testReturnsResourcesOrderedByName(): void
    {
        Resource::factory()->create(['name' => 'Apartament B']);
        Resource::factory()->create(['name' => 'Apartament A']);

        $response = $this->getJson(route('api.resources.index'));

        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Apartament A')
            ->assertJsonPath('data.1.name', 'Apartament B');
    }

    public function testReturnsEmptyArrayWhenNoResources(): void
    {
        $response = $this->getJson(route('api.resources.index'));

        $response->assertOk()
            ->assertJsonPath('data', []);
    }
}
