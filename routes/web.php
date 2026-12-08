<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PreventiveMaintenanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:8,1');
});

/*
|--------------------------------------------------------------------------
| Authenticated
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureActiveAccount::class])->group(function () {
    Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Work order
    Route::controller(WorkOrderController::class)->prefix('work-order')->group(function () {
        Route::get('/', 'index')->name('jobs');
        Route::get('/baru', 'create')->name('jobs.create');
        Route::post('/', 'store')->name('jobs.store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('jobs.show');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('jobs.edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('jobs.update');
        Route::patch('/{id}/status', 'updateStatus')->whereNumber('id')->name('jobs.status');
    });

    // Laporan
    Route::controller(ReportController::class)->prefix('laporan')->group(function () {
        Route::get('/', 'index')->name('report');
        Route::get('/ekspor', 'export')->name('report.export');
    });

    // Data master
    Route::post('/master/template-pm/rujukan/{code}', [CatalogController::class, 'copyReference'])->name('template.copy');

    Route::controller(CatalogController::class)->prefix('master/{kind}')->group(function () {
        Route::get('/', 'index')->name('catalog');
        Route::get('/baru', 'create')->name('catalog.create');
        Route::post('/', 'store')->name('catalog.store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('catalog.edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('catalog.update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('catalog.delete');
    });

    // Pengguna
    Route::controller(UserController::class)->prefix('pengguna')->group(function () {
        Route::get('/', 'index')->name('users');
        Route::get('/baru', 'create')->name('users.create');
        Route::post('/', 'store')->name('users.store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('users.edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('users.update');
    });

    // Preventive maintenance (harus sebelum /jadwal/{kind} agar tidak tertimpa)
    Route::controller(PreventiveMaintenanceController::class)->prefix('jadwal/pm')->group(function () {
        Route::get('/{id}', 'show')->whereNumber('id')->name('pm.show');
        Route::patch('/{id}/checklist', 'complete')->whereNumber('id')->name('pm.complete');
    });

    // Jadwal
    Route::controller(PlanController::class)->prefix('jadwal/{kind}')->group(function () {
        Route::get('/', 'index')->name('plans');
        Route::get('/baru', 'create')->name('plans.create');
        Route::post('/', 'store')->name('plans.store');
        Route::patch('/{id}', 'updateStatus')->whereNumber('id')->name('plans.status');
    });

    // Monitoring
    Route::controller(MonitoringController::class)->prefix('monitoring')->group(function () {
        Route::get('/', 'index')->name('monitor');
        Route::get('/area/{id}', 'area')->whereNumber('id')->name('monitor.area');
        Route::get('/peralatan/{id}', 'equipment')->whereNumber('id')->name('monitor.detail');
        Route::post('/peralatan/{id}', 'storeReading')->whereNumber('id')->name('monitor.reading');
    });
});
