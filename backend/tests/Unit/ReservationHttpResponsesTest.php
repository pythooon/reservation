<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Reservation\Http\Response\BookingConflictResponse;
use App\Reservation\Http\Response\BookingCreatedResponse;
use App\Reservation\Http\Response\BookingListResponse;
use App\Reservation\Http\Response\ResourceListResponse;
use App\Reservation\Http\Response\ResourceNotFoundResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ReservationHttpResponsesTest extends TestCase
{
    public function testBookingCreatedStatusAndShape(): void
    {
        $r = BookingCreatedResponse::json(['id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a01']);

        $this->assertSame(Response::HTTP_CREATED, $r->getStatusCode());
        $this->assertSame(['data' => ['id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a01']], $r->getData(true));
    }

    public function testConflictStatus(): void
    {
        $r = BookingConflictResponse::json('Zajęte');

        $this->assertSame(Response::HTTP_CONFLICT, $r->getStatusCode());
        $this->assertSame(['message' => 'Zajęte'], $r->getData(true));
    }

    public function testResourceListShape(): void
    {
        $r = ResourceListResponse::json([['id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a02', 'name' => 'X']]);

        $this->assertSame(Response::HTTP_OK, $r->getStatusCode());
        $this->assertSame(['data' => [['id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a02', 'name' => 'X']]], $r->getData(true));
    }

    public function testResourceNotFoundStatus(): void
    {
        $r = ResourceNotFoundResponse::json();

        $this->assertSame(Response::HTTP_NOT_FOUND, $r->getStatusCode());
    }

    public function testBookingListShape(): void
    {
        $r = BookingListResponse::json([['id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a03', 'resource_name' => 'X']]);

        $this->assertSame(Response::HTTP_OK, $r->getStatusCode());
        $this->assertSame(['data' => [['id' => 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a03', 'resource_name' => 'X']]], $r->getData(true));
    }
}
