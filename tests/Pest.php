<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use SchilinskiAlexander\MoonShineOrderFiles\Tests\TestCase;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit');

/**
 * MoonShine-Admin; Rolle 1 ist die Standardrolle aus den MoonShine-Migrationen.
 */
function admin(): MoonshineUser
{
    if (! MoonshineUserRole::query()->whereKey(1)->exists()) {
        MoonshineUserRole::query()->forceCreate(['id' => 1, 'name' => 'Admin']);
    }

    return MoonshineUser::query()->forceCreate([
        'moonshine_user_role_id' => 1,
        'email' => 'admin-'.uniqid().'@example.test',
        'password' => bcrypt('geheim'),
        'name' => 'Admin',
    ]);
}

/**
 * Bestellung mit einer Position; mit Korrekturabzug trägt sie das Kennzeichen aus moonshine-product-options.
 */
function proofOrder(bool $proof = true): Order
{
    $order = Order::factory()->create(['email' => 'kunde@example.test']);
    $product = Product::factory()->create();
    $order->items()->create(['product_id' => $product->id, 'name' => 'Stoffarmband', 'quantity' => 100, 'meta' => $proof ? ['proof_required' => true] : null]);

    event(new OrderPlaced($order));

    return $order;
}

/**
 * Kleinste gültige PNG-Datei (1 × 1 Pixel).
 */
function proofPng(): string
{
    return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAAAASUVORK5CYII=');
}
