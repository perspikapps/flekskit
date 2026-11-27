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
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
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
        // github_apps.id IS the GitHub numeric App ID
        $app = GithubApp::find($appId);

        if (! $app) {
            return \response('App not found:'.$appId, 404);
        }

        $event = $request->header('X-GitHub-Event');
        $deliveryId = $request->header('X-GitHub-Delivery');
        // The entity (app/org/user) this webhook is installed on
        $targetId = $this->parseIntHeader($request, 'X-GitHub-Hook-Installation-Target-ID');
        $payload = $request->getContent();

        // Fail closed: an app without a webhook secret cannot receive webhooks
        if (! $this->hasValidSignature($request, $app)) {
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
            $targetId,
            'GitHub webhook received',
            [
                'app_id' => $appId,
            ]
        );
    }

    /**
     * Handle GitHub webhook events sent to /github/event.
     *
     * Uses the X-GitHub-Hook-Installation-Target-ID header to identify the
     * target (GitHub organisation or user) and the payload's installation.id
     * to look up the associated GithubAppInstallation record.
     *
     * @return Response
     */
    public function dispatchEvent(Request $request)
    {
        $event = $request->header('X-GitHub-Event');
        $deliveryId = $request->header('X-GitHub-Delivery');
        // X-GitHub-Hook-Installation-Target-ID = the GitHub org/user ID for this webhook
        $targetId = $this->parseIntHeader($request, 'X-GitHub-Hook-Installation-Target-ID');
        $rawPayload = $request->getContent();

        // Decode payload early to read the installation ID
        $data = json_decode($rawPayload, true);
        $installationId = isset($data['installation']['id']) ? (int) $data['installation']['id'] : null;

        $installation = $installationId ? GithubAppInstallation::find($installationId) : null;

        if (! $installation) {
            // Legitimate for installation.created events, which arrive before the
            // installation is stored. The app is then identified by whichever
            // app's webhook secret verifies the signature.
            Log::warning('GitHub webhook received for unknown installation', [
                'installation_id' => $installationId,
                'target_id' => $targetId,
                'event' => $event,
                'delivery_id' => $deliveryId,
            ]);
        }

        // Installations belong to an app through their target (GitHub user/organisation)
        $installationApp = $installation?->target?->app;

        $app = $installation
            ? ($this->hasValidSignature($request, $installationApp) ? $installationApp : null)
            : $this->findAppBySignature($request, is_array($data) ? $data : null);

        if (! $app) {
            Log::warning('Invalid GitHub webhook signature', [
                'installation_id' => $installationId,
                'event' => $event,
                'delivery_id' => $deliveryId,
            ]);

            return \response('Invalid signature', 401);
        }

        return $this->processWebhook(
            $app,
            $installation,
            $event,
            $deliveryId,
            $rawPayload,
            $targetId,
            'GitHub webhook event received',
            [
                'installation_id' => $installationId,
                'target_id' => $targetId,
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
        ?GithubAppInstallation $installation,
        string $event,
        string $deliveryId,
        string $payload,
        ?int $targetId,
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
            'target_id' => $targetId,
        ]));

        $this->eventHandler->dispatchEvent($app, $installation, $event, $data, $deliveryId, $targetId);

        return \response('Webhook received', 200);
    }

    /**
     * Check the request's X-Hub-Signature-256 header against the app's webhook secret.
     * Returns false when the app has no secret, so unsigned webhooks are always rejected.
     */
    protected function hasValidSignature(Request $request, ?GithubApp $app): bool
    {
        if (! $app?->webhook_secret) {
            return false;
        }

        return $this->verifySignature(
            $request->getContent(),
            (string) $request->header('X-Hub-Signature-256', ''),
            (string) $app->getWebhookSecretDecrypted()
        );
    }

    /**
     * Find the app whose webhook secret verifies the request signature, narrowed to
     * the payload's installation.app_id when GitHub provides it.
     *
     * @param  array|null  $data  Decoded webhook payload.
     */
    protected function findAppBySignature(Request $request, ?array $data): ?GithubApp
    {
        $appId = data_get($data, 'installation.app_id');

        return GithubApp::query()
            ->whereNotNull('webhook_secret')
            ->when($appId, fn ($query) => $query->whereKey((int) $appId))
            ->get()
            ->first(fn (GithubApp $app): bool => $this->hasValidSignature($request, $app));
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
     * Parse a numeric HTTP header value, returning null when missing or zero.
     */
    protected function parseIntHeader(Request $request, string $header): ?int
    {
        $value = (int) $request->header($header, 0);

        return $value > 0 ? $value : null;
    }
}
