<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\MoonShine;

use Illuminate\Support\Facades\URL;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\File;
use MoonShine\UI\Fields\Hidden;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;

/**
 * Dateien, bearbeitet innerhalb der Bestellansicht.
 *
 * @extends ModelResource<OrderFile>
 */
#[SkipMenu]
class OrderFileResource extends ModelResource
{
    protected string $model = OrderFile::class;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return (string) __('moonshine-order-files::files.title');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::CREATE, Action::DELETE]);
    }

    protected function indexFields(): iterable
    {
        $t = static fn (string $key): string => (string) __("moonshine-order-files::files.admin.{$key}");

        return [
            Text::make($t('name'), 'name'),
            Text::make($t('size'), 'size', static fn (OrderFile $file): string => $file->humanSize()),
            Date::make($t('created_at'), 'created_at')->format('d.m.Y H:i'),
            Number::make($t('download_count'), 'download_count'),
            Text::make($t('availability'), 'expires_at', static fn (OrderFile $file): string => self::availability($file)),
        ];
    }

    /**
     * „Für Kunden freischalten“: nur bei abgelaufenen, noch nicht gelöschten Dateien
     * (signierter Link, 10 Minuten gültig).
     */
    public static function reactivateButton(): ActionButton
    {
        return ActionButton::make(
            (string) __('moonshine-order-files::files.admin.reactivate'),
            static fn (mixed $file): string => $file instanceof OrderFile
                ? URL::temporarySignedRoute('order-files.reactivate', now()->addMinutes(10), ['file' => $file->id])
                : '#',
        )
            ->icon('lock-open')
            ->primary()
            ->canSee(static fn (mixed $file): bool => $file instanceof OrderFile && $file->canReactivate());
    }

    /**
     * Status für den Admin: gültig bis …, abgelaufen (mit Löschtermin) oder unbegrenzt.
     */
    private static function availability(OrderFile $file): string
    {
        $t = static fn (string $key, array $replace = []): string => (string) __("moonshine-order-files::files.admin.{$key}", $replace);
        $expires = $file->expiresAt();
        $deletes = $file->deletesAt();

        if ($expires === null) {
            return $t('available_unlimited');
        }

        if (! $file->isExpired()) {
            return $t('available_until', ['date' => $expires->format('d.m.Y')]);
        }

        return $deletes !== null
            ? $t('expired_deletes', ['date' => $expires->format('d.m.Y'), 'deletes' => $deletes->format('d.m.Y')])
            : $t('expired', ['date' => $expires->format('d.m.Y')]);
    }

    protected function formFields(): iterable
    {
        $t = static fn (string $key): string => (string) __("moonshine-order-files::files.admin.{$key}");

        return [
            // Bezug zur Bestellung; wird vom HasMany-Formular der Bestellansicht befüllt.
            Hidden::make('order_id'),
            File::make($t('file'), 'path')
                ->disk((string) config('moonshine-order-files.disk', 'local'))
                ->dir((string) config('moonshine-order-files.directory', 'order-files'))
                ->allowedExtensions((array) config('moonshine-order-files.allowed_extensions', []))
                ->keepOriginalFileName()
                ->disableDownload()
                ->required(),
            Text::make($t('name'), 'name')->hint($t('name_hint')),
        ];
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            OrderFileFormPage::class,
        ];
    }

    /**
     * @param  DataWrapperContract<OrderFile>  $item
     * @return DataWrapperContract<OrderFile>
     */
    protected function beforeCreating(DataWrapperContract $item): DataWrapperContract
    {
        $file = $item->getOriginal();
        $file->disk = (string) config('moonshine-order-files.disk', 'local');
        $file->uploaded_by = (int) auth('moonshine')->id() ?: null;

        return $item;
    }
}
