<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * PackageGitRepository Factory
 *
 * Factory for generating PackageGitRepository model instances for testing and seeding.
 *
 * @description Factory for creating PackageGitRepository model instances with realistic test data
 *
 * @extends Factory<PackageGitRepository>
 */
class PackageGitRepositoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<PackageGitRepository>
     */
    protected $model = PackageGitRepository::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $owner = $this->faker->userName();
        $repo = $this->faker->slug(2);

        return [
            'team_id' => Team::factory(),
            'url' => "https://github.com/{$owner}/{$repo}",
            'name' => $this->faker->optional()->catchPhrase(),
        ];
    }
}
