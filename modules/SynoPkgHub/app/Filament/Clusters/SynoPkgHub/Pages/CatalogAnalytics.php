<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages;

use Filament\Pages\Page;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\AnalyticsStepWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\CatalogDownloadsOverviewWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\CatalogDownloadsTableWidget;

/**
 * Consumption analytics for the current team's catalog downloads.
 */
class CatalogAnalytics extends Page
{
    /**
     * The navigation icon for this page.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    /**
     * The navigation label for this page.
     */
    protected static ?string $navigationLabel = 'Analytics';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 5;

    /**
     * The page title.
     */
    protected static ?string $title = 'Catalog Analytics';

    /**
     * The cluster this page belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * The Blade view for this page.
     */
    protected string $view = 'filament-panels::pages.page';

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            AnalyticsStepWidget::class,
            CatalogDownloadsOverviewWidget::class,
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [
            CatalogDownloadsTableWidget::class,
        ];
    }
}
