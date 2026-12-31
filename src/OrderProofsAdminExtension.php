<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles;

use MoonShine\UI\Fields\Preview;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofWorkflow;
use SchilinskiAlexander\MoonShineShop\Contracts\OrderAdminExtension;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Bereich „Korrekturabzug“ in der Bestellansicht im Admin (nur bei Bestellungen mit Abzug).
 */
final class OrderProofsAdminExtension implements OrderAdminExtension
{
    public function detailFields(): array
    {
        return [
            Preview::make((string) __('moonshine-order-files::proofs.title'), 'id', static function (mixed $order): string {
                if (! $order instanceof Order) {
                    return '';
                }

                $proofs = Proof::query()->where('order_id', $order->id)->orderByDesc('version')->get();

                if ($proofs->isEmpty()) {
                    return (string) __('moonshine-order-files::proofs.admin.none');
                }

                return view('moonshine-order-files::admin.proofs', [
                    'order' => $order,
                    'proofs' => $proofs,
                    'canGenerate' => ProofWorkflow::hasGenerators(),
                ])->render();
            }),
        ];
    }
}
