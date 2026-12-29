<!-- @format -->

# Skedulr roadmap

Checked against `develop` at `83ad91c` on 2026-12-29. Thomas chose the "Full agenda" scope the same day; the points marked as assumptions are still open.

## Intent

**Purpose:** Skedulr is a team's agenda. It plans the work (what, by whom, when, in what order), sees each member's outside calendars, and handles invitations.

**Users:** the members of a team, signed in to the `/app` panel. People without an account only receive an invitation email and can accept or refuse it.

**In scope**

- Tasks with an owner, an assignee, a start and an end, a status, a priority and progress.
- Dependencies: task B waits for task A.
- Recurring tasks.
- The same tasks seen as a list, a timeline and a calendar.
- Calendar export (ICS) and invitation emails with accept or refuse.
- Sync of outside calendars from an ICS address.
- Detection of conflicts between tasks and calendar events.
- Reading a mailbox for invitations and replies, and answering invitations automatically.

**Out of scope**

- Rules, triggers and run history: Workflow.
- One person running a goal step by step: Taskadabra.
- The basic task list and the core `Task` model: FleksKit platform.
- Critical path, slack, and the eight constraint types of closed PR #32. They were not part of the scope Thomas chose.
- Writing into outside calendars. Sync is read only.

The Workflow and Taskadabra threads agree with these borders. Modules never call each other, so any link between them is a contract outside the modules, designed by the platform thread.

**Facts and assumptions**

| Statement                                                                  | Basis                                                               |
| -------------------------------------------------------------------------- | ------------------------------------------------------------------- |
| Dates, dependencies, recurrence, calendar UID and participants are planned | Fact: columns of `skedulr_tasks`, the form and the README           |
| Timeline, calendar, ICS export and task emails are planned                 | Fact: empty files carry these names; closed PR #16 for the timeline |
| Work belongs to a team                                                     | Assumption: `/app` is scoped to a team, but the table has no team   |
| Invited people need no account                                             | Assumption: `email_participants` holds plain addresses              |

## State

**Works:** the `skedulr_tasks` table, the `Task` model with its scopes, the factory, and the 14 model tests, which pass.

**Does not work**

Each of the first six was reproduced with a temporary test on 2026-12-29.

- No screen can be reached: there is no `SkedulrPlugin`, so neither `/app` nor `/admin` registers the task screens.
- Creating a task fails: the form sends `name`, but the table requires `title`. `description` has no column either.
- "Mark completed" fails everywhere: `markAsCompleted()` does not exist.
- Choosing or showing a dependency fails: `parentTask` does not exist.
- The view page fails on an undefined variable, `$infolist`.
- Duplicating a task fails once it has a calendar UID, because the UID must be unique.
- Nothing is limited to a team: the table has no `team_id`, there is no policy, and the people pickers and counts read every user and task. Seen in the code; not reachable today.
- The "High Priority" count also includes completed urgent tasks, because its `orWhere` is not grouped. The status and priority badges send one value to a filter that expects a list. Both seen in the code.
- `vite.config.js` lists `resources/assets/css/app.css`, which does not exist.
- `/skedulr/create`, `/skedulr/{id}` and `/skedulr/{id}/edit` answer with an error: their views do not exist. Reproduced as well.

**Placeholders**

- Seven empty files: `ExportTasksToIcs`, `SendTaskEmails`, `TaskCalendarWidget`, `TaskTimelineWidget`, `TaskResponseController` and the two email views. `TaskSeeder` is empty too.
- `/skedulr` shows "Hello World". The API routes point to the same stub controller.
- The README describes features that cannot be reached.

**Exposure:** no host in `deploy.yml` lists Skedulr, and the deploy recipe turns off every module a host does not list. The module is on only where `modules_statuses.json` is used as committed, such as a local install.

### What closed PR #32 can give

It was never merged. Read at `c7e1525`, not run. Its table design and the overlap query are a good base; the code is not ready to restore, because:

- All accepted invitations go into one shared calendar that belongs to the first user who received one, so later users' events land in someone else's agenda.
- The mailbox command passes no user, so an invitation is accepted or declined on everyone's tasks and events.
- Outside events are matched by UID across all calendars, so two users following the same feed overwrite each other.
- It calls `Mail::failures()`, which Laravel removed in version 9. The answer is sent, then the command fails before marking the message as read, so the answer goes out again at each run.
- It needs the PHP `imap` extension, which is no longer bundled since PHP 8.4, the version this project requires.
- The server fetches any address a user types, including internal ones.
- Repeating outside events are stored once and not expanded, so conflicts with later occurrences are missed. Times are not converted to one time zone.
- Its screens are written for Filament 3; the project uses Filament 4.

## Roadmap

Each step is one pull request, with a Pest feature test for each Action. Existing `klick-ui` components are used as they are, except `x-klick::navigation`, which breaks where SynoPkgHub is off.

**Part 1: the team planner**

| #   | Step                                                                                                                                                                | Done when                                                                                                           | Depends on                                 |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| 1   | Make tasks usable: add `SkedulrPlugin` for the `/app` panel, match the form, table and view to the real columns, add the missing completion Action, fix duplication | A test creates, views, edits, completes and duplicates a task through the panel                                     | None                                       |
| 2   | Scope to the team: add `team_id`, a policy, and limit people, counts and dependencies to the current team                                                           | A test proves that a member of team A cannot list, open, count or select anything of team B                         | Platform: permission names                 |
| 3   | Remove the stub web and API routes and controller; add a public `skedulr.welcome` page and a description in `module.json`                                           | `/modules` lists Skedulr with a working link, and no page shows placeholder text                                    | PR #271                                    |
| 4   | Planning rules in Actions: the end is after the start, no circular dependency, no start before the task it depends on is complete                                   | Each rule has a test for the accepted and the refused case                                                          | 1, 2                                       |
| 5   | Timeline and calendar pages, usable on a phone                                                                                                                      | Both show the team's tasks at 375 px with no sideways scrolling, with 44 px targets, by keyboard, in light and dark | 2; platform if a calendar library is added |
| 6   | Recurring tasks: replace the free key and value field with a simple choice (daily, weekly, monthly, until a date) and create the next task when one is completed    | Tests cover each frequency, the end date and month ends                                                             | 4                                          |

**Part 2: calendars and invitations**

| #   | Step                                                                                                                                 | Done when                                                                                                                                                      | Depends on                                                   |
| --- | ------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| 7   | Calendar export: download one task, and a private feed address for a member's tasks that can be revoked                              | The output passes an ICS validator, keeps the same UID after an edit, and a revoked address answers 404                                                        | 2; platform to add an ICS library                            |
| 8   | Invitation and update emails with signed accept and refuse links                                                                     | Tests prove that an email goes out once per change, an altered or expired link is refused, and an answer updates only that participant                         | 7; platform for mail on the host                             |
| 9   | Outside calendars: each member adds ICS addresses, synced hourly or daily by the scheduler, shown on the calendar page               | Tests cover added, changed, removed and repeating events, time zones, two members with the same feed, a refused internal address, and a size limit             | 5, 7                                                         |
| 10  | Conflict detection for one member across tasks and synced events, shown as a warning when a task is planned                          | Tests cover overlap, touching ends, all-day and repeating events, and prove that another member's event titles never appear                                    | 9                                                            |
| 11  | Mailbox: read invitations and replies on a schedule, match them to a member by address, and list them for a manual accept or decline | Tests with recorded messages prove that each message is handled once, a reply only changes the participant who was invited, and unknown senders change nothing | 8, 10; platform for a mailbox library; a mailbox from Thomas |
| 12  | Automatic answers, off by default and turned on by each member                                                                       | Tests prove that a free slot is accepted, a conflict is declined, no reason is given to the sender, and nothing is sent for a member who has not turned it on  | 11                                                           |
| 13  | Finish: rewrite the README to match, screen reader and keyboard check, enable on a first host                                        | Every sentence of the README can be done in the app, and the module runs on an alpha host                                                                      | 1 to 12; platform for the host; Thomas for the go-ahead      |

Step 1 ships together with step 2, or with the module off, because opening the screens without team limits would show every team's tasks.

## Open questions

1. Should the module be off in `modules_statuses.json` until steps 1 and 2 are done? Recommended, because its only reachable page is "Hello World". The platform thread owns that file.
2. Is one shared mailbox for all members right for step 11, such as an address per host? Recommended, because it needs no member's mail password.
3. Which address should Skedulr live on: its own host, or beside Taskadabra? Needed for step 13 only.
4. For the platform thread: which calendar, ICS and mailbox libraries may be added, and is a shared public navigation planned that works without SynoPkgHub?
