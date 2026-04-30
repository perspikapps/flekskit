<?php

namespace Modules\SynoPkgHub\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Version;

/**
 * BuildFactory
 *
 * Factory for generating Build model instances for testing.
 *
 * @extends Factory<Build>
 */
class BuildFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Build>
     */
    protected $model = Build::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version_id' => Version::factory(),
            'firmware_id' => Firmware::factory(),
            'publisher_user_id' => null,
            'asset_id' => null,
            'extract_size' => null,
            'path' => $this->faker->slug(3).'.spk',
            'checksum' => $this->faker->md5(),
            'active' => true,
        ];
    }

    /**
     * Mark the build as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
