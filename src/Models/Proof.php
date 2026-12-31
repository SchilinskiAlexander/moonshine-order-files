<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Eine Version des Korrekturabzugs einer Bestellung.
 *
 * @property int $id
 * @property int $order_id
 * @property int $version
 * @property ProofStatus $status
 * @property list<array{disk: string, path: string, name: string, mime: string, size: int}>|null $files
 * @property string|null $message
 * @property string|null $customer_comment
 * @property Carbon|null $sent_at
 * @property int|null $sent_by
 * @property Carbon|null $responded_at
 * @property Carbon $created_at
 * @property-read Order|null $order
 */
class Proof extends Model
{
    protected $table = 'order_proofs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => ProofStatus::class,
            'files' => 'array',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(static function (Proof $proof): void {
            foreach ($proof->files ?? [] as $file) {
                Storage::disk($file['disk'])->delete($file['path']);
            }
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
     * Aktuelle (höchste) Version einer Bestellung.
     */
    public static function current(Order $order): ?self
    {
        return self::query()->where('order_id', $order->id)->orderByDesc('version')->first();
    }

    public function isOpenForCustomer(): bool
    {
        return $this->status === ProofStatus::AwaitingApproval;
    }

    /**
     * Seite zum Prüfen und Freigeben im Shop der Bestellung.
     */
    public static function pageUrl(Order $order): string
    {
        return ChannelUrl::forOrder($order, 'proof.show', ['key' => $order->order_key]);
    }

    public function fileUrl(Order $order, int $index): string
    {
        return ChannelUrl::forOrder($order, 'proof.file', ['key' => $order->order_key, 'proof' => $this->id, 'file' => $index]);
    }

    public static function isImage(string $mime): bool
    {
        return \in_array($mime, ['image/png', 'image/jpeg', 'image/svg+xml'], true);
    }
}
