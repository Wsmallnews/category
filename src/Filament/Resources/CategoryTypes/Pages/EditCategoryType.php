<?php

namespace Wsmallnews\Category\Filament\Resources\CategoryTypes\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Wsmallnews\Category\Filament\Pages\Category\Widgets\Category as CategoryWidget;
use Wsmallnews\Category\Filament\Resources\CategoryTypes\CategoryTypeResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class EditCategoryType extends EditRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = CategoryTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        $dataSpace = static::getDataSpace();

        return [
            CategoryWidget::make([
                'site' => $dataSpace['site'],
                'moduleId' => static::getModuleId(),
                'partition' => $dataSpace['partition'],
                'relatedPartition' => [
                    'categories' => static::getRelatedPartition('categories'),
                ],
            ]),
        ];
    }
}
