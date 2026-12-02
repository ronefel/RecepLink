<?php

use App\Http\Controllers\GuicheQrPrintController;
use App\Http\Controllers\PublicGuicheController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/guiche/{slug}', [PublicGuicheController::class, 'show'])
    ->name('guiche.public');

Route::middleware('auth')->group(function (): void {
    Route::get('/guiches/{guiche}/qrcode-print', GuicheQrPrintController::class)
        ->name('guiche.qrcode.print');
});
