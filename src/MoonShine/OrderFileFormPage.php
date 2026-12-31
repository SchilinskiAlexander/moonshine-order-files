<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\MoonShine;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;

/**
 * Felder kommen aus `OrderFileResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<OrderFileResource, OrderFile>
 */
class OrderFileFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'path' => [
                $item->getKey() === null ? 'required' : 'nullable',
                'file',
                'max:'.(int) config('moonshine-order-files.max_size_kb', 204800),
            ],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
