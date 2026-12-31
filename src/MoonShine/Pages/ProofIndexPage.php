<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\MoonShine\Pages;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\QueryTags\QueryTag;
use MoonShine\UI\Components\Link;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Select;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\MoonShine\ProofResource;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;

/**
 * Liste der Korrekturabzüge (aktuelle Version je Bestellung) mit Statusfilter.
 *
 * @extends IndexPage<ProofResource>
 */
class ProofIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        $t = static fn (string $key): string => (string) __("moonshine-order-files::proofs.admin.{$key}");

        return [
            Preview::make($t('order'), 'order_id', static fn (Proof $proof): string => (string) Link::make(
                app(OrderResource::class)->getDetailPageUrl($proof->order_id),
                (string) ($proof->order->number ?? $proof->order_id),
            )),
            Number::make($t('version'), 'version'),
            Enum::make($t('status'), 'status')->attach(ProofStatus::class)->badge(static fn (mixed $status): string => $status instanceof ProofStatus ? $status->color() : 'gray'),
            Date::make($t('sent_at'), 'sent_at')->format('d.m.Y H:i'),
            Date::make($t('responded_at'), 'responded_at')->format('d.m.Y H:i'),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make((string) __('moonshine-order-files::proofs.admin.status'), 'status')
                ->options(collect(ProofStatus::cases())->mapWithKeys(static fn (ProofStatus $status): array => [$status->value => $status->label()])->all())
                ->nullable(),
        ];
    }

    /**
     * @return list<QueryTag>
     */
    protected function queryTags(): array
    {
        return [
            QueryTag::make((string) __('moonshine-order-files::proofs.admin.tags.action'), static fn (Builder $query): Builder => $query->whereIn('status', [ProofStatus::Pending->value, ProofStatus::ChangesRequested->value])),
            QueryTag::make((string) __('moonshine-order-files::proofs.admin.tags.waiting'), static fn (Builder $query): Builder => $query->where('status', ProofStatus::AwaitingApproval->value)),
            QueryTag::make((string) __('moonshine-order-files::proofs.admin.tags.all'), static fn (Builder $query): Builder => $query),
        ];
    }
}
