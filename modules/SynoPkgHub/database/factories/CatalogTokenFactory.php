<?php

namespace Modules\SynoPkgHub\Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SynoPkgHub\Models\CatalogToken;

/**
 * CatalogToken Factory
 *
 * Factory for generating CatalogToken model instances for testing and seeding.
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
            'user_id' => User::factory(),
            'name' => $this->faker->words(2, true),
            'token_hash' => CatalogToken::hashToken(CatalogToken::generateToken()),
            'last_used_at' => null,
        ];
    }

    /**
     * State for a token with a known plaintext value, for use in tests that
     * need to authenticate against the catalog endpoint with it.
     */
    public function withPlainToken(string $plainToken): static
    {
        return $this->state([
            'token_hash' => CatalogToken::hashToken($plainToken),
        ]);
    }
}
