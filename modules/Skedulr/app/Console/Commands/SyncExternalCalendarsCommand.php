<?php

namespace Modules\Skedulr\Console\Commands;

use Illuminate\Console\Command;
use Modules\Skedulr\Actions\SyncExternalCalendar;
use Modules\Skedulr\Models\ExternalCalendar;

/**
 * Sync External Calendars Command
 *
 * @package Modules\Skedulr\Console\Commands
 * @description Command to sync all external calendars that need syncing
 */
class SyncExternalCalendarsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'skedulr:sync-calendars
                            {--calendar-id= : Sync specific calendar by ID}
                            {--force : Force sync even if not due}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync external calendars with their iCal feeds';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting external calendar synchronization...');

        $calendarId = $this->option('calendar-id');
        $force = $this->option('force');

        // Get calendars to sync
        $calendars = $calendarId
            ? ExternalCalendar::where('id', $calendarId)->where('is_active', true)->get()
            : ExternalCalendar::where('is_active', true)->get();

        if ($calendars->isEmpty()) {
            $this->warn('No active calendars found to sync.');
            return Command::SUCCESS;
        }

        // Filter calendars that need syncing
        if (!$force) {
            $calendars = $calendars->filter(fn($calendar) => $calendar->needsSync());
        }

        if ($calendars->isEmpty()) {
            $this->info('No calendars need syncing at this time.');
            return Command::SUCCESS;
        }

        $this->info("Found {$calendars->count()} calendar(s) to sync.");

        $syncAction = new SyncExternalCalendar();
        $successCount = 0;
        $failureCount = 0;

        foreach ($calendars as $calendar) {
            $this->line("Syncing: {$calendar->name} (ID: {$calendar->id})");

            try {
                $result = $syncAction->handle(['calendar' => $calendar]);

                $stats = $result['statistics'];
                $this->info("  ✓ Success: {$stats['processed']} processed, {$stats['created']} created, {$stats['updated']} updated, {$stats['deleted']} deleted");
                
                if ($stats['errors'] > 0) {
                    $this->warn("  ⚠ {$stats['errors']} event(s) had errors");
                }

                $successCount++;
            } catch (\Exception $e) {
                $this->error("  ✗ Failed: {$e->getMessage()}");
                $failureCount++;
            }
        }

        $this->newLine();
        $this->info("Synchronization complete!");
        $this->info("Success: {$successCount}, Failures: {$failureCount}");

        return $failureCount > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
