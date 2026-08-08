<?php

namespace Deployer;

use RuntimeException;

/**
 * Guards against two different scope values silently colliding on the same
 * derived slug (scopeSlug() is collision-resistant, not collision-free).
 * Claims the scope the same way a lock claims exclusive access: writes/checks
 * a small ownership marker recording the raw scope value that first claimed
 * it. If a later deploy under the same slug carries a different raw scope
 * value, that's a real collision - refuse instead of silently reusing (and
 * corrupting) the other scope's live preview.
 *
 * Runs after deploy:release, once {{deploy_path}} exists remotely - on a
 * brand-new preview, deploy_path's parent directory isn't provisioned until
 * a downstream task (e.g. subdomain creation) runs at that same point in the
 * pipeline, so this can't run any earlier than deploy:release without
 * failing to write the marker at all.
 */
desc('Guard against two different scopes colliding on the same preview slug');
task('deploy:scope_guard', function () {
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

after('deploy:release', 'deploy:scope_guard');
