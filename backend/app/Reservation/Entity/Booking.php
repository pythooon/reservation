<?php

declare(strict_types=1);

namespace App\Reservation\Entity;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Symfony\Component\Uid\Uuid;

final class Booking extends Model
{
    use HasUuids;

    protected $fillable = [
        'resource_id',
        'start_at',
        'end_at',
        'customer_name',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }

    public function getId(): ?Uuid
    {
        $v = $this->getAttribute('id');
        if ($v === null || $v === '') {
            return null;
        }
        if (! is_string($v)) {
            throw new \LogicException('Booking id must be a string UUID when set.');
        }

        return Uuid::fromString($v);
    }

    public function getResourceId(): Uuid
    {
        $v = $this->getAttribute('resource_id');
        if (! is_string($v) || $v === '') {
            throw new \LogicException('Booking resource_id must be a non-empty string UUID.');
        }

        return Uuid::fromString($v);
    }

    public function getStartAt(): Carbon
    {
        $v = $this->getAttribute('start_at');
        if ($v instanceof Carbon) {
            return $v;
        }
        if ($v instanceof DateTimeInterface) {
            return Carbon::instance($v);
        }
        if (is_int($v) || is_float($v) || is_string($v)) {
            return Carbon::parse($v);
        }

        throw new \LogicException('Booking start_at is missing.');
    }

    public function getEndAt(): Carbon
    {
        $v = $this->getAttribute('end_at');
        if ($v instanceof Carbon) {
            return $v;
        }
        if ($v instanceof DateTimeInterface) {
            return Carbon::instance($v);
        }
        if (is_int($v) || is_float($v) || is_string($v)) {
            return Carbon::parse($v);
        }

        throw new \LogicException('Booking end_at is missing.');
    }

    public function getCustomerName(): string
    {
        $v = $this->getAttribute('customer_name');
        if (is_string($v)) {
            return $v;
        }

        return is_scalar($v) ? (string) $v : '';
    }

    public function getCreatedAt(): ?Carbon
    {
        $v = $this->getAttribute('created_at');
        if ($v === null) {
            return null;
        }
        if ($v instanceof Carbon) {
            return $v;
        }
        if ($v instanceof DateTimeInterface) {
            return Carbon::instance($v);
        }
        if (is_int($v) || is_float($v) || is_string($v)) {
            return Carbon::parse($v);
        }

        throw new \LogicException('Booking created_at has invalid type.');
    }

    public function getResourceWhenLoaded(): Resource
    {
        if (! $this->relationLoaded('resource')) {
            throw new \LogicException('The resource relation must be loaded.');
        }
        $related = $this->getRelation('resource');
        if (! $related instanceof Resource) {
            throw new \LogicException('Booking resource relation is missing or invalid.');
        }

        return $related;
    }

    public function setResourceId(Uuid|string $resourceId): self
    {
        $this->setAttribute('resource_id', (string) $resourceId);

        return $this;
    }

    public function setStartAt(DateTimeInterface|string $startAt): self
    {
        $this->setAttribute('start_at', $startAt);

        return $this;
    }

    public function setEndAt(DateTimeInterface|string $endAt): self
    {
        $this->setAttribute('end_at', $endAt);

        return $this;
    }

    public function setCustomerName(string $customerName): self
    {
        $this->setAttribute('customer_name', trim($customerName));

        return $this;
    }
}
