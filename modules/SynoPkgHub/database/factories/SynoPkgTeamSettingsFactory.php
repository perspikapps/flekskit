<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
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

    /**
     * State for teams with an active catalog access token.
     */
    public function withCatalogToken(?string $token = null): static
    {
        return $this->state([
            'catalog_token' => $token ?? Str::random(40),
            'catalog_token_rotated_at' => now(),
        ]);
    }
}
