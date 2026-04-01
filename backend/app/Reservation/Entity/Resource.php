<?php

declare(strict_types=1);

namespace App\Reservation\Entity;

use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Symfony\Component\Uid\Uuid;

final class Resource extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'name',
    ];

    protected static function newFactory(): ResourceFactory
    {
        return ResourceFactory::new();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getId(): ?Uuid
    {
        $v = $this->getAttribute('id');
        if ($v === null || $v === '') {
            return null;
        }

        if (! is_string($v)) {
            throw new \LogicException('Resource id must be a string UUID when set.');
        }

        return Uuid::fromString($v);
    }

    public function getName(): string
    {
        $v = $this->getAttribute('name');
        if (is_string($v)) {
            return $v;
        }

        return is_scalar($v) ? (string) $v : '';
    }

    public function setName(string $name): self
    {
        $this->setAttribute('name', trim($name));

        return $this;
    }
}
