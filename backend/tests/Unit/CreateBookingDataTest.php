<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Dto\CreateBookingData;
use Symfony\Component\Uid\Exception\InvalidArgumentException;
use Symfony\Component\Uid\Uuid;
use Tests\TestCase;

final class CreateBookingDataTest extends TestCase
{
    public function testFromValidatedApiPayloadMapsAllFields(): void
    {
        $data = CreateBookingData::fromValidatedApiPayload([
            'resource_id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
            'start_at' => '2026-04-01 10:00:00',
            'end_at' => '2026-04-01 18:00:00',
            'customer_name' => 'Klient',
        ]);

        $this->assertTrue($data->getResourceId()->equals(Uuid::fromString('a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11')));
        $this->assertSame('2026-04-01 10:00:00', $data->getStartAt()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-04-01 18:00:00', $data->getEndAt()->format('Y-m-d H:i:s'));
        $this->assertSame('Klient', $data->getCustomerName());
    }

    public function testFromValidatedApiPayloadParsesIso8601Datetimes(): void
    {
        $data = CreateBookingData::fromValidatedApiPayload([
            'resource_id' => 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380b22',
            'start_at' => '2026-05-02T08:30:00+00:00',
            'end_at' => '2026-05-02T20:00:00Z',
            'customer_name' => 'X',
        ]);

        $this->assertTrue($data->getResourceId()->equals(Uuid::fromString('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380b22')));
        $this->assertSame('X', $data->getCustomerName());
    }

    public function testFromValidatedApiPayloadThrowsWhenResourceIdIsNotValidUuid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CreateBookingData::fromValidatedApiPayload([
            'resource_id' => 'not-uuid',
            'start_at' => '2026-01-01 00:00:00',
            'end_at' => '2026-01-01 01:00:00',
            'customer_name' => 'Y',
        ]);
    }
}
