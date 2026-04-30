<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\CatalogToken;

/**
 * CatalogTokenFactory
 *
 * Factory for generating CatalogToken model instances for testing.
 *
 * @extends Factory<CatalogToken>
 */
class CatalogTokenFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<CatalogToken>
     */
    protected $model = CatalogToken::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'token' => CatalogToken::generateToken(),
        ];
    }
}
