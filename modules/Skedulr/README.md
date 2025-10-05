# Skedulr Module - Intelligent Agenda Management

## Overview

Skedulr is a comprehensive task and calendar management module for FleksKit that provides advanced scheduling capabilities including task dependencies, constraint management, external calendar integration, automated invitation processing, and conflict detection.

## Key Features

### 1. Enhanced Task Model with Dependencies
- **Many-to-many task dependencies** with multiple relationship types (Finish-to-Start, Start-to-Start, etc.)
- **Lag time support** for flexible scheduling between dependent tasks
- **Task constraints** including start/end date boundaries and duration limits
- **Critical path calculation** for project planning
- **Slack time analysis** to identify scheduling flexibility

### 2. External Calendar Integration
- **iCal feed subscription** (RFC 5545 compliant)
- **Automatic synchronization** with configurable frequencies (manual, hourly, daily)
- **Event parsing and aggregation** from multiple calendar sources
- **Visual distinction** with color-coded calendar displays
- **Authentication support** for protected calendar feeds

### 3. Automated Invitation Processing
- **Email monitoring** for calendar invitations
- **Intelligent conflict detection** across tasks and events
- **Automatic accept/decline** responses based on availability
- **Decision logging** with detailed conflict rationale
- **Response generation** via SMTP

### 4. Conflict Detection Engine
- **Real-time overlap analysis** across all scheduling sources
- **Multi-source checking** (tasks, calendar events, invitations)
- **Sub-200ms performance** for invitation processing
- **Detailed conflict reporting** with affected items

### 5. Filament Admin Interface
- **External Calendar Resource** for managing iCal subscriptions
- **Invitation Log Resource** for viewing processing history
- **Enhanced Task Resource** with dependency and constraint management
- **One-click sync** actions for calendars
- **Filtering and search** capabilities

## Quick Start

### Managing External Calendars

Navigate to **Skedulr > External Calendars** in the admin panel to:
- Add new calendar subscriptions with iCal URLs
- Configure sync frequencies and authentication
- Monitor sync status and view event counts
- Manually trigger synchronization

### Command Line Tools

```bash
# Sync external calendars
php artisan skedulr:sync-calendars
php artisan skedulr:sync-calendars --calendar-id=1 --force

# Process calendar invitations
php artisan skedulr:process-invitations
php artisan skedulr:process-invitations --daemon --interval=300
```

## Configuration

Configure Skedulr in `modules/Skedulr/config/config.php` or via environment variables:

```env
# Calendar sync settings
SKEDULR_SYNC_FREQUENCY=hourly
SKEDULR_SYNC_TIMEOUT=30

# Email invitation processing
SKEDULR_INVITATIONS_ENABLED=false
SKEDULR_INVITATION_EMAIL=calendar@example.com
SKEDULR_IMAP_HOST=imap.example.com
SKEDULR_IMAP_PORT=993
SKEDULR_IMAP_USERNAME=calendar@example.com
SKEDULR_IMAP_PASSWORD=your-password

# Conflict detection
SKEDULR_CONFLICT_DETECTION=true
SKEDULR_CONFLICT_BUFFER=0
```

## API Usage Examples

### Detect Scheduling Conflicts

```php
use Modules\Skedulr\Actions\DetectSchedulingConflicts;

$action = new DetectSchedulingConflicts();
$result = $action->handle([
    'start_date' => '2025-01-27 10:00:00',
    'end_date' => '2025-01-27 11:00:00',
    'user_id' => 1,
]);

if ($result['has_conflicts']) {
    // Handle conflicts
}
```

### Validate Task Constraints

```php
use Modules\Skedulr\Actions\ValidateTaskConstraints;

$action = new ValidateTaskConstraints();
$result = $action->handle([
    'task_id' => 1,
    'start_date' => '2025-01-27 09:00:00',
    'end_date' => '2025-01-27 17:00:00',
]);

if (!$result['is_valid']) {
    // Handle constraint violations
    foreach ($result['violations'] as $violation) {
        echo $violation['message'];
    }
}
```

### Calculate Critical Path

```php
use Modules\Skedulr\Actions\CalculateCriticalPath;

$action = new CalculateCriticalPath();
$result = $action->handle([
    'task_ids' => [1, 2, 3, 4, 5],
]);

// Access critical tasks
foreach ($result['critical_path'] as $task) {
    echo "{$task['title']} is on the critical path\n";
}
```

### Sync External Calendar

```php
use Modules\Skedulr\Actions\SyncExternalCalendar;

$action = new SyncExternalCalendar();
$result = $action->handle([
    'calendar_id' => 1,
]);

echo "Synced {$result['statistics']['processed']} events\n";
```

## Database Schema

### Core Tables
- `skedulr_tasks` - Enhanced task records with scheduling fields
- `skedulr_task_dependencies` - Many-to-many task dependencies
- `skedulr_task_constraints` - Task scheduling constraints
- `skedulr_external_calendars` - External calendar subscriptions
- `skedulr_calendar_events` - Events from external calendars
- `skedulr_invitation_logs` - Calendar invitation processing history

## Performance Characteristics

- **Timeline rendering**: Optimized for 1000+ tasks
- **Conflict detection**: < 200ms response time
- **Calendar aggregation**: Supports 10+ external feeds
- **Critical path calculation**: Efficient forward/backward pass algorithm

## Troubleshooting

### Calendar Sync Issues
1. Check sync status in External Calendars resource
2. Verify iCal URL is accessible
3. Review `last_sync_error` field for details
4. Manually trigger sync to test

### Invitation Processing Issues
1. Verify IMAP connection settings
2. Check email credentials
3. Review invitation logs
4. Check Laravel logs for errors

## License

Part of the FleksKit ecosystem - MIT License
