<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * User Seeder
 *
 * Seeder for populating the users table with sample user data.
 * This seeder creates 75 users following the SOLID principles by maintaining
 * single responsibility for user data creation and following DRY principle
 * by reusing the User factory for consistent data generation.
 *
 * @description Seeder for creating 75 sample User records with diverse profiles and personal teams
 */
class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates 75 users with realistic names and email addresses using the User factory.
     * Each user will have a personal team created automatically following Jetstream conventions.
     * Users are created with email verification and default password for development purposes.
     *
     * This method follows Laravel best practices for database seeding and
     * implements the Single Responsibility Principle by focusing solely
     * on user data creation.
     */
    public function run(): void
    {
        $this->command->info('Seeding 75 users...');

        // Create 75 users with personal teams
        User::factory()
            ->count(75)
            ->withPersonalTeam()
            ->create();

        // Get tld from APP_URL and set as localhost if not set
        $tld = parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST);

        // Create a few specific users with known credentials for testing
        $testUsers = [
            [
                'name' => 'John Manager',
                'email' => 'john.manager@'.$tld,
                'password' => 'password123',
            ],
            [
                'name' => 'Sarah Developer',
                'email' => 'sarah.developer@'.$tld,
                'password' => 'password123',
            ],
            [
                'name' => 'Mike Designer',
                'email' => 'mike.designer@'.$tld,
                'password' => 'password123',
            ],
            [
                'name' => 'Lisa Analyst',
                'email' => 'lisa.analyst@'.$tld,
                'password' => 'password123',
            ],
            [
                'name' => 'David Support',
                'email' => 'david.support@'.$tld,
                'password' => 'password123',
            ],
        ];

        // Create test users with known credentials
        foreach ($testUsers as $userData) {
            $user = User::factory()
                ->state([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => Hash::make($userData['password']),
                    'email_verified_at' => now(),
                ])
                ->withPersonalTeam()
                ->create();

            $this->command->info("Created test user: {$userData['name']} ({$userData['email']})");
        }

        $totalUsers = User::count();
        $this->command->info("Successfully created users! Total users in database: {$totalUsers}");

        // Display statistics
        $personalTeamsCount = Team::where('personal_team', true)->count();
        $verifiedUsers = User::whereNotNull('email_verified_at')->count();
        $unverifiedUsers = User::whereNull('email_verified_at')->count();

        $this->command->table(
            ['User Statistics', 'Count'],
            [
                ['Total Users', $totalUsers],
                ['Verified Users', $verifiedUsers],
                ['Unverified Users', $unverifiedUsers],
                ['Personal Teams Created', $personalTeamsCount],
            ]
        );

        // Display test user credentials
        $this->command->info("\n🔑 Test Users Created (Password: password123):");
        foreach ($testUsers as $userData) {
            $this->command->line("  • {$userData['name']}: {$userData['email']}");
        }
    }
}
