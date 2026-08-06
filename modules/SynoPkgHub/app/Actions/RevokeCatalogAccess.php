<?php

namespace Modules\SynoPkgHub\Actions;

use Modules\SynoPkgHub\Models\CatalogGrant;

/**
 * RevokeCatalogAccess Action
 *
 * Disables a catalog grant. The record is kept (not deleted) to preserve
 * an audit trail of who previously had access, mirroring the
 * laravel-github-app package's GithubAppVisibility revocation semantics.
 */
class RevokeCatalogAccess
{
    public function handle(CatalogGrant $grant): CatalogGrant
    {
        $grant->update(['enabled' => false]);

        return $grant;
    }
}
