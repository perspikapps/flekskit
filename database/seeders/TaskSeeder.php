<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Task Seeder
 *
 * Seeder for populating the tasks table with sample data.
 * This seeder creates a variety of tasks with different assignment patterns
 * to provide realistic test data for development and testing.
 *
 * @description Seeder for creating sample Task records with varied assignments
 */
class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates a variety of tasks with different assignment patterns:
     * - Tasks assigned to both team and user
     * - Tasks assigned only to teams
     * - Tasks assigned only to users
     * - Unassigned tasks
     * - Tasks with detailed descriptions
     *
     * This approach follows the Single Responsibility Principle by focusing
     * solely on data seeding and provides comprehensive test scenarios.
     */
    public function run(): void
    {
        // Ensure we have users and teams to assign tasks to
        $userCount = User::count();
        $teamCount = Team::count();

        if ($userCount === 0 || $teamCount === 0) {
            $this->command->warn('No users or teams found. Please run UserSeeder and ensure teams exist before running TaskSeeder.');

            return;
        }

        $this->command->info('Seeding tasks...');

        // Create tasks with various assignment patterns

        // 1. Tasks assigned to both team and user (50 tasks)
        Task::factory()
            ->count(50)
            ->create();

        // 2. Tasks assigned only to teams (20 tasks)
        Task::factory()
            ->withoutUser()
            ->count(20)
            ->create();

        // 3. Tasks assigned only to users (15 tasks)
        Task::factory()
            ->withoutTeam()
            ->count(15)
            ->create();

        // 4. Unassigned tasks (10 tasks)
        Task::factory()
            ->withoutTeam()
            ->withoutUser()
            ->count(10)
            ->create();

        // 5. Tasks with detailed descriptions (5 tasks)
        Task::factory()
            ->withDetailedDescription()
            ->count(5)
            ->create();

        // 6. Create specific tasks for each team (if we have teams)
        Team::all()->each(static function (Team $team): void {
            Task::factory()
                ->forTeam($team)
                ->count(3)
                ->create();
        });

        // 7. Create specific tasks for first 5 users (if we have users)
        User::limit(5)->get()->each(static function (User $user): void {
            Task::factory()
                ->forUser($user)
                ->count(2)
                ->create();
        });

        $totalTasks = Task::count();
        $this->command->info("Created {$totalTasks} tasks successfully!");

        // Display some statistics
        $assignedToTeam = Task::whereNotNull('team_id')->count();
        $assignedToUser = Task::whereNotNull('user_id')->count();
        $unassigned = Task::whereNull('team_id')->whereNull('user_id')->count();

        $this->command->table(
            ['Assignment Type', 'Count'],
            [
                ['Assigned to Team', $assignedToTeam],
                ['Assigned to User', $assignedToUser],
                ['Unassigned', $unassigned],
                ['Total Tasks', $totalTasks],
            ]
        );
    }
}
