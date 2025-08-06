<!-- @format -->

# Root Task Management

## Overview

The root Task resource provides comprehensive task management capabilities for the base Task model. It displays tasks that are visible to the current user based on their team memberships and assignments.

## Features

### Clickable Badges & Filters

All badges in the task list are clickable and will automatically filter the table:

- **Team Badges**: Click any team badge to filter by that team
- **User Badges**: Click on assigned user names to filter by that assignee

### Statistics Widget

The dashboard shows key metrics with clickable statistics:

- **Total Visible Tasks**: All tasks you can access
- **My Tasks**: Tasks assigned directly to you
- **Team Tasks**: Tasks from your teams
- **Unassigned**: Tasks without assignee

Each statistic is clickable and will navigate to the filtered task list.

### Quick Actions

- **Assign to Me**: Quickly assign unassigned tasks to yourself
- **View/Edit/Delete**: Standard CRUD operations

### Advanced Filtering

Built-in filters include:

- **Team Filter**: Show tasks from specific teams
- **Assigned User**: Filter by assignee
- **Current Team Only**: Toggle to show only current team tasks
- **My Tasks**: Toggle to show only tasks assigned to you

### Bulk Actions

Select multiple tasks to:

- Delete multiple tasks
- Assign selected tasks to a team

## User Visibility

Tasks are filtered based on user access:

- Tasks assigned directly to the user
- Tasks from ANY team the user belongs to
- Proper security filtering ensures users only see appropriate tasks

## Navigation

Access root tasks through:

- **Main Menu**: Task Management > Tasks
- **Statistics Widget**: Click any statistic for filtered view
- **Badge Clicks**: Any badge in any table
- **My Tasks Widget**: From dashboard

## Integration

The root task resource integrates with:

- **Team Management**: Proper team-based filtering
- **User Management**: User assignment and filtering
- **Dashboard Widgets**: Statistics and recent tasks display

## Technical Notes

- Uses `forUserTeams()` and `forUser()` scopes for proper filtering
- Implements clickable badges with URL-based filtering
- Provides comprehensive CRUD operations
- Follows Filament best practices for resource organization
