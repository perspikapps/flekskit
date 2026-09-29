<?php

namespace Modules\Kontext\Runtime\Fly;

use Illuminate\Support\Str;
use Modules\Kontext\Contracts\ImageBuilder;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Data\BuildSpec;

/**
 * Builds images on Fly itself, so Fly hosts need no Docker builder.
 *
 * A one-shot machine running BuildKit (`buildctl-daemonless.sh`) is started
 * in the server's app. It fetches the repository as a remote git context
 * (authenticated with a short-lived token passed as a BuildKit secret, so it
 * never lands in a layer), builds, and pushes to the Fly registry. Kontext
 * waits for the machine to stop, reads its exit code and logs, and always
 * destroys it afterwards.
 */
class FlyImageBuilder implements ImageBuilder
{
    public const WORKSPACE = '/workspace';

    public function __construct(
        protected RuntimeHost $host,
        protected FlyClient $client,
        protected string $app,
    ) {}

    public function build(BuildSpec $spec, callable $log): string
    {
        if ($spec->gitUrl === null || $spec->push === null) {
            throw new DeploymentException('Fly builds need a git source and a registry to push to.');
        }

        $log("Building {$spec->tag} on Fly ({$this->app})");

        $machine = $this->client->createMachine($this->app, $this->machineConfig($spec));
        $id = (string) ($machine['id'] ?? throw new DeploymentException('Fly did not return a builder machine id.'));

        try {
            $this->waitUntilStopped($id);
            $exitCode = $this->client->exitCode($this->app, $id);
            $output = $this->client->logs($this->app, $id);

            foreach (preg_split('/\r?\n/', trim($output)) ?: [] as $line) {
                if ($line !== '') {
                    $log($line);
                }
            }

            if ($exitCode !== 0) {
                throw new DeploymentException(sprintf(
                    'Fly build failed (exit %s): %s',
                    $exitCode ?? 'unknown',
                    Str::limit(trim(implode("\n", array_slice(explode("\n", $output), -5))), 500),
                ));
            }
        } finally {
            $this->client->destroyMachine($this->app, $id);
        }

        return $spec->tag;
    }

    /**
     * @return array<string, mixed>
     */
    public function machineConfig(BuildSpec $spec): array
    {
        $context = $spec->gitUrl.($spec->gitRef ? '#'.$spec->gitRef : '');

        $args = ['build', '--frontend', 'dockerfile.v0', '--opt', "context={$context}"];

        if ($spec->dockerfileContents !== null) {
            array_push($args, '--local', 'dockerfile='.self::WORKSPACE, '--opt', 'filename=Dockerfile');
        } else {
            array_push($args, '--opt', 'filename='.$spec->dockerfile);
        }

        if ($spec->gitToken !== null) {
            array_push($args, '--secret', 'id=GIT_AUTH_TOKEN.github.com,env=GIT_AUTH_TOKEN');
        }

        array_push($args, '--output', "type=image,name={$spec->tag},push=true");

        $files = [[
            'guest_path' => '/root/.docker/config.json',
            'raw_value' => base64_encode((string) json_encode(['auths' => [
                $spec->push->serverAddress() => ['auth' => base64_encode("{$spec->push->username}:{$spec->push->password}")],
            ]])),
        ]];

        if ($spec->dockerfileContents !== null) {
            $files[] = ['guest_path' => self::WORKSPACE.'/Dockerfile', 'raw_value' => base64_encode($spec->dockerfileContents)];
        }

        return [
            'name' => $this->app.'-build-'.Str::lower(Str::random(8)),
            'region' => $this->host->region,
            'config' => [
                'image' => config('kontext.runtime.fly.builder_image', 'moby/buildkit:v0.16.0'),
                'init' => ['entrypoint' => ['buildctl-daemonless.sh'], 'cmd' => $args],
                'env' => array_filter([
                    'BUILDKITD_FLAGS' => '--oci-worker-snapshotter=native',
                    'GIT_AUTH_TOKEN' => $spec->gitToken,
                ]),
                'files' => $files,
                'guest' => (array) config('kontext.runtime.fly.builder_guest'),
                'restart' => ['policy' => 'no'],
                'auto_destroy' => false,
                'metadata' => ['kontext_role' => 'builder'],
            ],
        ];
    }

    protected function waitUntilStopped(string $id): void
    {
        $attempts = max(1, (int) ceil((int) config('kontext.runtime.fly.build_timeout', 1200) / 60));

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            if ($this->client->waitForState($this->app, $id, 'stopped', 60)) {
                return;
            }
        }

        throw new DeploymentException('Fly build timed out.');
    }
}
