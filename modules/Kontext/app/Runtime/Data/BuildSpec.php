<?php

namespace Modules\Kontext\Runtime\Data;

/**
 * An image build: a tar build context plus the Dockerfile inside it.
 */
final class BuildSpec
{
    /**
     * @param  string  $contextPath  Path to an uncompressed tar build context.
     */
    public function __construct(
        public readonly string $contextPath,
        public readonly string $dockerfile,
        public readonly string $tag,
        public readonly ?RegistryTarget $push = null,
    ) {}
}
