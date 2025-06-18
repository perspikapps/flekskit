<!-- @format -->

# Sample Implementation

This document provides a complete example of how to implement the Laravel GitHub App package in your own application.

## Step 1: Create a Controller for GitHub App Management

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Perspikapps\LaravelGithubApp\Facades\GitHubApp;

class GitHubAppManagementController extends Controller
{
    /**
     * Show a list of registered GitHub Apps.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Get all active GitHub Apps
        $apps = GitHubApp::getApps(true);

        // Get the current user's installations
        $userInstallations = GitHubApp::getUserInstallations(Auth::id());

        return view('github-apps.index', [
            'apps' => $apps,
            'userInstallations' => $userInstallations,
        ]);
    }

    /**
     * Show the create form.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('github-apps.create');
    }

    /**
     * Store a new GitHub App.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'webhook_secret' => 'nullable|string',
            'app_id' => 'nullable|string',
            'private_key' => 'nullable|string',
        ]);

        // Add tenant metadata if this is a multi-tenant app
        $validated['metadata'] = [
            'tenant_id' => $request->input('tenant_id')
        ];

        $app = GitHubApp::registerApp($validated);

        return redirect()->route('github-apps.index')
            ->with('success', 'GitHub App registered successfully!');
    }

    /**
     * Authorize a GitHub App for the current user.
     *
     * @param  int  $appId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function authorize($appId)
    {
        // This will use the package's routes to handle authorization
        return redirect()->route('github-app.authorize', ['appId' => $appId]);
    }

    /**
     * Show details for a specific GitHub App.
     *
     * @param  int  $appId
     * @return \Illuminate\View\View
     */
    public function show($appId)
    {
        $app = GitHubApp::getApp($appId);
        $isInstalled = GitHubApp::isInstalled($appId, Auth::id());

        return view('github-apps.show', [
            'app' => $app,
            'isInstalled' => $isInstalled,
        ]);
    }
}
```

## Step 2: Create Routes

```php
// In routes/web.php
Route::middleware(['auth'])->group(function () {
    Route::get('/github-apps', [GitHubAppManagementController::class, 'index'])->name('github-apps.index');
    Route::get('/github-apps/create', [GitHubAppManagementController::class, 'create'])->name('github-apps.create');
    Route::post('/github-apps', [GitHubAppManagementController::class, 'store'])->name('github-apps.store');
    Route::get('/github-apps/{app}', [GitHubAppManagementController::class, 'show'])->name('github-apps.show');
    Route::get('/github-apps/{app}/authorize', [GitHubAppManagementController::class, 'authorize'])->name('github-apps.authorize');
});
```

## Step 3: Create Views

### index.blade.php

```blade
<div class="container">
    <h1>GitHub Applications</h1>

    <a href="{{ route('github-apps.create') }}" class="btn btn-primary mb-4">Register New App</a>

    <div class="card mb-4">
        <div class="card-header">Registered GitHub Apps</div>
        <div class="card-body">
            @if($apps->isEmpty())
                <p>No GitHub Apps registered.</p>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($apps as $app)
                            <tr>
                                <td>{{ $app->name }}</td>
                                <td>{{ $app->is_active ? 'Active' : 'Inactive' }}</td>
                                <td>
                                    <a href="{{ route('github-apps.show', $app->id) }}" class="btn btn-sm btn-info">Details</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">Your GitHub Installations</div>
        <div class="card-body">
            @if($userInstallations->isEmpty())
                <p>You haven't installed any GitHub Apps yet.</p>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>App Name</th>
                            <th>Status</th>
                            <th>Installed At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($userInstallations as $installation)
                            <tr>
                                <td>{{ $installation->app->name }}</td>
                                <td>{{ $installation->status }}</td>
                                <td>{{ $installation->installed_at->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
```

### create.blade.php

```blade
<div class="container">
    <h1>Register GitHub App</h1>

    <form method="POST" action="{{ route('github-apps.store') }}">
        @csrf

        <div class="form-group mb-3">
            <label for="name">App Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>

        <div class="form-group mb-3">
            <label for="client_id">Client ID</label>
            <input type="text" class="form-control" id="client_id" name="client_id" required>
            <small class="form-text text-muted">This is provided by GitHub when you register the app.</small>
        </div>

        <div class="form-group mb-3">
            <label for="client_secret">Client Secret</label>
            <input type="password" class="form-control" id="client_secret" name="client_secret" required>
            <small class="form-text text-muted">This is provided by GitHub when you register the app.</small>
        </div>

        <div class="form-group mb-3">
            <label for="webhook_secret">Webhook Secret (Optional)</label>
            <input type="password" class="form-control" id="webhook_secret" name="webhook_secret">
            <small class="form-text text-muted">Used to verify webhook payloads.</small>
        </div>

        <div class="form-group mb-3">
            <label for="app_id">GitHub App ID (Optional)</label>
            <input type="text" class="form-control" id="app_id" name="app_id">
            <small class="form-text text-muted">The numeric ID of your GitHub App.</small>
        </div>

        <div class="form-group mb-3">
            <label for="private_key">Private Key (Optional)</label>
            <textarea class="form-control" id="private_key" name="private_key" rows="5"></textarea>
            <small class="form-text text-muted">The PEM format private key for your GitHub App.</small>
        </div>

        <div class="form-group mb-3">
            <label for="tenant_id">Tenant ID (Optional)</label>
            <input type="text" class="form-control" id="tenant_id" name="tenant_id">
            <small class="form-text text-muted">For multi-tenant applications.</small>
        </div>

        <button type="submit" class="btn btn-primary">Register App</button>
    </form>
</div>
```

### show.blade.php

```blade
<div class="container">
    <h1>GitHub App: {{ $app->name }}</h1>

    <div class="card mb-4">
        <div class="card-header">App Details</div>
        <div class="card-body">
            <p><strong>Client ID:</strong> {{ $app->client_id }}</p>
            <p><strong>Status:</strong> {{ $app->is_active ? 'Active' : 'Inactive' }}</p>
            <p><strong>Created:</strong> {{ $app->created_at->format('Y-m-d H:i') }}</p>

            @if(isset($app->metadata['tenant_id']))
                <p><strong>Tenant ID:</strong> {{ $app->metadata['tenant_id'] }}</p>
            @endif

            @if($isInstalled)
                <div class="alert alert-success">
                    This app is installed for your account.
                </div>
            @else
                <a href="{{ route('github-apps.authorize', $app->id) }}" class="btn btn-primary">
                    Install this GitHub App
                </a>
            @endif
        </div>
    </div>

    <a href="{{ route('github-apps.index') }}" class="btn btn-secondary">Back to List</a>
</div>
```

## Step 4: Create a Webhook Listener

```php
<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived;

class GitHubWebhookListener
{
    /**
     * Handle the event.
     *
     * @param  \Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived  $event
     * @return void
     */
    public function handle(GitHubWebhookReceived $event)
    {
        $eventType = $event->event;
        $payload = $event->payload;

        Log::info("GitHub webhook received: {$eventType}", [
            'app_id' => $event->app->id,
            'delivery_id' => $event->deliveryId,
        ]);

        switch ($eventType) {
            case 'push':
                $this->handlePushEvent($payload, $event->app);
                break;

            case 'pull_request':
                $this->handlePullRequestEvent($payload, $event->app);
                break;

            case 'installation':
                $this->handleInstallationEvent($payload, $event->app);
                break;

            // Add more event types as needed
        }
    }

    /**
     * Handle push events.
     *
     * @param array $payload
     * @param \Perspikapps\LaravelGithubApp\Models\GitHubApp $app
     * @return void
     */
    private function handlePushEvent(array $payload, $app)
    {
        $repository = $payload['repository']['full_name'];
        $branch = explode('/', $payload['ref'])[2];
        $commits = $payload['commits'];

        Log::info("Push to {$repository} on branch {$branch}", [
            'commit_count' => count($commits),
        ]);

        // Your custom logic for handling push events
        // For example, trigger a build, update a database, etc.
    }

    /**
     * Handle pull request events.
     *
     * @param array $payload
     * @param \Perspikapps\LaravelGithubApp\Models\GitHubApp $app
     * @return void
     */
    private function handlePullRequestEvent(array $payload, $app)
    {
        $action = $payload['action'];
        $prNumber = $payload['number'];
        $repository = $payload['repository']['full_name'];

        Log::info("Pull request #{$prNumber} {$action} in {$repository}");

        // Your custom logic for handling PR events
        // For example, run tests, deploy to staging, etc.
    }

    /**
     * Handle installation events.
     *
     * @param array $payload
     * @param \Perspikapps\LaravelGithubApp\Models\GitHubApp $app
     * @return void
     */
    private function handleInstallationEvent(array $payload, $app)
    {
        $action = $payload['action'];
        $installationId = $payload['installation']['id'];

        Log::info("Installation {$action} for installation ID {$installationId}");

        // Your custom logic for handling installation events
        // For example, update user permissions, send notifications, etc.
    }
}
```

## Step 5: Register the Webhook Listener in EventServiceProvider

```php
<?php

namespace App\Providers;

use App\Listeners\GitHubWebhookListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        GitHubWebhookReceived::class => [
            GitHubWebhookListener::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }
}
```

With these implementations, you have a complete solution for:

1. Registering GitHub Apps
2. Authorizing GitHub Apps for users
3. Handling GitHub webhook events
4. Managing GitHub App installations

This covers the complete workflow for integrating GitHub Apps into your Laravel application using the `perspikapps/laravel-github-app` package.
