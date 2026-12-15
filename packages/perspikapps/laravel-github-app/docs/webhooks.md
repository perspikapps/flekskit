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

Every incoming webhook must carry a valid `X-Hub-Signature-256` header. Webhooks are rejected with `401` when the signature is missing or invalid, **or when the app has no webhook secret configured** — a webhook secret is mandatory.

On the `/github-app/event` endpoint, the app is taken from the stored installation. For an installation that is not stored yet (e.g. `installation.created`), the app is the one whose webhook secret verifies the signature (narrowed to `installation.app_id` when present).

## Event dispatching

When a webhook is received, the package dispatches both `GithubWebhookReceivedEvent` (always, used for logging) and a typed event based on the webhook type:

- `GithubPushEvent` - For `push` events
- `GithubPullRequestEvent` - For `pull_request` events
- `GithubIssueEvent` - For `issues` events
- `GithubAppInstallationEvent` - For `installation` events
- `GithubRepositoriesEvent` - For `installation_repositories` events
- `GithubReleaseEvent` - For `release` events
- `GithubAppEvent` - Base class, dispatched for all other event types

You can listen for these events in your application:

```php
use Perspikapps\LaravelGithubApp\Events\GithubPushEvent;

class PushEventListener
{
    public function handle(GithubPushEvent $event)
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
