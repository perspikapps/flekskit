<?php

/**
 * RepoFactory
 *
 * @description Factory for GitKlue repositories.
 */

namespace Modules\GitKlue\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\GitKlue\Models\Repo;

/**
 * @extends Factory<Repo>
 */
class RepoFactory extends Factory
{
    /**
     * @var class-string<Repo>
     */
    protected $model = Repo::class;

    /**
     * Default attribute state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'owner' => $this->faker->userName(),
            'name' => $this->faker->slug(2),
            'github_id' => $this->faker->unique()->numberBetween(1, 999999),
            'default_branch' => 'main',
            'is_private' => false,
            'is_first_free' => false,
            'paid' => false,
        ];
    }

    /**
     * The user's free repository slot.
     */
    public function free(): static
    {
        return $this->state(fn () => ['is_first_free' => true, 'paid' => false]);
    }

    /**
     * A repository unlocked by a purchase.
     */
    public function paid(): static
    {
        return $this->state(fn () => ['is_first_free' => false, 'paid' => true]);
    }
}
