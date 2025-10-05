<?php

namespace Modules\Monkey\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Modules\Monkey\Models\UserRole;
use Modules\Monkey\Models\TokenBalance;
use Modules\Monkey\Enums\UserRole as UserRoleEnum;

class MonkeyDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first three users or create demo users
        $users = User::take(3)->get();
        
        if ($users->count() >= 3) {
            // Assign roles to existing users
            UserRole::updateOrCreate(
                ['user_id' => $users[0]->id],
                ['role' => UserRoleEnum::END_USER]
            );
            
            UserRole::updateOrCreate(
                ['user_id' => $users[1]->id],
                ['role' => UserRoleEnum::PROVIDER]
            );
            
            UserRole::updateOrCreate(
                ['user_id' => $users[2]->id],
                ['role' => UserRoleEnum::ADMINISTRATOR]
            );

            // Create initial balances
            TokenBalance::updateOrCreate(
                ['user_id' => $users[0]->id],
                ['balance' => 1000.00]
            );

            TokenBalance::updateOrCreate(
                ['user_id' => $users[1]->id],
                ['balance' => 0.00]
            );

            $this->command->info('Monkey module seeded with demo roles and balances');
        } else {
            $this->command->warn('Not enough users found. Create at least 3 users before seeding.');
        }
    }
}
