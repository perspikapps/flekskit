<?php

/**
 * AddRepository Action
 *
 * @description Connects a GitHub repository to a user's GitKlue account. The
 *              user's first repository is granted free; subsequent ones are
 *              recorded locked until purchased, unless the user holds Pro, which
 *              bypasses the slot limit and unlocks on connection.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Models\Repo;

class AddRepository
{
    public function __construct(private readonly ResolveUserTier $resolveUserTier) {}

    /**
     * Connect a repository, deciding its unlock state from the user's tier.
     *
     * @param  User  $user  The owner of the connection
     * @param  string  $owner  GitHub repository owner (user or org login)
     * @param  string  $name  GitHub repository name
     * @param  array<string, mixed>  $attributes  Optional metadata from the GitHub API
     */
    public function handle(User $user, string $owner, string $name, array $attributes = []): Repo
    {
        $existing = Repo::query()
            ->ownedBy($user)
            ->where('owner', $owner)
            ->where('name', $name)
            ->first();

        if ($existing) {
            $existing->fill($this->metadata($attributes))->save();

            return $existing;
        }

        $tier = $this->resolveUserTier->handle($user);
        $freeSlots = (int) config('gitklue.free_repo_slots', 1);
        $usedFreeSlots = Repo::query()->ownedBy($user)->where('is_first_free', true)->count();

        return Repo::create(array_merge($this->metadata($attributes), [
            'user_id' => $user->getKey(),
            'owner' => $owner,
            'name' => $name,
            'is_first_free' => $usedFreeSlots < $freeSlots,
            // Pro has unlimited repositories, so a connection is immediately usable.
            'paid' => $tier->hasUnlimitedRepos(),
        ]));
    }

    /**
     * Extract the repository metadata GitKlue keeps locally.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function metadata(array $attributes): array
    {
        return array_filter([
            'github_id' => $attributes['id'] ?? null,
            'default_branch' => $attributes['default_branch'] ?? null,
            'is_private' => $attributes['private'] ?? null,
        ], fn ($value) => $value !== null);
    }
}
