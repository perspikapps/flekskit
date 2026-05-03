<?php

/**
 * WebhookController
 *
 * @description Controller for handling GitHub App webhook events.
 */

namespace Perspikapps\LaravelGithubApp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Perspikapps\LaravelGithubApp\Services\EventHandlerService;

class WebhookController extends Controller
{
    /**
     * The event handler service.
     *
     * @var EventHandlerService
     */
    protected $eventHandler;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(EventHandlerService $eventHandler)
    {
        $this->eventHandler = $eventHandler;
    }

    /**
     * Handle GitHub webhook events.
     *
     * @return Response
     */
    public function handle(Request $request, int $appId)
    {
        $app = GithubApp::where('app_id', $appId)->first();

        if (! $app) {
            return \response('App not found:'.$appId, 404);
        }

        $signature = $request->header('X-Hub-Signature-256');
        $event = $request->header('X-GitHub-Event');
        $deliveryId = $request->header('X-GitHub-Delivery');
        $payload = $request->getContent();

        // Verify webhook signature if a secret is configured
        if ($app->webhook_secret && ! $this->verifySignature($payload, $signature ?? '', $app->getWebhookSecretDecrypted())) {
            Log::warning('Invalid GitHub webhook signature', [
                'app_id' => $appId,
                'event' => $event,
                'delivery_id' => $deliveryId,
            ]);

            return \response('Invalid signature', 401);
        }

        return $this->processWebhook(
            $app,
            null,
            $event,
            $deliveryId,
            $payload,
            'GitHub webhook received',
            [
                'app_id' => $appId,
            ]
        );
    }

    /**
     * Handle GitHub webhook events sent to /github/event.
     *
     * This endpoint is designed to work with installation-level webhooks
     * and uses the X-GitHub-Hook-Installation-Target-ID header to identify the installation.
     *
     * @return Response
     */
    public function dispatchEvent(Request $request)
    {
        $event = $request->header('X-GitHub-Event');
        $deliveryId = $request->header('X-GitHub-Delivery');
        $installationId = $request->header('X-GitHub-Hook-Installation-Target-ID');
        $payload = $request->getContent();

        // Try to find the installation by installation ID
        $installation = null;
        if ($installationId) {
            $installation = GithubAppInstall::where('installation_id', $installationId)->first();
        }

        if (! $installation) {
            Log::warning('GitHub webhook received for unknown installation', [
                'installation_id' => $installationId,
                'event' => $event,
                'delivery_id' => $deliveryId,
            ]);

            // We'll still accept the webhook but log a warning
            // Can't verify the signature without an installation

            // If we can't find the installation, try to use the first active app as a fallback
            $app = GithubApp::has('installs')->first();
            if (! $app) {
                return \response('No active GitHub App found', 404);
            }
        } else {
            $app = $installation->app;

            // Verify webhook signature if a secret is configured
            $signature = $request->header('X-Hub-Signature-256');
            if ($installation->webhook_secret && ! $this->verifySignature($payload, $signature ?? '', $installation->getWebhookSecretDecrypted())) {
                Log::warning('Invalid GitHub webhook signature', [
                    'installation_id' => $installationId,
                    'event' => $event,
                    'delivery_id' => $deliveryId,
                ]);

                return \response('Invalid signature', 401);
            }
        }

        return $this->processWebhook(
            $app,
            $installation,
            $event,
            $deliveryId,
            $payload,
            'GitHub webhook event received',
            [
                'installation_id' => $installationId,
            ]
        );
    }

    /**
     * Backward-compatible alias for the installation-level webhook route.
     */
    public function handleEvent(Request $request)
    {
        return $this->dispatchEvent($request);
    }

    /**
     * Process a GitHub webhook after the route-specific app and installation lookups.
     */
    protected function processWebhook(
        GithubApp $app,
        ?GithubAppInstall $installation,
        string $event,
        string $deliveryId,
        string $payload,
        string $logMessage,
        array $context = []
    ): Response {
        $data = json_decode($payload, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid GitHub webhook payload', array_merge($context, [
                'event' => $event,
                'delivery_id' => $deliveryId,
                'error' => json_last_error_msg(),
            ]));

            return \response('Invalid payload', 400);
        }

        Log::info($logMessage, array_merge($context, [
            'event' => $event,
            'delivery_id' => $deliveryId,
        ]));

        $this->eventHandler->dispatchEvent($app, $installation, $event, $data, $deliveryId);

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
    protected function handleInstallationEvent(GithubApp $app, array $data): void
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
