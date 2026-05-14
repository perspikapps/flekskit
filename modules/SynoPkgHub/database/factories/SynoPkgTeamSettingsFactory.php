<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;

/**
 * SynoPkgTeamSettings Factory
 *
 * Factory for generating SynoPkgTeamSettings model instances for testing and seeding.
 *
 * @extends Factory<SynoPkgTeamSettings>
 */
class SynoPkgTeamSettingsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<SynoPkgTeamSettings>
     */
    protected $model = SynoPkgTeamSettings::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'allow_prerelease' => false,
        ];
    }

    /**
     * State for teams that allow pre-release imports.
     */
    public function allowingPrereleases(): static
    {
        return $this->state(['allow_prerelease' => true]);
    }
}
