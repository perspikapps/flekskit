<?php

namespace Modules\Kontext\Actions\Runtime;

use Illuminate\Support\Facades\File;
use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Runtime\Data\BuildSpec;
use Modules\Kontext\Runtime\Fly\FlyBuildKitImageBuilder;
use Modules\Kontext\Runtime\Fly\FlyMachinesDriver;
use Perspikapps\LaravelFlyio\Builds\BuildKitBuilder;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Resolve the image a deployment runs.
 *
 * - Rollbacks reuse the image of the deployment they restore.
 * - npm / PyPI sources run the stock Kontext runtime image (no build).
 * - GitHub sources targeting Fly are built on Fly (BuildKit machine); other
 *   GitHub sources are built on a Docker builder host and pushed to the
 *   target's registry when it has one.
 */
class BuildDeploymentImage
{
    public function handle(Deployment $deployment): string
    {
        if ($deployment->image_ref) {
            return $deployment->image_ref;
        }

        $source = (array) $deployment->source_snapshot;
        $type = SourceType::from($source['type']);

        if ($type !== SourceType::GitHub) {
            return $this->persist($deployment, (string) config('kontext.runtime.images.'.($type === SourceType::Npm ? 'node' : 'python')));
        }

        $repository = GithubRepository::find($source['github_repository_id'] ?? null)
            ?? throw new DeploymentException('The GitHub repository of this server no longer exists.');

        $deployment->transitionTo(DeploymentStatus::Building);

        if ($deployment->host->driver === DriverType::Fly) {
            return $this->persist($deployment, $this->buildOnFly($deployment, $repository, $source));
        }

        $driver = (new ResolveContainerDriver)->handle($deployment->host);
        [$builderHost, $builder] = (new ResolveImageBuilder)->handle($deployment->host);
        $registry = $driver->registryFor($deployment);

        if ($registry === null && $builderHost->id !== $deployment->host_id) {
            throw new DeploymentException('Set KONTEXT_REGISTRY_URL: images built on another host must be pushed to a registry.');
        }

        $tag = ($registry?->repository ?? 'kontext/'.$deployment->server->slug).':'.$deployment->id;
        $context = (new PrepareGithubBuildContext)->handle($repository, $source);
        $secrets = array_filter([$registry?->password]);

        try {
            $image = $builder->build(
                new BuildSpec($context['contextPath'], $context['dockerfile'], $tag, $registry),
                fn (string $line) => $deployment->appendLog($line, $secrets),
            );
        } finally {
            File::deleteDirectory($context['workdir']);
        }

        return $this->persist($deployment, $image);
    }

    /**
     * Build with a one-shot BuildKit machine in the server's Fly app, from the
     * repository as a remote git context: no Docker builder host involved.
     *
     * @param  array<string, mixed>  $source
     */
    protected function buildOnFly(Deployment $deployment, GithubRepository $repository, array $source): string
    {
        /** @var FlyMachinesDriver $driver */
        $driver = (new ResolveContainerDriver)->handle($deployment->host);
        $app = FlyMachinesDriver::appName($deployment);
        $registry = $driver->registryFor($deployment);
        $token = (new MintGithubInstallationToken)->handle($repository);
        $strategy = BuildStrategy::from($source['build_strategy'] ?? BuildStrategy::Dockerfile->value);

        $spec = new BuildSpec(
            contextPath: null,
            dockerfile: $source['dockerfile_path'] ?: 'Dockerfile',
            tag: $registry->repository.':'.$deployment->id,
            push: $registry,
            gitUrl: "https://github.com/{$repository->full_name}.git",
            gitRef: $source['ref'] ?: null,
            gitToken: $token,
            dockerfileContents: $strategy === BuildStrategy::Dockerfile ? null : (new GenerateRuntimeDockerfile)->handle($strategy),
        );

        $secrets = [$token, (string) $registry->password];

        return (new FlyBuildKitImageBuilder(new BuildKitBuilder($driver->client(), $app, $deployment->host->region)))
            ->build($spec, fn (string $line) => $deployment->appendLog($line, $secrets));
    }

    protected function persist(Deployment $deployment, string $image): string
    {
        $deployment->forceFill(['image_ref' => $image])->save();

        return $image;
    }
}
