<?php

namespace Modules\Kontext\Runtime\Fake;

use Modules\Kontext\Contracts\ImageBuilder;
use Modules\Kontext\Runtime\Data\BuildSpec;

/**
 * Image builder that records builds without running Docker.
 */
class FakeImageBuilder implements ImageBuilder
{
    /**
     * @var array<int, BuildSpec>
     */
    public static array $built = [];

    public function build(BuildSpec $spec, callable $log): string
    {
        static::$built[] = $spec;
        $log("fake build of {$spec->tag}");

        return $spec->tag;
    }
}
