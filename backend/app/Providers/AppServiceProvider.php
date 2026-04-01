<?php

declare(strict_types=1);

namespace App\Providers;

use App\Reservation\Repository\BookingRepository;
use App\Reservation\Repository\BookingRepositoryInterface;
use App\Reservation\Repository\ResourceRepository;
use App\Reservation\Repository\ResourceRepositoryInterface;
use App\Reservation\Service\BookingService;
use App\Reservation\Service\BookingServiceInterface;
use App\Reservation\Service\ResourceService;
use App\Reservation\Service\ResourceServiceInterface;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResourceRepositoryInterface::class, ResourceRepository::class);
        $this->app->bind(BookingRepositoryInterface::class, BookingRepository::class);
        $this->app->bind(BookingServiceInterface::class, BookingService::class);
        $this->app->bind(ResourceServiceInterface::class, ResourceService::class);
        $this->app->singleton(\App\Reservation\Mapper\BookingMapper::class);
        $this->app->singleton(\App\Reservation\Mapper\ResourceMapper::class);
    }

    public function boot(): void
    {
    }
}
