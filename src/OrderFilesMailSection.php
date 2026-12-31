<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles;

use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;
use SchilinskiAlexander\MoonShineShop\Contracts\MailSectionProvider;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Download-Links in der Mail „Deine Bestellung ist fertig“.
 */
final class OrderFilesMailSection implements MailSectionProvider
{
    public function sectionsFor(Order $order, ShopMailType $type): array
    {
        if ($type !== ShopMailType::Completed) {
            return [];
        }

        $files = OrderFile::query()->where('order_id', $order->id)->orderBy('id')->get();

        if ($files->isEmpty()) {
            return [];
        }

        $lines = ['## '.__('moonshine-order-files::files.mail_heading'), ''];

        // Downloads nur im Kundenkonto: Link zur Bestellung statt Datei-Links.
        if ((bool) config('moonshine-order-files.account_only', false)) {
            $lines[] = trans_choice('moonshine-order-files::files.mail_account', $files->count(), ['count' => $files->count()]);
            $lines[] = '';
            $lines[] = '['.__('moonshine-order-files::files.mail_account_link').']('.OrderFile::accountUrl($order).')';

            return [implode("\n", $lines)];
        }

        foreach ($files as $file) {
            // Dateiname escapen: eckige Klammern würden den Markdown-Link brechen.
            $name = e(str_replace(['[', ']'], ['(', ')'], $file->name));
            $lines[] = "- [{$name}]({$file->downloadUrl($order)}) ({$file->humanSize()})";
        }

        $lines[] = '';
        $lines[] = (string) __('moonshine-order-files::files.mail_hint');

        return [implode("\n", $lines)];
    }
}
