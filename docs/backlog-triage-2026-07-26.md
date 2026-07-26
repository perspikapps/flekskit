<!-- @format -->

# Backlog triage — 2026-07-26

Audit of every open issue and pull request against `develop` at `836625d`.

> **Correction (same day).** The first version of this report said "9 open PRs".
> That was wrong — the PR listing was paginated at 10 and never advanced, so six
> older PRs (#38, #34, #32, #29, #27, #25) were never audited. The real count was
> **16 open PRs**. They are covered in [Pull requests — second pass](#pull-requests--second-pass),
> and one of them (#38, the Reflekt module) materially changed the recommendation
> on #44. Issue counts were paginated correctly and are unaffected.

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

- **45 open issues, 16 open PRs.**
- **7 items closed**: issues #143, #145, #152, #73; PRs #90, #57, #158.
- **2 PRs carried unlanded, still-valid fixes** and have been rebased: #47, #46.
  #131 also merges cleanly but is held pending the klick-deploy decision.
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

## Pull requests — second pass

The six PRs missed by the first pass. All date from the October 2025 Copilot batch.
Every one of them merges into current `develop` with **only a `composer.lock`
conflict** — path-repository `reference` hashes, pure churn — except #34.

| PR   | Ahead | Files | Merges into `develop`                                                                 | Call                                                                                                                                |
| ---- | ----- | ----- | ------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| #38  | 5     | 54    | `composer.lock` only                                                                  | **Implements the `Reflekt` module** that #44 depends on — `modules/Reflekt/` with `Task`, `SynonymResource`, and the `CommitHierarchy` / `CreateCandidateTask` / `MatchTasksAgainstRepository` actions. Decide this **before** #44; the two are a matched pair. |
| #32  | 10    | 35    | `composer.lock` only                                                                  | Skedulr agenda/calendar work. `modules/Skedulr/` exists and has moved on since; needs a diff-level review against current `develop` before it can be scored. |
| #29  | 7     | 71    | `composer.lock` only                                                                  | Monkey token-banking module (issue #28). No `modules/Monkey/` on `develop`. Same question as #44/#38: is the module still wanted?      |
| #27  | 7     | 67    | `composer.lock` only                                                                  | Adikt advertisement module. No `modules/Adikt/` on `develop`, and no open issue tracks it. Most likely close.                          |
| #25  | 7     | 10    | `composer.lock` only                                                                  | SynoPkgHub footer pages (issue #23). **Partly still valid**: `footer.blade.php` exists on `develop` and `master.blade.php:13` renders it, but the pages it links to (`privacy.md`, `terms.md`, `security.md`, `status.md`, `cookies-settings.md`) and `SynoPkgHubPages.php` do not. |
| #34  | 6     | 7     | **3 conflicts**: `.github/workflows/deploy.yml`, `actions/list-hosts/action.yml`, `actions/run-deployer/action.yml` | PR deployments to unstable. Same files #161 and #131 rewrite — a **third** competing klick-deploy PR. Fold into the #161-vs-#131 decision. |

The klick-deploy overlap is therefore three-way, not two-way: #161, #131 and #34 all
rewrite `run-deployer`.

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

## GitHub actions — executed 2026-07-26

Approved and carried out. What actually happened:

**Closed (7)** — #145 (`completed`), #143 (`not_planned`, superseded), #152
(`completed`), #73 (`duplicate` of #83), PR #158, PR #90, PR #57. Each carries a
comment with its `file:line` evidence.

**Bodies rewritten (4)** — #142 (false `version_compare` premise replaced with the
real `sortByDesc('upstream_version')` defect, and the user-visible `1.9.0 > 1.10.0`
consequence spelled out), #149 (narrowed to the two missing tests), #138 (narrowed to
the inline-reveal UX), #150 (narrowed to the stale-lock pre-check, with the gap that
a killed run never reaches `deploy:failed`).

**Opened (3)** — **#164** narrow GitHub App permissions to `contents:read` + `release`
(rescues #90), **#165** scope `SyncGithubAppConfig` to a single `clientId` (rescues
#57), **#166** land the SSRF guard from #158's `6ad7bd5`.

**Flagged for decision (3)** — #140 (404-vs-401), #161/#131 (now three-way with #34),
#44 (Reflekt dependency, plus a correction once #38 was found).

**Rebased (2)**

| Branch                               | PR  | Result                                                                                       |
| ------------------------------------ | --- | -------------------------------------------------------------------------------------------- |
| `copilot/fix-profile-menu-404-error` | #47 | Clean rebase onto `836625d`. Diff unchanged: one file, the `canView()` override.               |
| `copilot/refactor-klick-page-model`  | #46 | Rebased; `composer.lock` conflict resolved by taking `develop`'s version, since the branch's change was only path-repository `reference` churn. Final diff is exactly the two intended files. |

Both pushed with `--force-with-lease`. `php -l` passes on every touched file.
**Not verified:** `vendor/` is not installed in this container, so Pint and Pest could
not run on either rebase — CI on those PRs covers it.

Not done: #131 was deliberately **not** rebased, since the #161-vs-#131-vs-#34
decision may close it.

## Still outstanding

Three decisions are still with the repo owner; nothing further will be actioned on
them without a call:

1. **#140** — 404 + path segment (what is built and tested) vs the AC's `?token=` + 401.
2. **klick-deploy: #161 vs #131 vs #34** — three PRs rewriting `run-deployer`. Only
   one can land. #153 (`crypto.php` never required in `main.php`) and #151 (the
   `platform` label never read by any task) are real gaps whichever PR wins.
3. **The October 2025 module batch** — #38 (Reflekt), #44 (Katalog), #29 (Monkey),
   #27 (Adikt), #32 (Skedulr agenda), #25 (footer pages). #38 and #44 are a pair and
   should be decided together. #25 is the smallest and the most clearly still-wanted,
   since `develop` renders a footer whose target pages do not exist.

The still-open engineering gaps keep accurate bodies but no code: #141 (rate
limiting), #142 (semver ordering), #159 (soft deletes), #151, #153, #154, #51
(unguarded `Auth` in the superadmin transfer), #61 (`password123` seeded on
unstable), #79, #87.
