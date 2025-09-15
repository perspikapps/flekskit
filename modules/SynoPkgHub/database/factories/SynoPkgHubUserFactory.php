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
            'display_name' => $this->faker->name(), // Changed from 'name' to 'display_name'
            'github_email' => $this->faker->unique()->safeEmail(), // Changed from 'email' to 'github_email'
            'github_username' => $this->faker->userName(),
            'github_token' => null, // Usually set separately for security
            'github_data' => [
                'avatar_url' => $this->faker->imageUrl(200, 200, 'people'),
                'bio' => $this->faker->optional()->sentence(),
                'company' => $this->faker->optional()->company(),
                'location' => $this->faker->optional()->city(),
                'public_repos' => $this->faker->numberBetween(0, 100),
                'followers' => $this->faker->numberBetween(0, 1000),
                'following' => $this->faker->numberBetween(0, 500),
            ],
        ];
    }

    /**
     * Indicate that the user is a developer.
     */
    public function developer(): static
    {
        return $this->state(fn (array $attributes) => [
            'display_name' => $this->faker->name().' (Developer)', // Updated field name
            'github_data' => array_merge($attributes['github_data'] ?? [], [
                'company' => 'Tech Company',
                'bio' => 'Software Developer',
                'public_repos' => $this->faker->numberBetween(10, 50),
            ]),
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
