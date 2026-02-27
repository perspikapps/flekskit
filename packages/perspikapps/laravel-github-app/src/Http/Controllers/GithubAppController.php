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

        try {
            // Delegate to business logic (GithubApp facade)
            $installation = $authorizeApp->handle(
                $code,
                $state,
                auth()->user(), // Retrieve the authenticated user
                [] // Pass the current team ID as metadata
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
}
