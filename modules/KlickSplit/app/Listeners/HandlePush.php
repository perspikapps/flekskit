<?php

namespace Modules\KlickSplit\Listeners;

use Illuminate\Database\Eloquent\Builder;
use Modules\KlickSplit\Actions\DispatchSync;
use Modules\KlickSplit\Actions\ResolveAffectedMappings;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;
use Perspikapps\LaravelGithubApp\Events\GithubPushEvent;

/**
 * Splits the affected mappings of every registered monorepo receiving a push
 * on its branch (when auto-split is on) or a tag (when tag split is on).
 */
class HandlePush
{
    public function handle(GithubPushEvent $event): void
    {
        $payload = $event->payload;
        $ref = (string) ($payload['ref'] ?? '');
        $fullName = $payload['repository']['full_name'] ?? null;

        if (! $fullName || ($payload['deleted'] ?? false)) {
            return;
        }

        $isTag = str_starts_with($ref, 'refs/tags/');

        Monorepo::query()
            ->where('enabled', true)
            ->whereHas('repository', fn (Builder $query) => $query->where('full_name', $fullName))
            ->get()
            ->each(function (Monorepo $monorepo) use ($payload, $ref, $isTag) {
                if ($isTag && $monorepo->split_tags) {
                    $mappings = $monorepo->mappings()->where('enabled', true)->get()
                        ->filter(fn (Mapping $mapping) => $mapping->direction->splits());
                    $trigger = Trigger::Tag;
                } elseif ($ref === "refs/heads/{$monorepo->branch}" && $monorepo->auto_split) {
                    $mappings = app(ResolveAffectedMappings::class)->handle($monorepo, $payload);
                    $trigger = Trigger::Push;
                } else {
                    return;
                }

                foreach ($mappings as $mapping) {
                    app(DispatchSync::class)->handle($mapping, Direction::Split, $trigger, $ref, $payload['after'] ?? null);
                }
            });
    }
}
