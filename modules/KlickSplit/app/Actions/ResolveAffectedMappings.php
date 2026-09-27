<?php

namespace Modules\KlickSplit\Actions;

use Illuminate\Support\Collection;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;

/**
 * ResolveAffectedMappings Action
 *
 * Selects the enabled split mappings of a monorepo touched by a push.
 *
 * Changed files come from the push payload commits. When the payload cannot be
 * trusted to list every change (forced push, no commits, or GitHub's 2048
 * commit cap), every split mapping is returned; runs whose content did not
 * change end as no-ops.
 */
class ResolveAffectedMappings
{
    /**
     * GitHub truncates the `commits` array of push payloads at this size.
     */
    public const PAYLOAD_COMMIT_LIMIT = 2048;

    /**
     * @param  Monorepo  $monorepo  The pushed monorepo.
     * @param  array<string, mixed>  $payload  Decoded `push` webhook payload.
     * @return Collection<int, Mapping>
     */
    public function handle(Monorepo $monorepo, array $payload): Collection
    {
        $mappings = $monorepo->mappings()
            ->where('enabled', true)
            ->get()
            ->filter(fn (Mapping $mapping) => $mapping->direction->splits())
            ->values();

        $commits = $payload['commits'] ?? [];

        if (($payload['forced'] ?? false) || $commits === [] || count($commits) >= self::PAYLOAD_COMMIT_LIMIT) {
            return $mappings;
        }

        $files = collect($commits)
            ->flatMap(fn (array $commit) => array_merge(
                $commit['added'] ?? [],
                $commit['modified'] ?? [],
                $commit['removed'] ?? [],
            ))
            ->unique();

        return $mappings
            ->filter(fn (Mapping $mapping) => $files->contains(fn (string $file) => $mapping->covers($file)))
            ->values();
    }
}
