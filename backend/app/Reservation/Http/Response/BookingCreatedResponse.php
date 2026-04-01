<?php

declare(strict_types=1);

namespace App\Reservation\Http\Response;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class BookingCreatedResponse
{
    public static function json(array $bookingPayload): JsonResponse
    {
        return response()->json([
            'data' => $bookingPayload,
        ], Response::HTTP_CREATED);
    }
}
