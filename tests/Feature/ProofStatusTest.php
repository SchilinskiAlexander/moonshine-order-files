<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;

it('liefert MoonShine-Feldern die übersetzte Bezeichnung', function (string $locale): void {
    app()->setLocale($locale);

    foreach (ProofStatus::cases() as $status) {
        expect($status->toString())->toBe($status->label())->not->toBe($status->value);
    }
})->with(['de', 'en', 'ru']);
