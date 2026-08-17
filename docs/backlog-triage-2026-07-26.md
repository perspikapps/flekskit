<!-- @format -->

# Backlog triage — 2026-07-26

Audit of every open issue and pull request against `develop` at `836625d`.

> **Update 2026-08-17.** Emergency fix #198 merged (`composer install` was broken
> on every branch off `develop` since `f42b9d9` — see
> [Since this report — 2026-08-17](#since-this-report--2026-08-17)). Rebased #163,
> #47, #46 onto the fixed tip and re-verified every still-open recommendation
> against current code. One correction to the 2026-08-12 pass below: **#167 was
> reported as still needed but had actually already been fixed** by PR #176
> (merged 2026-08-08, before the 2026-08-12 rebase) — closed now with the miss
> flagged on the issue. Everything else re-checked (#83, #87, #151, #153, #150,
> #142, #159) is confirmed still accurately open.

> **Update 2026-08-12.** `develop` has moved to `f42b9d9` (14 commits). Rebased
> the three PRs this triage still owns (#163, #47, #46 — all still clean, zero
> conflicts) onto the new tip. Re-verified every still-open recommendation from
> this report against current code; nothing has drifted except what's logged in
> [Since this report — 2026-08-12](#since-this-report--2026-08-12). Short version:
> **#161 merged** exactly as recommended, **#131 stayed closed**, and everything
> flagged as still-open (#164, #151, #153, #150 pre-check, #142, #141, #159,
> the GitHub App cluster) is verified still open on current `develop` — no silent
> regressions, nothing landed underneath the recommendation.
>
> **Correction added 2026-08-17**: this pass's claim about #167 ("verified still
> open") was wrong — #176 had already fixed it four days before this rebase. See
> the 2026-08-17 update above.

> **Correction (same day, original).** The first version of this report said "9 open PRs".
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

- **45 issues touched, 16 open PRs originally audited**, plus #167, #199 filed and
  #167 closed along the way. #198 (emergency composer fix) also closed via merge.
- **13 items closed total**: original 7 (#143, #145, #152, #73; PRs #90, #57, #158)
  plus #140, #167 from the decision/re-check passes, plus PR #131 and PR #198.
- **2 PRs carried unlanded, still-valid fixes**, rebased twice (2026-08-12,
  2026-08-17), still clean both times: #47, #46.
- **2 issue bodies actively mis-described the code**: #142 (named a function that
  doesn't exist) and #140 (specified a contract the code deliberately doesn't
  implement — resolved 2026-08-17, closed with the AC amended to match the code).
- **3 security findings surfaced during the audit passes**, none tracked by any
  prior issue: SynoPkgHub's GitHub App over-privileged in config (#164), the
  repository picker listing every team's repositories unscoped (#167 — found
  2026-07-27, **fixed independently by #176 before this report ever caught up**,
  closed 2026-08-17), and a pre-existing npm/composer vulnerability baseline
  only visible once #198 unblocked `security-audit` (#199).
- **One emergency infrastructure fix**: `composer install` was broken on every
  branch off `develop` for 5 days (`f42b9d9` → `07f0f93`); see
  [Since this report — 2026-08-17](#since-this-report--2026-08-17).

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

**#140 was decided: 404 + path segment.** The acceptance criteria were rewritten to
match the implementation and the issue closed as completed — see
[Decisions taken](#decisions-taken--2026-07-26).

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
| #82, #83, #84, #85, #86, #88, #89       | **rebased 2026-07-26** | All eight cluster issues (these plus #87) were rewritten against the current model. Outcome in [GitHub App cluster — rebased](#github-app-cluster--rebased-2026-07-26). |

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
| #34  | 6     | 7     | 3 conflicts, but only 2 `if:` condition lines plus `deploy.yml` | **Not** a third rewrite — correcting my first read. Its real content is an 87-line `platform_reset_db` task and a host entry; the conflicting lines only add `pull_request` to two `if:` guards that #161 deletes outright. Keep, rebase down after #161. |

The klick-deploy overlap is **two**-way (#161 vs #131), not three-way. #34 touches the
same two files but only to widen an `if:` guard that #161 removes entirely.

---

## GitHub App cluster — rebased 2026-07-26

Six of these eight issues described `github_app_installs` / `install_id` / a `tenant_id`
on the installation. None of those exist. All eight bodies were rewritten against the
model actually on `develop`.

**The ownership model**, which appears in no documentation and is the root cause of the
rest of the cluster:

```
github_targets.owner_id             -> local user who performed the OAuth authorization
github_installations.target_id      -> github_targets.id   (PK = GitHub's installation ID)
github_repositories.installation_id -> github_installations.id
github_releases.repository_id       -> github_repositories.id
```

Tenant scoping is a **separate opt-in layer**, `github_app_visibilities`: polymorphic
`tenant_type`/`tenant_id`, unique per app+tenant, no record = hidden, `enabled = false`
= audited revocation. There is deliberately no tenant column on the installation.

| Issue | After rebase | Recommendation |
| ----- | ------------ | -------------- |
| #83 | Restated: build one canonical tenant-to-installations resolver. The rule lives in no shared code — and per the 2026-08-17 pass, **now duplicated in three places**: `visibleGithubRepositoriesQuery()`, `GithubConnectionsPage::mount()`, and a third variant, `GithubTarget::scopeVisibleForTenant()`, deliberately unused because it's stricter than the other two. | **Do first** — the duplication is growing, not shrinking |
| #167 | **CLOSED 2026-08-17.** Fixed by PR #176 (merged 2026-08-08) — `visibleGithubRepositoriesQuery()` scopes the picker through `GithubAppVisibility` before this table's original recommendation was even rebased. See [Since this report — 2026-08-17](#since-this-report--2026-08-17). | Done |
| #84 | Still real, now blocked on #164 — validating against today's declared scopes would enforce the wrong contract. The granted scopes are already stored in `installations.metadata` and never read. | After #164 |
| #87 | Re-verified 2026-08-17, still accurate. #167's fix means a disconnected tenant now correctly sees zero repositories instead of every team's — but it's still just an empty picker, no blocking gate or explanation. | After #83 |
| #86 | Mostly shipped — `GithubConnectionsPage` and the Admin/Common resources all exist. Narrowed to making the four installation states legible and actionable. | Should |
| #88 | Webhooks and visibility are tested; the **front half of the flow has no coverage** — nothing exercises `GetAuthorizationUrl` -> `AuthorizeApp` -> `HandleInstallation` -> `RegisterInstallation` -> `RefreshAppInstallationRepositories`. | With #83 |
| #89 | Nothing exists. Now carries the ownership model above as its content. | **Highest leverage** — de-risks the whole cluster |
| #85 | **Appears complete.** The rewrite delivered the events, listeners, 11 actions, the status lifecycle and the `metadata` exposure. | Close, pending confirmation |
| #82 | **Audit delivered** — its findings are the table above. | Close into #89 |

Suggested order: **#89 -> #83 -> #167 -> #87 -> #164 -> #84 -> #86 -> #88.**
Documenting the model first is what stops the next consumer repeating #167.

---

## Since this report — 2026-08-12

`develop` moved from `836625d` to `f42b9d9` (14 commits, mostly package syncs and
devcontainer updates). What changed for this triage:

**#161 merged** (`e52d9bd`, 2026-08-03) — exactly the recommendation from the
[klick-deploy decision](#2-klick-deploy--161-lands-crypto-kept). Confirms the call:
#131 stayed closed, its crypto work is still parked in #153 untouched.

**Per-branch preview deployments have since been disabled again.** New issue
**#196** documents it directly: the feature #161 shipped was turned off in
`deploy.yml` — no `workflow_dispatch` branch-scope input, `pull_request` trigger
narrowed back to `review_requested` only — with the code kept in place pending a
keep-or-remove decision. Two PRs are mid-flight on this surface:

- **#193** — a "no-compromise robustness review" of `--branch-scope`: enforces the
  env guard that was previously only documented, fixes `isUnstable()` missing
  labels like `unstable-fr`, adds DNS-length and idempotency guards, fixes the
  `deploy.yml`/`deploy-teardown.yml` concurrency groups never setting
  `cancel-in-progress: true`. 42/42 tests passing per its description. Draft,
  `mergeable_state: unstable`.
- **#195** — one-line fix moving `cpanel:subdomain` to run `before('deploy:release')`
  instead of `after()`, since the scoped deploy path didn't exist yet when the
  release task ran. Not draft, `mergeable_state: unstable`.

**This changes the #34 guidance.** The earlier recommendation — rebase
`platform_reset_db` down once #161 lands, on the assumption that #161's per-branch
isolation might make a destructive DB reset unnecessary — assumed per-branch preview
was live. It currently isn't (#196). #34 should wait on #196's keep/remove decision
rather than rebase now against a disabled feature.

**#174** (new, unrelated to this cluster) adds a "Trigger Install" admin action to
`GithubAppInstallationResource` — a different feature from #167/#83/#89, doesn't
touch the repository-picker scoping.

**Everything else verified unchanged**: `synopkghub.php:43-52` still requests the
over-broad permissions (#164 still needed, confirmed not superseded by #174),
`PackageGitRepositoryResource.php:90` still lists repositories unscoped (#167 still
needed), `crypto.php` still not required in `main.php` (#153), no task reads the
`platform` label (#151), `auto_unlock` still only fires `after('deploy:failed')`
(#150's stale-lock pre-check still missing).

**Rebased onto `f42b9d9`**, all still zero-conflict: #163 (this report), #47, #46.

> As established in the 2026-08-17 update above, the #167 claim in this section
> was wrong at the time it was written — #176 had already fixed it four days
> earlier. Left here unedited as the historical record of what this pass actually
> said; see [Since this report — 2026-08-17](#since-this-report--2026-08-17) for
> the correction and evidence.

---

## Since this report — 2026-08-17

**`develop` was broken.** Every branch off `develop` was red on `validate-lock`,
`security-audit`, and `validate-php-code` — `composer install` failed outright.
Root cause: `f42b9d9` (the commit this report's 2026-08-12 pass rebased onto)
bumped `pestphp/pest` to `^5.1` (and its two plugins to `^5.0`) without
regenerating `composer.lock`, and pest v5 requires PHP `^8.4` while this project
pins PHP at `8.3.99` — the constraint was never installable, on any commit,
regardless of lock state. Diagnosed while investigating CI failures on this PR.

Fixed by **#198** (merged 2026-08-17, `07f0f93`): caps the pest trio back to
`^4.7`/`^4.0`/`^4.1`, regenerates the lock, also picking up the legitimate
(but likewise never-resolved) `laravel/boost`/`pint`/`sail` bumps from the same
commit. Verified directly on `origin/develop` post-merge: `composer validate
--strict` passes, zero packages added or removed, 32 version bumps all within
their existing constraints. Rebased #163, #47, #46 onto the fixed tip — all
still zero-conflict.

**Correction: #167 was already fixed, and the 2026-08-12 pass missed it.**
PR #176 ("cross-team catalog sharing and a removed wizard", merged 2026-08-08)
landed `visibleGithubRepositoriesQuery()`, scoping the repository picker through
`GithubAppVisibility` — four days *before* the 2026-08-12 rebase onto the same
`f42b9d9` commit. That pass re-asserted "still lists repositories unscoped"
without re-reading the file. Closed now with evidence on the issue. The
duplication #83 exists to fix turned out to be worse than described, not
better: the same tenant-visibility query is now independently written in both
`visibleGithubRepositoriesQuery()` and `GithubConnectionsPage::mount()`, plus a
third, deliberately-unused variant, `GithubTarget::scopeVisibleForTenant()`.

**`security-audit` can finally run, and surfaces a pre-existing baseline.**
It couldn't run at all before #198 — every install failed first. Now it does,
and flags `shell-quote`/`concurrently` (npm, critical) and `axios` (npm, high),
plus `squizlabs/php_codesniffer` (CVE-2026-67434), `symfony/cache`
(CVE-2026-45073), and `web-auth/webauthn-lib` (composer). None are in the
package set #198 touched; none are touched by this report's own PR. Independently
confirmed pre-existing by #195's author on the same finding set. Filed as **#199**
rather than fixed inline — bumping four unrelated dependencies in a docs PR would
be scope creep, and each needs its own lock regeneration per this repo's rules.

**#195 changed shape since 2026-08-12** — grew from a 1-line task-order fix to
9 commits / +858/−862, now also disabling per-branch deployment inline (overlapping
#196's territory) and reporting `mergeable_state: dirty`. Not this report's PR;
noted for whoever picks up the klick-deploy decision, not acted on.

**Re-checked and confirmed still accurately open, unchanged**: #151 (no task reads
the `platform` label), #153 (`crypto.php` still not required in `main.php`), #150
(the stale-lock pre-check), #142 (semver ordering), #159 (soft deletes — `Package`
still has neither `SoftDeletes` nor `deleted_at`; `team_id` FKs still
`cascadeOnDelete()`).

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

## Decisions taken — 2026-07-26

### 1. #140 — the catalog auth contract → **404 + path segment**

The acceptance criteria were rewritten to match the implementation and the issue
closed as completed. Rationale recorded on the issue: a 401 confirms "this endpoint
exists and your token was wrong", which is an enumeration oracle — and it matters
more while #141 (rate limiting) is unimplemented. DSM is indifferent; Package Center
treats any non-200 as "failed to connect to package source". Path-vs-query is neutral
for exposure since the token is in the URL either way.

### 2. klick-deploy → **#161 lands; crypto kept; #34 shrinks**

- **#161** is the deploy-pipeline PR. It carries the fix for the bug where pushes to
  `main` and `workflow_dispatch` runs matched none of the four `if:` branches and so
  silently never deployed. Flagged on the PR that its CI has never run — the only
  check is `dependabot` (skipped).
- **#131 closed, crypto explicitly preserved.** #153 now carries the implementation
  verbatim, with a pointer to `copilot/improve-klick-deploy` @ `837243f` for a
  cherry-pick. Reviewing it for that writeup showed it does more than "wire up
  `crypto.php`": host-configurable key paths, an `isAlreadyEncrypted()` idempotency
  guard, and **`escapeshellarg()` around every key path** — the original interpolated
  a host-controlled path straight into `run()` / `test()` shell commands. That last
  one is a security fix. The branch is not deleted.
- **#34 corrected and kept.** Calling it a third rewrite was wrong. Its whole conflict
  is two `if:` conditions adding `pull_request` events — and #161 deletes that
  conditional structure entirely, so they become moot. Its `platform_reset_db` task
  (87 lines) and host entry are independent and stay. Caveat raised on the PR: #161's
  per-branch preview isolation may make a destructive DB reset unnecessary, since each
  branch gets a fresh database.
- #151 (`platform` label read by no task) remains open and real.

### 3. The October 2025 module batch → **deferred**

#38, #44, #29, #27, #32 and #25 stay open, untouched, pending a product call. The
analysis stands for whenever it is picked up: only `Skedulr` and `SynoPkgHub` are
enabled in `modules_statuses.json`; #25 (10 files) is the one fixing something live,
since `master.blade.php:13` renders a footer whose target pages do not exist; #32 is
+4211/−106 against an enabled module with nine months of drift, so a rebase is really
a rewrite; and #38/#44/#29/#27 are ~12 500 lines for four modules that were never
enabled.

## Still open, with accurate bodies and no code

#141 (rate limiting), #142 (semver ordering), #159 (soft deletes), #151, #153, #154,
#150, #149, #138, #79, #87, #51 (unguarded `Auth` in the superadmin transfer), #61
(`password123` seeded on unstable), plus the three filed today: #164, #165, #166.
