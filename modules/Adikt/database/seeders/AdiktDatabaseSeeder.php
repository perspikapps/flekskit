<?php

namespace Modules\Adikt\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Adikt\Models\Ad;
use Modules\Adikt\Models\Token;
use App\Models\Team;
use App\Models\User;

/**
 * Adikt Database Seeder
 *
 * @package Modules\Adikt\Database\Seeders
 * @description Seeds sample ads and tokens for testing
 */
class AdiktDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or create a test team
        $team = Team::first();
        
        if (!$team) {
            $this->command->info('No team found. Please create a team first.');
            return;
        }

        $user = $team->owner;

        // Create sample ads
        $ads = [
            [
                'team_id' => $team->id,
                'title' => 'Summer Sale - Travel Packages',
                'banner_path' => 'ads/sample-travel.jpg',
                'link' => 'https://example.com/travel',
                'description' => 'Get 20% off on all travel packages this summer!',
                'tags' => ['travel', 'summer', 'vacation'],
                'status' => 'published',
                'start_date' => now()->subDays(7),
                'end_date' => now()->addDays(30),
            ],
            [
                'team_id' => $team->id,
                'title' => 'Tech Conference 2025',
                'banner_path' => 'ads/sample-tech.jpg',
                'link' => 'https://example.com/tech-conf',
                'description' => 'Join us for the biggest tech conference of the year',
                'tags' => ['technology', 'conference', 'innovation'],
                'status' => 'published',
                'start_date' => now(),
                'end_date' => now()->addMonths(2),
            ],
            [
                'team_id' => $team->id,
                'title' => 'Sports Equipment Sale',
                'banner_path' => 'ads/sample-sports.jpg',
                'link' => 'https://example.com/sports',
                'description' => 'Premium sports equipment at unbeatable prices',
                'tags' => ['sports', 'fitness', 'equipment'],
                'status' => 'draft',
            ],
        ];

        foreach ($ads as $adData) {
            Ad::create($adData);
        }

        // Create sample token
        Token::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'app_name' => 'Sample App',
            'domain' => 'sample-app.example.com',
            'tags' => ['travel', 'technology'],
            'status' => 'active',
        ]);

        $this->command->info('Adikt module seeded successfully!');
    }
}
