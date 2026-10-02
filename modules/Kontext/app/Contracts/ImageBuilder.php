<?php

namespace Modules\Kontext\Contracts;

use Modules\Kontext\Runtime\Data\BuildSpec;

/**
 * Builds (and optionally pushes) a container image from a build context.
 */
interface ImageBuilder
{
    /**
     * Build the image and return its reference.
     *
     * @param  callable(string): void  $log  Receives build output lines.
     */
    public function build(BuildSpec $spec, callable $log): string;
}
