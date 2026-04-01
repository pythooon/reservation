<?php

declare(strict_types=1);

namespace App\Reservation\Exception;

use DomainException;

final class BookingSlotConflictException extends DomainException
{
    public const DEFAULT_MESSAGE = 'Wybrany termin koliduje z istniejącą rezerwacją dla tego zasobu.';

    public static function default(): self
    {
        return new self(self::DEFAULT_MESSAGE);
    }
}
