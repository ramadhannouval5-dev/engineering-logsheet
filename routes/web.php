<?php

use App\Http\Controllers\LogsheetController as Logsheet;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [Logsheet::class, 'loginForm'])->name('login');
    Route::post('/masuk', [Logsheet::class, 'login'])->middleware('throttle:8,1');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureActiveAccount::class])->group(function () {
    Route::post('/keluar', [Logsheet::class, 'logout'])->name('logout');
    Route::get('/', [Logsheet::class, 'dashboard'])->name('dashboard');
    Route::get('/work-order', [Logsheet::class, 'jobs'])->name('jobs');
    Route::get('/work-order/baru', [Logsheet::class, 'jobForm'])->name('jobs.create');
    Route::post('/work-order', [Logsheet::class, 'jobSave'])->name('jobs.store');
    Route::get('/work-order/{id}', [Logsheet::class, 'jobShow'])->whereNumber('id')->name('jobs.show');
    Route::get('/work-order/{id}/edit', [Logsheet::class, 'jobForm'])->whereNumber('id')->name('jobs.edit');
    Route::put('/work-order/{id}', [Logsheet::class, 'jobSave'])->whereNumber('id')->name('jobs.update');
    Route::patch('/work-order/{id}/status', [Logsheet::class, 'jobStatus'])->whereNumber('id')->name('jobs.status');
    Route::get('/laporan', [Logsheet::class, 'report'])->name('report');
    Route::get('/laporan/ekspor', [Logsheet::class, 'export'])->name('report.export');
    Route::post('/master/template-pm/rujukan/{code}', [Logsheet::class, 'copyTemplate'])->name('template.copy');
    Route::get('/master/{kind}', [Logsheet::class, 'catalog'])->name('catalog');
    Route::get('/master/{kind}/baru', [Logsheet::class, 'catalogForm'])->name('catalog.create');
    Route::post('/master/{kind}', [Logsheet::class, 'catalogSave'])->name('catalog.store');
    Route::get('/master/{kind}/{id}/edit', [Logsheet::class, 'catalogForm'])->whereNumber('id')->name('catalog.edit');
    Route::put('/master/{kind}/{id}', [Logsheet::class, 'catalogSave'])->whereNumber('id')->name('catalog.update');
    Route::delete('/master/{kind}/{id}', [Logsheet::class, 'catalogDelete'])->whereNumber('id')->name('catalog.delete');
    Route::get('/pengguna', [Logsheet::class, 'users'])->name('users');
    Route::get('/pengguna/baru', [Logsheet::class, 'userForm'])->name('users.create');
    Route::get('/pengguna/{id}/edit', [Logsheet::class, 'userForm'])->whereNumber('id')->name('users.edit');
    Route::post('/pengguna', [Logsheet::class, 'userSave'])->name('users.store');
    Route::put('/pengguna/{id}', [Logsheet::class, 'userSave'])->whereNumber('id')->name('users.update');
    Route::get('/jadwal/{kind}', [Logsheet::class, 'plans'])->name('plans');
    Route::get('/jadwal/{kind}/baru', [Logsheet::class, 'planForm'])->name('plans.create');
    Route::post('/jadwal/{kind}', [Logsheet::class, 'planSave'])->name('plans.store');
    Route::get('/jadwal/pm/{id}', [Logsheet::class, 'pmShow'])->whereNumber('id')->name('pm.show');
    Route::patch('/jadwal/pm/{id}/checklist', [Logsheet::class, 'pmComplete'])->whereNumber('id')->name('pm.complete');
    Route::patch('/jadwal/{kind}/{id}', [Logsheet::class, 'planStatus'])->whereNumber('id')->name('plans.status');
    Route::get('/monitoring', [Logsheet::class, 'monitor'])->name('monitor');
    Route::get('/monitoring/area/{id}', [Logsheet::class, 'monitorArea'])->whereNumber('id')->name('monitor.area');
    Route::get('/monitoring/peralatan/{id}', [Logsheet::class, 'monitorDetail'])->whereNumber('id')->name('monitor.detail');
    Route::post('/monitoring/peralatan/{id}', [Logsheet::class, 'readingSave'])->whereNumber('id')->name('monitor.reading');
});
