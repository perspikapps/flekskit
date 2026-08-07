<?php

namespace Modules\SynoPkgHub\Actions;

/**
 * BuildCatalogAccessLink Action
 *
 * Builds the Synology DSM Package Center catalog URL for a plaintext
 * catalog token, ready to be pasted into a NAS's Package Sources settings.
 */
class BuildCatalogAccessLink
{
    public function handle(string $plainToken): string
    {
        return route('synopkghub.synopkg.catalog', ['token' => $plainToken]);
    }
}
