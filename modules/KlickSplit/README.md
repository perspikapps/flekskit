# KlickSplit

Monorepo automation for FleksKit: publish monorepo sub-directories to their own repositories (**split**) and bring changes made there back (**merge back**), authenticated through a GitHub App (`perspikapps/laravel-github-app`).

## How it works

- A team registers a **monorepo** (any repository reachable through a GitHub App installation visible to the team) and **mappings** `directory → target repository/branch`.
- Work runs **server-side in queue jobs** (`klicksplit` queue) against one bare git mirror per monorepo. Runs of the same monorepo never overlap.
- Each sync is **one snapshot commit** on top of the destination branch, built with git plumbing (no working tree), so histories stay linear and a pull request can always be opened:

| Trigger | What happens |
| --- | --- |
| Push to the monorepo branch (`auto_split`) | Every mapping whose directory changed is split to `klicksplit/sync` on its target, with an open/updated PR. An empty target branch is initialised directly. |
| Tag push on the monorepo (`split_tags`) | Every split mapping gets the same tag on its target. |
| PR merged on a target branch (`auto_merge_back`) | The target content is merged back into the directory on `klicksplit/merge-{target}` of the monorepo, with an open/updated PR. |
| Filament "Split now" / "Merge back now" / "Split all" | Same as above, on demand. |

- **Excluded paths** (default `.*`) are never copied and are kept as they are on each side, e.g. a target's own `.github/` workflows.
- **No loops**: PRs from `klicksplit/*` branches never trigger a merge back, and a sync whose content already matches the destination ends as a no-op.
- Every run is recorded as a **sync run** with status, PR link and a git log where credentials are redacted. Installation tokens are passed to git through environment variables only, never in URLs or on disk.

## Setup

1. Enable the module (`modules_statuses.json`) and run the migrations (tables prefixed `klicksplit_`).
2. Configure a GitHub App with `contents: write`, `pull_requests: write` and the `push` + `pull_request` webhook events, installed on the monorepo and every target repository. Its credentials can be declared with the `KLICKSPLIT_*` variables in `config/klicksplit.php`.
3. Run a queue worker for the `klicksplit` queue on a host with `git`: `php artisan queue:work --queue=klicksplit`.
4. In the app panel, open **KlickSplit → Monorepos**, register the monorepo, then add its mappings.

## Configuration (`config/klicksplit.php`)

| Key | Default | Purpose |
| --- | --- | --- |
| `git_binary` | `git` | Git executable |
| `mirror_path` | `storage/app/klicksplit` | Bare mirrors, one per monorepo |
| `remote_url` | `https://github.com/{repo}.git` | Remote URL template |
| `timeout` | `900` | Seconds per git command |
| `queue` | `klicksplit` | Queue of sync jobs |
| `branch_prefix` | `klicksplit/` | Prefix of pushed branches |
| `committer.*` | `klicksplit[bot]` | Author of snapshot commits |

## Actions

| Action | Purpose |
| --- | --- |
| `RegisterMonorepo` | Register a repository as a team monorepo |
| `SaveMapping` | Create/update a mapping (relative path, no `..`, no overlap) |
| `ResolveAffectedMappings` | Mappings touched by a push payload |
| `DispatchSync` | Record a queued sync run and dispatch it |
| `SplitSubtree` | Split a directory to its target repository |
| `MergeBackTarget` | Merge a target repository back into its directory |
| `OpenPullRequest` | Open or update the PR of a head branch |

## Tests

```bash
vendor/bin/pest --testsuite=KlickSplit
```

Git behaviour is tested against real local bare repositories standing in for GitHub remotes (`tests/Support/Fixtures.php`); the GitHub API is faked.
