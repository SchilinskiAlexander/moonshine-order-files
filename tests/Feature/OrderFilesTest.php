<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Storage;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Mail\OrderMail;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('order-files/Demo_Snowflake_Radio-Sonne.zip', str_repeat('x', 2048));
});

function deliveredOrder(OrderStatus $status = OrderStatus::Completed): array
{
    $order = Order::factory()->create(['status' => $status, 'paid_at' => $status === OrderStatus::Pending ? null : now()]);
    $file = OrderFile::query()->create(['order_id' => $order->id, 'path' => 'order-files/Demo_Snowflake_Radio-Sonne.zip']);

    return [$order, $file];
}

it('übernimmt Name, Größe und Typ aus der hochgeladenen Datei', function (): void {
    [, $file] = deliveredOrder();

    expect($file->name)->toBe('Demo_Snowflake_Radio-Sonne.zip')
        ->and($file->size)->toBe(2048)
        ->and($file->disk)->toBe('local')
        ->and($file->humanSize())->toBe('2,0 KB');
});

it('lädt die Datei mit Bestellschlüssel herunter und zählt mit', function (): void {
    [$order, $file] = deliveredOrder();

    $response = $this->get($file->downloadUrl($order));

    $response->assertOk()->assertDownload('Demo_Snowflake_Radio-Sonne.zip');
    expect($file->fresh()?->download_count)->toBe(1)
        ->and($file->fresh()?->last_downloaded_at)->not->toBeNull();
});

it('verweigert fremde oder falsche Schlüssel', function (): void {
    [, $file] = deliveredOrder();
    [$other] = deliveredOrder();

    $this->get(route('order-files.download', ['key' => 'falsch', 'file' => $file->id]))->assertNotFound();
    $this->get(route('order-files.download', ['key' => $other->order_key, 'file' => $file->id]))->assertNotFound();
});

it('erlaubt den Download erst nach Zahlungseingang', function (): void {
    [$order, $file] = deliveredOrder(OrderStatus::Pending);

    $this->get($file->downloadUrl($order))
        ->assertRedirect(route('shop.order.received', ['key' => $order->order_key]))
        ->assertSessionHas('error', 'Download nach Zahlungseingang verfügbar.');
});

it('beachtet Download-Limit und Ablauf', function (): void {
    config(['moonshine-order-files.max_downloads' => 1]);
    [$order, $file] = deliveredOrder();

    $this->get($file->downloadUrl($order))->assertOk();
    $this->get($file->downloadUrl($order))->assertSessionHas('error', 'Die maximale Anzahl an Downloads ist erreicht.');

    config(['moonshine-order-files.max_downloads' => null, 'moonshine-order-files.expires_after_days' => 30]);
    $this->travel(31)->days();

    $this->get($file->downloadUrl($order))->assertSessionHas('error', 'Nicht mehr zum Download verfügbar.');
});

it('verlinkt die Dateien in der Mail „Deine Bestellung ist fertig“', function (): void {
    [$order, $file] = deliveredOrder();

    $mail = new OrderMail($order, ShopMailType::Completed);

    $mail->assertSeeInHtml('Deine Dateien');
    $mail->assertSeeInHtml($file->downloadUrl($order));
    $mail->assertSeeInHtml('Demo_Snowflake_Radio-Sonne.zip');

    (new OrderMail($order, ShopMailType::Confirmation))->assertDontSeeInHtml('Deine Dateien');
});

it('zeigt die Dateien auf der Bestellseite', function (): void {
    [$order, $file] = deliveredOrder();

    $this->get(route('shop.order.received', ['key' => $order->order_key]))
        ->assertOk()
        ->assertSee('Dateien zur Bestellung')
        ->assertSee($file->downloadUrl($order), false);
});

it('entfernt die Datei beim Löschen des Eintrags', function (): void {
    [, $file] = deliveredOrder();

    $file->delete();

    Storage::disk('local')->assertMissing('order-files/Demo_Snowflake_Radio-Sonne.zip');
});

it('stellt die Relation designFiles an der Bestellung bereit', function (): void {
    [$order] = deliveredOrder();

    expect($order->designFiles()->count())->toBe(1);
});

function customer(int $id): User
{
    $user = new User;
    $user->forceFill(['id' => $id, 'name' => 'Kunde', 'email' => "kunde{$id}@example.test"]);
    $user->exists = true;

    return $user;
}

it('erlaubt mit „nur im Kundenkonto“ den Download nur angemeldet und nur dem Besteller', function (): void {
    config(['moonshine-order-files.account_only' => true]);
    [$order, $file] = deliveredOrder();
    $order->forceFill(['user_id' => 7])->save();

    $this->get($file->downloadUrl($order))->assertRedirect(route('shop.account.login'));
    $this->actingAs(customer(8))->get($file->downloadUrl($order))->assertNotFound();
    $this->actingAs(customer(7))->get($file->downloadUrl($order))->assertOk();
});

it('verlinkt mit „nur im Kundenkonto“ in der Mail und auf der Bestellseite nur das Konto', function (): void {
    config(['moonshine-order-files.account_only' => true]);
    [$order, $file] = deliveredOrder();
    $order->forceFill(['user_id' => 7])->save();

    $mail = new OrderMail($order, ShopMailType::Completed);
    $mail->assertSeeInHtml('Deine Datei steht in deinem Kundenkonto zum Download bereit.');
    $mail->assertSeeInHtml(OrderFile::accountUrl($order));
    $mail->assertDontSeeInHtml($file->downloadUrl($order));

    $this->get(route('shop.order.received', ['key' => $order->order_key]))
        ->assertOk()
        ->assertSee('Deine Dateien lädst du in deinem Kundenkonto herunter.')
        ->assertDontSee($file->downloadUrl($order), false);
});

it('läuft nach einem Monat ab, lässt sich drei Monate lang freischalten und wird dann gelöscht', function (): void {
    config(['moonshine-order-files.expires_after_days' => 30, 'moonshine-order-files.reactivate_days' => 30, 'moonshine-order-files.delete_after_days' => 90]);
    [$order, $file] = deliveredOrder();

    // Ein Monat gültig.
    $this->travel(29)->days();
    expect($file->fresh()->unavailableReason($order))->toBeNull()->and($file->fresh()->canReactivate())->toBeFalse();

    // Danach abgelaufen, aber freischaltbar; Freischaltung gilt einen Monat.
    $this->travel(2)->days();
    $file = $file->fresh();
    expect($file->unavailableReason($order))->toBe('expired')
        ->and($file->canReactivate())->toBeTrue()
        ->and($file->deletesAt()?->toDateString())->toBe($file->created_at->copy()->addDays(120)->toDateString());

    $file->reactivate();
    expect($file->fresh()->unavailableReason($order))->toBeNull()
        ->and($file->fresh()->expiresAt()?->toDateString())->toBe(now()->addDays(30)->toDateString());

    // Freischaltung kurz vor dem Löschtermin endet spätestens am Löschtermin.
    $this->travel(80)->days();
    $file = $file->fresh();
    $file->reactivate();
    expect($file->fresh()->expiresAt()?->toDateString())->toBe($file->deletesAt()?->toDateString());

    // Nach dem Löschtermin: nicht mehr freischaltbar, der Job löscht Eintrag und Datei.
    $this->travel(10)->days();
    expect($file->fresh()->canReactivate())->toBeFalse();

    $this->artisan('order-files:prune', ['--dry-run' => true])->expectsOutputToContain('1 Datei(en) würden gelöscht.')->assertSuccessful();
    expect(OrderFile::query()->count())->toBe(1);

    $this->artisan('order-files:prune')->assertSuccessful();
    expect(OrderFile::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing('order-files/Demo_Snowflake_Radio-Sonne.zip');
});

it('löscht ohne delete_after_days nie', function (): void {
    config(['moonshine-order-files.expires_after_days' => 30, 'moonshine-order-files.delete_after_days' => null]);
    deliveredOrder();

    $this->travel(400)->days();
    $this->artisan('order-files:prune')->assertSuccessful();

    expect(OrderFile::query()->count())->toBe(1);
});

it('plant den Löschjob täglich ein', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(static fn ($event): bool => str_contains((string) $event->command, 'order-files:prune'));

    expect($events)->toHaveCount(1);
});
