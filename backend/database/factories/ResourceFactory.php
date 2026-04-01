<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Reservation\Entity\Resource;
use Illuminate\Database\Eloquent\Factories\Factory;

class ResourceFactory extends Factory
{
    protected $model = Resource::class;

    public function definition(): array
    {
        return [
            'name' => 'Apartament ' . $this->faker->unique()->numerify('###'),
        ];
    }
}
