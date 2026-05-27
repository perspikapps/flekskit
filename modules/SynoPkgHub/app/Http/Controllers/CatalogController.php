<?php

namespace Modules\SynoPkgHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\SynoPkgHub\Http\Requests\CatalogRequest;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Language;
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
     * Provide an advanced catalog endpoint for POST requests.
     *
     * @return JsonResponse
     */
    public function getPackages(CatalogRequest $request)
    {
        // Ensure required parameters are present
        if (! $request->has(['build', 'arch', 'language'])) {
            abort(400);
        }

        $language = $request->input('language');
        $arch = $request->input('arch');
        // Validate $language and $arch as needed
        if (! Language::where('code', $language)->exists()) {
            abort(422);
        }
        if (! Architecture::where('code', $arch)->exists()) {
            abort(422);
        }

        // Handle integer parsing for the build parameter
        try {
            $build = (int) $request->input('build');
        } catch (Exception $e) {
            abort(422);
        }

        // Determine if the request is for beta packages
        $beta = $request->input('package_update_channel') === 'beta';

        // Find a firmware match (e.g. <= $build)
        $firmware = Firmware::where('build', '<=', $build)
            ->orderBy('build', 'desc')
            ->first();

        // Filter packages logic here
        $query = Package::query();

        if ($beta) {
            // Include beta packages
            $query->whereHas('versions', function ($q) {
                $q->whereNotNull('report_url');
            });
        } else {
            // Exclude or filter out beta packages
            $query->whereDoesntHave('versions', function ($q) {
                $q->whereNotNull('report_url');
            });
        }

        // Filter by architecture
        $query->whereHas('versions.builds.architectures', function ($q) use ($arch) {
            $q->where('code', $arch);
        });

        // Filter by firmware
        $query->whereHas('versions.builds.firmware', function ($q) use ($firmware) {
            $q->where('build', '<=', $firmware->build);
        });

        // Final result
        $packages = $query->get();
        $transformed = $packages->map(function ($package) use ($language) {
            $latestVersion = $package->versions()->orderBy('version', 'desc')->first();

            return [
                'package' => $package->package,
                'version' => $latestVersion->upstream_version,
                'url' => $latestVersion->builds()->first()->path,
                'checksum' => $latestVersion->builds()->first()->checksum,
                'description' => $latestVersion->descriptions()->where('language_id', $language)->first()->description ?? '',
                'display_name' => $latestVersion->displayNames()->where('language_id', $language)->first()->display_name ?? '',
                'changelog' => $latestVersion->changelog,
                'maintainer' => $latestVersion->maintainer,
                'maintainer_url' => $latestVersion->maintainer_url,
                'distributor' => $latestVersion->distributor,
                'distributor_url' => $latestVersion->distributor_url,
                'license' => $latestVersion->license,
            ];
        });

        return response()->json([
            'packages' => $transformed,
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
            $spkAsset = collect($release['assets'] ?? [])
                ->first(function (array $asset): bool {
                    return isset($asset['browser_download_url'])
                        && str_ends_with(strtolower($asset['name'] ?? ''), '.spk')
                        && ! str_contains(strtolower($asset['name'] ?? ''), 'debug');
                });

            $spkDownloadUrl = $spkAsset['browser_download_url'] ?? null;

            $version = Version::updateOrCreate(
                ['package_id' => $package->id, 'version' => $release['id']],
                [
                    'upstream_version' => $release['tag_name'],
                    'changelog' => $release['body'],
                    'insert_date' => now(),
                    'spk_download_url' => $spkDownloadUrl,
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
