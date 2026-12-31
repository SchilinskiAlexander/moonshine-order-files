<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use SchilinskiAlexander\MoonShineOrderFiles\Contracts\ProofGenerator;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\MoonShine\ProofResource;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofWorkflow;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;

beforeEach(function (): void {
    Storage::fake('local');
    Mail::fake();
});

// @hlv proof_admin_overview
it('zeigt den Abzug in der Bestellansicht und sendet hochgeladene Dateien', function (): void {
    $order = proofOrder();
    $url = app(OrderResource::class)->getDetailPageUrl($order->id);

    $this->actingAs(admin(), 'moonshine')
        ->get($url)
        ->assertOk()
        ->assertSee('In Vorbereitung')
        ->assertSee('Hochladen und senden')
        ->assertDontSee('Aus Gestaltung erzeugen');

    $this->post('/admin/korrektur/bestellung/'.$order->id, [
        'files' => [UploadedFile::fake()->createWithContent('Entwurf.png', proofPng()), UploadedFile::fake()->createWithContent('Entwurf.pdf', '%PDF-1.4 test')],
        'message' => 'Erster Entwurf',
    ])->assertRedirect($url);

    $proof = Proof::current($order);
    expect($proof?->status)->toBe(ProofStatus::AwaitingApproval)
        ->and(array_column($proof->files ?? [], 'mime'))->toBe(['image/png', 'application/pdf'])
        ->and($proof?->sent_by)->not->toBeNull();

    $this->get('/admin/korrektur/'.$proof?->id.'/1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get($url)->assertSee('Wartet auf Freigabe')->assertDontSee('Hochladen und senden');
});

// @hlv PROOF_FILE_INVALID
it('lehnt falsche Dateiarten und Bestellungen ohne Abzug ab', function (): void {
    $order = proofOrder();
    $plain = proofOrder(false);
    $this->actingAs(admin(), 'moonshine');

    $this->post('/admin/korrektur/bestellung/'.$order->id, ['files' => [UploadedFile::fake()->createWithContent('boese.png', '<html><script>alert(1)</script>')]])
        ->assertSessionHasErrors(['files' => 'Erlaubt sind PDF, PNG, JPG und SVG.']);
    $this->post('/admin/korrektur/bestellung/'.$plain->id, ['files' => [UploadedFile::fake()->createWithContent('a.png', proofPng())]])
        ->assertSessionHasErrors(['files' => 'Diese Bestellung hat keinen Korrekturabzug.']);

    expect(Proof::current($order)?->status)->toBe(ProofStatus::Pending);
});

it('verlangt die Admin-Anmeldung', function (): void {
    $order = proofOrder();

    $this->post('/admin/korrektur/bestellung/'.$order->id, ['files' => [UploadedFile::fake()->createWithContent('a.png', proofPng())]])->assertRedirect();
    expect(Proof::current($order)?->status)->toBe(ProofStatus::Pending);
});

// @hlv proof_generate
it('erzeugt den Abzug über registrierte Erzeuger', function (): void {
    app()->bind('test.proof-generator', static fn (): ProofGenerator => new class implements ProofGenerator
    {
        public function files(Order $order): array
        {
            return [['name' => 'Gestaltung '.$order->number.'.svg', 'mime' => 'image/svg+xml', 'contents' => '<svg xmlns="http://www.w3.org/2000/svg"/>']];
        }
    });
    app()->tag(['test.proof-generator'], ProofGenerator::TAG);

    $order = proofOrder();
    $this->actingAs(admin(), 'moonshine');
    $this->get(app(OrderResource::class)->getDetailPageUrl($order->id))->assertSee('Aus Gestaltung erzeugen und senden');

    $this->post('/admin/korrektur/bestellung/'.$order->id, ['generate' => '1'])->assertSessionHasNoErrors();

    expect(Proof::current($order)?->files[0]['mime'])->toBe('image/svg+xml');
});

it('listet Abzüge mit Statusfilter und zählt offene im Menü', function (): void {
    $waiting = proofOrder();
    app(ProofWorkflow::class)->send($waiting, [['name' => 'a.png', 'mime' => 'image/png', 'contents' => proofPng()]]);
    $open = proofOrder();

    expect(ProofResource::actionRequiredCount())->toBe(1)
        ->and(app(ProofResource::class)->getTitle())->toBe('Korrekturabzüge (1 offen)');

    $this->actingAs(admin(), 'moonshine')
        ->get(app(ProofResource::class)->getIndexPageUrl(['filter' => ['status' => 'awaiting_approval']]))
        ->assertOk()
        ->assertSee(app(OrderResource::class)->getDetailPageUrl($waiting->id), false)
        ->assertDontSee(app(OrderResource::class)->getDetailPageUrl($open->id), false);
});
