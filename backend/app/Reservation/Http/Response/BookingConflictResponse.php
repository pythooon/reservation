<?php

declare(strict_types=1);

namespace App\Reservation\Http\Response;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class BookingConflictResponse
{
    public static function json(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], Response::HTTP_CONFLICT);
    }
}
