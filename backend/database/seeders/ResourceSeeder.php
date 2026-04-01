<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Reservation\Entity\Resource;
use Illuminate\Database\Seeder;

class ResourceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Apartament 101', 'Apartament 102', 'Apartament 201'] as $name) {
            if (Resource::query()->where('name', $name)->exists()) {
                continue;
            }
            Resource::factory()->create(['name' => $name]);
        }
    }
}
