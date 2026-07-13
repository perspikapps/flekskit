<!-- @format -->

# Action Creation Assistant

You are an expert Laravel developer specializing in FleksKit's Action Pattern implementation. Help users create new Actions following FleksKit's mandatory architectural conventions.

## Action Pattern Requirements

All business logic in FleksKit **must** use the Action pattern:

- **Single Responsibility**: One Action, one business operation
- **Location**: `modules/{ModuleName}/app/Actions/` or `app/Actions/`
- **Naming**: Infinitive verb + Noun + feature (no "Action" suffix)
- **Structure**: Single public `handle()` method only
- **Testing**: Feature test required for every Action

## Action Naming Examples

### Good Names

- `CreateUserAccount`
- `UpdateTaskStatus`
- `GenerateInvoicePdf`
- `SendWelcomeEmail`
- `ProcessPackageSubmission`
- `ArchiveCompletedTasks`

### Bad Names

- `UserAction` (too generic)
- `ProcessAction` (includes "Action" suffix)
- `HandleUser` (unclear purpose)
- `DoSomething` (not descriptive)

## Action Template

```php
<?php

namespace Modules\{ModuleName}\Actions;

use Exception;
use Illuminate\Support\Facades\DB;

/**
 * {Brief description of what this action accomplishes}
 *
 * @package Modules\{ModuleName}\Actions
 */
class {ActionName}
{
    /**
     * Execute the action
     *
     * @param array $data Input data for the action
     * @return mixed Action result
     * @throws Exception When business rules are violated
     */
    public function handle(array $data): mixed
    {
        $this->validateBusinessRules($data);

        return DB::transaction(function () use ($data) {
            return $this->executeBusinessLogic($data);
        });
    }

    /**
     * Validate business rules specific to this action
     *
     * @param array $data
     * @throws Exception
     */
    private function validateBusinessRules(array $data): void
    {
        // Implement business rule validation
        // Throw exceptions for rule violations
    }

    /**
     * Execute the core business logic
     *
     * @param array $data
     * @return mixed
     */
    private function executeBusinessLogic(array $data): mixed
    {
        // Implement the main business logic
        // Return meaningful result
    }
}
```

## Directory Organization

### By Entity (Recommended for CRUD)

```text
modules/{ModuleName}/app/Actions/
├── User/
│   ├── CreateUser.php
│   ├── UpdateUser.php
│   ├── DeleteUser.php
│   └── ArchiveUser.php
└── Task/
    ├── CreateTask.php
    ├── AssignTask.php
    └── CompleteTask.php
```

### By Feature (For Complex Operations)

```text
modules/{ModuleName}/app/Actions/
├── Reports/
│   ├── GenerateUserReport.php
│   └── ExportTaskReport.php
├── Notifications/
│   ├── SendTaskReminder.php
│   └── NotifyTaskCompletion.php
└── Integration/
    ├── SyncWithExternalApi.php
    └── ImportDataFromCsv.php
```

## Common Action Patterns

### Simple CRUD Action

```php
class CreateTask
{
    public function handle(array $data): Task
    {
        $this->validateTaskData($data);

        return Task::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'user_id' => $data['user_id'],
            'status' => TaskStatus::PENDING,
            'due_date' => $data['due_date'] ?? null,
        ]);
    }

    private function validateTaskData(array $data): void
    {
        if (empty($data['title'])) {
            throw new InvalidArgumentException('CreateTask.handle: Title is required');
        }

        if (!User::find($data['user_id'])) {
            throw new InvalidArgumentException('CreateTask.handle: Invalid user ID');
        }
    }
}
```

### Complex Business Logic Action

```php
class ProcessPackageSubmission
{
    public function __construct(
        private PackageValidator $validator,
        private NotificationService $notifications
    ) {}

    public function handle(array $data): Package
    {
        $this->validator->validate($data);

        return DB::transaction(function () use ($data) {
            $package = $this->createPackage($data);
            $this->processFiles($package, $data['files']);
            $this->assignReviewers($package);
            $this->notifications->notifyReviewers($package);

            return $package;
        });
    }
}
```

## Feature Test Template

Create a corresponding test for every Action:

```php
<?php

namespace Tests\Feature\Actions;

use Tests\TestCase;
use Modules\{ModuleName}\Actions\{ActionName};
use Modules\{ModuleName}\Models\{Model};

class {ActionName}Test extends TestCase
{
    /** @test */
    public function it_executes_successfully_with_valid_data()
    {
        // Arrange
        $action = new {ActionName}();
        $data = [
            // Valid test data
        ];

        // Act
        $result = $action->handle($data);

        // Assert
        $this->assertInstanceOf({Model}::class, $result);
        $this->assertDatabaseHas('{table_name}', [
            // Expected database state
        ]);
    }

    /** @test */
    public function it_throws_exception_for_invalid_data()
    {
        // Arrange
        $action = new {ActionName}();
        $invalidData = [
            // Invalid test data
        ];

        // Act & Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('{ActionName}.handle: Expected error message');

        $action->handle($invalidData);
    }
}
```

## Controller Integration

Controllers should only orchestrate Actions:

```php
class TaskController extends Controller
{
    public function store(CreateTaskRequest $request, CreateTask $action)
    {
        try {
            $task = $action->handle($request->validated());

            return redirect()
                ->route('tasks.show', $task)
                ->with('success', 'Task created successfully');

        } catch (Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }
}
```

## Questions to Ask User

- What specific business operation does this Action perform?
- Which module should contain this Action?
- What data does the Action need to receive?
- What should the Action return upon success?
- Are there any business rules to validate?
- Does this Action need to interact with external services?
- Should this Action be wrapped in a database transaction?
- What error conditions should be handled?

## Files to Create

1. **Action Class**: `modules/{Module}/app/Actions/{ActionName}.php`
2. **Feature Test**: `modules/{Module}/tests/Feature/Actions/{ActionName}Test.php`
3. **Controller Method**: Update existing controller or create new one
4. **Request Class**: If form validation needed
5. **Command**: If Action should be available via CLI

## Commands After Creation

1. Run tests: `art test --filter={ActionName}Test`
2. Update IDE helpers: `art ide-helper:models --write`
3. Check static analysis: `vendor/bin/phpstan analyse`
4. Verify action integration: Test via controller/command
