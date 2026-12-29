<!-- @format -->

# laravel-github-app roadmap

Checked on `develop` at 83ad91c, 2026-12-29. The intent is a proposal until Thomas confirms it.

## Intent

The one place where FleksKit talks to GitHub as a GitHub App. A module says which repository it needs; this package proves who is asking, supplies a short-lived token, and announces what happens on GitHub.

**Who uses it:** module developers, through its Actions, models and events. It has no screens. `filament-github-app` shows its data to administrators (`/admin`) and to teams (`/app`).

| In scope                                                                    | Out of scope                                | Belongs to            |
| --------------------------------------------------------------------------- | ------------------------------------------- | --------------------- |
| Registering GitHub Apps, by hand, from config or in one click               | Screens and navigation                      | `filament-github-app` |
| Connecting a GitHub account, and tracking installations and repositories    | What to do with a release, a push or a pull | The module            |
| Deciding which team may use which app and which repository                  | Teams, users and roles                      | Platform              |
| Supplying installation tokens                                               | GitHub calls specific to one product        | The module            |
| Receiving, checking and recording webhooks, then dispatching them as events | Logging in to FleksKit with GitHub          | Not planned           |

**Facts behind this**

- SynoPkgHub is the only module on `develop` that uses it: release events, repository list, app setup.
- Four unmerged modules build on it: GitKlue (#224), Klicksplit (#229 and #264) and Kontext (#230). #229 adds a public installation token Action to this package; #264 and #230 each carry their own version.

**Assumptions**

- It serves FleksKit first. The README presents it as usable in any Laravel application, but it uses `App\Models\User`, `App\Models\Team` and Filament without declaring them.
- One host can run several GitHub Apps, one per module, as the config already allows.

## State

The 59 package tests pass. They cover webhook signatures, app visibility per team, registration and tables. They do not cover the account connection callback, the installation callback, either refresh from GitHub, or the config sync.

**Works:** app registration from config, encrypted app secrets, signed webhooks (unsigned ones are refused), typed events for installations, repositories and releases, webhook log, visibility per team.

Each defect below was reproduced with a throwaway test, except those marked "read", which come from the code.

### Security

| #   | Defect                                                                                                                                                                                                                                                                                                                         | Where                                      |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------ |
| S1  | GitHub user tokens are stored unencrypted, although the README and the migration say they are encrypted                                                                                                                                                                                                                        | `Models/GithubTarget.php`                  |
| S2  | Any signed-in user can open `/github-app/register?installation_id=N` and reactivate a suspended installation, restore a deleted one, or create one from an invented number. [GitHub warns about this][setup-url]                                                                                                               | `Actions/RegisterInstallation.php`         |
| S3  | `/github-app/authorize/{appId}` sends the user's session id to GitHub in the address, as the `state` value                                                                                                                                                                                                                     | `Http/Controllers/GithubAppController.php` |
| S4  | **Rule corrected with this file (step 1b), screens still to switch.** An organisation's repositories are visible to every team that has the app enabled, not only to the team that connected it. The Connections page and SynoPkgHub's repository list are wider still: they also show personal accounts of other teams (read) | `GithubTarget::scopeVisibleForTenant()`    |
| S5  | The policies compare fields that do not exist (`tenant_id`, `is_admin`), so any user may view and create apps, and nobody may update one unless the platform's super-administrator bypass applies. Reach is limited to code and screens that ask the policy                                                                    | `Policies/`                                |

### Function

| #   | Defect                                                                                                                                                                                                                          | Where                                                                                      |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| F1  | No public way to get an installation token. SynoPkgHub therefore calls GitHub anonymously, which cannot read a private repository (review item 9)                                                                               | `RefreshAppInstallationRepositories::getInstallationToken()` is protected                  |
| F2  | A GitHub account can belong to one app only. Connecting it to a second app fails, and an installation of the second app is attached to the first                                                                                | `github_targets` primary key                                                               |
| F3  | A repository can belong to one installation only. The same repository in a second one fails                                                                                                                                     | unique `full_name`                                                                         |
| F4  | **Partly fixed with step 1b: the installation now stays with its organisation.** When a member connects their account, a suspended installation becomes active. Only the first page of installations is read                    | `Actions/RefreshTargetInstallations.php`                                                   |
| F5  | A repository removed on GitHub stays listed after a refresh                                                                                                                                                                     | `Actions/RefreshAppInstallationRepositories.php`                                           |
| F6  | Expired user tokens cannot be renewed: `RefreshToken` always fails, and nothing calls it                                                                                                                                        | `Actions/RefreshToken.php`                                                                 |
| F7  | The same webhook delivered twice is handled twice. Handling runs inside GitHub's request (read)                                                                                                                                 | `Services/EventHandlerService.php`                                                         |
| F8  | An uninstalled app keeps the status "active". `new_permissions_accepted` is ignored, while the code waits for `edited`, which [GitHub does not send][webhooks]                                                                  | `Actions/HandleInstallation.php`                                                           |
| F9  | `synopkghub:install` fails: it calls `github-app:setup`, which does not exist. The command is `github-app:setup-config`                                                                                                         | SynoPkgHub, and three guides                                                               |
| F10 | An app changed by an administrator is served from cache for up to an hour                                                                                                                                                       | `GithubApp::getApp()`                                                                      |
| F11 | Dead or misleading code: `handleCallback()`, `setWebhookSecret()`, `getWebhookSecret()`, `getUserInstallations()`, `RegisterGithubAppAction`, the `routes.enabled` and `allowed_event_types` settings, the empty releases table | `src/GithubApp.php`, provider, config                                                      |
| F12 | The guides describe events, addresses and methods that do not exist. `docs/QUICK_REFERENCE.md`, required by the repository rules, is missing                                                                                    | `README.md`, `docs/`                                                                       |
| F13 | When GitHub cannot be reached, both refresh Actions write a log line and return normally, so screens announce success (read)                                                                                                    | `Actions/RefreshTargetInstallations.php`, `Actions/RefreshAppInstallationRepositories.php` |
| F14 | Marking an app "public" in the administration has no effect: only the config file is read, and only for teams that exist at that moment (read)                                                                                  | `Actions/SyncGithubAppVisibility.php`, `GithubApp::scopeVisibleForTenant()`                |
| F15 | There is no way to disconnect a GitHub account and revoke its tokens (read)                                                                                                                                                     | Missing                                                                                    |
| F16 | **Fixed with this file (step 1b).** The existing team rule, `visibleForTenant()`, counts joined teams only. A team owner cannot see the account they connected themselves, so screens cannot switch to it yet                   | `GithubTarget::scopeVisibleForTenant()`                                                    |

### Open pull request

**#222, create a GitHub App in one click: keep, change before merging.** Its CI is green except `npm-audit`. From reading it against the [GitHub manifest guide][manifest]:

- Its two addresses need a login but no administrator role, so any user could register an app.
- The manifest has no `callback_urls`, which GitHub uses to return after a person connects their account.
- It asks for the `installation` and `installation_repositories` events, which GitHub says [cannot be subscribed to][webhooks]. It leaves out `release`, which SynoPkgHub needs. The package's default config leaves it out too.
- It asks for write access to contents, issues and pull requests by default.

## Roadmap

Each step is one pull request with a feature test per Action. Existing data is kept: table changes come as new migrations.

| #   | Step                                                                                                                                                                                                   | Done when                                                                                                                                                                                                                                      | Depends on                                                                                                                               |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Close S1, S2, S3 and S5. Encrypt stored tokens, accept an installation only when GitHub confirms it belongs to the connected user, use a random one-time `state`, and base the policies on real roles  | Tests show that no token is readable in the database, existing ones included; that an invented, suspended or foreign installation number changes nothing; and that a plain user cannot create an app                                           | Platform, for the role names                                                                                                             |
| 1b  | Limit connected accounts and repositories to the right team (S4, F16), with one rule used by every screen                                                                                              | With two teams on the same app, a test shows that each sees only its own, organisations included, and that a team owner sees their own account. An account that arrives by webhook, with no person attached, is visible to administrators only | **In this pull request.** The Connections page (`filament-github-app`, step 1) and the repository list (SynoPkgHub, step 1b) wait for it |
| 2   | Offer `CreateInstallationToken`: a token for one installation, optionally limited to some repositories, kept until shortly before it expires. Start from the version and tests already written in #229 | A test obtains a token for a private repository, and a second call within the hour does not contact GitHub                                                                                                                                     | None. SynoPkgHub waits for it (step 4 of its roadmap, #276). #264 and #230 can drop their own version                                    |
| 3   | Make an app marked "public" open to every team, new ones included (F14), and add a disconnect Action that revokes the stored tokens (F15)                                                              | Tests show that a team created later sees a public app, and that a disconnected account leaves no token and no visible repository                                                                                                              | 1, 1b. `filament-github-app` adds the button                                                                                             |
| 4   | Let an account and a repository belong to several apps (F2, F3), identified by GitHub's own numbers so that a rename is followed                                                                       | A test connects one account to two apps with the same repository in both, and existing rows survive the migration on SQLite and MySQL                                                                                                          | 3. `filament-github-app` and SynoPkgHub check their links to these tables                                                                |
| 5   | Keep the local copy true to GitHub (F4, F5, F6, F8, F10), and report a failed refresh to the caller (F13)                                                                                              | Tests cover more than 100 repositories, a removed one, a suspension, an uninstall, a permission change and a renewed user token, and GitHub being unreachable is reported as a failure                                                         | 4                                                                                                                                        |
| 6   | Make webhooks dependable (F7): one handling per delivery, work done on the queue, old log entries deleted after a set time                                                                             | A repeated delivery runs its listeners once, a failing listener can be retried, and entries older than the limit are gone                                                                                                                      | Platform, for the queue and scheduler                                                                                                    |
| 7   | Finish #222 with the changes listed above                                                                                                                                                              | An administrator creates a real app in one click, connects an account and receives a signed webhook; a plain user is refused                                                                                                                   | 1, `filament-github-app` for the button                                                                                                  |
| 8   | Remove F11, repair F9 and rewrite the guides (F12)                                                                                                                                                     | Every method, command, event and address in the guides exists, and setup works by following them alone                                                                                                                                         | Question 1. SynoPkgHub fixes its command                                                                                                 |

**User experience.** The package shows two pages of its own, after connecting an account and after installing an app. Both are plain HTML in English that close the window, or show an error. In step 1 they get the application's layout, a button of at least 44 px and a message a person can act on.

**Words.** Screens and guides say "team", as in the platform's word list. The code keeps `tenant` in its setting names.

**Known limit of step 1b.** GitHub lets a member reach an installation when they can read one of its repositories. Their teams then see the names of all repositories in it. Reading the list per person is part of step 5.

**Complete** means that steps 1 to 8 are merged and SynoPkgHub imports a release from a private repository on a real host.

## Open questions

1. **For Thomas:** is this package only for FleksKit, or also for other Laravel applications? Assumed: only for FleksKit for now. The other choice adds a step to remove the ties to the application and to Filament.
2. **Answered by Thomas, 2026-12-29:** a connected GitHub account and its repositories are private to the teams of the person who connected it. Applying this to organisations is our reading, not separately confirmed: an organisation belongs to the first connected person who installs the app there or connects with access to it, and one without such a person is visible to administrators only.
3. **For the platform thread:** which role manages GitHub Apps?

[setup-url]: https://docs.github.com/en/apps/creating-github-apps/registering-a-github-app/about-the-setup-url
[webhooks]: https://docs.github.com/en/webhooks/webhook-events-and-payloads#installation
[manifest]: https://docs.github.com/en/apps/sharing-github-apps/registering-a-github-app-from-a-manifest
