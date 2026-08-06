<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * CatalogGrant Factory
 *
 * Factory for generating CatalogGrant model instances for testing and seeding.
 *
 * @extends Factory<CatalogGrant>
 */
class CatalogGrantFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<CatalogGrant>
     */
    protected $model = CatalogGrant::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'package_git_repository_id' => PackageGitRepository::factory(),
            'granted_team_id' => Team::factory(),
            'granted_by_user_id' => User::factory(),
            'enabled' => true,
        ];
    }
}
