<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Proofs;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineOrderFiles\Contracts\ProofGenerator;
use SchilinskiAlexander\MoonShineOrderFiles\Mail\ProofMail;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineShop\Enums\NoteAuthorType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Ablauf des Korrekturabzugs: ausstehend → zur Freigabe → freigegeben / Änderung gewünscht
 * → neue Version zur Freigabe.
 */
final class ProofWorkflow
{
    /** Positionsdaten-Schlüssel aus moonshine-product-options. */
    public const string META_PROOF = 'proof_required';

    /** Erlaubte Dateiarten (am Inhalt erkannt) und ihre Endung. */
    public const array TYPES = [
        'application/pdf' => 'pdf',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/svg+xml' => 'svg',
    ];

    /**
     * Verlangt eine Position der Bestellung einen Korrekturabzug?
     */
    public static function required(Order $order): bool
    {
        return $order->items()->get(['meta'])->contains(static fn ($item): bool => (bool) ($item->meta[self::META_PROOF] ?? false));
    }

    /**
     * Version 1 „ausstehend“ anlegen, wenn die Bestellung einen Abzug verlangt (idempotent).
     */
    public function open(Order $order): ?Proof
    {
        if (! self::required($order)) {
            return null;
        }

        return Proof::current($order) ?? Proof::query()->create([
            'order_id' => $order->id,
            'version' => 1,
            'status' => ProofStatus::Pending,
        ]);
    }

    /**
     * Abzug senden: füllt die ausstehende Version oder legt nach einem Änderungswunsch
     * eine neue an; Mail an den Kunden.
     *
     * @param  list<array{name: string, mime: string, contents: string}>  $files
     */
    public function send(Order $order, array $files, ?string $message = null, ?int $adminId = null): Proof
    {
        $current = Proof::current($order);

        if ($current === null) {
            throw ProofNotAllowed::because('no_proof');
        }

        if (! $current->status->canSend()) {
            throw ProofNotAllowed::because('not_sendable');
        }

        if ($files === []) {
            throw ProofNotAllowed::because('no_files');
        }

        $proof = DB::transaction(function () use ($order, $current, $files, $message, $adminId): Proof {
            $proof = $current->status === ProofStatus::Pending
                ? $current
                : new Proof(['order_id' => $order->id, 'version' => $current->version + 1]);

            $proof->fill([
                'status' => ProofStatus::AwaitingApproval,
                'files' => $this->store($order, $proof->version, $files),
                'message' => filled($message) ? trim((string) $message) : null,
                'sent_at' => now(),
                'sent_by' => $adminId,
            ])->save();

            $order->addNote((string) __('moonshine-order-files::proofs.notes.sent', ['version' => $proof->version]), NoteAuthorType::Admin, $adminId, true);

            return $proof;
        });

        $this->mail($order->email, $proof, ProofMail::SENT, $order->locale);

        return $proof;
    }

    public function approve(Proof $proof, ?string $comment = null): Proof
    {
        return $this->respond($proof, ProofStatus::Approved, $comment);
    }

    public function requestChanges(Proof $proof, string $comment): Proof
    {
        if (trim($comment) === '') {
            throw ProofNotAllowed::because('comment_required');
        }

        return $this->respond($proof, ProofStatus::ChangesRequested, $comment);
    }

    /**
     * Dateien aus allen registrierten Erzeugern (z. B. Gestaltungsvorschauen).
     *
     * @return list<array{name: string, mime: string, contents: string}>
     */
    public function generate(Order $order): array
    {
        $files = [];

        /** @var iterable<ProofGenerator> $generators */
        $generators = app()->tagged(ProofGenerator::TAG);

        foreach ($generators as $generator) {
            $files = [...$files, ...$generator->files($order)];
        }

        return $files;
    }

    public static function hasGenerators(): bool
    {
        return iterator_count(app()->tagged(ProofGenerator::TAG)) > 0;
    }

    /**
     * Dateiart am Inhalt erkennen (nur PDF, PNG, JPG, SVG).
     */
    public static function detectMime(string $contents): ?string
    {
        $head = substr($contents, 0, 1024);

        return match (true) {
            str_starts_with($head, '%PDF-') => 'application/pdf',
            str_starts_with($head, "\x89PNG\r\n\x1a\n") => 'image/png',
            str_starts_with($head, "\xFF\xD8\xFF") => 'image/jpeg',
            preg_match('/^\s*(<\?xml[^>]*>\s*)?(<!--.*?-->\s*)*<svg[\s>]/s', $head) === 1 => 'image/svg+xml',
            default => null,
        };
    }

    private function respond(Proof $proof, ProofStatus $status, ?string $comment): Proof
    {
        $updated = DB::transaction(function () use ($proof, $status, $comment): Proof {
            // Sperre gegen doppelte Antworten (zweiter Tab, Doppelklick).
            $locked = Proof::query()->lockForUpdate()->findOrFail($proof->id);

            if (! $locked->isOpenForCustomer()) {
                throw ProofNotAllowed::because('not_open');
            }

            $locked->forceFill([
                'status' => $status,
                'customer_comment' => filled($comment) ? trim((string) $comment) : null,
                'responded_at' => now(),
            ])->save();

            $order = $locked->order()->firstOrFail();
            $note = (string) __('moonshine-order-files::proofs.notes.'.$status->value, ['version' => $locked->version]);
            $order->addNote($locked->customer_comment !== null ? $note."\n".$locked->customer_comment : $note, NoteAuthorType::Customer, $order->user_id, true);

            return $locked;
        });

        $address = config('moonshine-order-files.proofs.notify_address') ?: config('moonshine-shop.mail.admin_address');

        if (\is_string($address) && $address !== '') {
            $this->mail($address, $updated, $status === ProofStatus::Approved ? ProofMail::APPROVED : ProofMail::CHANGES_REQUESTED, 'de');
        }

        return $updated;
    }

    private function mail(string $to, Proof $proof, string $kind, ?string $locale): void
    {
        if (! (bool) config('moonshine-shop.mail.enabled', true) || $to === '') {
            return;
        }

        Mail::to($to)->locale($locale ?: 'de')->queue(new ProofMail($proof, $kind));
    }

    /**
     * @param  list<array{name: string, mime: string, contents: string}>  $files
     * @return list<array{disk: string, path: string, name: string, mime: string, size: int}>
     */
    private function store(Order $order, int $version, array $files): array
    {
        $disk = (string) config('moonshine-order-files.disk', 'local');
        $directory = trim((string) config('moonshine-order-files.proofs.directory', 'order-proofs'), '/').'/'.$order->id.'/v'.$version;
        $stored = [];

        foreach ($files as $file) {
            $extension = self::TYPES[$file['mime']] ?? throw ProofNotAllowed::because('file_type');
            $name = Str::limit(trim(preg_replace('/[^\pL\pN._ -]+/u', '_', pathinfo($file['name'], PATHINFO_FILENAME)) ?? ''), 80, '') ?: 'korrekturabzug';
            $path = $directory.'/'.Str::random(12).'.'.$extension;
            Storage::disk($disk)->put($path, $file['contents']);

            $stored[] = ['disk' => $disk, 'path' => $path, 'name' => $name.'.'.$extension, 'mime' => $file['mime'], 'size' => \strlen($file['contents'])];
        }

        return $stored;
    }
}
