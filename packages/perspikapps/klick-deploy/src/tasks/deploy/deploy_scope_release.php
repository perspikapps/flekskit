<?php

namespace Deployer;

/**
 * Releases the ownership marker claimed by deploy:scope_guard, so the scope
 * slug can be legitimately reused by a future deploy of the same (or a
 * colliding) scope value without tripping a false collision.
 *
 * Deliberately not hooked to Deployer's own deploy:unlock - that fires at
 * the end of every *successful* deploy too (to release deploy:lock for the
 * next one), which would immediately erase a scope's ownership marker the
 * moment its first deploy finished. This is only ever meant to run as part
 * of an explicit teardown, so callers (e.g. deploy:teardown) invoke it
 * directly instead.
 */
desc('Release the ownership marker for a preview deployment scope (teardown only)');
task('deploy:scope_release', function () {
    $slug = get('scope', null);

    if ($slug === null) {
        return; // Not a scoped (preview) deployment - nothing to release.
    }

    run('rm -f '.scopeOwnershipMarker($slug));
});
