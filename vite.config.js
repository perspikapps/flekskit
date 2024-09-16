/** @format */

import { defineConfig } from 'vite'
import laravel, { refreshPaths } from 'laravel-vite-plugin'

export default defineConfig({
    plugins: [
        laravel({
            input: allPaths,
            refresh: [
                ...refreshPaths,
                './app/Filament/**/*.php',
                './app/Forms/Components/**',
                './app/Livewire/**',
                './app/Infolists/Components/**',
                './app/Providers/Filament/**',
                './app/Tables/Columns/**',
                './vendor/filament/**/*.blade.php',
            ],
        }),
    ],
})