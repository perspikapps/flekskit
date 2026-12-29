<!-- @format -->

# FleksKit platform roadmap

Covers the core application and everything the modules and packages share. Each module and package has its own `ROADMAP.md` in its own folder.

Checked on 2026-12-29 on `develop` at 83ad91c. Item numbers refer to the [architecture review](https://claude.ai/artifact/9soJjGYWeJwy23U11bywQ6).

## Intent

One Laravel application that runs several products (modules) on a common base, so that each product gets accounts, teams, roles, screens, tests and releases without building them again.

**Who uses it:** the people who build modules, the administrators of a host, and, through the modules, every visitor and signed-in user.

**In scope:** accounts, teams, roles and permissions, the basic `Task`, the `/app` and `/admin` panels, the `/modules` page, the module contract, shared components, CI, dependencies and the root documentation.

**Out of scope:** what a module does for its users. `klick-ui`, `klick-deploy` and `laravel-envribbon` stay as they are, and no work is planned on them.

**Decided by Thomas**

| Date       | Decision                                                                                                   |
| ---------- | ---------------------------------------------------------------------------------------------------------- |
| 2026-12-27 | Every host shows the same page listing the modules enabled there. There is no shared login between hosts   |
| 2026-12-27 | `/` is the home of the top-ranked enabled module                                                           |
| 2026-12-29 | That page is called "modules" (PR #271)                                                                    |
| 2026-12-29 | `klick-*` packages are ignored                                                                             |
| 2026-12-29 | The workflow engine is a shared package that Workflow and Taskadabra both use, so modules stay independent |
| 2026-12-29 | Every supervised component with a screen gets browser tests with screenshots                               |
| 2026-12-29 | Steps 1 and 2 may start. The module contract and the shared experience rules stay proposals                |
| 2026-12-29 | The five modules that were never merged stay open as drafts                                                |

Everything else in this file is a proposal until Thomas confirms it.

### Module contract (proposal)

A module does four things, and core never names a module.

1. **Declares itself.** `module.json` has a one-line `description` that a visitor understands. A module with a public page names its route `{module}.welcome`. A module without one is listed on `/modules` without a link.
2. **Registers one way.** One service provider, and one Filament plugin when it has signed-in screens.
3. **Talks through packages.** Shared code, events and extension points live in a package, never in a module. A module that needs a package declares it in its own `composer.json`, and registers its listeners and extensions from its service provider. Turning off one module never breaks another.
4. **Proves itself.** One shared test runs on every enabled module: it starts, its pages load, and it keeps teams apart.

Example: `laravel-workflow` holds the engine and its events. The Workflow module adds the screens to manage workflows. Taskadabra adds the screens to run a goal. Neither knows about the other.

### Shared user experience (points 5 to 8 are proposals)

1. The same `/modules` page on every host, and `/` is the home of the top-ranked enabled module.
2. Signed-in screens are Filament panels, `/app` for users and `/admin` for administrators, within the current team.
3. Mobile first, with targets of at least 44 by 44 px.
4. Existing `klick-ui` components are used as they are. A missing shared component goes in `resources/views/components`, planned here. A module does not make its own variant. `x-klick::navigation` works only where SynoPkgHub is enabled, so other modules do not use it.
5. No sideways scrolling at 320 px.
6. Usable with a keyboard and a screen reader, in light and dark.
7. No dead link, dummy menu or filler text on a page that a visitor can reach.
8. The same word for the same thing:

| Word                      | Meaning                                              | Not                      |
| ------------------------- | ---------------------------------------------------- | ------------------------ |
| Module                    | A product that a host can enable                     | Portal, app, plugin      |
| Team                      | The group that owns data                             | Organisation, tenant     |
| Task                      | One thing to do, optionally with a team and a person | To-do, ticket            |
| Goal                      | What one person works through in Taskadabra          | Project, program         |
| Workflow, step, run       | An ordered list of steps, one of them, one execution | Automation, job, process |
| Trigger                   | What starts a workflow                               | Rule, hook               |
| Log in, Register, Log out | Account actions                                      | Sign in, Sign up         |
| My dashboard              | The link from a public page to `/app`                | Console, back office     |

## State

| Part                      | State                               | Evidence                                                                                                                                                                                                                                  |
| ------------------------- | ----------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| CI (item 1)               | Runs again                          | GitHub refused to start any job until 2026-12-29 because of a billing problem, and has run them since that afternoon                                                                                                                      |
| Team separation (item 2)  | Broken                              | The task form offers every team, and every user when no team is chosen; so does the bulk "Assign to Team" (`app/Filament/App/Resources/TaskResource.php`). Reproduced in the review                                                       |
| First setup (item 5)      | Broken                              | `.env.example` uses an in-memory database and `array` sessions                                                                                                                                                                            |
| Roles (item 7)            | No effect on tasks, users and teams | `TaskPolicy` checks `update_task`; the role screen saves `Update:Task`. `SyncJetstreamRoles` compares the whole role record instead of its name                                                                                           |
| First user (item 11)      | Not an administrator                | Reported in the review; #259 fixes the registration part and has conflicts                                                                                                                                                                |
| Module contract (item 12) | Not enforced                        | `bootstrap/app.php` names SynoPkgHub's catalog; a core test imports Skedulr and SynoPkgHub                                                                                                                                                |
| Module wiring (item 13)   | Copied four times                   | Four `vite.config.js` files with the same helper; two provider styles                                                                                                                                                                     |
| Guides (item 16)          | Disagree with the code              | README says PHP 8.3, `composer.json` 8.4. `fix-php.yml` lists its steps twice. `Module.instructions.md` targets `Modules/**`, but the folder is `modules/`                                                                                |
| Releases                  | None                                | `main` is 229 commits behind `develop`, and `develop` has no branch protection                                                                                                                                                            |
| Lock files                | Work, but a bot keeps breaking them | #253 sets Pest to `^5.5` again and changes two lines of the lock. Pest 5 cannot be installed with Laravel 12, which is what #258 repaired                                                                                                 |
| Known vulnerabilities     | 3 left in PHP, none high            | `laravel/fortify` and `filament-two-factor-authentication`: `filament-jetstream` 1.x holds both back, so they wait for step 5. npm: 3 left, held by `pm2`. GitHub also lists alerts from an unused `modules/Taskadabra/package-lock.json` |

**Not checked:** the live hosts, MySQL, and the code inside the module pull requests.

### Open pull requests on the platform

Merging or closing any of them is Thomas's call.

| PR         | Content                                    | Recommendation                                                                                                   |
| ---------- | ------------------------------------------ | ---------------------------------------------------------------------------------------------------------------- |
| #266       | Run CI on a runner of your own             | Merge if you choose your own runner over GitHub billing                                                          |
| #259       | First user and `admin:reset`               | Keep. Resolve its conflicts in step 2                                                                            |
| #242       | Moves a cross-module test into the modules | Keep. Finish in step 3                                                                                           |
| #260       | Browser tests with screenshots             | Close once the pull request that adds this file is merged: it contains #260                                      |
| #262       | Security disclosure policy                 | Merge once `security@perspikapps.eu` receives mail                                                               |
| #47        | Team profile page returns 404 to members   | Close once the pull request that adds this file is merged: it has the fix and a browser test                     |
| #218       | Setting that hides tasks from users        | Decide after step 2                                                                                              |
| #269       | GitHub Actions updates                     | Merge when CI runs                                                                                               |
| #270       | 12 Composer updates, 4 of them major       | Close. Take the minor updates alone, and plan the major ones in step 5                                           |
| #253       | Nightly tooling update                     | Do not merge as it is: Pest 5, and it deletes `.mcp.json`, which `AGENTS.md` relies on. Take the rest separately |
| #243, #231 | Older copies of #253                       | Close                                                                                                            |
| #240       | Installs ripgrep in a hook                 | Close, unless something still needs it                                                                           |
| #239       | Enforces the merge order in CI             | Close. It has conflicts and adds a rule for a queue that step 1 removes                                          |

### Modules that were never merged

Thomas keeps all five open as drafts. None of them has a thread, and none is started.

| Module     | PR   | What it is                                                                                           | Size         | Tests                                              |
| ---------- | ---- | ---------------------------------------------------------------------------------------------------- | ------------ | -------------------------------------------------- |
| KlickSplit | #229 | Splits a monorepo into separate repositories and merges changes back, with screens for any team      | 3,587 lines  | Its author reports them passing; CI passed         |
| Klicksplit | #264 | A small service that gives GitHub workflows a short-lived token, so that no repository holds the key | 411 lines    | Never run: CI refused by GitHub billing            |
| GitKlue    | #224 | Commit graph of your GitHub repositories on a phone, with paid tiers                                 | 5,555 lines  | Failed in CI                                       |
| Fiskal     | #223 | Records the country you were in each day, for tax residency                                          | 6,825 lines  | Three checks failed: two audits and lock coherence |
| Kontext    | #230 | Hosts MCP servers behind one address, and adds two Fly.io packages                                   | 15,312 lines | Failed in CI, and it conflicts with `develop`      |

The two KlickSplit pull requests do different jobs under the same name. If both are kept, one needs another name.

## Roadmap

Each step is one or more small pull requests. Steps 1 and 2 come before any new module.

### 1. CI that runs, and a short queue

- Thomas settles GitHub billing, or merges #266 and sets `CI_RUNNER`.
- Trace why `json-normalize`, from the shared developer tools, fails on the packages' `composer.json`. Reported by the Workflow thread; it blocks commits that change such a file.
- Repair `fix-php.yml`. Stop the nightly bot from raising Pest above 4, and Dependabot from grouping major updates with minor ones.
- Apply Thomas's decision on each pull request above, then protect `develop`.
- **Done when:** a pull request from this thread shows every check executed, and `develop` refuses a merge without them.

### 2. A safe base

- Done in the pull request that adds this file: update the packages that have a known vulnerability, within their current major version.
- Ask the Taskadabra thread to delete the unused lock file in its module.
- Limit teams and users in the task form and in the bulk action to the user's own teams, and check again on save (item 2).
- Use the role screen's permission names in the policies and the seeder, and compare role names (item 7).
- Make the README setup work, with PHP 8.4 stated (items 5 and 16).
- Let the owner of a team rename it, invite members and delete it: today only an administrator can.
- Show a team's tasks to its owner, who is left out today, and remove the second "Roles" entry from the administration menu.
- Finish #259 (item 11).
- **Done when:** `composer audit --locked --no-dev` reports no high advisory; a test proves that a user cannot save a task into another team or for a stranger; a test proves that a role given on the screen takes effect; the README commands on a fresh clone lead to a working login, as an administrator for the first user.
- **Depends on:** nothing in the code. Step 1 for the proof in CI.

### 3. The module contract

- One test that forbids a module from importing another module, and core from importing any. Finish #242, and move the catalog exception into SynoPkgHub.
- One shared test on every module. Tests already run with all of them on, through `tests/modules_statuses.json`, and #260 for the browser part.
- One way to collect a module's assets, in place of the four copies of `vite.config.js` (item 13). Pull requests build the front end with every module enabled. No pull request workflow calls the build today, so a Taskadabra build failure went unseen.
- **Done when:** a new empty module that follows the contract appears on `/modules` and passes the shared test without any change in core, and a forbidden import fails CI.
- **Depends on:** #271. SynoPkgHub for its catalog route, and each module thread for its own folder.

### 4. Shared pieces the modules are waiting for

- `<x-site-header>`: the public header, taken from the one that #271 puts on `/modules`, with a slot for a module's own links. Requested by Taskadabra.
- An event when a core task is created, for Workflow to react to.
- Guidance in `Module.instructions.md` that matches the contract and the rules above, and removal of `agent/skills`, an outdated copy of `.agents/skills` (item 16).
- **Done when:** `/modules` and the Taskadabra home use the same header and pass at 320 px; a test shows that the task event reaches a listener.
- **Depends on:** #271 for the header.

### 5. Major versions

- One pull request each for `laravel-modules`, `filament-jetstream` and `laravel-debugbar`. Laravel 13 comes before Pest 5.
- **Done when:** the whole test suite passes on each, and the browser tests show no change on the main screens.
- **Depends on:** steps 1 and 3, which provide the proof.

### 6. First release

- Merge `develop` into `main` and deploy to production, with a written procedure to deploy, check and go back.
- **Done when:** each production host answers on `/up`, `/` and `/modules`, and Thomas has accepted it.
- **Depends on:** steps 1 to 3 and the first complete version of the modules on each host.
- **Blocked by `klick-deploy`, on which no work is planned:** routes are cached before the host's modules are chosen (item 3), and a bad release cannot be undone (item 4). See question 2.
- `laravel-workflow` needs its own repository, or to be left out of `manage-monorepo-split.yml`, which runs on each push to `main`.

## Open questions

For Thomas. The recommendation is used until there is an answer, except where the step cannot be undone.

1. **CI:** settle GitHub billing, or use your own runner through #266? Recommendation: billing, because it needs no machine to maintain.
2. **Deployment:** may two items of `klick-deploy` be corrected in spite of "ignored"? Recommendation: yes, items 3 and 4 only, before the first production release.
3. **Skedulr:** turn it off by default until it is usable (item 8)? No host enables it, so only new installations change. Recommendation: yes. The pull request that adds this file does it, so merging it is the approval.
4. **Expected use:** how many teams and users, and how much data may be lost? The review assumed a few teams and tens of users. Recommendation: keep that assumption.
