<?php

declare(strict_types=1);

namespace App\Reservation\Http\Response;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResourceNotFoundResponse
{
    public static function json(): JsonResponse
    {
        return response()->json([
            'message' => 'Apartament nie został znaleziony.',
        ], Response::HTTP_NOT_FOUND);
    }
}
