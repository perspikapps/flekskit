<!-- @format -->

# filament-github-app roadmap

Checked on commit 83ad91c, 2026-12-29. Thomas confirmed the purpose on 2026-12-29. Who sees a connection is under Decisions.

## Intent

**Purpose.** The screens for [`laravel-github-app`](../laravel-github-app/). An administrator declares GitHub Apps and chooses which teams may use them. A team member connects a GitHub account and sees which repositories that gives the team. Modules then use those repositories.

**Who uses it**

| User          | Panel    | Job                                                                                                                                                |
| ------------- | -------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| Administrator | `/admin` | Register an app, enter its secrets, limit it to chosen teams if needed, check installations, repositories and webhook events, remove a broken item |
| Team member   | `/app`   | Connect a GitHub account, choose repositories on GitHub, see the result, disconnect                                                                |

**In scope.** Filament screens, their wording and their access rules.

**Out of scope.** GitHub API calls, token storage, webhooks and database tables, which belong to `laravel-github-app`. What a module does with a repository, such as the SynoPkgHub catalog, belongs to that module.

**Stated in the repository**

- Administrators manage apps and do not connect accounts; users connect them (`docs/PERMISSION_MODEL.md`).
- Users get one page, `GithubConnectionsPage`, and no resources (`github-app-packages` skill).
- An app is hidden from a team until it is enabled for that team (`GithubAppVisibility`). Replaced on 2026-12-29, see Decisions.

**Assumed**

- Disconnecting belongs on the user page. Nothing in the code or docs mentions it.

## State

On that commit the package's 17 tests passed, but none of them opened a page. The findings below come from temporary tests that opened every page as an administrator and the user page as a team member.

**Works**

- All 13 administrator URLs tried (lists, views, edit and create forms) return 200. A non-administrator gets 403.
- Secrets on the app form are masked, and saving the form without touching the client secret keeps it.
- Enabling an app for a team from the plain create form works.
- The user page lists the apps enabled for the team, with a link to GitHub's authorisation page.

**Broken on that commit.** B1 on the Connections page, B2 (the browser part), B3, B4, B5, B6 and B7 are fixed in pull request #277, with tests, on top of the corrected rule (B10) from #278. SynoPkgHub's repository picker still has B1. The rest is open.

| #   | Finding                                                                                                                                                                                                                                        | Where                                                           |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------- |
| B1  | A team sees the GitHub accounts and private repository names connected by people of other teams, as soon as both teams have the same app enabled. SynoPkgHub copies this rule on purpose, so its repository picker offers them too             | `GithubConnectionsPage::mount()`                                |
| B2  | The target and installation view pages send the stored access token to the administrator's browser. The installation page labels it "Encrypted", but it shows the stored value, and `AuthorizeApp` stores target tokens unencrypted            | `ViewGithubTarget`, `ViewGithubAppInstallation`                 |
| B3  | "Save & Create Visibility" leads to a form that fails with a database error on save, because prefilling the app drops the other defaults                                                                                                       | `CreateGithubAppVisibility::mount()`                            |
| B4  | Changing a visibility record to a team that already has one fails with a database error instead of a form message                                                                                                                              | `Common\GithubAppVisibilityResource::form()`                    |
| B5  | Choosing "Public" on an app promises visibility records for all teams and creates none. Only the config file has that effect                                                                                                                   | `Common\GithubAppResource::form()`                              |
| B6  | The target type filter finds nothing in the SQLite tests: it looks for `User`, the database holds `user`. Badge colours have the same mismatch                                                                                                 | `Common\GithubTargetResource::table()`                          |
| B7  | An app registered by ID only, with no client ID yet, still gets a "Connect" button, and its link has no `client_id`                                                                                                                            | `GithubConnectionsPage`                                         |
| B8  | "Installations refreshed" and "Refresh requested" appear even when GitHub was not reached, because the actions log the failure and return nothing (read in code)                                                                               | `refreshInstallationsAction()`, `refreshRepositoriesAction()`   |
| B9  | README and quick reference describe commands, columns and methods that do not exist: `github-app:setup`, `filament-github-app:create-app`, `module_name`, `isAppVisibleToTenant()`. The `resources` part of the config file is read by nothing | `README.md`, `docs/`, `config/`                                 |
| B10 | The rule meant to limit accounts to a team is wrong in two ways, both reproduced: a team owner does not see an account they connected themselves, and organisation accounts are shown to every team with the app enabled                       | `GithubTarget::scopeVisibleForTenant()` in `laravel-github-app` |

**Missing**

- **The install step.** "Connect" only authorises the person. If the app is not yet installed on their GitHub account, the page says "No repositories found" and offers no way on.
- **Disconnect**, and a way to reconnect after a token expires.
- **Uniform look.** The user page builds its own buttons with class names Filament 4 no longer has, instead of using Filament's button. The navigation says "Connections", "Targets" and "Installations" for closely related things, and "Tenant" and "Team" for the same one.
- **Presence outside SynoPkgHub.** The screens are registered by `SynoPkgHubPlugin`, so they disappear on a host where that module is off.

**Open pull requests**

| PR   | Assessment                                                                                                                                                                                                                                                                |
| ---- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| #208 | Right goal: the list is current when the user returns from GitHub. It calls GitHub for every installation on each page load and each window focus, before the page is shown, and it keeps B1. Rework in step 3                                                            |
| #174 | Gives the install step to administrators, while the permission model gives it to users. It also imports `Filament\Forms\Get`, absent from Filament 4, and filters on `is_active`, which is not a database column, so its form cannot work as written. Replace with step 3 |
| #222 | Owned by the `laravel-github-app` thread. It changes two pages of this package and fits the intent                                                                                                                                                                        |

## Roadmap

Each step is one pull request with its own tests.

| #   | Step                                                                                                                                              | Done when                                                                                                                                                                                          | Depends on                                                                                                                    |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| 1   | Close the two exposures (B1, B2). Use `GithubTarget::visibleForTenant()` on the user page once it is corrected; remove tokens from the view pages | Tests show that an account connected in a shared team is seen in that team only, and one connected in a personal space by its owner only. No token appears in the HTML of any page                 | SynoPkgHub applies the same rule in the same release. `laravel-github-app` corrects the rule (B10) and encrypts stored tokens |
| 2   | Repair the administrator screens (B3 to B6, B8) and test each page                                                                                | Every administrator page has a test. B3 to B6 each have a test that failed before. A failed refresh shows a failure message                                                                        | `laravel-github-app`: refresh actions report failure                                                                          |
| 3   | Complete the user journey: connect, choose repositories on GitHub, return to a current list, disconnect (B7, #208, #174)                          | From an account with no installation, a user reaches a list of repositories without help from an administrator. The page opens without waiting for GitHub. An unfinished app has no Connect button | Step 1. Questions 1 and 2. `laravel-github-app`: a disconnect action and the installation callback                            |
| 4   | Uniform experience: Filament's own components, one word per thing, 44 px targets, no sideways scrolling on a phone, light and dark                | Screenshots at phone and desktop width in both themes are in the pull request. The words match the platform thread's list                                                                          | Platform thread: word list                                                                                                    |
| 5   | Make the screens independent of SynoPkgHub                                                                                                        | With SynoPkgHub off and another module needing GitHub on, the screens are present. With both on, they appear once                                                                                  | Platform thread: shared module wiring                                                                                         |
| 6   | Rewrite README and docs to match the code, and delete unused configuration (B9)                                                                   | Every command, class and column named in the docs exists                                                                                                                                           | Steps 1 to 3                                                                                                                  |

The package is complete when steps 1 to 6 are merged and the journey in step 3 has been done once against a real GitHub App on a deployed host.

Browser tests in `tests/Browser` open every screen at desktop and phone width and save a screenshot of each. They already led to these repairs of step 4: the Connections page uses Filament's own components, its links and buttons are 44 px high, and titles say "GitHub". Still to do in step 4: one word for "target", "installation" and "connection", 44 px targets on the administrator pages, and lists that show their most useful columns first on a phone.

## Decisions

- 2026-12-29, Thomas: what is connected in a shared team is seen by that team only, and what is connected in a personal space stays personal. The rule is `GithubTarget::visibleForTenant()`; its details are in the `laravel-github-app` roadmap.
- 2026-12-29, Thomas: team features are active if and only if teams are enabled. Without teams, every app is offered to every user, each user sees only their own accounts, and the team visibility screens and settings are hidden. The one check is `GithubApp::tenantModel()` in `laravel-github-app`.
- 2026-12-29, Thomas: a GitHub App is "open to all, restrict if needed". Every team, new ones included, can use it, and an administrator can limit it to chosen teams on the app's page. The separate visibility screen is removed, which closes B5. The rule is `visibleForTenant()` in `laravel-github-app`. Existing limits are kept: an app marked "private" keeps its teams, and a "public" app switched off for a team becomes private. Not chosen: enabling each team by hand, or no restriction at all.
- Replaced the same day: a connection visible to all the teams of the person who made it.
- Not chosen: sharing it with every team that has the app enabled.

## Open questions

1. **Who installs the app on a GitHub account?** Recommended: the user, from the Connections page, as the permission model says. #174 would then be closed.
2. **Who can disconnect an account?** Recommended: the person who connected it, and administrators.
