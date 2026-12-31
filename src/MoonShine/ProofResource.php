<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\MoonShine;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order as MenuOrder;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\MoonShine\Pages\ProofIndexPage;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;

/**
 * Übersicht der Korrekturabzüge mit Statusfilter; offene zuerst.
 *
 * @extends ModelResource<Proof>
 */
#[Icon('document-check')]
#[Group('moonshine-shop::admin.menu.sales', 'banknotes', translatable: true)]
#[MenuOrder(12)]
class ProofResource extends ModelResource
{
    protected string $model = Proof::class;

    protected string $column = 'version';

    /** @var list<string> */
    protected array $with = ['order'];

    public function getTitle(): string
    {
        $open = self::actionRequiredCount();

        // Hinweis im Menü: Abzüge, bei denen der Betreiber handeln muss.
        return (string) __($open > 0 ? 'moonshine-order-files::proofs.admin.menu_open' : 'moonshine-order-files::proofs.admin.menu', ['count' => $open]);
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, []);
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        // Nur die aktuelle Version je Bestellung; offene oben.
        return $builder
            ->whereRaw('version = (select max(p.version) from order_proofs p where p.order_id = order_proofs.order_id)')
            ->orderByRaw("case status when 'changes_requested' then 0 when 'pending' then 1 when 'awaiting_approval' then 2 else 3 end")
            ->orderByDesc('updated_at');
    }

    protected function pages(): array
    {
        return [ProofIndexPage::class];
    }

    /**
     * Bestellungen, die eine Handlung brauchen (Abzug senden oder neue Version).
     */
    public static function actionRequiredCount(): int
    {
        return Proof::query()
            ->whereIn('status', [ProofStatus::Pending->value, ProofStatus::ChangesRequested->value])
            ->whereRaw('version = (select max(p.version) from order_proofs p where p.order_id = order_proofs.order_id)')
            ->count();
    }
}
