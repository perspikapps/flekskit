---
name: klick-deploy
description: 'Use whenever working with klick-deploy: packages/perspikapps/klick-deploy, deploy.yml, deployer.org recipes, the actions/list-hosts, actions/deploy, actions/unlock, actions/teardown, or actions/run-deployer composite GitHub Actions, cPanel provisioning tasks (subdomain/database/mail), per-branch preview deployments (--branch-scope), or the klick-deploy MCP server. Covers reading/editing deploy.yml host definitions, adding or changing Deployer tasks under src/tasks, changing the Deploy/Teardown GitHub workflows, and answering questions like "what environment does branch X deploy to" or "what would tearing down this PR remove". Do not use for general Laravel deployment questions unrelated to this package, or for unrelated GitHub Actions work (use feature-github-actions for that).'
license: MIT
---

<!-- @format -->

# klick-deploy

`packages/perspikapps/klick-deploy` is a [Deployer](https://deployer.org) recipe + a set of composite GitHub Actions that deploy this monorepo (and any consumer of the package) to cPanel and non-cPanel hosts, driven by a `deploy.yml` inventory file at the repository root.

Read `packages/perspikapps/klick-deploy/readme.md` for the full host/secrets configuration format before editing `deploy.yml`.

## Architecture at a glance

- **`deploy.yml`** (repo root) — the inventory: `hosts:` map of alias → `{hostname, labels, deploy_path, remote_user, branch, modules, secrets}`. `labels` (`env`, `type`, `db`, `mail`, `name`, `runner`, …) drive both host *selection* (via `selector` strings like `env=production&type=cpanel`) and *task gating* (Deployer's `->select('type=cpanel&db=mysql')`).
- **`src/tasks/*.php`** — Deployer recipe, loaded via `src/main.php`. `cpanel/*.php` holds cPanel-specific UAPI provisioning (subdomain, database, mail, htaccess, writable mode).
- **`actions/*/action.yml`** — composite GitHub Actions: `list-hosts` (parses `deploy.yml` + a selector into a JSON matrix via `selector.awk`), `run-deployer` (installs Deployer + SSH key, resolves what to check out from the triggering event, runs `dep <command>`), `deploy` (GitVersion + `run-deployer dep=deploy`), `unlock` (`run-deployer dep=deploy:unlock`), `teardown` (`run-deployer dep=cpanel:teardown`).
- **`.github/workflows/deploy.yml`** and **`deploy-teardown.yml`** (and their generic templates under `dist/.github/workflows/`) wire triggers (push to `main`/`release/*`, tags, PR `review_requested`, `workflow_dispatch`, PR `closed`) to those actions.

## Environment resolution (memorize this order)

Both `actions/list-hosts` and `actions/run-deployer` resolve environment/checkout-ref from the triggering event in this exact order — a branch/tag only ever matches the first rule below that applies:

1. `pull_request` `review_requested` → **unstable**, checks out the exact reviewed commit SHA, and is always deployed as an isolated **per-branch preview** (see below).
2. Branch under `release/*` → **staging**, checks out the branch.
3. Branch `main` → **production**, checks out the branch.
4. Tag `vX.Y.Z-<suffix>` (contains `-`) → **staging**.
5. Tag `vX.Y.Z` (no `-` suffix) → **production**.
6. Anything else (arbitrary branch push, or `workflow_dispatch` with no matching ref) → no automatic environment; the caller must pass `environment` explicitly. For `dep=deploy` specifically, the ref itself still becomes `--branch=<ref>` as a fallback so a `workflow_dispatch` run against a feature branch deploys *that* branch instead of silently deploying nothing.

Use the MCP tool `resolve_environment` instead of re-deriving this by hand.

## Per-branch preview deployments (`--branch-scope`)

A PR's `review_requested` deploy is **not** a single shared "alpha" host — each branch gets an isolated preview so concurrent PRs never collide:

- `actions/run-deployer` forwards the PR's head branch as `--branch-scope=<branch>` to `dep`.
- `src/tasks/deploy/deploy_branch_scope.php` is host-type-agnostic — it lives alongside the other generic `deploy:*` lifecycle tasks, not under `cpanel/`, and none of its tasks `select()` on a host type. Its `deploy:branch_scope` task (hooked `before('deploy:info', …)`, i.e. it runs before anything else) rewrites `alias` and `deploy_path` by appending a deterministic slug (`branchScopeSlug()` in `src/tasks/helpers.php`: sanitized, truncated, plus a short hash for collision-safety) derived from the branch name. Example: base alias `taskadabra-alpha.perspikapps.fr` + branch `feature/foo-bar` → `taskadabra-alpha-feature-fo-c6c1d9.perspikapps.fr`.
- `src/tasks/helpers.php`'s `databaseScopeSlug()` suffixes the database/user name with the same scope, and hard-fails (rather than silently truncating) if the result would exceed cPanel's 64-character limit. `getRootDomain()`/`getSubDomain()` (also in `helpers.php`) are the generic FQDN-splitting helpers both branch scoping and cPanel's own subdomain provisioning share.
- The alias override happens before `deploy:info`, so *everything* downstream (subdomain creation, database, mail account, `APP_URL`, crontab identifiers) automatically uses the scoped values — no other task needed changes.
- **Enforced, not just documented**: `applyBranchScopeOverrides()` refuses to run against any host whose `env` label isn't unstable (substring match — matches `unstable`, `unstable-fr`, etc.), refuses a resulting DNS label over 63 characters, and is idempotent (re-applying the same branch is a no-op; a different branch on top of an already-scoped host throws instead of compounding the suffix).
- **Collision guard**: `deploy:branch_scope_guard` (runs after `deploy:release`, once `deploy_path` exists) writes/checks a remote ownership marker recording the raw branch name that first claimed a scope slug. Since `branchScopeSlug()` is collision-resistant rather than collision-free, this catches the case where two different branches would otherwise hash to the same scope and silently share one preview's subdomain/db/files. Deliberately *not* wired to Deployer's own `deploy:lock`/`deploy:unlock` (that fires at the end of every successful deploy, which would erase the marker immediately) — release is a separate `deploy:branch_scope_release` task that only `cpanel:teardown` invokes explicitly, keeping cPanel-specific teardown code fully unaware of the marker's existence or naming scheme.
- **Orphan reconciliation**: `.github/workflows/deploy-reconcile.yml` runs daily (and on `workflow_dispatch`), walking every `deploy/<host>-pr<N>` tag (created on each successful preview deploy) and tearing down any whose PR is closed or merged — using the PR's *recorded* head branch, not whatever ref happens to be checked out. Covers teardown failures and branches renamed mid-PR, which the `pull_request: closed` trigger alone would miss. Tag-to-PR-status matching is generic, reusable infrastructure — `packages/tomgrv/actions/find-tags-by-pr-status` — not klick-deploy-specific; this workflow just supplies its own tag pattern/status as inputs.

Use the MCP tool `preview_branch_scope` to see the exact alias/deploy_path/database a branch would produce, without touching cPanel.

## Teardown

`.github/workflows/deploy-teardown.yml` fires on `pull_request: closed` and calls `actions/teardown` → `dep cpanel:teardown --branch-scope=<branch>` (`src/tasks/cpanel/cpanel_teardown.php`), which:

- **Refuses to run without `--branch-scope`** — this is the safety guard that makes it impossible to point teardown at a real (non-preview) host.
- Removes the subdomain, database + user (if `db=mysql`), mail account (if `mail=smtp`), and the scoped `deploy_path` directory tree.
- Tolerates missing resources (warns, doesn't fail) — teardown must be idempotent since the PR may never have been deployed, or may already be torn down.

## Working in this package

- New Deployer tasks go in `src/tasks/` (or `src/tasks/cpanel/` for cPanel-specific UAPI calls) and must be `require_once`'d from `src/tasks/cpanel.php` or `src/main.php`.
- Tests for this package live under its own `tests/Unit/KlickDeploy*Test.php`, like any other FleksKit package. The root `phpunit.xml` has a `KlickDeploy` testsuite entry pointing at `packages/perspikapps/klick-deploy/tests` so the monorepo's test runner still picks them up — keep that entry in sync if the package's test directory layout changes. Pure, host-independent functions (`branchScopeSlug()`, `resolveHostSecrets()`, `normalizeEnvFileValue()`, …) are the ones worth unit testing directly; anything that calls Deployer's `get()`/`set()`/`currentHost()` needs a real Deployer run to exercise meaningfully.
- When editing `actions/*/action.yml`, validate YAML syntax (`python3 -c "import yaml; yaml.safe_load(open('path'))"`) — there's no CI linter for composite action YAML in this repo.
- Editing `dist/.github/workflows/*.yml`? Those are the generic templates this package recommends other consumers copy into their own `.github/workflows/`; the real, secret-wired versions live at the repository root (`.github/workflows/deploy.yml`, `deploy-teardown.yml`, `unlock.yml`, `clean.yml`). Keep both in sync when changing shared behavior (triggers, inputs, concurrency keys).
- Use the `feature-github-actions` skill for general composite-action authoring conventions; this skill is about klick-deploy's specific behavior.

## The MCP server

`packages/perspikapps/klick-deploy/mcp/` ships a stdio MCP server (see its `README.md` for setup) exposing:

- `list_hosts`, `validate_deploy_config` — read `deploy.yml`.
- `resolve_environment` — answers "what would deploying branch X do?" without re-deriving the rules above by hand.
- `preview_branch_scope` — answers "what alias/deploy_path/database would a preview of branch X on host Y use?" by shelling out to the real PHP (`branchScopeSlug`/`getRootDomain`/`getSubDomain`), never a re-implementation that could drift.
- `trigger_deploy` — dispatches the real `deploy.yml` GitHub Actions workflow. **This is a write action against production infrastructure** (uses the target repo's SSH secrets) — confirm branch/environment/selector with the user before calling it, same as any other risky action.
- `get_deploy_status` — polls a workflow run's status/conclusion.

Typical agent flow for "what will happen if I open this PR for review" or "deploy branch X to staging":

1. `resolve_environment` to confirm the environment/checkout the trigger would use.
2. `preview_branch_scope` (for `unstable`/preview cases) to show the exact host that will be created.
3. Only after the user confirms: `trigger_deploy`, then `get_deploy_status` to report back.
