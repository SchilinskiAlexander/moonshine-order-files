<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineShop\Support\FirstName;
use SchilinskiAlexander\MoonShineShop\Support\MailSignature;

/**
 * Mails zum Korrekturabzug: an den Kunden (Abzug gesendet) und an den Betreiber
 * (freigegeben, Änderung gewünscht).
 */
class ProofMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public const string SENT = 'sent';

    public const string APPROVED = 'approved';

    public const string CHANGES_REQUESTED = 'changes_requested';

    public function __construct(
        public readonly Proof $proof,
        public readonly string $kind,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $order = $this->proof->order()->firstOrFail();

        return new Envelope(
            subject: (string) __('moonshine-order-files::proofs.mail.'.$this->kind.'.subject', ['number' => $order->number, 'version' => $this->proof->version, 'shop' => config('app.name')]),
            replyTo: $this->kind === self::SENT ? [] : [$order->email],
        );
    }

    public function content(): Content
    {
        $order = $this->proof->order()->firstOrFail();

        return new Content(
            markdown: 'moonshine-order-files::mail.proof',
            with: [
                'proof' => $this->proof,
                'order' => $order,
                'kind' => $this->kind,
                'firstName' => FirstName::normalize($order->billing['first_name'] ?? null),
                'signature' => MailSignature::name(),
                'url' => $this->kind === self::SENT ? Proof::pageUrl($order) : null,
            ],
        );
    }
}
