<?php

namespace Wsmallnews\Category\Livewire\Components;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Wsmallnews\Category\Livewire\Concerns\Categoryable;
use Wsmallnews\Category\Models\Category;
use Wsmallnews\FilamentNestedset\Livewire\Components\Nestedset;
use Wsmallnews\Support\Livewire\Concerns\ScopedBySite;

use function Filament\Support\generate_href_html;

class Categories extends Nestedset
{
    use Categoryable;
    use ScopedBySite;

    /** The tree's own scope is its data scope (site base by default). */
    protected function typeScopeable(): array
    {
        return $this->getScopeable();
    }

    // 从父组件接收当前活跃的分类 ID，用于 model 的 isActive 判断
    public int $activeCategoryId = 0;

    public bool $useUrl = false;

    public ?string $url = null;

    public string $queryName = 'categoryId';

    public bool $shouldOpenInNewTab = false;

    public function getRecordLabel(Model $record): HtmlString | string
    {
        return $record->name_label;
    }

    public function getRecordUrl(Model $record): string | HtmlString | null
    {
        // 启用 url 方式，并且没有子导航时，才返回 url
        if ($this->useUrl && ! $record->children->count()) {
            $url = $this->url ?? request()->fullUrlWithoutQuery($this->queryName);      // 默认使用当前 url, 移除 queryName 参数， 重新拼接新的 queryName 参数

            return generate_href_html($url . (Str::contains($url, '?') ? '&' : '?') . $this->queryName . '=' . $record->id, $this->shouldOpenInNewTab);
        }

        return null;
    }

    public function getHasActive(Model $record): bool
    {
        // The active category is request state: kept on the request, it never outlives this page
        request()->attributes->set(Category::ACTIVE_CONTEXT, [
            'id' => $this->activeCategoryId ?: null,
            'query' => $this->queryName,
        ]);

        return $record->has_active;
    }

    public function getNestedset(): Collection
    {
        return $this->getScopedQuery()?->normal()->defaultOrder()
            ->get()->toTree() ?? collect([]);
    }

    public function render(): View
    {
        return view($this->view);
    }
}
