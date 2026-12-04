const SEMVER_TAG = /^v\d+\.\d+\.\d+(-.+)?$/;

/**
 * Resolves which environment a given branch/tag/event would deploy to,
 * mirroring the conditional order implemented in
 * `actions/list-hosts/action.yml`.
 *
 * Keeping this logic in one place (and documented step-by-step) lets an
 * agent answer "what would deploying branch X actually do?" without having
 * to read and mentally execute the shell conditionals in those two files.
 *
 * @param {object} params
 * @param {string} params.ref Branch or tag name (e.g. "main", "release/2.0", "v1.2.3", "v1.2.3-rc.1", "feature/foo").
 * @param {'push'|'pr_deploy_comment'|'pull_request_ready_for_review'|'workflow_dispatch'} [params.eventType]
 */
export function resolveEnvironment({ ref, eventType = 'push' }) {
    if (!ref || typeof ref !== 'string') {
        throw new Error('`ref` is required (a branch or tag name).');
    }

    // PR-triggered events win over the branch/tag rules (list-hosts guards
    // those against issue_comment/pull_request events).
    if (eventType === 'pr_deploy_comment' || eventType === 'pull_request_ready_for_review') {
        return {
            environment: 'unstable',
            reason: eventType === 'pr_deploy_comment'
                ? 'A `/deploy` comment on a pull request (by an owner, member or collaborator) deploys the PR head to the unstable environment.'
                : 'A pull_request ready_for_review/synchronize event maps to the unstable environment (only if the calling workflow listens to it; the shipped Deploy workflow uses `/deploy` comments instead).',
            deployerCheckout: '<the PR head (refs/pull/<n>/head)>',
            // Only isolated when the workflow passes branch-scope; the shipped
            // Deploy workflow deploys PRs to the shared unstable host.
            isPreview: false,
        };
    }

    if (ref.startsWith('release/')) {
        return {
            environment: 'staging',
            reason: 'Branches under release/* deploy to staging.',
            deployerCheckout: ref,
            isPreview: false,
        };
    }

    if (ref === 'main') {
        return {
            environment: 'production',
            reason: 'The main branch deploys to production.',
            deployerCheckout: ref,
            isPreview: false,
        };
    }

    if (SEMVER_TAG.test(ref)) {
        const isPrerelease = ref.includes('-');

        return {
            environment: isPrerelease ? 'staging' : 'production',
            reason: isPrerelease
                ? 'A pre-release tag (contains "-", e.g. v1.2.3-rc.1) deploys to staging.'
                : 'A stable release tag (vX.Y.Z, no "-" suffix) deploys to production.',
            deployerCheckout: ref,
            isPreview: false,
        };
    }

    if (eventType === 'workflow_dispatch') {
        return {
            environment: null,
            reason: 'workflow_dispatch runs against an arbitrary branch have no automatic environment mapping; the caller must supply `environment` explicitly (e.g. "unstable" for a preview).',
            deployerCheckout: ref,
            isPreview: null,
        };
    }

    return {
        environment: null,
        reason: 'This ref does not match any automatic environment rule (not main, not release/*, not a vX.Y.Z tag, and not a PR `/deploy` comment). Pushing it will not trigger a deploy under the current Deploy workflow triggers.',
        deployerCheckout: null,
        isPreview: false,
    };
}
