<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Listeners;

use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofWorkflow;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;

/**
 * Legt bei Bestellungen mit „Korrekturabzug“ die erste Version als ausstehend an.
 */
final class OpenProofForOrder
{
    public function __construct(private readonly ProofWorkflow $proofs) {}

    public function handle(OrderPlaced $event): void
    {
        $this->proofs->open($event->order);
    }
}
