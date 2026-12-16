<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ImportController;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;

/*
| Control panel (central domains only): clients, subscriptions and old-system imports.
*/

Route::middleware('locale')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
        Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });
    Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

    Route::middleware('auth')->prefix('admin')->group(function () {
        Route::get('/', Admin\Clients::class)->name('admin.tenants');
        Route::get('/clients/new', Admin\ClientForm::class)->name('admin.clients.create');
        Route::get('/clients/{tenant}', Admin\ClientShow::class)->name('admin.clients.show');
        Route::get('/clients/{tenant}/import', Admin\Import::class)->name('admin.import');
        Route::post('/clients/{tenant}/import', [ImportController::class, 'upload'])->name('admin.import.upload');
        Route::get('/plans', Admin\Plans::class)->name('admin.plans');
    });
});
