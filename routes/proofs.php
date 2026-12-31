<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers\ProofController;

// Korrekturabzug im Shop der Bestellung (je Kanal mit dessen Präfix und Namen).
Route::prefix('korrektur')->name('proof.')->middleware('throttle:60,1')->group(static function (): void {
    Route::get('{key}', [ProofController::class, 'show'])->name('show');
    Route::post('{key}', [ProofController::class, 'respond'])->middleware('throttle:10,1')->name('respond');
    Route::get('{key}/{proof}/{file}', [ProofController::class, 'file'])->whereNumber(['proof', 'file'])->name('file');
});
