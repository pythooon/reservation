<?php

declare(strict_types=1);

namespace App\Reservation\Repository;

use App\Reservation\Entity\Resource;
use App\Reservation\Exception\ResourceNotFoundException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\Uid\Uuid;

final readonly class ResourceRepository implements ResourceRepositoryInterface
{
    public function lockByIdOrFail(Uuid $id): void
    {
        try {
            Resource::query()
                ->whereKey((string) $id)
                ->lockForUpdate()
                ->firstOrFail();
        } catch (ModelNotFoundException) {
            throw ResourceNotFoundException::forResourceId($id);
        }
    }

    public function allOrderedByName(): Collection
    {
        return Resource::query()
            ->orderBy('name')
            ->get();
    }
}
