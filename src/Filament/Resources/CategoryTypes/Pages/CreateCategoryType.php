<?php

namespace Wsmallnews\Category\Filament\Resources\CategoryTypes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Category\Filament\Resources\CategoryTypes\CategoryTypeResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class CreateCategoryType extends CreateRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = CategoryTypeResource::class;

    /**
     * Mutate the form data before creating a record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 合并数据空间参数
        $data = array_merge($data, static::getDataSpace());

        return parent::mutateFormDataBeforeCreate($data);
    }
}
