<?php

namespace Modules\Adikt\Console\Commands;

use Illuminate\Console\Command;
use Modules\Adikt\Models\Ad;

/**
 * Archive Expired Ads Command
 *
 * @package Modules\Adikt\Console\Commands
 * @description Command to automatically archive expired ads
 */
class ArchiveExpiredAdsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'adikt:archive-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Archive expired advertisements';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->info('Checking for expired ads...');

        $now = now();

        // Find published ads that have expired
        $expiredAds = Ad::where('status', 'published')
            ->whereNotNull('end_date')
            ->where('end_date', '<', $now)
            ->get();

        if ($expiredAds->isEmpty()) {
            $this->info('No expired ads found.');
            return Command::SUCCESS;
        }

        $count = 0;
        foreach ($expiredAds as $ad) {
            $ad->status = 'archived';
            $ad->save();
            $count++;
            $this->line("Archived: {$ad->title} (ID: {$ad->id})");
        }

        $this->info("Successfully archived {$count} expired ad(s).");

        return Command::SUCCESS;
    }
}
