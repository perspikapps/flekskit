<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Task Factory
 *
 * Factory for generating Task model instances for testing and seeding.
 * This factory follows the Factory pattern to create consistent test data
 * and supports the DRY principle by centralizing Task creation logic.
 *
 * @description Factory for creating Task model instances with realistic test data
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Task::class;

    /**
     * Define the model's default state.
     *
     * Generates realistic task data with optional team and user assignments.
     * Uses Faker to create varied and realistic test data that follows
     * business logic patterns.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Array of realistic task names for variety
        $taskNames = [
            'Complete project documentation',
            'Review code changes',
            'Update user interface',
            'Fix database migration',
            'Implement new feature',
            'Optimize application performance',
            'Write unit tests',
            'Deploy to production',
            'Update security configurations',
            'Refactor legacy code',
            'Create API endpoints',
            'Design user workflow',
            'Analyze system metrics',
            'Setup monitoring alerts',
            'Conduct code review',
        ];

        return [
            'name' => $this->faker->randomElement($taskNames),
            'description' => $this->faker->optional(0.8)->paragraph(3), // 80% chance of having description
            'team_id' => $this->faker->optional(0.7)->randomElement(Team::pluck('id')->toArray()), // 70% chance of team assignment
            'user_id' => $this->faker->optional(0.6)->randomElement(User::pluck('id')->toArray()), // 60% chance of user assignment
        ];
    }

    /**
     * Create a task without team assignment (unassigned to team).
     */
    public function withoutTeam(): static
    {
        return $this->state(fn (array $attributes) => [
            'team_id' => null,
        ]);
    }

    /**
     * Create a task without user assignment (unassigned user).
     */
    public function withoutUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }

    /**
     * Create a task for a specific team.
     *
     * @param  int|\App\Models\Team  $team
     */
    public function forTeam($team): static
    {
        $teamId = $team instanceof Team ? $team->id : $team;

        return $this->state(fn (array $attributes) => [
            'team_id' => $teamId,
        ]);
    }

    /**
     * Create a task for a specific user.
     *
     * @param  int|\App\Models\User  $user
     */
    public function forUser($user): static
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $this->state(fn (array $attributes) => [
            'user_id' => $userId,
        ]);
    }

    /**
     * Create a task with a detailed description.
     */
    public function withDetailedDescription(): static
    {
        return $this->state(fn (array $attributes) => [
            'description' => $this->faker->paragraphs(5, true),
        ]);
    }
}
