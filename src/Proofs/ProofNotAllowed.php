<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Proofs;

use DomainException;

/**
 * Schritt im Ablauf des Korrekturabzugs nicht erlaubt (z. B. Antwort auf einen nicht offenen Abzug).
 */
final class ProofNotAllowed extends DomainException
{
    public static function because(string $reason): self
    {
        return new self((string) __('moonshine-order-files::proofs.errors.'.$reason));
    }
}
