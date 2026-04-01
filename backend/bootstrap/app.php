<?php

use App\Reservation\Exception\BookingSlotConflictException;
use App\Reservation\Exception\ResourceNotFoundException;
use App\Reservation\Http\Response\BookingConflictResponse;
use App\Reservation\Http\Response\ResourceNotFoundResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (BookingSlotConflictException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return BookingConflictResponse::json($e->getMessage());
        });

        $exceptions->render(function (ResourceNotFoundException $_e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ResourceNotFoundResponse::json();
        });
    })->create();
