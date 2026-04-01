<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Exception\BookingSlotConflictException;
use PHPUnit\Framework\TestCase;

final class BookingSlotConflictExceptionTest extends TestCase
{
    public function testDefaultCarriesExpectedMessage(): void
    {
        $e = BookingSlotConflictException::default();

        $this->assertSame(BookingSlotConflictException::DEFAULT_MESSAGE, $e->getMessage());
    }
}
