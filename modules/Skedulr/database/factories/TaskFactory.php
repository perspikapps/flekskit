<?php

namespace Modules\Skedulr\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Modules\Skedulr\Models\Task;

/**
 * Skedulr Task Factory
 *
 * Factory for generating Skedulr Task model instances for testing and seeding.
 *
 * @description Factory for creating Skedulr Task model instances with realistic test data
 *
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = Task::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = $this->faker->dateTimeBetween('now', '+1 month');
        $endDate = $this->faker->dateTimeBetween($startDate, '+2 months');

        return [
            'title' => $this->faker->sentence(3),
            'notes' => $this->faker->optional()->paragraph(),
            'owner_id' => User::factory(),
            'assigned_to' => $this->faker->optional()->randomElement([User::factory()]),
            'start_date' => $startDate,
            'end_date' => $endDate,
            // Bounds are relative to the generated dates, not to now, so each range is always valid
            'min_start_date' => $this->faker->optional()->dateTimeBetween((clone $startDate)->modify('-1 week'), $startDate),
            'max_start_date' => $this->faker->optional()->dateTimeBetween($startDate, (clone $startDate)->modify('+1 week')),
            'min_end_date' => $this->faker->optional()->dateTimeBetween($startDate, $endDate),
            'max_end_date' => $this->faker->optional()->dateTimeBetween($endDate, (clone $endDate)->modify('+2 weeks')),
            'estimated_duration_minutes' => $this->faker->optional()->numberBetween(30, 480),
            'depends_on_task_id' => null,
            'task_type' => $this->faker->randomElement([
                Task::TASK_TYPE_NORMAL,
                Task::TASK_TYPE_START_POINT,
                Task::TASK_TYPE_END_POINT,
                Task::TASK_TYPE_MILESTONE,
                Task::TASK_TYPE_RECURRING,
            ]),
            'status' => $this->faker->randomElement([
                Task::STATUS_PENDING,
                Task::STATUS_IN_PROGRESS,
                Task::STATUS_COMPLETED,
                Task::STATUS_CANCELLED,
            ]),
            'priority' => $this->faker->randomElement([
                Task::PRIORITY_LOW,
                Task::PRIORITY_NORMAL,
                Task::PRIORITY_HIGH,
                Task::PRIORITY_URGENT,
            ]),
            'category' => $this->faker->optional()->word(),
            'tags' => $this->faker->optional()->words(3),
            'progress_percentage' => $this->faker->numberBetween(0, 100),
            'completed_at' => null,
            'recurrence_rules' => null,
            'recurrence_end' => null,
            'ics_uid' => $this->faker->optional()->uuid(),
            'last_email_sent' => null,
            'email_participants' => null,
            'metadata' => null,
        ];
    }

    /**
     * Indicate that the task is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Task::STATUS_COMPLETED,
            'progress_percentage' => 100,
            'completed_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    /**
     * Indicate that the task is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Task::STATUS_IN_PROGRESS,
            'progress_percentage' => $this->faker->numberBetween(1, 99),
        ]);
    }

    /**
     * Indicate that the task is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Task::STATUS_PENDING,
            'progress_percentage' => 0,
        ]);
    }

    /**
     * Indicate that the task is high priority.
     */
    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => Task::PRIORITY_HIGH,
        ]);
    }

    /**
     * Indicate that the task is urgent priority.
     */
    public function urgentPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => Task::PRIORITY_URGENT,
        ]);
    }

    /**
     * Indicate that the task is recurring.
     */
    public function recurring(): static
    {
        return $this->state(fn (array $attributes) => [
            'task_type' => Task::TASK_TYPE_RECURRING,
            'recurrence_rules' => [
                'freq' => 'WEEKLY',
                'interval' => 1,
                'byweekday' => ['MO', 'WE', 'FR'],
            ],
            'recurrence_end' => $this->faker->dateTimeBetween('+1 month', '+6 months'),
        ]);
    }
}
