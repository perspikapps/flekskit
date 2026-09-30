<?php

namespace Perspikapps\KlickPlanning;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Manager;
use InvalidArgumentException;
use Perspikapps\KlickPlanning\Contracts\Planner;
use Perspikapps\KlickPlanning\Planners\NullPlanner;

/**
 * Resolves the active planner. Modules register their planner at boot:
 *
 *     Planning::register('skedulr', SkedulrPlanner::class);
 *
 * The "auto" driver picks the first registered planner, else the null one.
 *
 * @method Planner driver(string|null $driver = null)
 */
class PlanningManager extends Manager
{
    /**
     * Registered planner names, in registration order.
     *
     * @var list<string>
     */
    protected array $registered = [];

    /**
     * Register a planner implementation under a name.
     *
     * @param  class-string<Planner>|Closure(Container): Planner  $planner
     */
    public function register(string $name, string|Closure $planner): static
    {
        if (in_array($name, ['auto', 'null'], true)) {
            throw new InvalidArgumentException("Planner name [{$name}] is reserved.");
        }

        $this->extend($name, fn ($container) => $planner instanceof Closure
            ? $planner($container)
            : $container->make($planner));

        if (! in_array($name, $this->registered, true)) {
            $this->registered[] = $name;
        }

        unset($this->drivers[$name], $this->drivers['auto']);

        return $this;
    }

    /**
     * Names of the planners registered by modules.
     *
     * @return list<string>
     */
    public function registered(): array
    {
        return $this->registered;
    }

    public function getDefaultDriver(): string
    {
        return (string) $this->config->get('klick-planning.driver', 'auto');
    }

    protected function createAutoDriver(): Planner
    {
        return $this->registered === []
            ? $this->createNullDriver()
            : $this->driver($this->registered[0]);
    }

    protected function createNullDriver(): Planner
    {
        return new NullPlanner;
    }
}
