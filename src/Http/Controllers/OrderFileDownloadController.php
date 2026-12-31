<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download einer Datei über den geheimen Bestellschlüssel. Mit `account_only`
 * zusätzlich nur angemeldet und nur für das Kundenkonto der Bestellung.
 */
final class OrderFileDownloadController
{
    public function __invoke(Request $request, string $key, OrderFile $file): StreamedResponse|RedirectResponse
    {
        $order = Order::query()->where('order_key', $key)->first();

        abort_unless($order !== null && $file->order_id === $order->id, 404);

        $accountOnly = (bool) config('moonshine-order-files.account_only', false);

        if ($accountOnly) {
            if ($request->user() === null) {
                // Nach der Anmeldung geht es direkt weiter zum Download.
                return redirect()->guest(route('shop.account.login'));
            }

            abort_unless((string) $order->user_id === (string) $request->user()->getAuthIdentifier(), 404);
        }

        $reason = $file->unavailableReason($order);

        if ($reason !== null) {
            $back = $accountOnly
                ? redirect()->to(OrderFile::accountUrl($order))
                : redirect()->route('shop.order.received', ['key' => $key]);

            return $back->with('error', __("moonshine-order-files::files.unavailable.{$reason}"));
        }

        $storage = Storage::disk($file->disk);

        abort_unless($storage->exists($file->path), 404);

        $file->forceFill([
            'download_count' => $file->download_count + 1,
            'last_downloaded_at' => now(),
        ])->save();

        return $storage->download($file->path, $file->name, [
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
