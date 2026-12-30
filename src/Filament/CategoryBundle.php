<?php

namespace Wsmallnews\Category\Filament;

use Wsmallnews\Category\Filament\Pages\Category\CategoryPage;
use Wsmallnews\Support\Filament\Resources\ResourceBundle;

class CategoryBundle extends ResourceBundle
{
    protected array $pages = [
        CategoryPage::class => [],
    ];
}
