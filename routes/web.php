<?php

use App\Http\Controllers\Api\ProxyController as ApiProxyController;
use App\Http\Controllers\ProxyController;
use App\Models\Proxy;
use Illuminate\Support\Facades\Route;

// Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::redirect('/', '/proxies')->name('home');
Route::resource('proxies', ProxyController::class)
    ->parameters(['proxies' => 'proxy'])
    ->only(['index', 'show']);

Route::middleware('auth')->group(function () {
    Route::post('proxies/{proxy}/check', [ProxyController::class, 'check'])
        ->middleware('can:check,proxy')
        ->name('proxies.check');

    Route::post('proxies', [ProxyController::class, 'store'])
        ->middleware('can:create,'.Proxy::class)
        ->name('proxies.store');
    Route::put('proxies/{proxy}', [ProxyController::class, 'update'])
        ->middleware('can:update,proxy')
        ->name('proxies.update');
    Route::delete('proxies/{proxy}', [ProxyController::class, 'destroy'])
        ->middleware('can:delete,proxy')
        ->name('proxies.destroy');
});

Route::prefix('api')->name('api.')->group(function () {
    Route::apiResource('proxies', ApiProxyController::class)
        ->parameters(['proxies' => 'proxy'])
        ->only(['index', 'show']);

    Route::middleware('auth')->group(function () {
        Route::post('proxies', [ApiProxyController::class, 'store'])
            ->middleware('can:create,'.Proxy::class)
            ->name('proxies.store');
        Route::put('proxies/{proxy}', [ApiProxyController::class, 'update'])
            ->middleware('can:update,proxy')
            ->name('proxies.update');
        Route::delete('proxies/{proxy}', [ApiProxyController::class, 'destroy'])
            ->middleware('can:delete,proxy')
            ->name('proxies.destroy');
        Route::post('proxies/{proxy}/check', [ApiProxyController::class, 'check'])
            ->middleware('can:check,proxy')
            ->name('proxies.check');
    });
});

require __DIR__.'/settings.php';
