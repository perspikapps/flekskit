<?php

namespace App\Console\Commands;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Command to reset the password for the admin user (ID 1), or to create the
 * root user when the instance has no user yet.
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
    protected $signature = 'admin:reset
        {--verify : Force email verification for the admin user}
        {--email= : Email of the admin to create when no user exists}
        {--name=Admin : Name of the admin to create when no user exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset the password for the admin user (ID 1), or create it on an empty instance, and display the credentials.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $user = User::find(1);
            if (! $user && User::doesntExist()) {
                return $this->createAdmin();
            }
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

    /**
     * Create the root user on an empty instance (the super-admin rules apply).
     */
    protected function createAdmin(): int
    {
        $email = $this->option('email') ?: $this->ask('Email of the admin to create');
        if (! $email) {
            $this->error('No user exists yet: pass --email to create the admin.');

            return 1;
        }

        // The suffix guarantees the default password rules (mixed case, number, symbol).
        $password = Str::password(16).'aA1!';

        try {
            $user = app(CreateNewUser::class)->create([
                'name' => $this->option('name'),
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->error($message);
            }

            return 1;
        }

        $user->forceFill(array_filter([
            'is_admin' => true,
            'email_verified_at' => $this->option('verify') ? now() : null,
        ]))->save();

        $this->info('Admin user created:');
        $this->line('Email: '.$user->email);
        $this->line('Password: '.$password);
        Log::info('ResetAdmin: Admin user created.');

        return 0;
    }
}
