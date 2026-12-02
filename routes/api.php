<?php

use App\Http\Controllers\Api\ChunkController;
use Illuminate\Support\Facades\Route;

Route::post('/guiche/{slug}/chunk', [ChunkController::class, 'store'])
    ->middleware('throttle:guiche-chunks')
    ->name('api.guiche.chunk');

Route::get('/guiche/{slug}/status', [ChunkController::class, 'status'])
    ->middleware('throttle:120,1')
    ->name('api.guiche.status');
