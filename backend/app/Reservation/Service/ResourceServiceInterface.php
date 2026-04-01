<?php

declare(strict_types=1);

namespace App\Reservation\Service;

interface ResourceServiceInterface
{
    public function listResourcesOrdered(): array;
}
