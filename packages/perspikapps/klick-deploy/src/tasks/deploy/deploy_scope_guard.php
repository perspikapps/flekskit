<?php

namespace Deployer;

use RuntimeException;

// -----------------------------------------------------------------------------
// @file deploy_scope_guard.php
// @desc Guards against two different scope values silently colliding on the
//       same derived slug (scopeSlug() is collision-resistant, not
//       collision-free). deploy:scope_guard:up claims a scope the same way a
//       lock claims exclusive access, writing an ownership marker recording
//       the raw scope value that first claimed it; deploy:scope_guard:down
//       releases that marker so the slug can be legitimately reused later.
// -----------------------------------------------------------------------------

/**
 * Returns the path of the ownership marker used by both tasks below to
 * claim/release a preview scope slug.
 *
 * Lives one level above {{deploy_path}} so it survives deploy:release's own
 * directory churn (releases/, current symlink, ...) for the lifetime of the
 * scope.
 */
function scopeOwnershipMarker(string $slug): string
{
    return '{{deploy_path}}/../.preview-scope-'.$slug;
}

/**
 * Claims the current scope slug: if a later deploy under the same slug
 * carries a different raw scope value, that's a real collision - refuse
 * instead of silently reusing (and corrupting) the other scope's live
 * preview.
 *
 * Runs after deploy:release, once {{deploy_path}} exists remotely - on a
 * brand-new preview, deploy_path's parent directory isn't provisioned until
 * a downstream task (e.g. subdomain creation) runs at that same point in the
 * pipeline, so this can't run any earlier than deploy:release without
 * failing to write the marker at all.
 */
desc('Guard against two different scopes colliding on the same preview slug');
task('deploy:scope_guard:up', function () {
    $slug = get('scope', null);

    if ($slug === null) {
        return; // Not a scoped (preview) deployment - nothing to guard.
    }

    $source = get('scope_source');
    $marker = scopeOwnershipMarker($slug);

    $existing = trim(run("cat {$marker} 2>/dev/null || true"));

    if ($existing !== '' && $existing !== $source) {
        throw new RuntimeException("Preview scope slug [{$slug}] is already owned by [{$existing}], not [{$source}]. Refusing to reuse its alias/deploy_path/database - this would silently collide two unrelated scopes' previews. If [{$existing}] is stale, tear it down first.");
    }

    run("printf '%s' ".escapeshellarg($source)." > {$marker}");
});

after('deploy:release', 'deploy:scope_guard:up');

/**
 * Releases the ownership marker claimed by deploy:scope_guard:up, so the
 * scope slug can be legitimately reused by a future deploy of the same (or a
 * colliding) scope value without tripping a false collision.
 *
 * Deliberately not hooked to Deployer's own deploy:unlock - that fires at
 * the end of every *successful* deploy too (to release deploy:lock for the
 * next one), which would immediately erase a scope's ownership marker the
 * moment its first deploy finished. This only ever runs as part of an
 * explicit teardown, hooked onto deploy:teardown below.
 */
desc('Release the ownership marker for a preview deployment scope (teardown only)');
task('deploy:scope_guard:down', function () {
    $slug = get('scope', null);

    if ($slug === null) {
        return; // Not a scoped (preview) deployment - nothing to release.
    }

    run('rm -f '.scopeOwnershipMarker($slug));
});

after('deploy:teardown', 'deploy:scope_guard:down');
