<?php

namespace Wsmallnews\Category;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Asset;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\Filesystem;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Wsmallnews\Category\Commands\CategoryInstallCommand;
use Wsmallnews\Category\Support\Utils;
use Wsmallnews\Support\Concerns\RegistersSnConfig;
use Wsmallnews\Support\Features\Modules\Module;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;
use Wsmallnews\Support\Features\Permission\PermissionGroup;
use Wsmallnews\Support\Features\Permission\PermissionRegistry;

class CategoryServiceProvider extends PackageServiceProvider
{
    use RegistersSnConfig;

    public static string $name = 'sn-category';

    public static string $viewNamespace = 'sn-category';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasCommands($this->getCommands())
            ->hasMigrations($this->getMigrations())
            ->hasTranslations()
            ->hasViews(static::$viewNamespace);
    }

    public function packageRegistered(): void
    {
        $this->registerSnConfig();
        // 模块身份登记（ModuleRegistry 单一事实源：类反查/存在性校验/插件实例）
        ModuleRegistry::register(new Module(
            id: static::$name,
            namespace: 'Wsmallnews\\Category',
            plugin: null,
        ));
    }

    public function packageBooted(): void
    {
        // 注册模型别名
        Relation::enforceMorphMap([
            'sn_category' => Utils::getCategoryModel(),
            'sn_category_type' => Utils::getCategoryTypeModel(),
        ]);

        $registry = $this->app->make(PermissionRegistry::class);

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'category_type',
            label: fn (): string => __('sn-category::category.category_type_resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny', 'reorder'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'category',
            label: fn (): string => __('sn-category::category.category_page.plural_model_label'),
            abilities: ['viewAny', 'create', 'update', 'delete', 'reorder'],
        ));

        // Asset Registration
        FilamentAsset::register(
            $this->getAssets(),
            $this->getAssetPackageName()
        );

        FilamentAsset::registerScriptData(
            $this->getScriptData(),
            $this->getAssetPackageName()
        );

        // Icon Registration
        FilamentIcon::register($this->getIcons());

        // Handle Stubs
        if (app()->runningInConsole()) {
            foreach (app(Filesystem::class)->files(__DIR__ . '/../stubs/') as $file) {
                $this->publishes([
                    $file->getRealPath() => base_path("stubs/category/{$file->getFilename()}"),
                ], 'category-stubs');
            }
        }

        // 注册 livewire 命名空间
        Livewire::addNamespace(
            namespace: 'sn-category',
            classNamespace: 'Wsmallnews\\Category\\Livewire'
        );
    }

    protected function getAssetPackageName(): ?string
    {
        return 'wsmallnews/category';
    }

    /**
     * @return array<Asset>
     */
    protected function getAssets(): array
    {
        return [
            // AlpineComponent::make('category', __DIR__ . '/../resources/dist/components/category.js'),
            // Css::make('category-styles', __DIR__ . '/../resources/dist/category.css'),
            // Js::make('category-scripts', __DIR__ . '/../resources/dist/category.js'),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            CategoryInstallCommand::class,
        ];
    }

    /**
     * @return array<string>
     */
    protected function getIcons(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getRoutes(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getScriptData(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getMigrations(): array
    {
        return [
            'create_sn_categories_table',
            'create_sn_category_types_table',
        ];
    }
}
