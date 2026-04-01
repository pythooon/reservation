<?php

declare(strict_types=1);

namespace App\Reservation\Dto;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Symfony\Component\Uid\Uuid;

final readonly class CreateBookingData
{
    public function __construct(
        private Uuid $resourceId,
        private CarbonInterface $startAt,
        private CarbonInterface $endAt,
        private string $customerName,
    ) {
    }

    public static function fromValidatedApiPayload(array $validated): self
    {
        $rid = $validated['resource_id'] ?? null;
        $start = $validated['start_at'] ?? null;
        $end = $validated['end_at'] ?? null;
        $name = $validated['customer_name'] ?? null;
        if (! is_string($rid) || ! is_string($start) || ! is_string($end) || ! is_string($name)) {
            throw new \InvalidArgumentException('Invalid validated booking payload shape.');
        }

        return new self(
            resourceId: Uuid::fromString($rid),
            startAt: Carbon::parse($start),
            endAt: Carbon::parse($end),
            customerName: $name,
        );
    }

    public function getResourceId(): Uuid
    {
        return $this->resourceId;
    }

    public function getStartAt(): CarbonInterface
    {
        return $this->startAt;
    }

    public function getEndAt(): CarbonInterface
    {
        return $this->endAt;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }
}
