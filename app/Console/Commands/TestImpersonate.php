<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Test Impersonate Permissions Command
 *
 * This command tests the impersonate functionality by checking user permissions
 * and providing a summary of who can impersonate whom. It follows the Single
 * Responsibility Principle by only handling permission testing and validation.
 *
 * @description Console command for testing impersonation permissions and capabilities
 */
class TestImpersonate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:impersonate:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test impersonate permissions and display a summary';

    /**
     * Execute the console command.
     *
     * This method tests the impersonate functionality by checking permissions
     * and providing a comprehensive summary of the current state.
     */
    public function handle(): int
    {
        $this->info('Testing Filament Impersonate Configuration...');
        $this->newLine();

        // Get all users
        $users = User::with('roles')->get();

        if ($users->isEmpty()) {
            $this->warn('No users found in the database.');

            return self::SUCCESS;
        }

        // Create a table for the summary
        $headers = ['User', 'Email', 'Roles', 'Can Impersonate', 'Can Be Impersonated'];
        $rows = [];

        foreach ($users as $user) {
            $roles = $user->roles->pluck('name')->join(', ') ?: 'No roles';
            $canImpersonate = $user->canImpersonate() ? '✅ Yes' : '❌ No';
            $canBeImpersonated = $user->canBeImpersonated() ? '✅ Yes' : '❌ No';

            $rows[] = [
                $user->name,
                $user->email,
                $roles,
                $canImpersonate,
                $canBeImpersonated,
            ];
        }

        $this->table($headers, $rows);

        $this->newLine();
        $this->info('Configuration Summary:');
        $this->line('• Guard: '.config('filament-impersonate.guard', 'web'));
        $this->line('• Redirect URL: '.config('filament-impersonate.redirect_to', '/'));
        $this->line('• Banner Style: '.config('filament-impersonate.banner.style', 'dark'));
        $this->line('• Banner Position: '.config('filament-impersonate.banner.position', 'top'));

        $this->newLine();
        $this->info('To assign super-admin role to a user, run:');
        $this->line('php artisan user:assign-super-admin {email}');

        return self::SUCCESS;
    }
}
