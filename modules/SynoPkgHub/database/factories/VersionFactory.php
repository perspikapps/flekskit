<?php

namespace Modules\SynoPkgHub\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;

/**
 * VersionFactory
 *
 * Factory for generating Version model instances for testing.
 *
 * @extends Factory<Version>
 */
class VersionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Version>
     */
    protected $model = Version::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'package_id' => Package::factory(),
            'version' => $this->faker->numberBetween(1, 9999),
            'upstream_version' => $this->faker->numerify('#.#.#'),
            'changelog' => $this->faker->optional()->paragraph(),
            'report_url' => null,
            'distributor' => null,
            'distributor_url' => null,
            'maintainer' => $this->faker->optional()->name(),
            'maintainer_url' => null,
            'dependencies' => null,
            'conf_dependencies' => null,
            'conflicts' => null,
            'conf_conflicts' => null,
            'conf_privilege' => null,
            'conf_resource' => null,
            'install_wizard' => false,
            'upgrade_wizard' => false,
            'startable' => false,
            'license' => null,
        ];
    }
}
