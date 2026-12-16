<?php

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Middleware\CentralOnly;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TouchLastSeen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Control panel: /admin/* on the central domains only (CentralOnly middleware); the bare "/" and
        // "/language" are bound to each central domain because client domains use the same paths.
        then: function () {
            Route::middleware(['web', CentralOnly::class])->group(base_path('routes/web.php'));
            foreach (config('tenancy.central_domains') as $domain) {
                Route::middleware('web')->domain($domain)->group(function () {
                    Route::redirect('/', '/admin');
                    Route::get('/language/{locale}', [AuthController::class, 'language']);
                });
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'locale' => SetLocale::class,
            'subscription' => CheckSubscription::class,
            'seen' => TouchLastSeen::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(fn () => tenancy()->initialized ? route('login') : route('admin.login'));
        $middleware->redirectUsersTo(fn () => tenancy()->initialized ? route('dashboard') : route('admin.tenants'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
