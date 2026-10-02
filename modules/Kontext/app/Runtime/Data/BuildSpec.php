<?php

namespace Modules\Kontext\Runtime\Data;

/**
 * An image build, from either a local tar build context (Docker builders) or
 * a remote git context fetched by the builder itself (Fly BuildKit builds).
 */
final class BuildSpec
{
    /**
     * @param  string|null  $contextPath  Path to an uncompressed tar build context
     * @param  string  $dockerfile  Dockerfile path inside the context
     * @param  string|null  $gitUrl  Remote git context (https URL of the repository)
     * @param  string|null  $gitToken  Short-lived token the builder uses to fetch the repository
     * @param  string|null  $dockerfileContents  Dockerfile supplied outside the context (generated strategies)
     */
    public function __construct(
        public readonly ?string $contextPath,
        public readonly string $dockerfile,
        public readonly string $tag,
        public readonly ?RegistryTarget $push = null,
        public readonly ?string $gitUrl = null,
        public readonly ?string $gitRef = null,
        public readonly ?string $gitToken = null,
        public readonly ?string $dockerfileContents = null,
    ) {}
}
