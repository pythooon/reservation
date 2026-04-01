<?php

declare(strict_types=1);

namespace App\Reservation\Http\Response;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResourceListResponse
{
    public static function json(array $items): JsonResponse
    {
        return response()->json([
            'data' => $items,
        ], Response::HTTP_OK);
    }
}
