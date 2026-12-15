<?php

namespace Modules\KlickSplit\Actions;

use Illuminate\Validation\ValidationException;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * SaveMapping Action
 *
 * Creates or updates the mapping of a monorepo sub-directory to its target
 * repository. Paths are normalised and must be relative, free of `..`, and
 * must not overlap another mapping of the same monorepo.
 */
class SaveMapping
{
    /**
     * @param  Monorepo  $monorepo  Monorepo the mapping belongs to.
     * @param  array{path: string, target_repository_id: int, target_branch?: string, direction?: Direction|string, exclude_paths?: array<int, string>|null, enabled?: bool}  $data
     * @param  Mapping|null  $mapping  Existing mapping to update, or null to create one.
     *
     * @throws ValidationException
     */
    public function handle(Monorepo $monorepo, array $data, ?Mapping $mapping = null): Mapping
    {
        $path = trim(str_replace('\\', '/', (string) $data['path']), '/');

        if ($path === '' || str_starts_with((string) $data['path'], '/') || in_array('..', explode('/', $path), true)) {
            throw ValidationException::withMessages(['path' => 'The path must be a relative sub-directory without "..".']);
        }

        $overlapping = $monorepo->mappings()
            ->when($mapping, fn ($query) => $query->whereKeyNot($mapping->id))
            ->pluck('path')
            ->first(fn (string $other) => $other === $path
                || str_starts_with($path.'/', $other.'/')
                || str_starts_with($other.'/', $path.'/'));

        if ($overlapping !== null) {
            throw ValidationException::withMessages(['path' => "The path overlaps the existing mapping \"{$overlapping}\"."]);
        }

        $target = GithubRepository::find($data['target_repository_id']);

        if (! $target?->installation) {
            throw ValidationException::withMessages([
                'target_repository_id' => 'The target repository is not reachable through a GitHub App installation.',
            ]);
        }

        if ($target->full_name === $monorepo->repository?->full_name) {
            throw ValidationException::withMessages(['target_repository_id' => 'The target must differ from the monorepo.']);
        }

        $mapping ??= new Mapping(['monorepo_id' => $monorepo->id]);

        $mapping->fill([
            'path' => $path,
            'target_repository_id' => $target->id,
            'target_branch' => $data['target_branch'] ?? $mapping->target_branch ?? 'main',
            'direction' => $data['direction'] ?? $mapping->direction ?? Direction::Both,
            'exclude_paths' => array_key_exists('exclude_paths', $data)
                ? array_values(array_filter($data['exclude_paths'] ?? []))
                : ($mapping->exclude_paths ?? ['.*']),
            'enabled' => $data['enabled'] ?? $mapping->enabled ?? true,
        ])->save();

        return $mapping;
    }
}
