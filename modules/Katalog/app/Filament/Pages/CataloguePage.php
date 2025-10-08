<?php

namespace Modules\Katalog\Filament\Pages;

use Filament\Pages\Page;
use Modules\Katalog\Filament\Clusters\Katalog;

/**
 * Catalogue Page
 *
 * @package Modules\Katalog\Filament\Pages
 * @description Main catalogue page displaying programs and tasks in a three-tier layout
 */
class CataloguePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    
    protected static string $view = 'katalog::filament.pages.catalogue-page';
    
    protected static ?string $cluster = Katalog::class;
    
    protected static ?string $navigationLabel = 'Browse Catalogue';
    
    protected static ?string $title = 'Task & Program Catalogue';
    
    protected static ?int $navigationSort = 1;
    
    public string $search = '';
    public array $filters = [];
    public string $sortBy = 'relevance';
}
