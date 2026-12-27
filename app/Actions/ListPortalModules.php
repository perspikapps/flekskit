<?php

namespace App\Actions;

use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Facades\Module;

/**
 * List the modules enabled on this host, highest priority first.
 */
class ListPortalModules
{
    /**
     * @return array<int, array{name: string, description: string, url: string|null}>
     */
    public function handle(): array
    {
        return array_values(array_map(function ($module): array {
            $home = $module->getLowerName().'.welcome';

            return [
                'name' => $module->getName(),
                'description' => $module->getDescription(),
                'url' => Route::has($home) ? route($home) : null,
            ];
        }, Module::getOrdered('desc')));
    }
}
