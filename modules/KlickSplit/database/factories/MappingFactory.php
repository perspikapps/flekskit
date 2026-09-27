<?php

namespace Modules\KlickSplit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;

/**
 * @extends Factory<Mapping>
 */
class MappingFactory extends Factory
{
    protected $model = Mapping::class;

    public function definition(): array
    {
        return [
            'monorepo_id' => Monorepo::factory(),
            'path' => 'packages/'.$this->faker->unique()->slug(2),
            'target_repository_id' => $this->faker->unique()->numberBetween(1, 1_000_000),
            'target_branch' => 'main',
            'direction' => Direction::Both,
            'exclude_paths' => ['.*'],
            'enabled' => true,
        ];
    }
}
