<?php

namespace Perspikapps\LaravelFlyio\Builds;

use Perspikapps\LaravelFlyio\Support\FlyRegistry;

/**
 * An image build from a remote git repository, pushed to the Fly registry.
 */
final class RemoteBuild
{
    /**
     * @param  string  $gitUrl  https URL of the repository
     * @param  string  $tag  Full image reference to push (registry/app:tag)
     * @param  string|null  $gitToken  Token the builder uses to fetch the repository (GitHub)
     * @param  string  $dockerfile  Dockerfile path inside the repository
     * @param  string|null  $dockerfileContents  Dockerfile supplied outside the repository
     */
    public function __construct(
        public readonly string $gitUrl,
        public readonly string $tag,
        public readonly FlyRegistry $registry,
        public readonly ?string $gitRef = null,
        public readonly ?string $gitToken = null,
        public readonly string $dockerfile = 'Dockerfile',
        public readonly ?string $dockerfileContents = null,
    ) {}
}
