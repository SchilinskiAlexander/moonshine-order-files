<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Fertige Datei zu einer Bestellung.
 *
 * @property int $id
 * @property int $order_id
 * @property string $disk
 * @property string $path
 * @property string $name
 * @property int|null $size
 * @property string|null $mime
 * @property int $download_count
 * @property Carbon|null $last_downloaded_at
 * @property int|null $uploaded_by
 * @property string|null $wp_key
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 */
class OrderFile extends Model
{
    protected $table = 'order_files';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'download_count' => 'integer',
            'last_downloaded_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Name, Größe und Typ aus der hochgeladenen Datei übernehmen.
        static::saving(static function (OrderFile $file): void {
            $file->disk = filled($file->disk) ? $file->disk : (string) config('moonshine-order-files.disk', 'local');

            if ($file->isDirty('path') && $file->path !== '') {
                $storage = Storage::disk($file->disk);

                if ($storage->exists($file->path)) {
                    $file->size = $storage->size($file->path);
                    $file->mime = $storage->mimeType($file->path) ?: null;
                }

                if (trim((string) $file->name) === '') {
                    $file->name = basename($file->path);
                }
            }
        });

        // Datei beim Löschen des Eintrags mit entfernen.
        static::deleted(static function (OrderFile $file): void {
            Storage::disk($file->disk)->delete($file->path);
        });
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Seite der Bestellung im Kundenkonto (ohne Bestellnummer: Bestellübersicht).
     */
    public static function accountUrl(Order $order): string
    {
        return filled($order->number)
            ? route('shop.account.order', ['number' => $order->number])
            : route('shop.account.orders');
    }

    /**
     * Download-Link für den Kunden (geschützt über den Bestellschlüssel).
     */
    public function downloadUrl(Order $order): string
    {
        return URL::route('order-files.download', ['key' => $order->order_key, 'file' => $this->id]);
    }

    /**
     * Ende der Download-Möglichkeit für den Kunden: vom Admin freigeschaltet bis …, sonst
     * regulär Upload + expires_after_days (null = unbegrenzt).
     */
    public function expiresAt(): ?Carbon
    {
        return $this->expires_at?->copy() ?? $this->regularExpiresAt();
    }

    /**
     * Reguläres Ende: Upload + expires_after_days.
     */
    public function regularExpiresAt(): ?Carbon
    {
        $days = config('moonshine-order-files.expires_after_days');

        return is_numeric($days) ? $this->created_at->copy()->addDays((int) $days) : null;
    }

    /**
     * Löschtermin: regulärer Ablauf + delete_after_days (null = nie).
     */
    public function deletesAt(): ?Carbon
    {
        $days = config('moonshine-order-files.delete_after_days');
        $regular = $this->regularExpiresAt();

        return is_numeric($days) && $regular !== null ? $regular->addDays((int) $days) : null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt()?->isPast() ?? false;
    }

    /**
     * Admin darf eine abgelaufene Datei wieder freischalten, solange sie nicht gelöscht ist.
     */
    public function canReactivate(): bool
    {
        $deletes = $this->deletesAt();

        return $this->isExpired() && ($deletes === null || $deletes->isFuture());
    }

    /**
     * Für den Kunden wieder freischalten: reactivate_days ab jetzt, höchstens bis zum Löschtermin.
     */
    public function reactivate(): void
    {
        $until = now()->addDays((int) config('moonshine-order-files.reactivate_days', 30));
        $deletes = $this->deletesAt();

        $this->forceFill(['expires_at' => $deletes !== null && $deletes->lessThan($until) ? $deletes : $until])->save();
    }

    /**
     * Dateien, deren Löschtermin erreicht ist (für order-files:prune).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePrunable(Builder $query): Builder
    {
        $expires = config('moonshine-order-files.expires_after_days');
        $delete = config('moonshine-order-files.delete_after_days');

        if (! is_numeric($expires) || ! is_numeric($delete)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('created_at', '<=', now()->subDays((int) $expires + (int) $delete));
    }

    /**
     * Grund, warum der Download nicht (mehr) möglich ist, sonst null.
     */
    public function unavailableReason(Order $order): ?string
    {
        if (config('moonshine-order-files.require_paid', true) && ! $order->isPaid()) {
            return 'unpaid';
        }

        $max = config('moonshine-order-files.max_downloads');

        if (is_numeric($max) && $this->download_count >= (int) $max) {
            return 'limit';
        }

        $expires = $this->expiresAt();

        if ($expires !== null && $expires->isPast()) {
            return 'expired';
        }

        return null;
    }

    public function humanSize(): string
    {
        $size = (float) ($this->size ?? 0);

        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($size < 1024 || $unit === 'GB') {
                return number_format($size, $unit === 'B' ? 0 : 1, ',', '.').' '.$unit;
            }

            $size /= 1024;
        }

        return '';
    }
}
