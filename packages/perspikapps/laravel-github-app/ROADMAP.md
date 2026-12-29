<!-- @format -->

# laravel-github-app roadmap

State first checked on `develop` at 83ad91c, 2026-12-29. Steps 1, 1b and 2 were merged in #278.

## Intent

Confirmed by Thomas on 2026-12-29: it gives modules accounts, repositories, tokens and webhooks, and it must also be usable by other Laravel applications.

The one place where an application talks to GitHub as a GitHub App. A module says which repository it needs; this package proves who is asking, supplies a short-lived token, and announces what happens on GitHub.

**Who uses it:** module developers, through its Actions, models and events. It has no screens. `filament-github-app` shows its data to administrators (`/admin`) and to teams (`/app`).

| In scope                                                                    | Out of scope                                | Belongs to            |
| --------------------------------------------------------------------------- | ------------------------------------------- | --------------------- |
| Registering GitHub Apps, by hand, from config or in one click               | Screens and navigation                      | `filament-github-app` |
| Connecting a GitHub account, and tracking installations and repositories    | What to do with a release, a push or a pull | The module            |
| Deciding which team may use which app and which repository                  | Teams, users and roles                      | Platform              |
| Supplying installation tokens                                               | GitHub calls specific to one product        | The module            |
| Receiving, checking and recording webhooks, then dispatching them as events | Logging in to FleksKit with GitHub          | Not planned           |

**Facts behind this**

- The README presents it as usable in any Laravel application, but it still uses `App\Models\User`, `App\Models\Team` and Filament without declaring them. Step 9 removes that.
- SynoPkgHub is the only module on `develop` that uses it: release events, repository list, app setup.
- Four unmerged modules build on it: GitKlue (#224), Klicksplit (#229 and #264) and Kontext (#230). #229 adds a public installation token Action to this package; #264 and #230 each carry their own version.

**Assumption**

- One host can run several GitHub Apps, one per module, as the config already allows.

## State

The package tests cover webhook signatures, app and account visibility per team, registration, tables, the return from GitHub after connecting or installing, stored tokens and access rules. They do not cover the repository refresh or the config sync.

**Works:** app registration from config, encrypted app secrets, signed webhooks (unsigned ones are refused), typed events for installations, repositories and releases, webhook log, visibility per team.

Each defect below was reproduced with a throwaway test, except those marked "read", which come from the code.

### Security

| #   | Defect                                                                                                                                                                                                                                                                                            | Where                                      |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| S1  | **Fixed.** GitHub user tokens are stored unencrypted, although the README and the migration say they are encrypted                                                                                                                                                                                | `Models/GithubTarget.php`                  |
| S2  | **Fixed.** Any signed-in user can open `/github-app/register?installation_id=N` and reactivate a suspended installation, restore a deleted one, or create one from an invented number. [GitHub warns about this][setup-url]                                                                       | `Actions/RegisterInstallation.php`         |
| S3  | **Fixed.** `/github-app/authorize/{appId}` sends the user's session id to GitHub in the address, as the `state` value                                                                                                                                                                             | `Http/Controllers/GithubAppController.php` |
| S4  | **Rule fixed, screens still to switch.** An organisation's repositories are visible to every team that has the app enabled, not only to the team that connected it. The Connections page and SynoPkgHub's repository list are wider still: they also show personal accounts of other teams (read) | `GithubTarget::scopeVisibleForTenant()`    |
| S5  | **Fixed.** The policies compared fields that do not exist (`tenant_id` on users and apps, `user_id` on installations), so any user could view and create apps. An administrator could still update them                                                                                           | `Policies/`                                |

### Function

| #   | Defect                                                                                                                                                                                                                          | Where                                                                                      |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| F1  | **Fixed.** No public way to get an installation token. SynoPkgHub therefore calls GitHub anonymously, which cannot read a private repository (review item 9)                                                                    | `RefreshAppInstallationRepositories::getInstallationToken()` is protected                  |
| F2  | A GitHub account can belong to one app only. Connecting it to a second app fails, and an installation of the second app is attached to the first                                                                                | `github_targets` primary key                                                               |
| F3  | A repository can belong to one installation only. The same repository in a second one fails                                                                                                                                     | unique `full_name`                                                                         |
| F4  | **Fixed.** When a member connected their account, an organisation's installation was moved to that member and a suspended one became active. Only the first page of installations was read                                      | `Actions/RefreshTargetInstallations.php`                                                   |
| F5  | A repository removed on GitHub stays listed after a refresh                                                                                                                                                                     | `Actions/RefreshAppInstallationRepositories.php`                                           |
| F6  | Expired user tokens cannot be renewed: `RefreshToken` always fails, and nothing calls it                                                                                                                                        | `Actions/RefreshToken.php`                                                                 |
| F7  | The same webhook delivered twice is handled twice. Handling runs inside GitHub's request (read)                                                                                                                                 | `Services/EventHandlerService.php`                                                         |
| F8  | An uninstalled app keeps the status "active". `new_permissions_accepted` is ignored, while the code waits for `edited`, which [GitHub does not send][webhooks]                                                                  | `Actions/HandleInstallation.php`                                                           |
| F9  | `synopkghub:install` fails: it calls `github-app:setup`, which does not exist. The command is `github-app:setup-config`                                                                                                         | SynoPkgHub, and three guides                                                               |
| F10 | An app changed by an administrator is served from cache for up to an hour                                                                                                                                                       | `GithubApp::getApp()`                                                                      |
| F11 | Dead or misleading code: `handleCallback()`, `setWebhookSecret()`, `getWebhookSecret()`, `getUserInstallations()`, `RegisterGithubAppAction`, the `routes.enabled` and `allowed_event_types` settings, the empty releases table | `src/GithubApp.php`, provider, config                                                      |
| F12 | The guides describe events, addresses and methods that do not exist. `docs/QUICK_REFERENCE.md`, required by the repository rules, is missing                                                                                    | `README.md`, `docs/`                                                                       |
| F13 | When GitHub cannot be reached, both refresh Actions write a log line and return normally, so screens announce success (read)                                                                                                    | `Actions/RefreshTargetInstallations.php`, `Actions/RefreshAppInstallationRepositories.php` |
| F14 | **Fixed.** Marking an app "public" in the administration had no effect: only the config file was read, and only for teams that existed at that moment                                                                           | `GithubApp::scopeVisibleForTenant()`                                                       |
| F15 | **Fixed.** There was no way to disconnect a GitHub account and revoke its tokens                                                                                                                                                | Missing                                                                                    |
| F16 | **Fixed.** The existing team rule, `visibleForTenant()`, counted joined teams only. A team owner could not see the account they connected themselves                                                                            | `GithubTarget::scopeVisibleForTenant()`                                                    |

### Open pull request

**#222, create a GitHub App in one click: keep, change before merging.** Its CI is green except `npm-audit`. From reading it against the [GitHub manifest guide][manifest]:

- Its two addresses need a login but no administrator role, so any user could register an app. They must ask the `manage-github-apps` gate.
- It opens the view `laravel-github-app::…`, but the package registers its views as `github-app::…`, so the first page fails.
- The manifest has no `callback_urls`, which GitHub uses to return after a person connects their account.
- It asks for the `installation` and `installation_repositories` events, which GitHub says [cannot be subscribed to][webhooks]. It leaves out `release`, which SynoPkgHub needs. The package's default config leaves it out too.
- It asks for write access to contents, issues and pull requests by default.

## Roadmap

Each step is one pull request with a feature test per Action. Existing data is kept: table changes come as new migrations.

| #   | Step                                                                                                                                                                                                                                     | Done when                                                                                                                                                                                                                                                                     | Depends on                                                                                                                   |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| 1   | **Done.** Encrypt stored tokens (S1), accept an installation only when GitHub lists it for the connected user (S2), use a random one-time `state` (S3), and base the policies on one gate that each application can redefine (S5)        | No token is readable in the database, existing ones included; an invented, suspended or foreign installation number changes nothing; a plain user cannot create an app                                                                                                        | None                                                                                                                         |
| 1b  | **Done.** Give each connected account, with its repositories, to the team or personal space where it was connected (S4, F16), with one rule used by every screen                                                                         | Tests show that only the team where an account was connected sees it, organisations included, and that a personal space shows it to its owner only, even with invited members. An account that arrives by webhook, with no person attached, is visible to administrators only | The Connections page (`filament-github-app`, step 1) and the repository list (SynoPkgHub, step 1b) wait for it               |
| 2   | **Done.** Offer `CreateInstallationToken`: a token for one installation, optionally limited to some repositories, kept encrypted until five minutes before it expires. Taken from #229                                                   | A test obtains a token, and a second call within the hour does not contact GitHub                                                                                                                                                                                             | None. SynoPkgHub can use it (step 4 of its roadmap, #276). #229 drops its copy; #264 and #230 can drop their own version     |
| 3   | **Done.** Public apps are open to every team, new ones included (F14), and `DisconnectAccount` revokes a person's access on GitHub and erases their tokens (F15). What already runs keeps running until the app is uninstalled on GitHub | Tests show that a team created later sees a public app, and that a disconnected account leaves no token and no visible repository                                                                                                                                             | 1, 1b. `filament-github-app` adds the button                                                                                 |
| 4   | Let an account and a repository belong to several apps (F2, F3), and to several teams, identified by GitHub's own numbers so that a rename is followed                                                                                   | A test connects one account to two apps with the same repository in both, and existing rows survive the migration on SQLite and MySQL                                                                                                                                         | 3. `filament-github-app` and SynoPkgHub check their links to these tables                                                    |
| 5   | Keep the local copy true to GitHub (F5, F6, F8, F10), and report a failed refresh to the caller (F13)                                                                                                                                    | Tests cover more than 100 repositories, a removed one, an uninstall, a permission change and a renewed user token, and GitHub being unreachable is reported as a failure                                                                                                      | 4                                                                                                                            |
| 6   | Make webhooks dependable (F7): one handling per delivery, work done on the queue, old log entries deleted after a set time                                                                                                               | A repeated delivery runs its listeners once, a failing listener can be retried, and entries older than the limit are gone                                                                                                                                                     | Platform, for the queue and scheduler                                                                                        |
| 7   | Finish #222 with the changes listed above                                                                                                                                                                                                | An administrator creates a real app in one click, connects an account and receives a signed webhook; a plain user is refused                                                                                                                                                  | 1, `filament-github-app` for the button                                                                                      |
| 8   | Remove F11, repair F9 and rewrite the guides (F12)                                                                                                                                                                                       | Every method, command, event and address in the guides exists, and setup works by following them alone                                                                                                                                                                        | SynoPkgHub fixes its command                                                                                                 |
| 9   | Make the package usable in any Laravel application: no reference to `App\Models` or Filament left in `src` and `config`, tests that run in an empty Laravel application, and the supported versions corrected                            | The package installs in a new Laravel application without Filament or teams, and its tests pass there                                                                                                                                                                         | 8. Platform, for a development dependency in the manifests. `filament-github-app`, for the status colours it takes from here |

**User experience.** The package shows one page of its own, when GitHub sends a person back after connecting an account or installing an app. It says what happened and what to do next, works at 320 px and in dark mode, and has a 44 px button. It carries no FleksKit look, because other applications use it too; an application replaces it by publishing the views.

**Words.** Screens and guides say "team", as in the platform's word list. The code keeps `tenant` in its setting names.

**Known limit of step 1b.** GitHub lets a member reach an installation when they can read one of its repositories. The team where they connected then sees the names of all repositories in it. Reading the list per person is part of step 5.

**Complete** means that steps 1 to 9 are merged and SynoPkgHub imports a release from a private repository on a real host.

## Open questions

None at the moment. Answered:

1. **Thomas, 2026-12-29:** the package is "also for other Laravel apps" (step 9).
2. **Thomas, 2026-12-29:** what is connected in a shared FleksKit team is seen by that team only, and what is connected in a personal space stays personal. This replaces the answer given earlier that day, "private to the person's teams". Our reading, not separately confirmed:
    - An organisation follows the connection of the first person who installs the app there or connects with access to it. Without such a person, it is visible to administrators only.
    - Connecting the same account again from another team moves it there. It can be in one place at a time until step 4.
    - When the person leaves the team, their connection disappears from it.
    - Accounts connected before this rule are seen by their owner only, until they connect again.
3. **Thomas, 2026-12-29:** team features are active if and only if teams are enabled. The one check is `GithubApp::tenantModel()`, which follows Jetstream's team feature. Without teams, everyone sees all GitHub Apps and only the accounts they connected themselves.
4. **Thomas, 2026-12-29:** a GitHub App is open to every team, new ones included, and an administrator can limit it to chosen teams. Public apps ignore the per-team records; private ones need them. Apps that are limited today stay limited.
5. **Who manages GitHub Apps:** users marked as administrators (`is_admin`), the same people who can open `/admin`. The platform can redefine the gate when its roles are settled.

[setup-url]: https://docs.github.com/en/apps/creating-github-apps/registering-a-github-app/about-the-setup-url
[webhooks]: https://docs.github.com/en/webhooks/webhook-events-and-payloads#installation
[manifest]: https://docs.github.com/en/apps/sharing-github-apps/registering-a-github-app-from-a-manifest
