<?php

/**
 * GithubAppController
 *
 * @description Controller for handling GitHub App authorization and callbacks.
 */

namespace Perspikapps\LaravelGithubApp\Http\Controllers;

use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Actions\AuthorizeApp;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Actions\RegisterInstallation;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

class GithubAppController extends Controller
{
    /**
     * Redirect to GitHub authorization.
     */
    public function authorize(Request $request, int $appId, GetAuthorizationUrl $getAuthorizationUrl): RedirectResponse
    {
        // Additional data from request that might be passed to metadata
        $metadata = $request->input('metadata', []);

        try {
            $authUrl = $getAuthorizationUrl->handle(
                $appId,
                $request->session()->getId(),
                null,
                $request->input('redirect_uri')
            );

            // Store metadata in session for retrieval during callback
            $request->session()->put("github_app_metadata:{$appId}", $metadata);

            return redirect()->away($authUrl);
        } catch (Exception $e) {
            Log::error('Failed to generate GitHub authorization URL', [
                'app_id' => $appId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors(['error' => 'Failed to initiate GitHub authorization: '.$e->getMessage()]);
        }
    }

    /**
     * Handle the callback from GitHub.
     */
    public function callback(Request $request, AuthorizeApp $authorizeApp): Response
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'state' => 'required|string',
        ]);

        $code = $validated['code'];
        $state = $validated['state'];

        $registration = $request->session()->get("github_app_registration_token:{$state}", []);
        $appId = data_get($registration, 'app_id');

        $metadata = [];

        if (filled($appId)) {
            $metadata = $request->session()->get("github_app_metadata:{$appId}", []);
        }

        if (! is_array($metadata)) {
            $metadata = [];
        }

        unset($metadata['tenant_id']);

        $tenantId = $request->input('tenant_id')
            ?? data_get(auth()->user(), 'current_team_id');

        $tenantId = filled($tenantId) ? (int) $tenantId : null;

        try {
            // Delegate to business logic (GithubApp facade)
            $authorizeApp->handle(
                $code,
                $state,
                auth()->user(), // Retrieve the authenticated user
                $metadata,
                $tenantId
            );

            // Return HTML that closes the window (for OAuth popup flows)
            return response('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Authorized</title></head><body><script>window.close();</script></body></html>');
        } catch (Exception $e) {
            Log::error('GitHub OAuth callback failed', [
                'state' => $state,
                'error' => $e->getMessage(),
            ]);

            return response('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Authorization Failed</title></head><body style="font-family:sans-serif;text-align:center;padding:2em;"><h2>GitHub authorization failed</h2><p>'.htmlspecialchars($e->getMessage()).'</p><button onclick="window.close()" style="margin-top:1em;padding:0.5em 1em;">Close Window</button></body></html>');
        }
    }

    /**
     * Handle the GitHub App post-installation callback.
     *
     * GitHub redirects to this URL after the user installs the App:
     *   {setup_url}?installation_id={id}&setup_action=install
     *
     * Creates or updates the local GithubAppInstallation record and closes
     * the window (for popup flows) or redirects the user.
     */
    public function register(Request $request, RegisterInstallation $registerInstallation): Response
    {
        $installationId = (int) $request->input('installation_id', 0);
        $setupAction = $request->input('setup_action', 'install');

        if (! $installationId) {
            return response('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error</title></head><body style="font-family:sans-serif;text-align:center;padding:2em;"><h2>Missing installation_id</h2><button onclick="window.close()" style="margin-top:1em;padding:0.5em 1em;">Close Window</button></body></html>');
        }

        try {
            $registerInstallation->handle($installationId, $setupAction);

            return response('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Installed</title></head><body><script>window.close();</script></body></html>');
        } catch (Exception $e) {
            Log::error('GitHub App installation registration failed', [
                'installation_id' => $installationId,
                'error' => $e->getMessage(),
            ]);

            return response('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Installation Failed</title></head><body style="font-family:sans-serif;text-align:center;padding:2em;"><h2>GitHub App installation failed</h2><p>'.htmlspecialchars($e->getMessage()).'</p><button onclick="window.close()" style="margin-top:1em;padding:0.5em 1em;">Close Window</button></body></html>');
        }
    }
}
