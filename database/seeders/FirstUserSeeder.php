<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FirstUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::find(1);

        if (! $user) {

            // Create default user
            $user = new User([
                'name' => env('DEFAULT_USER_NAME', 'Test User'),
                'email' => env('DEFAULT_USER_EMAIL', 'test@localhost'),
                'password' => Hash::make(env('DEFAULT_USER_PASSWORD')),
            ]);

            $user->save();
            $this->command->info('Default user created with email <'.$user->email.'>');

            // Create corresponding team
            $team = $user->ownedTeams()->create([
                'name' => $user->name."'s Team",
                'personal_team' => true,
            ]);

            $team->save();
            $this->command->info('Default team created with name <'.$team->name.'>');
        } else {
            $this->command->comment('Default user already created with email <'.$user->email.'>');
        }
    }
}
