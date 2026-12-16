<?php

namespace App\Providers;

use App\Http\Middleware\InitializeTenancyUnlessCentral;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Livewire's update endpoint serves both the control panel and the clients.
        Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)
            ->middleware(['web', InitializeTenancyUnlessCentral::class, SetLocale::class]));

        // The client's Owner can do everything in their own system.
        Gate::before(fn ($user) => tenancy()->initialized && $user->hasRole('Owner') ? true : null);
    }
}
