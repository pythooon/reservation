<?php

declare(strict_types=1);

namespace App\Reservation\Dto;

use Symfony\Component\Uid\Uuid;

final readonly class BookingResponseData
{
    public function __construct(
        private Uuid $id,
        private Uuid $resourceId,
        private string $startAt,
        private string $endAt,
        private string $customerName,
        private ?string $createdAt,
    ) {
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getResourceId(): Uuid
    {
        return $this->resourceId;
    }

    public function getStartAt(): string
    {
        return $this->startAt;
    }

    public function getEndAt(): string
    {
        return $this->endAt;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }
}
