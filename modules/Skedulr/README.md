<!-- @format -->

# Skedulr Task Management

## Overview

The Skedulr Task resource provides comprehensive task management capabilities with an intuitive admin interface. All task properties are fully editable, and the interface includes clickable badges that automatically filter the task list.

## Features

### Clickable Badges & Filters

All badges in the task list are clickable and will automatically filter the table to show only tasks matching that criteria:

- **Status Badges**: Click any status badge to filter by that status
- **Priority Badges**: Click priority badges to see only tasks with that priority level
- **Type Badges**: Filter by task type (Normal, Milestone, Start Point, etc.)
- **Owner/Assigned**: Click on user names to filter by owner or assignee
- **Overdue Status**: Click on overdue/completed/on-time badges to filter accordingly

### Statistics Widget

The dashboard shows key metrics with clickable statistics:

- **Total Tasks**: Shows all tasks of the team
- **Completed**: Successfully completed tasks
- **In Progress**: Currently active tasks
- **Pending**: Tasks waiting to start
- **Overdue**: Tasks past their due date
- **High Priority**: High and urgent priority tasks

Each statistic is clickable and will navigate to the filtered task list.

### Form Sections

The task form is organized into logical sections:

1. **Task Information**: Basic details (name, notes)
2. **Assignment & Ownership**: Owner and assignee selection
3. **Scheduling & Timeline**: Start/end dates with min/max constraints
4. **Task Properties**: Type, status, priority, category, duration
5. **Progress & Dependencies**: Progress tracking and task dependencies
6. **Recurrence & Calendar**: How the task repeats, and calendar integration
7. **Metadata & Tags**: Tags, email participants, custom metadata

### Calendar and Timeline

- **Calendar**: The tasks of a month on each of their days, as a grid, or as a list of days on a phone
- **Timeline**: The same month as bars, with the status, the person and the task that comes before
- Tasks without a date are counted below, not shown

### Bulk Actions

Multiple tasks can be selected and:

- Marked as completed
- Updated with new priority levels
- Deleted

### Task Dependencies

Tasks can depend on other tasks:

- **Depends On**: Select which task must be completed first. Until it is, the task can be neither started nor completed
- **No loops**: A task cannot depend on itself, directly or through other tasks
- **Blocking Tasks**: View which tasks are waiting for this one

### Recurring Tasks

A task can repeat every day, week or month, with or without a last date. It needs a start or an end date.

- When a task that repeats is completed, the next one is created with the same content and all its dates moved
- The next task has no dependency, because the previous one is already done
- Only the next task keeps repeating, so completing the same task again creates nothing
- A task on the last day of a long month moves to the last day of a short one, then back
- A task completed late still creates the very next date, even when that date is past
- The calendar and the timeline show the current task, not the later ones

### Advanced Features

- **Calendar Integration**: ICS UID for calendar sync
- **Email Notifications**: Track when emails were sent
- **Progress Tracking**: Visual progress percentage
- **Overdue Detection**: Automatic overdue status calculation

## Usage Examples

### Creating a New Task

1. Navigate to Skedulr > Tasks
2. Click "New Task"
3. Fill in the required fields (Name, Owner)
4. Set optional scheduling, dependencies, and metadata
5. Save

### Filtering Tasks

- Click any badge in the table to auto-filter
- Use the filter sidebar for complex combinations
- Save frequently used filter combinations

### Managing Dependencies

1. Edit a task
2. In "Progress & Dependencies" section
3. Select "Depends On Task" to create dependency
4. Dependent tasks will show in the "Blocking Tasks" list

### Tracking Progress

- Update progress percentage in edit form
- Mark tasks as completed using the action button
- View overdue tasks using the red badges or statistics

## Navigation

Access Skedulr tasks through:

- **Main Menu**: Skedulr > Tasks
- **Statistics Widget**: Click any statistic for filtered view
- **Badge Clicks**: Any badge in any table
- **Direct URL**: `/app/{team}/skedulr/tasks`

## Permissions

Tasks belong to a team. Every member of the team can view, create, edit and delete its tasks; nobody else can see them.

## Browser tests

`tests/Browser` opens the task screens in a real browser and saves screenshots to `tests/Browser/Screenshots` at the root of the repository. The tests are skipped until the assets are built:

```bash
npm run build && npx playwright install chromium
vendor/bin/pest modules/Skedulr/tests/Browser
```
