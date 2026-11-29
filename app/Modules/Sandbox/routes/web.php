<?php

declare(strict_types=1);

use App\Modules\Sandbox\Http\Controllers\SandboxController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('/sandbox', [SandboxController::class, 'index']);
    Route::post('/sandbox', [SandboxController::class, 'store']);
});
