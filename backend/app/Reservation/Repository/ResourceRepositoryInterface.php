<?php

declare(strict_types=1);

namespace App\Reservation\Repository;

use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\Uid\Uuid;

interface ResourceRepositoryInterface
{
    public function lockByIdOrFail(Uuid $id): void;

    public function allOrderedByName(): Collection;
}
