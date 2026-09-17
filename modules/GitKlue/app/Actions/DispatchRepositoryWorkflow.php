<?php

/**
 * DispatchRepositoryWorkflow Action
 *
 * @description Triggers a manual GitHub Actions workflow run from the Pro
 *              toolbar. Requires the `workflow` OAuth scope on the user's
 *              connection and re-checks the Pro entitlement before dispatching.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Support\GithubUserClient;

class DispatchRepositoryWorkflow
{
    public function __construct(
        private readonly AuthorizeRepositoryAccess $authorize,
        private readonly ResolveUserTier $resolveUserTier,
    ) {}

    /**
     * Dispatch a workflow run on a branch.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     * @param  int|string  $workflowId  Workflow id or file name
     * @param  string  $ref  Branch or tag to run against
     * @param  array<string, mixed>  $inputs  `workflow_dispatch` inputs
     *
     * @throws FeatureNotAvailable When the user does not hold Pro
     */
    public function handle(User $user, string $owner, string $name, int|string $workflowId, string $ref, array $inputs = []): bool
    {
        $tier = $this->resolveUserTier->handle($user);

        if (! $tier->canDispatchWorkflows()) {
            throw new FeatureNotAvailable('Workflow dispatch', $tier, Tier::Pro);
        }

        $this->authorize->handle($user, $owner, $name, $tier);

        GithubUserClient::for($user)->post(
            "/repos/{$owner}/{$name}/actions/workflows/{$workflowId}/dispatches",
            array_filter([
                'ref' => $ref,
                'inputs' => $inputs ?: null,
            ])
        );

        return true;
    }
}
