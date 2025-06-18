<?php

/**
 * GitHubAppController
 *
 * @description Controller for handling GitHub App authorization and callbacks.
 */

namespace Perspikapps\LaravelGithubApp\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Facades\GitHubApp;

class GitHubAppController extends Controller
{
    /**
     * Redirect to GitHub authorization.
     */
    public function authorize(Request $request, int $appId): RedirectResponse
    {
        // Additional data from request that might be passed to metadata
        $metadata = $request->input('metadata', []);

        try {
            $authUrl = GitHubApp::getAuthorizationUrl(
                $appId,
                $request->session()->getId(),
                null,
                $request->input('redirect_uri')
            );

            // Store metadata in session for retrieval during callback
            $request->session()->put("github_app_metadata:{$appId}", $metadata);

            return redirect()->away($authUrl);
        } catch (\Exception $e) {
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
    public function callback(Request $request): RedirectResponse
    {
        $code = $request->input('code');
        $appId = $request->input('app_id');
        $redirectTo = $request->input('redirect_uri');

        if (! $code || ! $appId) {
            return redirect()->route('home')->withErrors(['error' => 'Invalid GitHub callback data']);
        }

        try {
            // Get metadata from session
            $metadata = $request->session()->get("github_app_metadata:{$appId}", []);

            // Handle OAuth callback
            $installation = GitHubApp::handleCallback(
                $code,
                $appId,
                auth()->id(),
                $metadata
            );

            // Clear session data
            $request->session()->forget("github_app_metadata:{$appId}");

            $successMessage = 'GitHub App successfully authorized!';

            if ($redirectTo) {
                return redirect($redirectTo)->with('success', $successMessage);
            }

            return redirect()->route('home')->with('success', $successMessage);
        } catch (\Exception $e) {
            Log::error('GitHub OAuth callback failed', [
                'app_id' => $appId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('home')->withErrors(['error' => 'GitHub authorization failed: '.$e->getMessage()]);
        }
    }
}
