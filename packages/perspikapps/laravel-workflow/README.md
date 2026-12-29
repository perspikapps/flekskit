<!-- @format -->

# Laravel Workflow

The engine behind the Workflow module and Taskadabra. It defines workflows and runs them step by step. It has no screens.

- A **workflow** is an ordered list of steps, created by one user in a team.
- A **run** is one execution, started by one user. It keeps its own copy of the steps, so editing or deleting a workflow never changes past runs.
- A workflow is private to the user who created it, and a run to the user who started it, for as long as that user is in the team. Sharing with the team is not built yet.

Steps are done by a person and can be ticked in any order. Steps done by the system come next: see [the roadmap](../../../modules/Workflow/ROADMAP.md).

## Use

```php
$workflow = app(CreateWorkflow::class)->handle($user, $team, 'Move house', [
    ['name' => 'Book a van'],
    ['name' => 'Pack', 'description' => 'Kitchen first'],
]);

$run = app(StartRun::class)->handle($user, $workflow);

app(CompleteStep::class)->handle($user, $run->steps->first());
app(ReopenStep::class)->handle($user, $run->steps->first());

$run->refresh()->progress; // 0 to 100

Workflow::visibleTo($user)->latest()->get();
WorkflowRun::visibleTo($user)->latest()->get();
```

Every action checks that the user may do it and throws `AuthorizationException` otherwise.

## Events

`RunStarted`, `StepCompleted` and `RunCompleted` are sent once the change is saved. A run that is reopened and finished again sends `RunCompleted` again.
