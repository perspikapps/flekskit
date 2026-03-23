<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Command to reset the password for the admin user (ID 1).
 *
 * @description Resets the password for user with ID 1, generates a new password, saves it, and outputs the email and new password.
 */
class ResetAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reset-admin {--verify : Force email verification for the admin user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset the password for the admin user (ID 1) and display the new credentials.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $user = User::find(1);
            if (! $user) {
                $this->error('Admin user with ID 1 not found.');
                Log::error('ResetAdmin: Admin user with ID 1 not found.');

                return 1;
            }

            $newPassword = Str::random(12);
            $user->password = Hash::make($newPassword);

            // Force email verification if the --verify option is provided
            if ($this->option('verify')) {
                $user->email_verified_at = now();
            }

            $user->save();

            $this->info('Admin credentials reset successfully:');
            $this->line('Email: '.$user->email);
            $this->line('Password: '.$newPassword);
            if ($this->option('verify')) {
                $this->line('Email verification forced.');
            }
            Log::info('ResetAdmin: Admin password reset for user ID 1.'.($this->option('verify') ? ' Email verified.' : ''));

            return 0;
        } catch (Throwable $e) {
            $this->error('An error occurred while resetting the admin password.');
            Log::error('ResetAdmin: Exception occurred', ['exception' => $e]);

            return 1;
        }
    }
}
