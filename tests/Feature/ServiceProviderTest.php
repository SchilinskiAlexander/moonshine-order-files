<?php

declare(strict_types=1);
use Illuminate\Support\Facades\Schema;
use SchilinskiAlexander\MoonShineOrderFiles\Providers\OrderFilesServiceProvider;

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-order-files'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-order-files::messages.title'))->toBe('Dateien zur Bestellung');
});

it('trägt Erweiterungen bei gecachter Config nicht doppelt ein', function (): void {
    // Wie nach config:cache: Die Config enthält die Einträge schon, boot() läuft trotzdem erneut.
    $provider = app()->getProvider(OrderFilesServiceProvider::class);
    app()->call([$provider, 'boot']);
    app()->call([$provider, 'boot']);

    foreach (['moonshine-shop.order_view_partials'] as $key) {
        $values = (array) config($key);
        expect($values)->not->toBeEmpty()->and($values)->toBe(array_values(array_unique($values)));
    }
});

it('verknüpft Dateien und Korrekturabzüge mit den Shop-Bestellungen', function (): void {
    foreach (['order_files', 'order_proofs'] as $table) {
        $keys = collect(Schema::getForeignKeys($table))->where('columns', ['order_id']);

        expect($keys->first()['foreign_table'] ?? null)->toBe('shop_orders');
    }
});
