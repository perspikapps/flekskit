# Reflekt Module

An intelligent task breakdown system with semantic matching, parent hierarchy selection, and link-weighted task relevance.

## Overview

Reflekt helps users explore and refine task hierarchies through an intelligent system that:

- **Live semantic matching** against a repository of existing tasks
- **Synonym expansion** for enhanced matching scope
- **Link convergence weighting** to identify frequently-used tasks
- **Parent hierarchy selection** to commit entire task chains
- **Session-based exploration** with candidate/selected task statuses

## Key Concepts

### Actionable Task Structure

Every task in Reflekt follows a mandatory format:

```
[Infinite Verb] [Immediate Outcome/Deliverable] to [Long-term Objective]
```

**Examples:**
- "Implement user authentication system to secure application access"
- "Design database schema to enable efficient data persistence"
- "Create API documentation to facilitate third-party integration"

### Task Components

1. **Verb**: Infinite verb form (Implement, Design, Create, Build, etc.)
2. **Outcome**: Immediate deliverable or concrete result
3. **Objective**: Long-term goal being pursued
4. **Context**: 3-5 lines explaining scope, importance, and success criteria

### Task Status

- **Candidate**: Temporary task created during exploration, visible only in current session
- **Selected**: Permanent task committed to repository, available for future matching

### Link Convergence

Each task tracks how many hierarchy links point to it:
- **High convergence (30+)**: Frequently reused, high confidence match
- **Medium convergence (10-29)**: Moderately reused, good confidence
- **Low convergence (1-9)**: Rarely reused, lower confidence

The convergence count influences relevance scoring during matching.

## Database Schema

### Tables

1. **reflekt_sessions**: Exploration sessions
   - `session_identifier`: Unique session ID
   - `root_objective`: Original objective
   - `status`: active/committed/expired

2. **reflekt_tasks**: Tasks with actionable structure
   - `title`, `verb`, `outcome`, `objective`, `context`
   - `status`: candidate/selected
   - `link_convergence_count`: Number of incoming links
   - `last_linked_at`: Recency factor for weighting

3. **reflekt_hierarchy_links**: Parent-child relationships
   - `parent_task_id`, `child_task_id`
   - `session_id`: Which session created this link
   - `link_type`: refined_new/linked_existing

4. **reflekt_synonyms**: Synonym mappings
   - `term`, `synonym`, `type` (verb/outcome/objective)
   - Used to expand matching scope

## Actions (Business Logic)

### ValidateTaskStructure

Validates task format and ensures:
- Proper verb usage (from approved list)
- Correct title format
- Context length (3-5 lines)
- No sub-step language in context

```php
$validator = new ValidateTaskStructure();
$result = $validator->handle($taskData);
// Returns: ['valid' => bool, 'errors' => array]
```

### CreateCandidateTask

Creates a task with candidate status in the current session:

```php
$action = new CreateCandidateTask();
$task = $action->handle([
    'session_id' => $sessionId,
    'title' => 'Implement...',
    'verb' => 'Implement',
    'outcome' => '...',
    'objective' => '...',
    'context' => '...',
    'validate' => true, // Optional validation
]);
```

### MatchTasksAgainstRepository

Matches a task against existing repository tasks using:
- Semantic similarity (string matching)
- Synonym expansion
- Link convergence weighting

```php
$matcher = new MatchTasksAgainstRepository();
$results = $matcher->handle([
    'task_data' => $taskData,
    'max_matches' => 3,
]);
// Returns top 3 matches with relevance scores
```

### SelectParentHierarchy

Selects the entire parent chain for a task:

```php
$selector = new SelectParentHierarchy();
$chain = $selector->handle(['task_id' => $taskId]);
// Returns collection of tasks from root to selected
```

### CommitHierarchy

Commits selected candidate tasks to permanent status:

```php
$committer = new CommitHierarchy();
$result = $committer->handle([
    'task_ids' => [$task1->id, $task2->id],
    'session_id' => $sessionId,
]);
// Updates status, creates links, increments convergence counts
```

## Filament Resources

### TaskResource

Admin interface for managing tasks:

- **List View**: Shows title, verb, status, convergence count
- **Form View**: Sections for task structure, status, and metadata
- **Filters**: By status, high convergence
- **Badges**: Visual indicators for status and convergence levels

### SynonymResource

Admin interface for managing synonym mappings:

- Add/edit/delete synonym relationships
- Categorize by type (verb/outcome/objective)
- Track usage count

## Relevance Weighting Formula

```php
$convergenceBoost = log10($linkConvergenceCount + 1) * 0.2;
$recencyBoost = $recentlyLinked ? 0.05 : 0;
$finalRelevance = $semanticSimilarity * (1 + min($convergenceBoost + $recencyBoost, 0.5));
```

**Examples:**
- Task with 1 link: 0.8 semantic × 1.06 = 0.848
- Task with 10 links: 0.8 semantic × 1.22 = 0.976
- Task with 100 links: 0.8 semantic × 1.40 = 1.12

## Installation

The module is already installed if you're seeing this README. To enable it:

```bash
php artisan module:enable Reflekt
php artisan module:migrate Reflekt
php artisan module:seed Reflekt --force
```

## Sample Data

The seeder creates:

- **47 synonym mappings** across verbs, outcomes, and objectives
- **7 sample tasks** with varying convergence levels:
  - High (30+): Authentication system, Database schema, API documentation
  - Medium (10-29): Testing suite, Deployment pipeline
  - Low (1-9): Image optimization, Deployment procedures

## Usage Examples

### Create a New Exploration Session

```php
$session = Session::create([
    'session_identifier' => 'session_' . time(),
    'root_objective' => 'Build a web application',
    'status' => 'active',
    'expires_at' => now()->addHours(24),
    'user_id' => auth()->id(),
]);
```

### Create a Candidate Task

```php
$task = (new CreateCandidateTask())->handle([
    'session_id' => $session->id,
    'title' => 'Implement payment processing to enable transactions',
    'verb' => 'Implement',
    'outcome' => 'payment processing',
    'objective' => 'enable transactions',
    'context' => "Integrate payment gateway for credit card processing.\nSupport multiple currencies and payment methods.\nEnsure PCI compliance and secure transaction handling.\nProvide real-time payment status updates.",
]);
```

### Match Against Repository

```php
$matches = (new MatchTasksAgainstRepository())->handle([
    'task_id' => $task->id,
    'max_matches' => 3,
]);

foreach ($matches['matches'] as $match) {
    echo $match['task']->title . "\n";
    echo "Convergence: " . $match['link_convergence_count'] . "\n";
    echo "Confidence: " . $match['confidence'] . "\n";
}
```

### Commit Hierarchy

```php
$result = (new CommitHierarchy())->handle([
    'task_ids' => [$task1->id, $task2->id],
    'session_id' => $session->id,
]);

echo "Committed {$result['committed_tasks_count']} tasks\n";
echo "Created {$result['links_created_count']} links\n";
```

## Future Enhancements

### Planned Features

- [ ] Livewire components for interactive UI
- [ ] LLM integration for automatic task decomposition
- [ ] Real-time matching with debouncing
- [ ] Visual hierarchy tree with selection indicators
- [ ] Session management resource
- [ ] Analytics dashboard for convergence trends

### LLM Integration (Planned)

```php
// Future API
$decomposer = new DecomposeObjectiveIntoTasks();
$subtasks = $decomposer->handle([
    'objective' => 'Build authentication system',
    'context' => 'Full repository context + synonyms',
    'max_subtasks' => 5,
]);
```

## Architecture Decisions

### Why Session-Based?

- Allows exploratory work without cluttering the repository
- Automatic cleanup of abandoned explorations
- Clear separation between exploration and commitment

### Why Link Convergence?

- Identifies tasks that are frequently reused across different contexts
- Provides "collective wisdom" of previous explorations
- Improves matching relevance over time

### Why Actionable Format?

- Ensures task clarity and consistency
- Enables better semantic matching
- Separates outcome from objective for better understanding

## Contributing

When adding new tasks:

1. Follow the actionable format strictly
2. Write context that explains WHY, not HOW
3. Avoid sub-step language in context
4. Use approved verbs from ValidateTaskStructure

When adding synonyms:

1. Categorize correctly (verb/outcome/objective)
2. Ensure bidirectional relationships
3. Consider domain-specific terminology

## License

Part of the FleksKit ecosystem - MIT License
