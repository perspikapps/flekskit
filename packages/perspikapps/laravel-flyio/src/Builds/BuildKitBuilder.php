<?php

namespace Perspikapps\LaravelFlyio\Builds;

use Illuminate\Support\Str;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Support\MachineConfig;

/**
 * Builds images on Fly itself with a one-shot BuildKit machine.
 *
 * The machine (`buildctl-daemonless.sh`) fetches the repository as a remote
 * git context, authenticated with a token passed as the BuildKit secret
 * `GIT_AUTH_TOKEN.github.com` (never baked into a layer), builds and pushes
 * to the Fly registry. The builder waits for it to stop, reads its exit code
 * and logs, and always destroys it.
 */
class BuildKitBuilder
{
    public const WORKSPACE = '/workspace';

    public function __construct(
        protected FlyClient $client,
        protected string $app,
        protected ?string $region = null,
    ) {}

    /**
     * @param  callable(string): void|null  $onLog  Receives each builder log line
     *
     * @throws FlyException when the build fails or times out
     */
    public function build(RemoteBuild $build, ?callable $onLog = null): BuildResult
    {
        $onLog ??= fn () => null;
        $onLog("Building {$build->tag} on Fly ({$this->app})");

        $machine = $this->client->createMachine($this->app, [
            'name' => $this->app.'-build-'.Str::lower(Str::random(8)),
            'region' => $this->region,
            'config' => $this->machineConfig($build)->toArray(),
        ]);
        $id = (string) ($machine['id'] ?? throw new FlyException('Fly did not return a builder machine id.'));

        try {
            $this->waitUntilStopped($id);
            $exitCode = $this->client->exitCode($this->app, $id);
            $logs = $this->client->logs($this->app, $id);

            foreach (preg_split('/\r?\n/', trim($logs)) ?: [] as $line) {
                if ($line !== '') {
                    $onLog($line);
                }
            }

            if ($exitCode !== 0) {
                throw new FlyException(sprintf(
                    'Fly build failed (exit %s): %s',
                    $exitCode ?? 'unknown',
                    Str::limit(trim(implode("\n", array_slice(explode("\n", $logs), -5))), 500),
                ));
            }
        } finally {
            $this->client->destroyMachine($this->app, $id);
        }

        return new BuildResult($build->tag, $exitCode, $logs);
    }

    public function machineConfig(RemoteBuild $build): MachineConfig
    {
        $context = $build->gitUrl.($build->gitRef ? '#'.$build->gitRef : '');
        $args = ['build', '--frontend', 'dockerfile.v0', '--opt', "context={$context}"];

        if ($build->dockerfileContents !== null) {
            array_push($args, '--local', 'dockerfile='.self::WORKSPACE, '--opt', 'filename=Dockerfile');
        } else {
            array_push($args, '--opt', 'filename='.$build->dockerfile);
        }

        if ($build->gitToken !== null) {
            array_push($args, '--secret', 'id=GIT_AUTH_TOKEN.github.com,env=GIT_AUTH_TOKEN');
        }

        array_push($args, '--output', "type=image,name={$build->tag},push=true");

        $files = ['/root/.docker/config.json' => $build->registry->dockerConfigJson()];

        if ($build->dockerfileContents !== null) {
            $files[self::WORKSPACE.'/Dockerfile'] = $build->dockerfileContents;
        }

        return MachineConfig::make((string) config('flyio.builder.image', 'moby/buildkit:v0.16.0'))
            ->init(['buildctl-daemonless.sh'], $args)
            ->env(array_filter([
                'BUILDKITD_FLAGS' => '--oci-worker-snapshotter=native',
                'GIT_AUTH_TOKEN' => $build->gitToken,
            ]))
            ->files($files)
            ->rawGuest((array) config('flyio.builder.guest'))
            ->restart('no')
            ->autoDestroy(false)
            ->metadata(['flyio_role' => 'builder']);
    }

    protected function waitUntilStopped(string $id): void
    {
        $attempts = max(1, (int) ceil((int) config('flyio.builder.timeout', 1200) / 60));

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            if ($this->client->waitForState($this->app, $id, 'stopped', 60)) {
                return;
            }
        }

        throw new FlyException('Fly build timed out.');
    }
}
