<?php

namespace Perspikapps\KlickNative\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

/**
 * Prepare the staging copy, then run the NativePHP CLI inside it.
 */
class BuildMobileAppCommand extends Command
{
    protected $signature = 'klick-native:build
        {platform : android or ios}
        {--release : Produce a signed store package instead of running on a device}
        {--api-url=} {--app-id=} {--app-version=} {--pins=}';

    protected $description = 'Build the mobile app (klick-native:prepare + NativePHP) from the mobile surfaces';

    public function handle(): int
    {
        $platform = (string) $this->argument('platform');

        if (! in_array($platform, ['android', 'ios'], true)) {
            $this->components->error('Platform must be android or ios.');

            return self::FAILURE;
        }

        $staging = (string) config('klick-native.bundle.staging_path');
        $prepared = $this->call('klick-native:prepare', array_filter([
            '--api-url' => $this->option('api-url'),
            '--app-id' => $this->option('app-id'),
            '--app-version' => $this->option('app-version'),
            '--pins' => $this->option('pins'),
            '--staging' => $staging,
        ]));

        if ($prepared !== self::SUCCESS) {
            return $prepared;
        }

        $commands = (array) config('klick-native.build.commands');
        $native = $this->option('release') ? $commands['package'] : $commands['run'];

        foreach ([
            "php artisan {$commands['install']} {$platform} --no-interaction",
            "php artisan {$native} {$platform}",
        ] as $command) {
            $this->components->info($command);

            $result = Process::path($staging)->timeout(3600)->run($command, fn ($type, $output) => $this->output->write($output));

            if ($result->failed()) {
                $this->components->error("[{$command}] failed in {$staging}.");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
