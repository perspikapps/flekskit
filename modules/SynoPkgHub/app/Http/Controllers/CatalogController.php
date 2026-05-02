<?php

namespace Modules\SynoPkgHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\SynoPkgHub\Actions\GetTeamCatalog;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;

class CatalogController extends Controller
{
    /**
     * Serve a specific SynoPkgHub package file.
     *
     * @param  string  $filename
     * @return Response
     */
    public function getPackage($filename)
    {
        $path = storage_path("app/packages/{$filename}");
        if (! file_exists($path)) {
            abort(404);
        }

        return response()->download($path);
    }

    /**
     * Display package data for GET requests.
     */
    public function catalog(Request $request): View
    {
        $packages = Package::all();
        $transformed = $packages->map(function ($package) {
            return [
                'package' => $package->package,
                'version' => $package->version,
                'url' => $package->url,
                'checksum' => $package->checksum,
            ];
        });

        return view('synopkg::catalog', ['packages' => $transformed]);
    }

    /**
     * Provide a team-scoped catalog endpoint for Synology DSM.
     *
     * Requires `?token=` query parameter. Returns 401 if the token is missing or invalid.
     * Only packages belonging to the token's team are returned, each with their highest
     * semver non-missing version. Usage is tracked via `last_used_at`.
     */
    public function getPackages(Request $request): JsonResponse
    {
        $tokenValue = $request->query('token');

        if (blank($tokenValue)) {
            abort(401, 'A valid catalog token is required.');
        }

        $catalogToken = CatalogToken::findByToken($tokenValue)
            ?->load('team');

        if ($catalogToken === null) {
            abort(401, 'Invalid catalog token.');
        }

        $catalogToken->update(['last_used_at' => now()]);

        $packages = (new GetTeamCatalog)->handle($catalogToken->team_id);

        return response()->json([
            'packages' => $packages,
            'keyrings' => [],
        ]);
    }

    /**
     * Handle package download requests.
     *
     * @param  int  $architecture_id
     * @param  int  $firmware_build
     * @param  int  $build_id
     * @return Response
     */
    public function download($architecture_id, $firmware_build, $build_id)
    {
        // Check build
        $build = Build::findOrFail($build_id);
        if (! $build->active) {
            abort(403);
        }

        // Check architecture
        $architecture = Architecture::findOrFail($architecture_id);

        // Check consistency
        if (! $build->architectures->contains($architecture) || $firmware_build < $build->firmware->build) {
            abort(400);
        }

        // Insert download record in the database
        Download::create([
            'build_id' => $build->id,
            'architecture_id' => $architecture->id,
            'firmware_build' => $firmware_build,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Redirect to the download URL
        return redirect($build->path);
    }

    /**
     * Serve static files from the data directory.
     *
     * @param  string  $path
     * @return Response
     */
    public function data($path)
    {
        return response()->file(storage_path("app/data/{$path}"));
    }

    /**
     * Import a package from a GitHub repository.
     */
    public function importFromGithub(Request $request): JsonResponse
    {
        $request->validate([
            'repository' => 'required|string',
            'token' => 'required|string',
        ]);

        $repository = $request->input('repository');
        $token = $request->input('token');

        // Fetch releases from GitHub
        $response = Http::withToken($token)->get("https://api.github.com/repos/{$repository}/releases");

        if ($response->failed()) {
            return response()->json(['error' => 'Failed to fetch releases from GitHub'], 500);
        }

        $releases = $response->json();

        foreach ($releases as $release) {
            // Create or update the package
            $package = Package::updateOrCreate(
                ['name' => $repository],
                ['insert_date' => now()]
            );

            // Create or update the version
            $version = Version::updateOrCreate(
                ['package_id' => $package->id, 'version' => $release['id']],
                [
                    'upstream_version' => $release['tag_name'],
                    'changelog' => $release['body'],
                    'insert_date' => now(),
                ]
            );

            // Process release assets as builds
            foreach ($release['assets'] as $asset) {
                $path = "spk/{$repository}/{$release['tag_name']}/{$asset['name']}";
                Storage::put($path, file_get_contents($asset['browser_download_url']));

                Build::updateOrCreate(
                    ['version_id' => $version->id, 'path' => $path],
                    [
                        'firmware_id' => 1, // Assuming a default firmware ID
                        'publisher_user_id' => 1, // Assuming a default user ID
                        'checksum' => md5_file(storage_path("app/{$path}")),
                        'insert_date' => now(),
                        'active' => true,
                    ]
                );
            }
        }

        return response()->json(['message' => 'Package imported successfully']);
    }
}
