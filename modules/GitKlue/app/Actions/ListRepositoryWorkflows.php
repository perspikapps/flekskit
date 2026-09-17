<?php

/**
 * ListRepositoryWorkflows Action
 *
 * @description Lists a repository's GitHub Actions workflows for the Pro
 *              workflow toolbar. The Pro entitlement is re-checked here, not
 *              merely in the view.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Support\GithubUserClient;

class ListRepositoryWorkflows
{
    public function __construct(
        private readonly AuthorizeRepositoryAccess $authorize,
        private readonly ResolveUserTier $resolveUserTier,
    ) {}

    /**
     * Fetch the repository's workflows.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     * @return Collection<int, array<string, mixed>>
     *
     * @throws FeatureNotAvailable When the user does not hold Pro
     */
    public function handle(User $user, string $owner, string $name): Collection
    {
        $tier = $this->resolveUserTier->handle($user);

        if (! $tier->canDispatchWorkflows()) {
            throw new FeatureNotAvailable('Workflow toolbar', $tier, Tier::Pro);
        }

        $this->authorize->handle($user, $owner, $name, $tier);

        $response = GithubUserClient::for($user)->get("/repos/{$owner}/{$name}/actions/workflows", [
            'per_page' => (int) config('gitklue.github.per_page', 100),
        ]);

        return collect($response['workflows'] ?? [])
            ->map(fn (array $workflow) => [
                'id' => $workflow['id'] ?? null,
                'name' => $workflow['name'] ?? null,
                'path' => $workflow['path'] ?? null,
                'state' => $workflow['state'] ?? null,
                'html_url' => $workflow['html_url'] ?? null,
            ])
            ->values();
    }
}
