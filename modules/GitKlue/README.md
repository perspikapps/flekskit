<!-- @format -->

# GitKlue

Mobile-first Git graph renderer and navigator for a user's GitHub repositories.

Read your history as a graph on a phone: tap a commit to see its comments and
changed files, tap a file to open it - or its diff - on GitHub. The first
repository is free; extra repositories and the Hobby/Pro tiers are one-time
Paddle payments.

## Routes

| Route                                                        | Name                         | Auth | Purpose                                    |
| ------------------------------------------------------------ | ---------------------------- | ---- | ------------------------------------------ |
| `GET /gitklue`                                               | `gitklue.repos.index`        | yes  | Connected repositories, free and paywalled |
| `GET /gitklue/connect`                                       | `gitklue.repos.connect`      | yes  | Pick a GitHub repository to connect        |
| `POST /gitklue/connect`                                      | `gitklue.repos.store`        | yes  | Connect it                                 |
| `GET /gitklue/{owner}/{name}`                                | `gitklue.repos.show`         | yes  | Branch selector, filters and the git graph |
| `GET /gitklue/{owner}/{name}/commit/{sha}`                   | `gitklue.commits.show`       | yes  | Commit message, comments, changed files    |
| `POST /gitklue/{owner}/{name}/workflows/{workflow}/dispatch` | `gitklue.workflows.dispatch` | yes  | Pro: trigger a workflow run                |
| `POST /gitklue/checkout`                                     | `gitklue.checkout`           | yes  | Open a Paddle checkout                     |
| `GET /gitklue/pricing`                                       | `gitklue.pricing`            | no   | Tier comparison                            |
| `POST /api/gitklue/paddle-webhook`                           | `api.gitklue.paddle.webhook` | no   | Paddle notifications, HMAC-verified        |

## Tables

All prefixed `gitklue_`:

- **`gitklue_repos`** - `user_id`, `owner`, `name`, `is_first_free`, `paid`, plus
  GitHub metadata. Unique per `(user_id, owner, name)`.
- **`gitklue_entitlements`** - one row per user holding a lifetime tier. No row
  means the free tier.
- **`gitklue_purchases`** - one row per completed Paddle transaction, unique on
  `paddle_transaction_id` so a redelivered webhook is inert.

## GitHub access

GitKlue does **not** store GitHub credentials of its own. It reads the per-user
OAuth token that `perspikapps/laravel-github-app` already keeps in
`github_targets` (`owner_id` → the local user, `access_token` → the token from
the OAuth callback). `Support\GithubUserClient` wraps that token; nothing else in
the module touches HTTP.

Point `GITKLUE_GITHUB_APP_ID` at the registered GitHub App to scope the lookup
when more than one app is installed.

Consent scopes: `read:user`, `repo` (private repositories are common), and
`workflow` for the Pro toolbar. When a user declines `repo`, fall back to
`public_repo` - `config/config.php` holds both lists.

> **Known gap:** `github_targets.access_token` is stored unencrypted by the
> package today. Adding an `encrypted` cast there is a package-level change with
> a data migration, so it is deliberately out of this module's scope.

## Tiers

| Tier       | Price | Unlocks                                                       |
| ---------- | ----- | ------------------------------------------------------------- |
| Free       | €0    | 1 repository, graph, commit detail                            |
| Extra repo | €2    | One more repository, lifetime (€1 on Hobby)                   |
| Hobby      | €10   | Branch name filter, commit author/date filter, €1 extra repos |
| Pro        | €20   | Hobby + workflow toolbar + unlimited repositories             |

Upgrading Hobby → Pro charges the €10 difference. Every price is resolved
server-side in `ResolveExtraRepoPrice` and `CreatePaddleCheckout` from the
buyer's tier - the client sends only a product name.

Gating lives in the Actions (`ListRepositoryBranches`, `ListRepositoryCommits`,
`ListRepositoryWorkflows`, `DispatchRepositoryWorkflow`,
`AuthorizeRepositoryAccess`), not in the views. The views only add a lock badge.

## The graph

`BuildCommitGraph` is a pure Action - no HTTP, no database - so the layout is
unit-testable. One forward pass over commits newest-first: each commit takes the
lane a child reserved for it, or the leftmost free lane; its first parent
continues that lane, every additional parent opens one. Lanes are released as
soon as nothing waits on them, which keeps the graph narrow enough to read on a
phone. It returns nodes (row, lane, pixel centre, palette token) and edges
(ready-made Bezier paths); `partials/graph.blade.php` just prints them.

## Palette

`resources/assets/css/app.css` declares every colour as a custom property -
`--gitklue-blue-deep` `#1C77C3`, `--gitklue-blue` `#39A9DB`, `--gitklue-cyan`
`#40BCD8`, `--gitklue-highlight` `#F39237`, `--gitklue-danger` `#D63230` - and
maps five graph lane tokens onto them. Templates reference the tokens; no
component hardcodes a hex value.

## Configuration

```dotenv
GITKLUE_GITHUB_APP_ID=

PADDLE_API_KEY=
PADDLE_WEBHOOK_SECRET=
PADDLE_CLIENT_TOKEN=
PADDLE_PRICE_EXTRA_REPO=
PADDLE_PRICE_EXTRA_REPO_HOBBY=
PADDLE_PRICE_HOBBY=
PADDLE_PRICE_PRO=
PADDLE_PRICE_HOBBY_TO_PRO=
```

Point the Paddle notification destination at `/api/gitklue/paddle-webhook`.

## Tests

```bash
vendor/bin/pest --testsuite=GitKlue
```

`tests/TestSupport.php` builds a user with a GitHub connection and the GitHub
payload shapes the Actions parse; GitHub and Paddle are always `Http::fake`d.
