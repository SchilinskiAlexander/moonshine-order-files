<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use MoonShine\Support\Enums\ToastType;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;

/**
 * Admin schaltet eine abgelaufene Datei für den Kunden wieder frei
 * (signierter Link aus der Bestellansicht, nur für angemeldete Admins).
 */
final class OrderFileReactivateController
{
    public function __invoke(OrderFile $file): RedirectResponse
    {
        if (! $file->canReactivate()) {
            toast((string) __('moonshine-order-files::files.admin.reactivate_unavailable'), ToastType::ERROR);

            return back();
        }

        $file->reactivate();

        Log::info('Datei für Kunden freigeschaltet', ['file_id' => $file->id, 'order_id' => $file->order_id, 'admin_id' => auth('moonshine')->id(), 'until' => $file->expires_at?->toIso8601String()]);

        toast((string) __('moonshine-order-files::files.admin.reactivated', ['date' => $file->expiresAt()?->format('d.m.Y')]), ToastType::SUCCESS);

        return back();
    }
}
