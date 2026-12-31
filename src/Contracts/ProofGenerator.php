<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Contracts;

use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Erzeugt Dateien für einen Korrekturabzug aus der Bestellung, z. B. Vorschauen der
 * Gestaltungen (moonshine-product-designer).
 *
 * Umsetzungen werden mit `$app->tag([...], ProofGenerator::TAG)` registriert.
 */
interface ProofGenerator
{
    public const string TAG = 'moonshine-order-files.proof-generators';

    /**
     * @return list<array{name: string, mime: string, contents: string}>
     */
    public function files(Order $order): array;
}
