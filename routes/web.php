<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;
use SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers\OrderFileDownloadController;
use SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers\OrderFileReactivateController;
use SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers\ProofAdminController;

Route::middleware(['web', 'throttle:30,1'])
    ->get('download/{key}/{file}', OrderFileDownloadController::class)
    ->whereNumber('file')
    ->name('order-files.download');

// Admin: abgelaufene Datei für den Kunden wieder freischalten (signierter Link aus der Bestellansicht).
Route::middleware(['web', Authenticate::class, 'signed'])
    ->get(trim((string) config('moonshine.prefix', 'admin'), '/').'/design-dateien/{file}/freischalten', OrderFileReactivateController::class)
    ->whereNumber('file')
    ->name('order-files.reactivate');

// Admin: Korrekturabzug senden (Upload oder erzeugt) und Dateien ansehen.
Route::middleware(['web', Authenticate::class])
    ->prefix(trim((string) config('moonshine.prefix', 'admin'), '/').'/korrektur')
    ->name('order-files.proofs.')
    ->group(static function (): void {
        Route::post('bestellung/{order}', [ProofAdminController::class, 'send'])->whereNumber('order')->name('send');
        Route::get('{proof}/{file}', [ProofAdminController::class, 'file'])->whereNumber(['proof', 'file'])->name('file');
    });
