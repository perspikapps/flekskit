<?php

/**
 * GithubAppController
 *
 * @description Controller for handling GitHub App authorization and callbacks.
 */

namespace Perspikapps\LaravelGithubApp\Http\Controllers;

use Exception;
use Illuminate\Auth\Access\AuthorizationException;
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
                redirectUrl: $request->input('redirect_uri')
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

        try {
            // Delegate to business logic (GithubApp facade)
            $authorizeApp->handle(
                $code,
                $state,
                auth()->user(), // Retrieve the authenticated user
                $metadata
            );

            return $this->page(true, __('GitHub account connected'), __('Close this window and reload the page you came from.'));
        } catch (AuthorizationException) {
            return $this->page(false, __('GitHub account not connected'), __('This GitHub App is not enabled for your team. Ask an administrator to enable it, then connect again.'));
        } catch (Exception $e) {
            Log::error('GitHub OAuth callback failed', [
                'app_id' => $appId,
                'error' => $e->getMessage(),
            ]);

            return $this->page(false, __('GitHub account not connected'), __('Close this window, reload the page you came from and try again.'));
        }
    }

    /**
     * Handle the GitHub App post-installation callback.
     *
     * GitHub redirects to this URL after the user installs the App:
     *   {setup_url}?installation_id={id}&setup_action=install
     */
    public function register(Request $request, RegisterInstallation $registerInstallation): Response
    {
        $installationId = (int) $request->input('installation_id', 0);

        try {
            $registerInstallation->handle($installationId, $request->user());

            return $this->page(true, __('GitHub App installed'), __('Close this window and reload the page you came from.'));
        } catch (Exception $e) {
            Log::warning('GitHub App installation not confirmed', [
                'installation_id' => $installationId,
                'error' => $e->getMessage(),
            ]);

            return $this->page(false, __('GitHub App installation not confirmed'), __('Connect your GitHub account in this application, or connect it again. The installation then appears by itself.'));
        }
    }

    /**
     * Render the page shown in the popup when GitHub sends the user back.
     */
    protected function page(bool $success, string $title, string $message): Response
    {
        return response()->view('github-app::callback', compact('success', 'title', 'message'), $success ? 200 : 422);
    }
}
