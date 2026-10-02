<?php

namespace Perspikapps\KlickPlanning\Facades;

use Illuminate\Support\Facades\Facade;
use Perspikapps\KlickPlanning\PlanningManager;

/**
 * @method static \Perspikapps\KlickPlanning\PlanningManager register(string $name, string|\Closure $planner)
 * @method static list<string> registered()
 * @method static \Perspikapps\KlickPlanning\Contracts\Planner driver(string|null $driver = null)
 *
 * @see PlanningManager
 */
class Planning extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PlanningManager::class;
    }
}
