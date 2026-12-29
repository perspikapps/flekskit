<!-- @format -->

# Taskadabra roadmap

## Intent

Taskadabra is the commercial brand and ecosystem around workflow, built on the Workflow engine. Its first product lets one person run a goal step by step: they write a goal or pick a ready-made one, get its steps, and tick them off to the end.

This was decided by Thomas on 2026-12-29:

- On this module: "Run a goal step by step". Not chosen: an automation product first, or a public page with no product behind it.
- On Workflow: "Will be the core technical foundation of taskadabra, which is a commercial brand and ecosystem around workflow".
- On the link between them: the engine is a shared package. Taskadabra requires that package, so no module depends on another module.

Read together, a goal is a workflow whose steps are done by a person, and running it is a Workflow run. This reading matches the scope proposed for Workflow; Thomas has not confirmed it.

**Who uses it:** a signed-in user, for their own goals. A visitor sees the public page and can register.

**In scope**

- The brand, the public home of the Taskadabra hosts, and sign-up.
- The screens where a person writes, runs and completes a goal.
- Ready-made goals to start from.

**Out of scope**

| Subject                                                        | Where it belongs                         |
| -------------------------------------------------------------- | ---------------------------------------- |
| Workflow definitions, steps, triggers, runs, and their storage | Workflow                                 |
| Dates, assignees, dependencies between tasks, calendar         | Skedulr                                  |
| Breaking a goal into steps with a language model               | Reflekt, closed PR #38, not on `develop` |
| Rating and browsing a shared catalogue                         | Katalog, closed PR #44, not on `develop` |

**Earlier evidence:** the user story quoted in PR #44 gives each task and program a "Play" button "to instantiate in Taskadabra module".

## State

Checked on 2026-12-29 on commit 83ad91c, with Taskadabra and Workflow enabled, as on the three Taskadabra hosts in `deploy.yml`.

| Part                                   | State                             | Evidence                                                                                                                                                                                       |
| -------------------------------------- | --------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Home page                              | Works                             | `/` returns 200                                                                                                                                                                                |
| Log in, register                       | Work                              | They lead to the `/app` panel                                                                                                                                                                  |
| Footer links                           | Broken                            | All 35 internal links return 404. The route that served them went with `klick-pages` in PR #228                                                                                                |
| Menu and social links                  | Placeholder                       | "Menu 1", "Menu 2" and 5 social icons lead nowhere                                                                                                                                             |
| Google, Microsoft and Facebook sign-up | Placeholder                       | Buttons with no action; no social login is installed                                                                                                                                           |
| Newsletter form, app store buttons     | Placeholder                       | No form action and no apps                                                                                                                                                                     |
| Phone layout                           | Broken                            | The page is 547 px wide on a 390 px screen; the menu overflows                                                                                                                                 |
| Touch targets                          | Broken                            | 46 of 59 links and controls are under 44 px on a phone                                                                                                                                         |
| Front-end build                        | Broken when the module is enabled | `npm run build` fails: `app.css` uses Tailwind 4 syntax, but the module installs Tailwind 3. The build passes without that file. CI builds with the module disabled, so it does not show there |
| Product                                | Missing                           | No model, migration, Action, signed-in screen or test                                                                                                                                          |
| `api/v1/taskadabra`                    | Placeholder                       | Empty controller methods behind authentication                                                                                                                                                 |
| `resources/pages/*.md`                 | Unused                            | 17 files with no route. Only the terms, privacy and cookie pages hold real text                                                                                                                |

## Roadmap

Each step is one pull request.

### 1. An honest public page

Remove everything on the page that does nothing. Rewrite the text around the intent, fix its spelling, and fix the phone layout. Delete the empty API, the unused controller and view, and the placeholder pages. Remove `app.css`, the module's Tailwind 3 setup (`tailwind.config.js`, `postcss.config.js` and their npm packages) and its own `package-lock.json`, since the repository installs from the root lock file.

- **Done when:** a test finds no internal link that returns 404; the page is no wider than a 390 px screen; every control is at least 44 px; `npm run build` passes with the module enabled.
- **Depends on:** PR #271, which edits the same menu. The platform thread has agreed to the `package.json`, root lock file and `phpunit.xml` changes. It will also provide a shared `<x-site-header>` after PR #271; until then the page uses plain markup.

### 2. The signed-in screens

In the `/app` panel: a list of my goals with their progress, a form to write a goal and its steps, and a screen to work through the steps. Taskadabra stores no goals, steps or runs of its own; it uses the Workflow engine.

- **Done when:** on a phone, a new user can register, write a goal, tick every step and see it completed, and a test covers that path. Another test proves a teammate cannot read or change someone else's goal.
- **Depends on:** the engine package planned by the Workflow thread as `packages/perspikapps/laravel-workflow` (PR #273), and its first step: define ordered steps done by a person, start a run for one user, complete or reopen a step, and list a user's runs.

### 3. Ready-made goals

A small set of goals shipped with the module, as Workflow definitions. "Start" runs one for the user.

- **Done when:** a user with no goals can start one in two taps, and changing the shipped set does not change goals already started.
- **Depends on:** step 2, and the content (question 2).

### 4. Release on the Taskadabra hosts

Alpha, then beta, then production.

- **Done when:** the path in step 2 has been checked on each host after its deployment.
- **Depends on:** steps 1 to 3, and Thomas's go-ahead for production.

### Later: automated steps

Steps the system does by itself, and goals started by a trigger, once Workflow offers them.

## Open questions

For Thomas. The recommendation is used until there is an answer.

1. **Are goals private, or visible to the team?** Recommendation: private to their owner.
2. **Which ready-made goals come first?** Recommendation: three to five, on subjects Thomas picks.
3. **Are the existing terms, privacy and cookie texts approved for publication?** Recommendation: leave them unlinked until they are.
4. **Is social sign-up wanted?** Recommendation: not in the first version; email registration works.
