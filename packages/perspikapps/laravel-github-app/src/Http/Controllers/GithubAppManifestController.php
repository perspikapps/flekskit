<?php

/**
 * GithubAppManifestController
 *
 * @description Drives the GitHub App manifest flow: renders the auto-submitting
 *              form that hands GitHub a manifest, then handles GitHub's redirect
 *              back with the one-time conversion code.
 */

namespace Perspikapps\LaravelGithubApp\Http\Controllers;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Actions\BuildGithubAppManifest;
use Perspikapps\LaravelGithubApp\Actions\CreateGithubAppFromManifest;

class GithubAppManifestController extends Controller
{
    /**
     * Render the auto-submitting form that starts GitHub's manifest flow.
     */
    public function new(Request $request, BuildGithubAppManifest $buildGithubAppManifest): View
    {
        $name = trim((string) $request->query('name', config('app.name')));
        $organization = trim((string) $request->query('organization', ''));

        $state = bin2hex(random_bytes(16));
        $request->session()->put("github_app_manifest_state:{$state}", true);

        $manifest = $buildGithubAppManifest->handle(
            name: $name,
            url: config('app.url'),
            webhookUrl: route('github-app.event'),
            redirectUrl: route('github-app.manifest.callback'),
            setupUrl: route('github-app.register'),
        );

        $target = $organization !== ''
            ? 'https://github.com/organizations/'.rawurlencode($organization).'/settings/apps/new'
            : 'https://github.com/settings/apps/new';

        return view('laravel-github-app::filament.actions.manifest-redirect', [
            'target' => $target,
            'state' => $state,
            'manifest' => json_encode($manifest),
        ]);
    }

    /**
     * Handle GitHub's redirect back with the manifest conversion code.
     */
    public function callback(Request $request, CreateGithubAppFromManifest $createGithubAppFromManifest): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'state' => 'required|string',
        ]);

        $state = $validated['state'];

        if (! $request->session()->pull("github_app_manifest_state:{$state}")) {
            return redirect()->route('filament.admin.resources.github-apps.index')
                ->with('danger', 'GitHub App creation failed: invalid or expired request.');
        }

        try {
            $app = $createGithubAppFromManifest->handle($validated['code']);

            return redirect()->route('filament.admin.resources.github-apps.edit', ['record' => $app->id])
                ->with('success', "GitHub App \"{$app->name}\" created successfully.");
        } catch (Exception $e) {
            Log::error('GitHub App manifest conversion failed', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('filament.admin.resources.github-apps.index')
                ->with('danger', 'GitHub App creation failed: '.$e->getMessage());
        }
    }
}
