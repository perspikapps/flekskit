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

        // Get tld from APP_URL and set as localhost if not set
        $tld = parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST);

        // Try to get commit author email
        $commitAuthorEmail = trim(shell_exec('git config --get user.email'));
        $defaultEmail = $commitAuthorEmail ?: env('DEFAULT_USER_MAIL', 'admin@'.$tld);

        if (! $user) {
            // Create default user
            $user = new User([
                'name' => env('DEFAULT_USER_NAME', 'First User'),
                'email' => $defaultEmail,
                'password' => Hash::make(env('DEFAULT_USER_PASSWORD', $defaultEmail)),
                'is_admin' => true, // Set is_admin to true for the first user
                'email_verified_at' => now(),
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
            $this->command->warn('Default user already exists');
            // Make sure the user has the default email
            $user->email = $defaultEmail;
            $user->save();
        }
    }
}
