<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Collection;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;

/**
 * GetTeamCatalog
 *
 * Resolves the Synology catalog for a specific team by returning each package's
 * highest semver non-missing version (i.e. the highest upstream_version that has
 * at least one active build).
 *
 * Returns the package list in a format compatible with the Synology DSM catalog.
 */
class GetTeamCatalog
{
    /**
     * Execute the action and return the formatted catalog package list.
     *
     * @param  int  $teamId  The team whose packages should be included.
     * @return Collection<int, array<string, mixed>>
     */
    public function handle(int $teamId): Collection
    {
        $packages = Package::where('team_id', $teamId)
            ->with(['versions' => function ($query) {
                $query->whereHas('builds', fn ($q) => $q->where('active', true));
            }, 'versions.builds' => function ($query) {
                $query->where('active', true);
            }])
            ->get();

        return $packages
            ->map(function (Package $package) {
                $latestVersion = $this->resolveHighestSemverVersion($package->versions);

                if ($latestVersion === null) {
                    return null;
                }

                $build = $latestVersion->builds->first();

                return [
                    'package' => $package->package,
                    'version' => $latestVersion->upstream_version,
                    'dname' => $package->name,
                    'desc' => $package->description,
                    'url' => $build->path,
                    'md5' => $build->checksum,
                    'changelog' => $latestVersion->changelog ?? '',
                    'maintainer' => $latestVersion->maintainer ?? '',
                    'maintainer_url' => $latestVersion->maintainer_url ?? '',
                    'distributor' => $latestVersion->distributor ?? '',
                    'distributor_url' => $latestVersion->distributor_url ?? '',
                    'license' => $latestVersion->license ?? '',
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Find the version with the highest upstream_version using semver comparison.
     *
     * Only considers versions that have at least one active build (non-missing).
     *
     * @param  Collection<int, Version>  $versions
     */
    private function resolveHighestSemverVersion(Collection $versions): ?Version
    {
        if ($versions->isEmpty()) {
            return null;
        }

        return $versions
            ->sort(fn (Version $a, Version $b) => version_compare($b->upstream_version, $a->upstream_version))
            ->first();
    }
}
