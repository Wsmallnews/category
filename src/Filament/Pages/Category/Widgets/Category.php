<?php

namespace Wsmallnews\Category\Filament\Pages\Category\Widgets;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Reactive;
use Wsmallnews\Category\Filament\Pages\Category\Schemas\CategoryForm;
use Wsmallnews\Category\Filament\Pages\Category\Schemas\CategoryInfolist;
use Wsmallnews\Category\Models\CategoryType;
use Wsmallnews\Category\Support\Utils;
use Wsmallnews\FilamentNestedset\Filament\Pages\Widgets\Nestedset;
use Wsmallnews\Support\Filament\Actions\NestedsetActionAbilities;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelActions;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelWidget;
use Wsmallnews\Support\Filament\Widgets\Concerns\ResolvesWidgetConfiguration;

class Category extends Nestedset
{
    use AuthorizesPanelActions;
    use AuthorizesPanelWidget;
    use ResolvesWidgetConfiguration;

    // Reactive: synced from the parent page, so it cannot be #[Locked] (the
    // reactive update path triggers the update hook). Tenant isolation comes
    // from the record's type_id.
    #[Reactive]
    public ?CategoryType $record = null;

    protected function getPanelActionAbility(Action $action): ?string
    {
        return NestedsetActionAbilities::resolve($action);
    }

    public function mount(?CategoryType $record = null): void
    {
        static::$level = $record?->level;
    }

    public function boot(): void
    {
        static::$level = $this->record?->level;
    }

    public static function getModel(): ?string
    {
        return Utils::getCategoryModel();
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-category::category.category_page.model_label');
    }

    public function getRecordLabel(Model $record): HtmlString | string
    {
        return $record->name_label;
    }

    public function nestedScoped(): array
    {
        return [
            'site' => $this->record?->site,
            'partition' => $this->record?->partition,
            'type_id' => $this->record?->id,
        ];
    }

    public function schema(array $arguments): array
    {
        $arguments = array_merge($arguments, $this->nestedScoped(), [
            ...$this->getDataSpace(),
            'moduleId' => $this->getModuleId(),
        ]);

        return CategoryForm::forms($arguments);
    }

    public function infolistSchema(): array
    {
        return CategoryInfolist::infolist();
    }
}
