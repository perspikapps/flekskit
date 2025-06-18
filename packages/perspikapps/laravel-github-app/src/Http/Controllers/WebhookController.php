<?php

/**
 * WebhookController
 *
 * @description Controller for handling GitHub App webhook events.
 */

namespace Perspikapps\LaravelGithubApp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived;
use Perspikapps\LaravelGithubApp\Models\GitHubApp;

class WebhookController extends Controller
{
    /**
     * Handle GitHub webhook events.
     *
     * @return \Illuminate\Http\Response
     */
    public function handle(Request $request, int $appId)
    {
        $app = GitHubApp::query()->find($appId);

        if (! $app) {
            return \response('App not found', 404);
        }

        $signature = $request->header('X-Hub-Signature-256');
        $event = $request->header('X-GitHub-Event');
        $deliveryId = $request->header('X-GitHub-Delivery');
        $payload = $request->getContent();

        // Verify webhook signature if a secret is configured
        if ($app->webhook_secret && ! $this->verifySignature($payload, $signature, $app->getWebhookSecretDecrypted())) {
            Log::warning('Invalid GitHub webhook signature', [
                'app_id' => $appId,
                'event' => $event,
                'delivery_id' => $deliveryId,
            ]);

            return \response('Invalid signature', 401);
        }

        // Log the webhook event
        Log::info('GitHub webhook received', [
            'app_id' => $appId,
            'event' => $event,
            'delivery_id' => $deliveryId,
        ]);

        // Parse payload to JSON
        $data = json_decode($payload, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid GitHub webhook payload', [
                'app_id' => $appId,
                'event' => $event,
                'delivery_id' => $deliveryId,
                'error' => json_last_error_msg(),
            ]);

            return \response('Invalid payload', 400);
        }

        // Dispatch an event so that the application can handle it
        Event::dispatch(new GitHubWebhookReceived($app, $event, $data, $deliveryId));

        // Special handling for app installation events
        if ($event === 'installation' && isset($data['action'])) {
            $this->handleInstallationEvent($app, $data);
        }

        return \response('Webhook received', 200);
    }

    /**
     * Verify the webhook signature.
     */
    protected function verifySignature(string $payload, string $signature, string $secret): bool
    {
        if (empty($signature) || empty($secret)) {
            return false;
        }

        // Format should be "sha256=<hash>"
        $signatureParts = explode('=', $signature, 2);
        if (count($signatureParts) !== 2 || $signatureParts[0] !== 'sha256') {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expectedSignature, $signatureParts[1]);
    }

    /**
     * Handle GitHub App installation events.
     */
    protected function handleInstallationEvent(GitHubApp $app, array $data): void
    {
        if (! isset($data['installation']['id'])) {
            return;
        }

        $installationId = $data['installation']['id'];
        $action = $data['action'];

        // Get the target type (user or organization)
        $targetType = isset($data['installation']['account']['type']) ?
            strtolower($data['installation']['account']['type']) : 'user';

        // Get the target ID (GitHub ID)
        $targetId = $data['installation']['account']['id'] ?? null;

        // Handle installation events
        switch ($action) {
            case 'created':
                // An app was installed - we might not have a user_id yet
                $app->installations()->updateOrCreate(
                    ['installation_id' => $installationId],
                    [
                        'target_type' => $targetType,
                        'target_id' => $targetId,
                        'status' => 'active',
                        'installed_at' => Date::now(),
                    ]
                );
                break;

            case 'deleted':
                // An app was uninstalled
                $app->installations()
                    ->where('installation_id', $installationId)
                    ->update([
                        'status' => 'uninstalled',
                        'uninstalled_at' => Date::now(),
                    ]);
                break;

            case 'suspend':
                // An app was suspended
                $app->installations()
                    ->where('installation_id', $installationId)
                    ->update(['status' => 'suspended']);
                break;

            case 'unsuspend':
                // An app was unsuspended
                $app->installations()
                    ->where('installation_id', $installationId)
                    ->update(['status' => 'active']);
                break;
        }
    }
}
