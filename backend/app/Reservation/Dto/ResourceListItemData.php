<?php

declare(strict_types=1);

namespace App\Reservation\Dto;

use Symfony\Component\Uid\Uuid;

final readonly class ResourceListItemData
{
    public function __construct(
        private Uuid $id,
        private string $name,
    ) {
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
