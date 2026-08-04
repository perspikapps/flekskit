---
applyTo: '**/package.json,**/composer.json,**/package-lock.json,**/composer.lock'
---

<!-- @format -->

## Lock Coherence

A dependency manifest and its lock file are one unit. Editing `package.json` or `composer.json` without regenerating the lock produces a repository that installs fine locally — because `node_modules/` and `vendor/` are already populated — and then fails in CI, often in a workflow unrelated to the change that broke it.

### Before committing a manifest change

If a commit touches `package.json` or `composer.json`, verify the matching lock file **in the same commit**:

```sh
# npm — same check CI runs, installs nothing and rewrites nothing
npm ci --dry-run --package-lock-only --workspaces --include-workspace-root

# composer — schema, publish-readiness, and lock coherence in one pass
composer validate --strict
```

Drop `--workspaces --include-workspace-root` when the manifest declares no `workspaces`.

If npm reports drift, regenerate and stage the lock file with the manifest:

```sh
npm install --package-lock-only     # updates package-lock.json only
```

If composer reports drift under "# Lock file errors", regenerate the lock the same way:

```sh
composer update --lock              # updates composer.lock only
```

Any other composer finding (a "# General warnings"/"# Publish errors" bullet — missing `license`, missing `description`, an unbound version constraint) is a manifest problem, not a lock problem: fix `composer.json` itself, there is nothing to regenerate.

### Rules

- **Never hand-edit a lock file.** Regenerate it with the tool that owns it.
- **Never commit a manifest change without its lock change.** The two belong in the same commit, so a bisect never lands on a state that cannot install.
- **Adding a workspace counts as a manifest change** — a new entry under `modules/*` or `packages/*/*` changes the root lock even when the root `package.json` is untouched.
- **Check the regenerated diff before staging.** It should contain only the packages your change implies: no unrelated version bumps and no removals. If the diff is large, npm or composer resolved more than you asked for — investigate rather than committing it.
- This does not override [Minimal Changes Discipline](general.instructions.md): a lock file is still only touched when the task's own manifest change requires it, never as a drive-by refresh.

CI enforces the same check on every pull request via `tomgrv/actions/check-lock` (workflow: `.github/workflows/validate-pr-lock.yml`), which reports drift as an inline review annotation.
