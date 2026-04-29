<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Team Seeder
 *
 * Seeder for populating the teams table with sample team data.
 * This seeder creates 15 teams following the SOLID principles by maintaining
 * single responsibility for team data creation and following DRY principle
 * by reusing the Team factory for consistent data generation.
 *
 * @description Seeder for creating 15 sample Team records with realistic team names
 */
class TeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates 15 teams with realistic company/team names using the Team factory.
     * Each team will be assigned to an existing user as the team owner.
     * Teams created are non-personal teams suitable for collaboration.
     *
     * This method follows Laravel best practices for database seeding and
     * implements the Single Responsibility Principle by focusing solely
     * on team data creation.
     */
    public function run(): void
    {
        // Ensure we have users to assign as team owners
        $userCount = User::count();

        if ($userCount === 0) {
            $this->command->warn('No users found. Please run UserSeeder before running TeamSeeder.');

            return;
        }

        $this->command->info('Seeding 15 teams...');

        // Array of realistic team/company names for variety
        $teamNames = [
            'Innovation Hub',
            'Digital Solutions Team',
            'Marketing Excellence',
            'Product Development',
            'Customer Success',
            'Engineering Squad',
            'Data Analytics Team',
            'Creative Studio',
            'Operations Center',
            'Quality Assurance',
            'Business Intelligence',
            'User Experience Team',
            'Sales & Growth',
            'Technical Support',
            'Strategic Planning',
        ];

        // Get all users to distribute team ownership
        $users = User::all();
        $createdTeams = [];

        // Create 15 teams with realistic names
        foreach ($teamNames as $index => $teamName) {
            // Assign team to users in round-robin fashion
            $teamOwner = $users[$index % $users->count()];

            $team = Team::factory()
                ->state([
                    'name' => $teamName,
                    'user_id' => $teamOwner->id,
                    'personal_team' => false, // These are collaborative teams
                ])
                ->create();

            $createdTeams[] = $team;
            $this->command->info("Created team: {$teamName} (Owner: {$teamOwner->name})");
        }

        // Distribute additional team members to each collaborative team
        $this->command->info('Adding team members to collaborative teams...');

        foreach ($createdTeams as $team) {
            // Get random number of additional members (1-10)
            $memberCount = rand(1, 10);

            // Get users excluding the team owner
            $availableUsers = $users->where('id', '!=', $team->user_id);

            // Randomly select users to add to the team
            $selectedUsers = $availableUsers->random(min($memberCount, $availableUsers->count()));

            // List the selected users
            $this->command->info("Selected members for team {$team->id}: ".
                $selectedUsers->pluck('name')->implode(', '));

            // Attach selected users to the team with a random role
            foreach ($selectedUsers as $user) {
                // Add user to team with a random role
                $roles = ['admin', 'editor', 'member'];
                $role = $roles[array_rand($roles)];

                $team->users()->attach($user->id, ['role' => $role]);
            }

            $this->command->info("Added {$selectedUsers->count()} members to team: {$team->name}");
        }

        $totalTeams = Team::count();
        $nonPersonalTeams = Team::where('personal_team', false)->count();
        $personalTeams = Team::where('personal_team', true)->count();

        // Calculate total team memberships
        $totalMemberships = 0;
        foreach ($createdTeams as $team) {
            $totalMemberships += $team->users()->count();
        }

        $this->command->info('Successfully created 15 teams with members!');

        // Display statistics
        $this->command->table(
            ['Team Statistics', 'Count'],
            [
                ['Personal Teams', $personalTeams],
                ['Collaborative Teams', $nonPersonalTeams],
                ['Total Teams', $totalTeams],
                ['Total Team Memberships', $totalMemberships],
                ['Average Members per Collaborative Team', $nonPersonalTeams > 0 ? round($totalMemberships / $nonPersonalTeams, 1) : 0],
            ]
        );
    }
}
