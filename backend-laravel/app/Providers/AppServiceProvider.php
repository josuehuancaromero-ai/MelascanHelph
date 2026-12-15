<?php

namespace App\Providers;

use App\Domain\Hospital\Repositories\HospitalRepositoryInterface;
use App\Infrastructure\Hospital\InMemoryHospitalRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HospitalRepositoryInterface::class, InMemoryHospitalRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
