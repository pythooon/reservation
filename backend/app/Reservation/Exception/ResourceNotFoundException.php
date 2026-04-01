<?php

declare(strict_types=1);

namespace App\Reservation\Exception;

use RuntimeException;
use Symfony\Component\Uid\Uuid;

final class ResourceNotFoundException extends RuntimeException
{
    public static function forResourceId(Uuid $id): self
    {
        return new self(sprintf('Apartament o identyfikatorze %s nie istnieje.', $id->toRfc4122()));
    }
}
