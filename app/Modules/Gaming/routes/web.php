<?php

declare(strict_types=1);

use App\Modules\Gaming\Http\Controllers\GamingController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('/gaming', [GamingController::class, 'index']);
    Route::post('/gaming/sync', [GamingController::class, 'sync']);
    Route::post('/gaming/covers', [GamingController::class, 'fetchAllCovers']);
    Route::get('/gaming/stats', [GamingController::class, 'stats']);
    Route::get('/gaming/insights', [GamingController::class, 'insights']);
    Route::get('/gaming/{id}', [GamingController::class, 'show']);
    Route::get('/gaming/{id}/edit', [GamingController::class, 'edit']);
    Route::put('/gaming/{id}', [GamingController::class, 'update']);
    Route::post('/gaming/{id}/trophies', [GamingController::class, 'syncTrophies']);
    Route::post('/gaming/{id}/cover', [GamingController::class, 'fetchCover']);
});
