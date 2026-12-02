<?php

namespace Wsmallnews\Category\Models;

use Filament\Support\Enums\IconSize;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Kalnoy\Nestedset\NodeTrait;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Wsmallnews\Category\Enums\CategoryStatus;
use Wsmallnews\Support\Contracts\HasSnSubject;
use Wsmallnews\Support\Models\Concerns\HasActivityLog;
use Wsmallnews\Support\Models\SupportModel;
use Wsmallnews\Support\Support\Utils as SupportUtils;

use function Filament\Support\generate_icon_html;

class Category extends SupportModel implements HasMedia, HasSnSubject
{
    use HasActivityLog;
    use InteractsWithMedia;
    use NodeTrait;

    protected $table = 'sn_categories';

    protected $guarded = [];

    protected $casts = [
        'options' => 'array',
        'status' => CategoryStatus::class,
    ];

    /**
     * 搜索字段（用于 morphFilter 关键词搜索 + 全局搜索）。
     */
    public static array $keywordSearchFields = ['name', 'description'];

    /**
     * Request attribute set by the category tree right before it evaluates its records:
     * ['id' => ?int, 'query' => string]. The active category belongs to one page only, so it lives on the
     * request and never outlives it (a static property would, under Octane).
     */
    public const ACTIVE_CONTEXT = 'sn-category.active';

    protected function getActivityIgnoreAttributes(): array
    {
        return ['_lft', '_rgt', 'updated_at'];
    }

    public function getScopeAttributes(): array
    {
        return ['scope_type', 'scope_id', 'type_id', 'team_id'];
    }

    public function getSnSubjectId(): int
    {
        return $this->id;
    }

    public function getSnSubjectTitle(): string | HtmlString | null
    {
        return $this->name;
    }

    public function getSnSubjectDescription(): string | HtmlString | null
    {
        return $this->description;
    }

    public function getSnSubjectCoverUrl(): string | HtmlString | null
    {
        return null;
    }

    /**
     * 当前是否是激活状态
     */
    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                $context = request()->attributes->get(static::ACTIVE_CONTEXT) ?? [];

                $categoryId = $context['id'] ?? request()->input($context['query'] ?? 'categoryId', 0);

                $categoryIds = request()->input('categoryIds', '');
                $categoryIds = is_array($categoryIds)
                    ? $categoryIds
                    : explode(',', $categoryIds);

                if (
                    $attributes['id'] == $categoryId
                    || in_array($attributes['id'], $categoryIds)
                ) {
                    return true;
                }

                return false;
            }
        );
    }

    /**
     * 当前model以及子model中是否存在 激活状态
     */
    protected function hasActive(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                if ($this->is_active) {
                    return true;
                }

                // 收集当前 model 所有已经加载的 children
                $allChildren = collect([]);
                if ($this->relationLoaded('children')) {
                    $allChildren = tree_to_flatten($this->children);
                }

                return $allChildren->contains('is_active', true);
            }
        );
    }

    /**
     * model名称（包含 icon）
     */
    protected function nameLabel(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                // 当前的model是否活动，或者子model中是否存在活动状态
                $hasActive = $this->has_active;
                $recordLabel = '<span class="flex items-center gap-2">';
                $icon_type = $this->options['icon_type'] ?? 'none';
                if ($icon_type == 'icon') {
                    if ($hasActive) {
                        $icon = $this->options['active_icon'] ?? ($this->options['icon'] ?? '');        // 优先取 活动图标
                    } else {
                        $icon = $this->options['icon'] ?? ($this->options['active_icon'] ?? '');        // 优先取非活动图标
                    }
                    $icon && $recordLabel .= generate_icon_html($icon, size: IconSize::Large)->toHtml();
                } elseif ($icon_type == 'image') {
                    if ($hasActive) {
                        $image = $this->options['active_icon_src'] ?? ($this->options['icon_src'] ?? '');    // 优先取 活动图标
                    } else {
                        $image = $this->options['icon_src'] ?? ($this->options['active_icon_src'] ?? '');   // 优先取非活动图标
                    }
                    $image && $recordLabel .= '<img src="' . files_url($image) . '" class="size-6" />';
                }

                $recordLabel .= $attributes['name'] . '</span>';

                return new HtmlString($recordLabel);
            },
        );
    }

    public function scopeNormal($query)
    {
        return $query->where('status', 'normal');
    }

    public function scopeHidden($query)
    {
        return $query->where('status', 'hidden');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(SupportUtils::getTenantModel());
    }
}
