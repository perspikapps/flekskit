<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\Package;

/**
 * PackageFactory
 *
 * Factory for generating Package model instances for testing.
 *
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Package>
     */
    protected $model = Package::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->slug(2);

        return [
            'team_id' => null,
            'name' => $name,
            'package' => $name,
            'url' => $this->faker->url(),
            'description' => $this->faker->sentence(),
        ];
    }

    /**
     * Assign the package to a specific team.
     */
    public function forTeam(Team $team): static
    {
        return $this->state(['team_id' => $team->id]);
    }
}
