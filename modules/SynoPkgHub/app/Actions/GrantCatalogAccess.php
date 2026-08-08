<?php

namespace Modules\SynoPkgHub\Actions;

use InvalidArgumentException;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * GrantCatalogAccess Action
 *
 * Shares read-only visibility of a repository's catalog with another team.
 * Idempotent per (repository, granted team): re-granting a previously
 * revoked share re-enables the existing record instead of duplicating it.
 */
class GrantCatalogAccess
{
    public function handle(PackageGitRepository $repository, int $grantedTeamId, ?int $grantedByUserId = null): CatalogGrant
    {
        if ($grantedTeamId === $repository->team_id) {
            throw new InvalidArgumentException('A repository cannot be granted to its own owning team.');
        }

        return CatalogGrant::updateOrCreate(
            ['package_git_repository_id' => $repository->id, 'granted_team_id' => $grantedTeamId],
            ['granted_by_user_id' => $grantedByUserId, 'enabled' => true],
        );
    }
}
