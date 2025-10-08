<?php

namespace Modules\Katalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Katalog\Models\Rating;
use Modules\Katalog\Models\Completion;
use Modules\Katalog\Models\Bookmark;
use App\Models\User;

/**
 * Katalog Database Seeder
 *
 * @package Modules\Katalog\Database\Seeders
 * @description Seeds sample data for demonstrating the Katalog catalogue functionality
 */
class KatalogDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding Katalog module sample data...');
        
        // Get first user or create a test user
        $user = User::first();
        
        if (!$user) {
            $this->command->warn('No users found. Please create at least one user first.');
            return;
        }
        
        $this->seedSampleRatings($user);
        $this->seedSampleCompletions($user);
        $this->seedSampleBookmarks($user);
        
        $this->command->info('Katalog sample data seeded successfully!');
    }
    
    /**
     * Seed sample ratings
     *
     * @param User $user
     * @return void
     */
    protected function seedSampleRatings(User $user): void
    {
        $sampleRatings = [
            // Task ratings (mocking task IDs 1-10)
            ['type' => 'Task', 'id' => 1, 'rating' => 5, 'comment' => 'Excellent task, very clear instructions'],
            ['type' => 'Task', 'id' => 1, 'rating' => 4, 'comment' => 'Good but could use more examples'],
            ['type' => 'Task', 'id' => 2, 'rating' => 4, 'comment' => 'Very helpful'],
            ['type' => 'Task', 'id' => 3, 'rating' => 5, 'comment' => 'Perfect for beginners'],
            ['type' => 'Task', 'id' => 3, 'rating' => 5, 'comment' => 'Well structured'],
            ['type' => 'Task', 'id' => 4, 'rating' => 3, 'comment' => 'Decent but needs improvement'],
            ['type' => 'Task', 'id' => 5, 'rating' => 4, 'comment' => 'Good coverage of the topic'],
            // Program ratings (mocking program IDs 1-3)
            ['type' => 'Program', 'id' => 1, 'rating' => 5, 'comment' => 'Amazing learning path!'],
            ['type' => 'Program', 'id' => 1, 'rating' => 4, 'comment' => 'Very comprehensive'],
            ['type' => 'Program', 'id' => 2, 'rating' => 4, 'comment' => 'Great program structure'],
        ];
        
        foreach ($sampleRatings as $ratingData) {
            Rating::create([
                'user_id' => $user->id,
                'ratable_type' => $ratingData['type'],
                'ratable_id' => $ratingData['id'],
                'rating' => $ratingData['rating'],
                'comment' => $ratingData['comment'],
                'created_at' => now()->subDays(rand(1, 180)),
            ]);
        }
    }
    
    /**
     * Seed sample completions
     *
     * @param User $user
     * @return void
     */
    protected function seedSampleCompletions(User $user): void
    {
        $sampleCompletions = [
            // Task completions
            ['type' => 'Task', 'id' => 1, 'duration' => 120], // 2 hours
            ['type' => 'Task', 'id' => 1, 'duration' => 150],
            ['type' => 'Task', 'id' => 2, 'duration' => 240], // 4 hours
            ['type' => 'Task', 'id' => 3, 'duration' => 60],  // 1 hour
            ['type' => 'Task', 'id' => 3, 'duration' => 75],
            ['type' => 'Task', 'id' => 4, 'duration' => 180], // 3 hours
            ['type' => 'Task', 'id' => 5, 'duration' => 300], // 5 hours
            // Program completions
            ['type' => 'Program', 'id' => 1, 'duration' => 14400], // 10 days
            ['type' => 'Program', 'id' => 2, 'duration' => 28800], // 20 days
        ];
        
        foreach ($sampleCompletions as $completionData) {
            $completedAt = now()->subDays(rand(1, 180));
            Completion::create([
                'user_id' => $user->id,
                'completable_type' => $completionData['type'],
                'completable_id' => $completionData['id'],
                'duration_minutes' => $completionData['duration'],
                'successful' => true,
                'started_at' => $completedAt->copy()->subMinutes($completionData['duration']),
                'completed_at' => $completedAt,
            ]);
        }
    }
    
    /**
     * Seed sample bookmarks
     *
     * @param User $user
     * @return void
     */
    protected function seedSampleBookmarks(User $user): void
    {
        $sampleBookmarks = [
            ['type' => 'Task', 'id' => 1],
            ['type' => 'Task', 'id' => 3],
            ['type' => 'Task', 'id' => 5],
            ['type' => 'Program', 'id' => 1],
            ['type' => 'Program', 'id' => 2],
        ];
        
        foreach ($sampleBookmarks as $bookmarkData) {
            Bookmark::create([
                'user_id' => $user->id,
                'bookmarkable_type' => $bookmarkData['type'],
                'bookmarkable_id' => $bookmarkData['id'],
            ]);
        }
    }
}
