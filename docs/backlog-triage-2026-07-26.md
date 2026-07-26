<!-- @format -->

# Backlog triage — 2026-07-26

Audit of every open issue and pull request against `develop` at `836625d`.

Each item is placed in exactly one bucket, with the evidence that put it there.
Claims of "already done" cite a `file:line` on `develop` or a passing test — none
are from memory.

| Bucket        | Meaning                                                     | Action                                    |
| ------------- | ----------------------------------------------------------- | ----------------------------------------- |
| `DONE`        | Acceptance criteria demonstrably met on `develop`           | Close with evidence                       |
| `PARTIAL`     | Some criteria met                                            | Keep open, narrow the body to the remainder |
| `OPEN`        | Genuinely outstanding                                        | Keep; correct the body if it mis-describes the code |
| `SUPERSEDED`  | Replaced by another issue, PR, or design decision            | Close, cross-link                         |
| `DIVERGED`    | Code and issue disagree on intent                            | Keep open, product decision needed        |
| `STALE`       | Old, unverified against code, needs an owner call            | Keep, ask                                 |

---

## Summary

- **45 open issues, 9 open PRs.**
- **7 items can be closed now**: issues #143, #145, #152, #73; PRs #90, #57, #158.
- **3 PRs carry unlanded, still-valid fixes** and merge cleanly or near-cleanly:
  #47, #46, #131.
- **2 issue bodies actively mis-describe the code** and will mislead whoever picks
  them up: #142 (names a function that does not exist) and #140 (specifies a
  contract the code deliberately does not implement).
- **1 security finding surfaced during the audit** that no open issue tracks:
  the SynoPkgHub GitHub App is over-privileged in config (see
  [New findings](#new-findings-not-tracked-by-any-open-issue)).

---

## SynoPkgHub — catalog & token epic

The token redesign landed on `develop` via `970cb5a`, `2342f3f`, `d76a768`,
without the tracking issues being updated. Roughly half this epic is finished.

| Issue                                        | Bucket       | Evidence                                                                                                                                                                                                                                                        |
| -------------------------------------------- | ------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| #145 scope `CatalogTokenResource` to tenant  | `DONE`       | `CatalogTokenResource.php:65,70` set `$isScopedToTenant = true` + `$tenantOwnershipRelationshipName = 'team'`; `getEloquentQuery():76-85` adds the owner/member split. Asserted by `CatalogTokenResourceTest.php:13` (owner sees all) and `:27` (member sees own). |
| #143 normalize build path to absolute URL    | `SUPERSEDED` | The catalog no longer emits a storage `path`. `GetTeamCatalog.php:63-66` emits `link => route('synopkghub.synopkg.download', …)` — already absolute — and that route redirects to `Build->url`, the GitHub `browser_download_url` (`CatalogController.php:70`, migration `2026_05_14_000002`). `Storage::url()` has nothing left to wrap. |
| #149 unique token value, non-unique label    | `PARTIAL`    | Constraint is in place: `2026_06_27_000003_create_synopkg_catalog_tokens_table.php:26` has `token_hash`→`unique()`, `name` left non-unique. `generateToken()`/`hashToken()` at `CatalogToken.php:100-113`. **Missing**: the two tests the AC asks for — duplicate `token_hash` raising an integrity error, and two same-label tokens coexisting. |
| #138 token reveal UX                         | `PARTIAL`    | Done: label required, `user_id` always set (`CatalogTokenResource.php:172`), plaintext shown once and only the hash persisted (asserted by `CatalogTokenResourceTest.php:44`), label non-unique. **Missing**: the AC's inline reveal — the plaintext is delivered as a persistent Filament `Notification` (`CatalogTokenResource.php:179-184`), not rendered inline on the list page, and there is no copy-to-clipboard button. |
| #141 configurable rate limiting              | `OPEN`       | Accurate. No throttle middleware on `modules/SynoPkgHub/routes/web.php:25-26`; no `catalog_token_rate_limit` key in `modules/SynoPkgHub/config/synopkghub.php`.                                                                                                    |
| #159 soft-delete on team delete              | `OPEN`       | Accurate. `Package` has neither the `SoftDeletes` trait nor a `deleted_at` column. `team_id` remains `cascadeOnDelete()` in `2026_06_27_000003:22`, `2025_04_30_000001:21`, `2026_05_14_000006:22`, `2026_05_14_000004:18`.                                        |
| #142 replace `version_compare` with semver   | `OPEN` ⚠     | The **need** is real, the **body is wrong**. There is no `version_compare` call and no `resolveHighestSemverVersion()` anywhere in the module. The actual sort is `$package->versions->sortByDesc('upstream_version')` in `GetTeamCatalog::findMatchingVersionAndBuild()` — a plain lexicographic string sort, which mis-orders `1.10.0` against `1.9.0` before pre-releases even enter the picture. The "existing 16 feature tests" reference is also stale. |
| #140 team-scoped catalog endpoint            | `DIVERGED` ⚠ | **Met**: team-scoped `packages`+`keyrings` JSON (`GetTeamCatalog.php:68-71`); `last_used_at` updated on every successful request (`CatalogController.php:85`); packages with no active build excluded (`GetTeamCatalog.php:88-101`); covered by `CatalogControllerTest.php:53,81,92`. **Diverged**: the AC specifies a `?token=` query param returning **401**; the code uses a path segment `/catalog/{token}` (`routes/web.php:25`) and returns **404** on unknown/revoked tokens — a deliberate choice documented at `CatalogController.php:17-21` ("rather than leaking whether a token exists"). |

**#140 needs your decision.** The 404 behaviour is better security than the 401 the
AC asks for. Either amend the AC to match the code, or say the 401 contract matters
(e.g. because DSM distinguishes them) and the code changes. I have not picked a side.

---

## SynoPkgHub — GitHub App onboarding cluster

`laravel-github-app` was substantially rewritten on `develop`. The model layer is now
`GithubAppInstallation`, `GithubRepository`, `GithubTarget`, `GithubWebhookLog`, and
the event set is `GithubAppEvent`, `GithubAppInstallationUpdatedEvent`,
`GithubReleaseEvent`, `GithubTargetUpdatedEvent`, `GithubWebhookReceivedEvent`. The
older issues in this cluster describe a schema that no longer exists.

| Issue                                   | Bucket    | Evidence                                                                                                                                                                          |
| --------------------------------------- | --------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| #73 connect team's GitHub App           | `SUPERSEDED` | Already carries the `80 duplicate` label; duplicated by #83.                                                                                                                     |
| #87 connected-state gating              | `OPEN`    | No gate found. `PackageGitRepositoryResource.php:90` simply lists `GithubAppRepository` rows, which is empty when disconnected — implicit emptiness, not the "action is blocked" the AC requires. |
| #79 missing-release status + 4h recheck | `PARTIAL` | `missing` boolean exists (`2026_05_14_000003_add_missing_to_synopkg_versions_table.php`). **Missing**: `flagged_at`, the ok/missing/dismissed tri-state, and the scheduled recheck — `modules/SynoPkgHub/app/Console/` holds only `ImportPackageCommand`/`InstallCommand` and nothing schedules a recheck. |
| #82, #83, #84, #85, #86, #88, #89       | `STALE`   | Written against the pre-rewrite package. Each needs re-reading against the current `GithubAppInstallation`/`GithubTarget` model before it can be scored — recommend re-basing these bodies on the new architecture rather than closing them blind. |

---

## klick-deploy epic (#130, US #150–#154)

| Issue                                | Bucket    | Evidence                                                                                                                                                                                                                                                    |
| ------------------------------------ | --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| #152 graceful `.env` handling        | `DONE`    | `set_env.php` throws on empty secret keys (`:73`), invalid `%VAR%` references (`:95,112`), and missing mandatory env vars (`:137`); `touch()`/`setenv()` (`:154,168`) are idempotent; `APP_KEY` is generated only when absent (`:206-207`).                     |
| #150 idempotent deploy on retry      | `PARTIAL` | `set_env` idempotency is covered (above). **Missing** the AC's stale-lock pre-check: `auto_unlock.php` hooks `after('deploy:failed', …)` only, and only when `isUnstable()` — nothing clears a stale lock *before* a retry begins.                              |
| #153 integrate `crypto.php`          | `OPEN`    | `src/tasks/crypto.php` exists but `src/main.php:6-14` does not `require_once` it. The first AC is unmet.                                                                                                                                                       |
| #154 use `tomgrv/actions/setup-php`  | `OPEN`    | `.github/workflows/deploy.yml:48` and `packages/perspikapps/klick-deploy/actions/run-deployer/action.yml:54` both still call `shivammathur/setup-php@v2` directly.                                                                                             |
| #151 abstract provider via `platform` label | `OPEN` | The labels are declared but never read. `deploy.yml` sets `platform: o2switch` / `platform: hostens`, plus `type`, `db`, `api` — yet the only labels any task consumes are `env` and `name` (`helpers.php:10`, `set_env.php:194,215`, `cpanel_database.php:23,29`). No task branches on `platform`. |

---

## Older backlog

| Issue                              | Bucket  | Evidence                                                                                                                                                                                                            |
| ---------------------------------- | ------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| #51 unguarded `Auth` in transfer   | `OPEN`  | Verified still present. `TransferSuperAdminForm.php:32` and `:46` build `'not_in:'.Auth::id()`, which degrades to a bare `not_in:` for a guest; `:53` assigns `Auth::user()` and `:57` calls `->hasRole()` on it with no null check. Both failure modes in the report are reachable. |
| #61 known-password seeders on unstable | `OPEN` | Verified still present. `UserSeeder.php:51,56,61,66,71` seed `password123`; the only gate is `DatabaseSeeder.php:29` `app()->environment('local', 'unstable')` — which *includes* unstable, exactly the exposure described. No opt-in flag. |
| #15, #21, #23, #28, #43            | `STALE` | Feature backlog with no code started. Product intent still plausible; needs an owner call on whether they stay in the backlog.                                                                                        |
| #8, #9                             | `STALE` | 2025 infrastructure/mail-config notes, not code work. Recommend closing or moving out of the issue tracker.                                                                                                            |

---

## Pull requests

| PR   | Ahead | Files | Merges into `develop`                                            | CI                                             | Call                                                                                             |
| ---- | ----- | ----- | ---------------------------------------------------------------- | ---------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| #162 | 1     | 15    | clean                                                            | not run                                        | **Keep.** Base is one commit behind; no rebase strictly needed.                                    |
| #161 | 1     | 27    | clean                                                            | only `dependabot` (skipped) — tests never ran  | **Keep**, but resolve the overlap with #131 before merging either.                                 |
| #131 | 5     | 17    | clean                                                            | not run                                        | Overlaps #161 heavily (both rewrite `run-deployer`, both claim #150/#152/#153/#154). **Pick one.** |
| #158 | 1     | 1     | clean                                                            | —                                              | Everything but `6ad7bd5` (SSRF guard on `GithubAppResource`) already landed. Land that one commit, then **close**. |
| #155 | 4     | 6     | clean                                                            | `validate-php-code` ❌, `validate-pr-title` ❌  | Keep only if the test-isolation fix is still wanted; it needs CI work either way.                  |
| #47  | 2     | 1     | clean                                                            | —                                              | **Still valid and unlanded** — `app/Filament/App/Pages/EditTeam.php` on `develop` has no `canView()` override, so the reported 404 persists. Rebase and merge. |
| #46  | 3     | 3     | conflict: `composer.lock` only                                   | —                                              | **Still valid** — `KlickPagesController.php:29` still resolves `config('pages.model')::find($page)`, ignoring the calling subclass. Rebase (regenerate the lock). |
| #57  | 4     | 6     | 4 conflicts: `SyncGithubAppConfig`, `GithubAppResource`, `EditGithubApp`, `SynoPkgHubDatabaseSeeder` | — | Mostly landed already: `develop` has the `SyncStatus` enum with the skip-unless-`--force` rule (`SyncGithubAppConfig.php:144`) and the seeder call (`SynoPkgHubDatabaseSeeder.php:27`). Residual value is only the `clientId` scoping parameter. **Close**, re-file the residual. |
| #90  | 2     | 15    | 5 conflicts, incl. modify/delete of `GithubAppInstall.php` (deleted on `develop`) | —              | Architecturally **superseded** by the package rewrite — the models and events it adds no longer exist under those names. **Close.** But see below: one part of it is still needed. |
| #44  | 6     | 45    | conflict: `composer.lock` only                                   | —                                              | Katalog module, 2 884 lines, depends on a `Reflekt` module that does not exist in `modules/`. Mergeable but unusable. **Your call**: close and re-file, or park. |

---

## New findings, not tracked by any open issue

**1. The SynoPkgHub GitHub App is over-privileged.**
`modules/SynoPkgHub/config/synopkghub.php:43-52` still requests:

```php
'permissions' => ['contents' => 'write', 'issues' => 'write', 'pull_requests' => 'write'],
'events' => ['push', 'pull_request', 'issues'],
```

SynoPkgHub only reads release assets. It needs `contents: read` and the `release`
event — nothing else. This was PR #90's config fix, and it is the one part of that
PR that never landed; closing #90 without re-filing this would lose it. Recommend a
new issue.

**2. `klick-pages` reads a config key it does not publish.**
`KlickPagesController.php:29` reads `config('pages.model')`, but the package ships
`config/klick-pages.php`. Unless something else registers a `pages` namespace, that
lookup returns `null` and `null::find()` fatals. Worth confirming — noticed while
verifying PR #46, out of scope for this triage.

---

## Proposed GitHub actions

Nothing below has been executed. Awaiting approval.

### Close (7)

| Item | Comment to post                                                                          |
| ---- | ---------------------------------------------------------------------------------------- |
| #145 | Done on `develop`; cite `CatalogTokenResource.php:65,70,76-85` + the two passing tests.    |
| #143 | Superseded by the tracked-download redirect design; cite `GetTeamCatalog.php:63-66`.       |
| #152 | Done on `develop`; cite the four `set_env.php` guard sites.                                |
| #73  | Duplicate of #83.                                                                          |
| #158 | Content landed via `970cb5a`/`2342f3f`/`d76a768`; only `6ad7bd5` outstanding — land it separately. |
| #90  | Superseded by the `laravel-github-app` rewrite; the config permission fix re-filed as a new issue. |
| #57  | Superseded by the `SyncStatus` rewrite on `develop`; `clientId` scoping re-filed.           |

### Rewrite the body (4)

- **#142** — replace the `version_compare` premise with the real `sortByDesc('upstream_version')` defect; drop the stale test count.
- **#149** — narrow to the two missing tests; note the constraint already exists.
- **#138** — narrow to the inline-reveal + copy-button UX; note generation and one-time display are done.
- **#150** — narrow to the stale-lock pre-check.

### Open new (3)

- Narrow the SynoPkgHub GitHub App permissions to `contents: read` + `release` (carries PR #90's surviving value).
- Scope `SyncGithubAppConfig` reset to a single `clientId` (carries PR #57's surviving value).
- Land the SSRF guard from #158 `6ad7bd5`.

### Flag for decision (3)

- **#140** — 404-vs-401 contract.
- **#161 vs #131** — duplicate klick-deploy work; one should close.
- **#44** — Katalog module with no `Reflekt` module to feed it.

### Rebase (3)

| Branch                             | Work                                          |
| ---------------------------------- | --------------------------------------------- |
| `copilot/fix-profile-menu-404-error` (#47) | Clean rebase, no conflicts.           |
| `copilot/refactor-klick-page-model` (#46)  | Rebase; regenerate `composer.lock`.   |
| `copilot/improve-klick-deploy` (#131)      | Only if chosen over #161.             |

Each rebase force-pushes with `--force-with-lease` to a branch this session does not
own, so none will run without explicit sign-off.
