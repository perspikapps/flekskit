<!-- @format -->

# GitHub Webhook Events

This package now supports receiving and validating GitHub webhook events. It follows the GitHub webhook event format as described in the GitHub documentation: [Webhook events and payloads](https://docs.github.com/en/webhooks/webhook-events-and-payloads).

## Webhook endpoints

The package provides two webhook endpoints:

1. **Legacy endpoint**: `/github/webhook/{appId}` - This endpoint is app-level and uses the app's webhook secret for validation.
2. **New event endpoint**: `/github/event` - This endpoint is installation-level and uses the installation's webhook secret for validation.

## Setting up webhook secrets

Each GitHub App installation can have its own webhook secret. To set a webhook secret for an installation:

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

// Set a specific webhook secret
$webhookSecret = GithubApp::setWebhookSecret($installationId, 'my-webhook-secret');

// Or generate a random webhook secret
$randomSecret = GithubApp::setWebhookSecret($installationId);
```

## Validating webhooks

All incoming webhooks are automatically validated using the webhook secret if one is configured. If no webhook secret is found, the webhook will still be processed but a warning will be logged.

## Event dispatching

When a webhook is received, the package dispatches both the legacy `GitHubWebhookReceived` event and a specific event based on the webhook type:

- `PushEvent` - For `push` events
- `PullRequestEvent` - For `pull_request` events
- `IssueEvent` - For `issues` events
- `GithubAppInstallEvent` - For `installation` events
- `GitHubWebhookEvent` - Base class for all other event types

You can listen for these events in your application:

```php
use Perspikapps\LaravelGithubApp\Events\PushEvent;

class PushEventListener
{
    public function handle(PushEvent $event)
    {
        // Access event data
        $app = $event->app;
        $installation = $event->installation;
        $payload = $event->payload;

        // Handle the event
        // ...
    }
}
```

## Configuration

Add your webhook configuration to your `config/github-app.php` file:

```php
'app' => [
    'myapp' => [
        'name' => 'My GitHub App',
        'webhook_secret' => env('GITHUB_APP_WEBHOOK_SECRET'),
        'permissions' => [
            'contents' => 'write',
            'issues' => 'write',
            'pull_requests' => 'write',
        ],
        'events' => [
            'push',
            'pull_request',
            'issues',
        ],
    ],
],
```

In your GitHub App settings, set the webhook URL to:

- `https://your-app.com/github/event` for installation-level webhooks
- `https://your-app.com/github/webhook/{appId}` for app-level webhooks

The routes prefix (`github`) can be customized in the config.
