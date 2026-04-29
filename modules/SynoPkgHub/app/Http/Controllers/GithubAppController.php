<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Http\Controllers;

use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;

/**
 * Class GithubAppController
 *
 * @description Handles registration and OAuth flow for the SynoPkgHub GitHub App.
 */
class GithubAppController
{
    /**
     * Start the GitHub App authorization flow.
     */
    public function authorize(Request $request): RedirectResponse
    {
        // Get the GitHub App for SynoPkgHub
        $app = GithubAppModel::where('client_id', config('synopkghub.github.client_id'))->first();

        if (! $app) {
            return Redirect::route('filament.app.sph.pages.register-app', ['tenant' => 1])
                ->withErrors(['register' => 'GitHub App configuration not found.']);
        }

        // Generate the authorization URL with the package
        $authUrl = GithubApp::getAuthorizationUrl(
            $app->id,
            $request->session()->getId(),
            ['repo', 'read:user', 'user:email', 'write:repo_hook'],
            route('synopkghub.github.callback')
        );

        // Store tenant information in session for callback
        $request->session()->put("github_app_metadata:{$app->id}", [
            'tenant_id' => $request->input('tenant', 1),
        ]);

        return Redirect::away($authUrl);
    }

    /**
     * Handle the callback from GitHub OAuth flow.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = $request->input('code');

        // Get the GitHub App for SynoPkgHub
        $app = GithubAppModel::where('client_id', config('synopkghub.github.client_id'))->first();

        if (! $app || ! $code) {
            return Redirect::route('filament.app.sph.pages.register-app', ['tenant' => 1])
                ->withErrors(['register' => 'Invalid GitHub callback.']);
        }

        try {
            // Get metadata from session
            $metadata = $request->session()->get("github_app_metadata:{$app->id}", []);
            $tenantId = $metadata['tenant_id'] ?? 1;

            // Handle the OAuth callback using the package
            $installation = GithubApp::handleCallback(
                $code,
                $app->id,
                Auth::id(),
                $metadata
            );

            // Clear session data
            $request->session()->forget("github_app_metadata:{$app->id}");

            if ($installation) {
                return Redirect::route('filament.app.sph.pages.register-app', ['tenant' => $tenantId])
                    ->with('success', 'GitHub App authorized successfully!');
            }
        } catch (Exception $e) {
            // Log the error
            Log::error('GitHub authorization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return Redirect::route('filament.app.sph.pages.register-app', ['tenant' => 1])
            ->withErrors(['register' => 'GitHub authorization failed.']);
    }
}
