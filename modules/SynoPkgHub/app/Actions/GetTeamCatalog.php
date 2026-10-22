<?php

namespace Modules\SynoPkgHub\Actions;

use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Language;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;

/**
 * GetTeamCatalog Action
 *
 * Builds the Synology DSM Package Center catalog feed payload for a single
 * team. Only active builds matching the requesting NAS's architecture and
 * firmware are included.
 */
class GetTeamCatalog
{
    /**
     * @return array{packages: array<int, array<string, mixed>>, keyrings: array<int, mixed>}
     */
    public function handle(
        int $teamId,
        string $rawToken,
        string $arch,
        int $build,
        string $languageCode,
        bool $beta = false
    ): array {
        $firmware = Firmware::where('build', '<=', $build)->orderByDesc('build')->first();
        $language = Language::where('code', $languageCode)->first();

        $packages = Package::query()
            ->whereHas('githubRepository', fn ($q) => $q->visibleForTeam($teamId))
            ->with(['versions.builds.architectures', 'versions.builds.firmware', 'versions.descriptions', 'versions.displayNames'])
            ->get();

        $transformed = [];

        foreach ($packages as $package) {
            $match = $this->findMatchingVersionAndBuild($package, $arch, $firmware, $beta);

            if (! $match) {
                continue;
            }

            [$version, $matchedBuild] = $match;

            $transformed[] = [
                // spk_package/spk_version come from the .spk's own INFO
                // manifest - the identity DSM actually tracks installs and
                // upgrades by. Fall back to the pre-extraction values for
                // rows imported before this column existed.
                'package' => $package->spk_package ?? $package->package,
                'version' => $version->spk_version ?? $version->upstream_version,
                'dname' => $version->displayNames->firstWhere('language_id', $language?->id)?->display_name ?? $package->name,
                'desc' => $version->descriptions->firstWhere('language_id', $language?->id)?->description ?? $package->description,
                'changelog' => $version->changelog,
                'maintainer' => $version->maintainer,
                'maintainer_url' => $version->maintainer_url,
                'distributor' => $version->distributor,
                'distributor_url' => $version->distributor_url,
                'license' => $version->license,
                'beta' => $version->beta,
                'md5' => $matchedBuild->checksum,
                'size' => $matchedBuild->size,
                'link' => route('synopkghub.synopkg.download', [
                    'token' => $rawToken,
                    'build' => $matchedBuild->id,
                ]),
            ];
        }

        return [
            'packages' => $transformed,
            'keyrings' => [],
        ];
    }

    /**
     * Find the newest version of a package that has an active build matching
     * the requested architecture, firmware and beta channel.
     *
     * @return array{0: Version, 1: Build}|null
     */
    private function findMatchingVersionAndBuild(Package $package, string $arch, ?Firmware $firmware, bool $beta): ?array
    {
        $versions = $package->versions->sortByDesc('upstream_version');

        foreach ($versions as $version) {
            if ($version->beta !== $beta) {
                continue;
            }

            foreach ($version->builds as $candidate) {
                // servable = status is Ready (its .spk actually downloaded
                // and parsed) AND active - a build whose extraction failed
                // must never be advertised, even if `active` is still true.
                if (! $candidate->servable) {
                    continue;
                }

                if ($firmware && $candidate->firmware && $candidate->firmware->build > $firmware->build) {
                    continue;
                }

                // A build declaring "noarch" (per the .spk's own INFO `arch`
                // key) runs on every platform, same as SSpkS itself matches
                // (github.com/jdel/sspks): `in_array($arch, ...) ||
                // in_array('noarch', ...)`.
                if (! $candidate->architectures->contains('code', $arch)
                    && ! $candidate->architectures->contains('code', 'noarch')) {
                    continue;
                }

                return [$version, $candidate];
            }
        }

        return null;
    }
}
