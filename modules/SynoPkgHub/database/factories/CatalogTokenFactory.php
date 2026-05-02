<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\CatalogToken;

/**
 * CatalogTokenFactory
 *
 * Factory for generating CatalogToken model instances for testing.
 * The factory stores only the SHA-256 hash of a random plain token.
 * To use a known plain token in a test request, pass an explicit `token_hash`
 * computed from your known plain token: `CatalogToken::hashToken($plain)`.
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
            'user_id' => null,
            'name' => $this->faker->words(2, true),
            'token_hash' => CatalogToken::hashToken(CatalogToken::generateToken()),
        ];
    }
}
