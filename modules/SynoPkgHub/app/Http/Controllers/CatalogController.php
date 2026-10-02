<?php

namespace Modules\SynoPkgHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SynoPkgHub\Actions\GetTeamCatalog;
use Modules\SynoPkgHub\Actions\LogSynologyRequest;
use Modules\SynoPkgHub\Http\Requests\CatalogRequest;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\Download;
use Modules\SynoPkgHub\Models\PackageGitRepository;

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
     * Accepts GET or POST - see routes/web.php.
     */
    public function index(CatalogRequest $request, string $token): JsonResponse
    {
        $catalogToken = $this->resolveCatalogToken($token);

        (new LogSynologyRequest)->handle($catalogToken, $request->all());

        $beta = $request->input('package_update_channel') === 'beta';

        $catalog = (new GetTeamCatalog)->handle(
            $catalogToken->team_id,
            $token,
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
        $catalogToken = $this->resolveCatalogToken($token);

        $buildRecord = Build::with('version.package.githubRepository')->findOrFail($build);

        $repository = $buildRecord->version?->package?->githubRepository;

        $isVisible = $repository && PackageGitRepository::whereKey($repository->id)
            ->visibleForTeam($catalogToken->team_id)
            ->exists();

        if (! $isVisible || ! $buildRecord->active) {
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
     * Resolve a catalog token by its plaintext value, or abort with 404.
     * Also records the token's last-used timestamp on a successful lookup,
     * at most once every few minutes to avoid a write on every request.
     */
    private function resolveCatalogToken(string $token): CatalogToken
    {
        $catalogToken = CatalogToken::findByToken($token);

        if (! $catalogToken) {
            abort(404);
        }

        // Single conditional UPDATE, so concurrent requests write at most once per window
        CatalogToken::whereKey($catalogToken->getKey())
            ->where(fn ($query) => $query->whereNull('last_used_at')->orWhere('last_used_at', '<', now()->subMinutes(5)))
            ->update(['last_used_at' => now()]);

        return $catalogToken;
    }
}
