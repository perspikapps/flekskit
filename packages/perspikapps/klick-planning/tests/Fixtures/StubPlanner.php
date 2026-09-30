<?php

namespace Perspikapps\KlickPlanning\Tests\Fixtures;

use Perspikapps\KlickPlanning\Planners\NullPlanner;

/**
 * A planner whose name can be chosen, to observe manager resolution.
 */
class StubPlanner extends NullPlanner
{
    public function __construct(private string $stubName = 'stub') {}

    public function name(): string
    {
        return $this->stubName;
    }
}
