<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Enums\TriggeredBy;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * ImportLog Factory
 *
 * Factory for generating ImportLog model instances for testing and seeding.
 *
 * @extends Factory<ImportLog>
 */
class ImportLogFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<ImportLog>
     */
    protected $model = ImportLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'github_repository_id' => PackageGitRepository::factory(),
            'team_id' => Team::factory(),
            'release_tag' => 'v'.$this->faker->semver(),
            'triggered_by' => $this->faker->randomElement(TriggeredBy::cases())->value,
            'packages_found' => $this->faker->numberBetween(0, 10),
            'builds_created' => $this->faker->numberBetween(0, 5),
            'missing_flag' => false,
            'error_message' => null,
        ];
    }

    /**
     * State for failed import attempts.
     */
    public function failed(): static
    {
        return $this->state([
            'packages_found' => 0,
            'builds_created' => 0,
            'error_message' => $this->faker->sentence(),
        ]);
    }

    /**
     * State for imports with missing builds.
     */
    public function missing(): static
    {
        return $this->state([
            'missing_flag' => true,
            'packages_found' => 0,
            'builds_created' => 0,
        ]);
    }
}
