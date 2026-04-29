<?php

declare(strict_types=1);

namespace KlickUi\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportBladeComponent extends Command
{
    /**
     * The console command signature.
     */
    protected string $signature = 'klickui:get  {--force} {package} {file}';

    /**
     * The console command description.
     */
    protected string $description = 'Import a blade file from a GitHub repository';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Get the package and file to download
        $package = $this->argument('package');
        $file = $this->argument('file');
        $force = $this->option('force');

        // Ask the user where to save the file
        $folder = $this->ask('Where do you want to save the file?', dirname($file));
        $filename = basename($file);

        // Download the file and any blade components it uses
        $this->recursiveGet($package, $file, $force, $folder, $filename);
    }

    /**
     * Download a file from a GitHub repository.
     *
     * @param  string  $package  The package to download from
     * @param  string  $file  The file to download
     * @param  string|null  $folder  The folder to save the file to
     * @param  string|null  $filename  The filename to save the file as
     *
     * @return mixed The full path of the downloaded file, or false if the download failed
     */
    protected function downloadFile(string $package, string $file, ?string $folder = null, ?string $filename = null): mixed
    {
        $url = 'https://raw.githubusercontent.com/'.config('klick-ui.source.'.$package.'.url').'/'.$file;

        $response = Http::withHeaders([
            'Accept' => 'application/vnd.github.v3.raw',
            // 'Authorization' => 'token ' . config('github.token'),
        ])->get($url);

        // Get the full path to save the file to
        $fullPath = $this->getLocalPath($package, $file, $folder, $filename);

        // Create the file
        return file_put_contents($fullPath, $response->body()) ? $fullPath : false;
    }

    /**
     * Get the local path to save a downloaded file.
     *
     * @param  string  $package  The package to download from
     * @param  string  $file  The file to download
     * @param  string|null  $folder  The folder to save the file to
     * @param  string|null  $filename  The filename to save the file as
     *
     * @return string The local path to save the downloaded file
     */
    protected function getLocalPath(string $package, string $file, ?string $folder = null, ?string $filename = null): string
    {
        return implode(DIRECTORY_SEPARATOR, [__DIR__, '..', '..', 'resources', 'views', 'components', $folder ?? dirname($file), $filename ?? basename($file)]);
    }

    /**
     * List the blade components used in a file and download any that are missing.
     *
     * @param  string  $filename  The file to check for blade components
     *
     * @return array An array of the blade components used in the file
     */
    protected function findBladeComponents($package, string $filename, $rename = false): array
    {
        // Get the contents of the file
        $fileContents = file_get_contents($filename);

        // Find all the blade components used in the file
        preg_match_all('/<x-([a-z-]+)::([a-z-]+)/', $fileContents, $matches);

        // Edit the file to rename all the component if required
        if ($rename) {
            // Log the rename
            $this->info('Rename components...');

            // replace all the component names
            $fileContents = preg_replace_callback('/<x-'.$package.'::([a-z-]+)/', static function ($matches) {
                return '<x-'.config('klick-ui.prefix').'::'.$matches[1];
            }, $fileContents);

            // Save the renamed file
            file_put_contents($filename, $fileContents);
        }

        // Remove duplicates
        $uniques = array_unique($matches[0]);

        // Return an array of the package and component name for each blade component
        return array_map(static function ($match) {
            return explode('::', str_replace(['<x-', '>'], '', $match));
        }, $uniques);
    }

    /**
     * Recursively download a file and any blade components it uses.
     *
     * @param  string  $package  The package to download from
     * @param  string  $file  The file to download
     * @param  bool  $force  Whether to force the download of the file, even if it already exists locally
     * @param  string|null  $folder  The folder to save the file to
     * @param  string|null  $filename  The filename to save the file as
     */
    protected function recursiveGet(string $package, string $file, bool $force = false, ?string $folder = null, ?string $filename = null): void
    {
        // If the file doesn't exist locally, download it
        if ($force || ! file_exists($this->getLocalPath($package, $file))) {
            $this->info("Download <{$package}::{$file}>... ");

            // Download the file
            if ($fullPath = $this->downloadFile($package, $file, $folder, $filename)) {
                $this->info("File downloaded to {$fullPath}");

                // Find any blade components used in the file
                foreach ($this->findBladeComponents($package, $fullPath, true) as $component) {
                    // Download the blade component
                    $this->info("Import dependant component <{$component[0]}::{$component[1]}>...");
                    $this->recursiveGet($component[0], $component[1].'.blade.php');
                }
            }
        } else {
            $this->alert("File <{$file}> already exists locally!");
        }
    }
}
