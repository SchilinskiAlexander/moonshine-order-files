<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Proofs;

/**
 * Status einer Version des Korrekturabzugs.
 */
enum ProofStatus: string
{
    /** Bestellung verlangt einen Abzug, noch nicht gesendet. */
    case Pending = 'pending';

    /** Gesendet, wartet auf die Antwort des Kunden. */
    case AwaitingApproval = 'awaiting_approval';

    /** Vom Kunden freigegeben (endgültig). */
    case Approved = 'approved';

    /** Kunde wünscht Änderungen; der Betreiber sendet eine neue Version. */
    case ChangesRequested = 'changes_requested';

    public function label(): string
    {
        return (string) __('moonshine-order-files::proofs.status.'.$this->value);
    }

    /**
     * Bezeichnung für MoonShine-Felder (Enum).
     */
    public function toString(): string
    {
        return $this->label();
    }

    /**
     * Darf der Betreiber (erneut) einen Abzug senden?
     */
    public function canSend(): bool
    {
        return $this === self::Pending || $this === self::ChangesRequested;
    }

    /**
     * Braucht die Bestellung eine Handlung (Betreiber oder Kunde)?
     */
    public function isOpen(): bool
    {
        return $this !== self::Approved;
    }

    /**
     * Farbe für MoonShine-Badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::AwaitingApproval => 'warning',
            self::Approved => 'success',
            self::ChangesRequested => 'error',
        };
    }
}
