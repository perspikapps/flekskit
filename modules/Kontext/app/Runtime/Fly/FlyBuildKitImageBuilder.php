<?php

namespace Modules\Kontext\Runtime\Fly;

use Modules\Kontext\Contracts\ImageBuilder;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Runtime\Data\BuildSpec;
use Perspikapps\LaravelFlyio\Builds\BuildKitBuilder;
use Perspikapps\LaravelFlyio\Builds\RemoteBuild;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Support\FlyRegistry;

/**
 * Kontext image builder for Fly targets: delegates to laravel-flyio's
 * BuildKit remote builder (builds from the git source, pushes to the Fly
 * registry of the server's app), so no Docker builder host is needed.
 */
class FlyBuildKitImageBuilder implements ImageBuilder
{
    public function __construct(protected BuildKitBuilder $builder) {}

    public function build(BuildSpec $spec, callable $log): string
    {
        if ($spec->gitUrl === null || $spec->push === null) {
            throw new DeploymentException('Fly builds need a git source and a registry to push to.');
        }

        try {
            return $this->builder->build(new RemoteBuild(
                gitUrl: $spec->gitUrl,
                tag: $spec->tag,
                registry: new FlyRegistry($spec->push->repository, (string) $spec->push->username, (string) $spec->push->password),
                gitRef: $spec->gitRef,
                gitToken: $spec->gitToken,
                dockerfile: $spec->dockerfile,
                dockerfileContents: $spec->dockerfileContents,
            ), $log)->image;
        } catch (FlyException $e) {
            throw new DeploymentException($e->getMessage(), previous: $e);
        }
    }
}
