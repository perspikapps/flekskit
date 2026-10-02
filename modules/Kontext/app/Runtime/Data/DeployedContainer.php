<?php

namespace Modules\Kontext\Runtime\Data;

/**
 * Identity and address of a started container.
 */
final class DeployedContainer
{
    public function __construct(
        public readonly string $externalId,
        public readonly string $internalUrl,
        public readonly ?string $flyApp = null,
    ) {}
}
