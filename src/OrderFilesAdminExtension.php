<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles;

use MoonShine\Laravel\Fields\Relationships\HasMany;
use SchilinskiAlexander\MoonShineOrderFiles\MoonShine\OrderFileResource;
use SchilinskiAlexander\MoonShineShop\Contracts\OrderAdminExtension;

/**
 * Bereich „Dateien zur Bestellung“ in der Bestellansicht im Admin.
 */
final class OrderFilesAdminExtension implements OrderAdminExtension
{
    public function detailFields(): array
    {
        return [
            HasMany::make((string) __('moonshine-order-files::files.title'), 'designFiles', resource: OrderFileResource::class)
                ->creatable()
                ->indexButtons([OrderFileResource::reactivateButton()]),
        ];
    }
}
