<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets;

use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\SynoPkgHub\Models\Download;

/**
 * Stats overview for the current team's catalog download activity.
 */
class CatalogDownloadsOverviewWidget extends BaseWidget
{
    protected ?string $pollingInterval = null;

    /**
     * Base query scoped to the current tenant's downloads.
     */
    protected function tenantDownloads()
    {
        $tenant = Filament::getTenant();

        return Download::whereHas('build.version.package.githubRepository', function ($query) use ($tenant) {
            $query->where('team_id', $tenant?->id);
        });
    }

    protected function getStats(): array
    {
        $totalDownloads = $this->tenantDownloads()->count();

        $recentDownloads = $this->tenantDownloads()
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        $topPackage = $this->tenantDownloads()
            ->join('synopkg_builds', 'synopkg_builds.id', '=', 'synopkg_downloads.build_id')
            ->join('synopkg_versions', 'synopkg_versions.id', '=', 'synopkg_builds.version_id')
            ->join('synopkg_packages', 'synopkg_packages.id', '=', 'synopkg_versions.package_id')
            ->selectRaw('synopkg_packages.name as name, count(*) as downloads')
            ->groupBy('synopkg_packages.name')
            ->orderByDesc('downloads')
            ->first();

        $topArchitecture = $this->tenantDownloads()
            ->join('synopkg_architectures', 'synopkg_architectures.id', '=', 'synopkg_downloads.architecture_id')
            ->selectRaw('synopkg_architectures.code as code, count(*) as downloads')
            ->groupBy('synopkg_architectures.code')
            ->orderByDesc('downloads')
            ->first();

        return [
            Stat::make('Total Downloads', $totalDownloads)
                ->description('All-time')
                ->color('primary'),

            Stat::make('Downloads (30 Days)', $recentDownloads)
                ->description('Last 30 days')
                ->color('success'),

            Stat::make('Most Downloaded Package', $topPackage?->name ?? '—')
                ->description($topPackage ? "{$topPackage->downloads} downloads" : 'No downloads yet')
                ->color('warning'),

            Stat::make('Top Architecture', $topArchitecture?->code ?? '—')
                ->description($topArchitecture ? "{$topArchitecture->downloads} downloads" : 'No downloads yet')
                ->color('gray'),
        ];
    }
}
