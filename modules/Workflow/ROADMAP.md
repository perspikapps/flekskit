<!-- @format -->

# Workflow roadmap

Checked on `develop` at 83ad91c, 2026-12-29.

## Intent

Confirmed by Thomas (2026-12-29): Workflow "will be the core technical foundation of taskadabra, which is a commercial brand and ecosystem around workflow".

Also decided by Thomas (2026-12-29): the engine is a shared package, because modules may not depend on each other. This module holds its screens, and Taskadabra uses the same package. Not chosen: letting Taskadabra depend on Workflow, and merging the two modules.

What follows is derived from those two decisions and is not separately confirmed.

- **What it is**: the engine that defines a workflow, starts it, carries out its steps in order and records what happened.
- **Who uses it**: members of a team, in the `/app` panel. Visitors meet it only through Taskadabra; Workflow has no public page of its own.
- **Words**: a _workflow_ is an ordered list of _steps_. A _trigger_ starts it. A _run_ is one execution. A step is done by a person or by the system.

| In scope                                      | Out of scope                                                   | Belongs to  |
| --------------------------------------------- | -------------------------------------------------------------- | ----------- |
| Workflows, steps, triggers, runs, run history | Brand, public site, sign-up, ready-made content                | Taskadabra  |
| Starting a workflow at a set time             | Dates, assignees, task dependencies, recurring tasks, calendar | Skedulr     |
| Pointing a step at a task                     | The basic task itself                                          | Core `Task` |

The split is agreed between the three module threads. For Taskadabra, a goal is a workflow whose steps are done by a person, and running a goal is a run. Taskadabra keeps the screens where a person runs a goal; the engine keeps the data and the rules.

## State

The engine is in `packages/perspikapps/laravel-workflow`. Its first step works and is tested: steps done by a person (roadmap step 2). It has no screens yet.

The module itself has no screen, page or endpoint. The generated placeholder pages, first added on 2025-01-29 (fe72fab), are removed (roadmap step 1): they said "Hello World", asked for views that did not exist, or answered with an empty success. A test keeps it that way until the first real screen.

| Area          | State                                                                  | Evidence                              |
| ------------- | ---------------------------------------------------------------------- | ------------------------------------- |
| Enabled where | Off by default, on for the three Taskadabra hosts                      | `modules_statuses.json`, `deploy.yml` |
| Asset build   | Failed on a missing CSS file and pointed at Taskadabra's folder. Fixed | `vite.config.js`                      |

## Roadmap

Each step is one pull request. Steps 1 and 2 are in the pull request that adds this file.

Thomas asked on 2026-12-29 for Playwright tests with screenshots on every component that has screens. Workflow has none left today. Each screen added from step 4 on comes with its own browser test and screenshots, on phone and desktop sizes, following the shared convention from the platform thread (PR 260).

| #   | Step                                                                                                                                                                                   | Done when                                                                                                                                              | Depends on                     |
| --- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------ |
| 1   | **Built.** Remove the scaffold routes, controller and "Hello World" view                                                                                                               | A test shows that enabling Workflow adds no route that fails or pretends to succeed                                                                    | None                           |
| 2   | **Built.** Steps done by a person: define a workflow with ordered steps, start a run for one user in the current team, complete or reopen a step, see progress, list a user's own runs | One feature test per Action; the run completes when all its steps are done; a test shows that a user cannot read or change a run they have no right to | None                           |
| 3   | Steps done by the system, on the queue                                                                                                                                                 | A test runs a workflow of one person step and one system step to the end, and a failing step stops the run and keeps the error                         | 2                              |
| 4   | Team screens in `/app`: list and edit workflows, share one with the team, and see run history                                                                                          | On a phone-sized screen, a team member creates a workflow and sees each step's result, and a browser test with screenshots covers it                   | 3                              |
| 5   | Start automatically: at a set time, and when a core task is created                                                                                                                    | Tests cover both triggers, a trigger that fires twice starts one run, and a workflow cannot start itself in a loop                                     | 3, platform for the task event |
| 6   | Let other modules add triggers and step types, and hear "run started", "step completed" and "run completed"                                                                            | Taskadabra registers one step type without Workflow naming Taskadabra                                                                                  | 3                              |

First system steps: create a task and send an email. Calling an outside address is left out until it is asked for, because it needs protection against reaching internal servers.

On the hosts, the queue and the scheduler are started by cron once a minute (`deploy.yml`), so an automatic step can start up to a minute late.

## Open questions

1. **For Thomas, asked in the Taskadabra thread**: are a workflow and its runs private to the person who made them, or visible to the team? The engine keeps both private until this is answered.
2. **For Thomas, before the first release**: the package needs its own repository, or has to be left out of the monorepo split. The platform thread tracks this.
