<?php

namespace Modules\KlickSplit\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\KlickSplit\Models\Monorepo;

/**
 * @extends Factory<Monorepo>
 */
class MonorepoFactory extends Factory
{
    protected $model = Monorepo::class;

    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'github_repository_id' => $this->faker->unique()->numberBetween(1, 1_000_000),
            'branch' => 'main',
            'auto_split' => true,
            'split_tags' => true,
            'auto_merge_back' => true,
            'enabled' => true,
        ];
    }
}
