<?php

namespace Modules\SynoPkgHub\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\SynoPkgHubUser;

/**
 * SynoPkgHubUser Factory
 *
 * Factory for generating SynoPkgHubUser model instances for testing and seeding.
 *
 * @description Factory for creating SynoPkgHubUser model instances with realistic test data
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\SynoPkgHub\Models\SynoPkgHubUser>
 */
class SynoPkgHubUserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = SynoPkgHubUser::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            // Add other SynoPkg-specific fields as needed
        ];
    }

    /**
     * Indicate that the user is a developer.
     */
    public function developer(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->name().' (Developer)',
        ]);
    }

    /**
     * Indicate that the user is a maintainer.
     */
    public function maintainer(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->name().' (Maintainer)',
        ]);
    }
}
