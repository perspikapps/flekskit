<?php

namespace Modules\Kontext\Actions\Runtime;

use FilesystemIterator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Exceptions\DeploymentException;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Download a repository tarball at a ref through the GitHub App and turn it
 * into a Docker build context (an uncompressed tar with the repository at its
 * root, plus a generated `Dockerfile.kontext` for node / python strategies).
 *
 * Fetching the tarball on the Kontext side keeps the GitHub token out of the
 * build context, the image layers and the Docker daemon.
 */
class PrepareGithubBuildContext
{
    public const GENERATED_DOCKERFILE = 'Dockerfile.kontext';

    /**
     * @param  array<string, mixed>  $source
     * @return array{contextPath: string, dockerfile: string, workdir: string}
     */
    public function handle(GithubRepository $repository, array $source): array
    {
        $ref = (string) ($source['ref'] ?: 'HEAD');
        $token = (new MintGithubInstallationToken)->handle($repository);
        $workdir = storage_path('app/kontext-builds/'.Str::uuid());
        File::ensureDirectoryExists($workdir.'/src');

        $archive = $workdir.'/source.tar.gz';
        $response = Http::withToken($token)
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(300)
            ->sink($archive)
            ->get("https://api.github.com/repos/{$repository->full_name}/tarball/".rawurlencode($ref));

        if ($response->failed()) {
            File::deleteDirectory($workdir);

            throw new DeploymentException("Could not download {$repository->full_name}@{$ref} (HTTP {$response->status()}).");
        }

        (new PharData($archive))->extractTo($workdir.'/src', null, true);

        // GitHub tarballs wrap everything in a single "{owner}-{repo}-{sha}/" directory.
        $root = collect(File::directories($workdir.'/src'))->first() ?? $workdir.'/src';
        $strategy = BuildStrategy::from($source['build_strategy'] ?? BuildStrategy::Dockerfile->value);
        $dockerfile = $source['dockerfile_path'] ?: 'Dockerfile';

        if ($strategy !== BuildStrategy::Dockerfile) {
            File::put($root.'/'.self::GENERATED_DOCKERFILE, $this->dockerfileFor($strategy));
            $dockerfile = self::GENERATED_DOCKERFILE;
        } elseif (! File::exists($root.'/'.$dockerfile)) {
            File::deleteDirectory($workdir);

            throw new DeploymentException("{$dockerfile} not found in {$repository->full_name}@{$ref}.");
        }

        $contextPath = $workdir.'/context.tar';
        $tar = new PharData($contextPath);
        $tar->buildFromIterator(new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        ), $root);

        return ['contextPath' => $contextPath, 'dockerfile' => $dockerfile, 'workdir' => $workdir];
    }

    protected function dockerfileFor(BuildStrategy $strategy): string
    {
        $image = config('kontext.runtime.images.'.($strategy === BuildStrategy::Node ? 'node' : 'python'));

        $install = $strategy === BuildStrategy::Node
            ? 'RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi && npm run build --if-present'
            : 'RUN if [ -f pyproject.toml ] || [ -f setup.py ]; then uv pip install --system .; elif [ -f requirements.txt ]; then uv pip install --system -r requirements.txt; fi';

        return <<<DOCKERFILE
        FROM {$image}
        USER root
        WORKDIR /app
        COPY --chown=1000:1000 . /app
        {$install}
        USER 1000
        DOCKERFILE;
    }
}
