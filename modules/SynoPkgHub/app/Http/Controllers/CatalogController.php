<?php

namespace Modules\SynoPkgHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SynoPkgHub\Actions\GetTeamCatalog;
use Modules\SynoPkgHub\Http\Requests\CatalogRequest;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Download;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;

/**
 * Serves the team-scoped DSM Package Center catalog feed and tracks
 * downloads triggered from it. Every route here is scoped by the team's
 * catalog access token; an invalid or missing token yields a 404 rather
 * than leaking whether a token exists.
 */
class CatalogController extends Controller
{
    /**
     * Return the catalog feed for the team identified by the given token.
     */
    public function index(CatalogRequest $request, string $token): JsonResponse
    {
        $settings = $this->resolveTeamSettings($token);

        $beta = $request->input('package_update_channel') === 'beta';

        $catalog = (new GetTeamCatalog)->handle(
            $settings,
            $request->validated('arch'),
            (int) $request->validated('build'),
            $request->validated('language'),
            $beta
        );

        return response()->json($catalog);
    }

    /**
     * Record a download and redirect to the build's asset URL.
     */
    public function download(Request $request, string $token, int $build): RedirectResponse
    {
        $settings = $this->resolveTeamSettings($token);

        $buildRecord = Build::with('version.package.githubRepository')->findOrFail($build);

        $teamId = $buildRecord->version?->package?->githubRepository?->team_id;

        if ($teamId !== $settings->team_id || ! $buildRecord->active) {
            abort(404);
        }

        $architectureCode = $request->query('arch');
        $architecture = $architectureCode ? Architecture::where('code', $architectureCode)->first() : null;

        Download::create([
            'build_id' => $buildRecord->id,
            'architecture_id' => $architecture?->id,
            'firmware_build' => $request->query('build') ? (int) $request->query('build') : null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect($buildRecord->url);
    }

    /**
     * Resolve the team settings for a catalog token, or abort with 404.
     */
    private function resolveTeamSettings(string $token): SynoPkgTeamSettings
    {
        $settings = SynoPkgTeamSettings::where('catalog_token', $token)->first();

        if (! $settings) {
            abort(404);
        }

        return $settings;
    }
}
