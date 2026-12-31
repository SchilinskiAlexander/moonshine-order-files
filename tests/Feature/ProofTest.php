<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use SchilinskiAlexander\MoonShineOrderFiles\Mail\ProofMail;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofNotAllowed;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofWorkflow;

beforeEach(function (): void {
    Storage::fake('local');
    Mail::fake();
    config(['moonshine-shop.mail.admin_address' => 'betrieb@example.test']);
});

/**
 * @return list<array{name: string, mime: string, contents: string}>
 */
function proofFiles(string $name = 'Abzug.png'): array
{
    return [['name' => $name, 'mime' => 'image/png', 'contents' => proofPng()]];
}

function respond(Proof $proof, array $data): TestResponse
{
    $order = $proof->order()->firstOrFail();

    return test()->post('/korrektur/'.$order->order_key, ['proof' => $proof->id, ...$data]);
}

// @hlv proof_only_flagged
it('legt den Abzug nur bei Bestellungen mit Kennzeichen an', function (): void {
    $order = proofOrder();
    $plain = proofOrder(false);

    expect(Proof::current($order)?->status)->toBe(ProofStatus::Pending)
        ->and(Proof::current($order)?->version)->toBe(1)
        ->and(Proof::current($plain))->toBeNull();

    // Zweimal ausgelöst: weiterhin genau eine Version.
    app(ProofWorkflow::class)->open($order);
    expect(Proof::query()->where('order_id', $order->id)->count())->toBe(1);

    $this->get('/korrektur/'.$plain->order_key)->assertNotFound();
    $this->get(route('shop.order.received', ['key' => $order->order_key]))->assertSee('Wir bereiten Ihren Korrekturabzug vor');
    $this->get(route('shop.order.received', ['key' => $plain->order_key]))->assertDontSee('Korrekturabzug');
});

// @hlv proof_status_flow
// @hlv proof_mails
// @hlv proof_history
// @hlv PROOF_NOT_OPEN
it('durchläuft Senden, Änderungswunsch, neue Version und Freigabe', function (): void {
    $order = proofOrder();
    $workflow = app(ProofWorkflow::class);

    $first = $workflow->send($order, proofFiles(), 'Bitte prüfen Sie die Schreibweise.');
    expect($first->status)->toBe(ProofStatus::AwaitingApproval)
        ->and($first->version)->toBe(1)
        ->and($first->files[0]['name'])->toBe('Abzug.png');
    Storage::disk('local')->assertExists($first->files[0]['path']);
    Mail::assertQueued(ProofMail::class, static fn (ProofMail $mail): bool => $mail->hasTo('kunde@example.test') && $mail->kind === ProofMail::SENT);

    // Solange der Kunde nicht geantwortet hat, kein weiterer Versand.
    expect(fn () => $workflow->send($order, proofFiles()))->toThrow(ProofNotAllowed::class);

    $this->get('/korrektur/'.$order->order_key)->assertOk()->assertSee('Bitte prüfen Sie die Schreibweise.')->assertSee('Korrekturabzug freigeben');

    respond($first, ['action' => 'request_changes', 'comment' => 'Bitte „Sommerfest 2027“ statt 2026.'])
        ->assertRedirect('/korrektur/'.$order->order_key)
        ->assertSessionHas('success');
    expect($first->fresh()?->status)->toBe(ProofStatus::ChangesRequested);
    Mail::assertQueued(ProofMail::class, static fn (ProofMail $mail): bool => $mail->hasTo('betrieb@example.test') && $mail->kind === ProofMail::CHANGES_REQUESTED);

    // Zweite Antwort auf dieselbe Version wird abgelehnt.
    respond($first, ['action' => 'approve', 'confirm' => '1'])->assertSessionHasErrors(['proof' => 'Dieser Korrekturabzug wurde bereits beantwortet.']);

    $second = $workflow->send($order, proofFiles('Abzug v2.png'));
    expect($second->version)->toBe(2)->and($second->status)->toBe(ProofStatus::AwaitingApproval);

    respond($second, ['action' => 'approve', 'confirm' => '1'])->assertSessionHasNoErrors();
    expect($second->fresh()?->status)->toBe(ProofStatus::Approved)
        ->and($first->fresh()?->status)->toBe(ProofStatus::ChangesRequested);
    Mail::assertQueued(ProofMail::class, static fn (ProofMail $mail): bool => $mail->hasTo('betrieb@example.test') && $mail->kind === ProofMail::APPROVED);

    // Freigegeben ist endgültig.
    expect(fn () => $workflow->send($order, proofFiles()))->toThrow(ProofNotAllowed::class);

    $notes = $order->notes()->pluck('content')->all();
    expect($notes)->toContain('Korrekturabzug Version 1 an den Kunden gesendet.')
        ->toContain("Änderung am Korrekturabzug Version 1 gewünscht:\nBitte „Sommerfest 2027“ statt 2026.")
        ->toContain('Korrekturabzug Version 2 vom Kunden freigegeben.');

    $this->get('/korrektur/'.$order->order_key)->assertSee('Freigegeben am')->assertSee('Frühere Versionen')->assertDontSee('Korrekturabzug freigeben');
});

// @hlv COMMENT_REQUIRED
// @hlv CONFIRM_REQUIRED
it('verlangt Kommentar beziehungsweise Bestätigung', function (): void {
    $order = proofOrder();
    $proof = app(ProofWorkflow::class)->send($order, proofFiles());

    respond($proof, ['action' => 'request_changes', 'comment' => ''])->assertSessionHasErrors(['comment' => 'Bitte beschreiben Sie die gewünschten Änderungen.']);
    respond($proof, ['action' => 'approve'])->assertSessionHasErrors(['confirm' => 'Bitte bestätigen Sie, dass Sie den Korrekturabzug geprüft haben.']);
    respond($proof, ['action' => 'loeschen'])->assertSessionHasErrors('action');

    expect($proof->fresh()?->status)->toBe(ProofStatus::AwaitingApproval);
    Mail::assertNotQueued(ProofMail::class, static fn (ProofMail $mail): bool => $mail->kind !== ProofMail::SENT);
});

// @hlv proof_key_access
// @hlv PROOF_NOT_FOUND
it('zeigt Seite und Dateien nur mit dem Bestellschlüssel', function (): void {
    $order = proofOrder();
    $other = proofOrder();
    $proof = app(ProofWorkflow::class)->send($order, proofFiles());

    $this->get('/korrektur/'.$order->order_key.'/'.$proof->id.'/0')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; img-src data:; style-src 'unsafe-inline'; sandbox");

    $this->get('/korrektur/falsch')->assertNotFound();
    $this->get('/korrektur/'.$other->order_key.'/'.$proof->id.'/0')->assertNotFound();
    $this->get('/korrektur/'.$order->order_key.'/'.$proof->id.'/5')->assertNotFound();
    $this->post('/korrektur/'.$other->order_key, ['proof' => $proof->id, 'action' => 'approve', 'confirm' => '1'])->assertNotFound();

    // Noch nicht gesendet: Dateien nicht abrufbar.
    $pending = Proof::current($other);
    $this->get('/korrektur/'.$other->order_key.'/'.$pending?->id.'/0')->assertNotFound();
});

it('erkennt erlaubte Dateiarten am Inhalt', function (): void {
    expect(ProofWorkflow::detectMime(proofPng()))->toBe('image/png')
        ->and(ProofWorkflow::detectMime('%PDF-1.7 …'))->toBe('application/pdf')
        ->and(ProofWorkflow::detectMime("\xFF\xD8\xFF\xE0 jpeg"))->toBe('image/jpeg')
        ->and(ProofWorkflow::detectMime('<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"/>'))->toBe('image/svg+xml')
        ->and(ProofWorkflow::detectMime('<html><script>alert(1)</script>'))->toBeNull();
});

it('verschickt keine Mails, wenn Mails abgeschaltet sind', function (): void {
    config(['moonshine-shop.mail.enabled' => false]);
    $order = proofOrder();

    app(ProofWorkflow::class)->send($order, proofFiles());

    Mail::assertNothingQueued();
    expect(Proof::current($order)?->status)->toBe(ProofStatus::AwaitingApproval);
});

it('stellt die Mails mit Link und Kommentar dar', function (): void {
    $order = proofOrder();
    $proof = app(ProofWorkflow::class)->send($order, proofFiles(), 'Bitte Farben prüfen.');

    $sent = (new ProofMail($proof, ProofMail::SENT))->render();
    expect($sent)->toContain('Ihr Korrekturabzug ist bereit')
        ->toContain('Bitte Farben prüfen.')
        ->toContain('/korrektur/'.$order->order_key);

    $answered = app(ProofWorkflow::class)->requestChanges($proof, 'Logo größer, bitte.');
    $mail = new ProofMail($answered, ProofMail::CHANGES_REQUESTED);
    expect($mail->render())->toContain('Logo größer, bitte.')->not->toContain('/korrektur/')
        ->and($mail->envelope()->subject)->toBe('Änderung gewünscht: Bestellung '.$order->number);
});
