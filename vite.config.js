/** @format */

import { defineConfig } from 'vite'
import laravel, { refreshPaths } from 'laravel-vite-plugin'
import collectModuleAssetsPaths from './vite-module-loader.js'

async function getConfig() {
    const paths = ['resources/css/app.css', 'resources/js/app.js']
    const allPaths = await collectModuleAssetsPaths(paths, './modules')

    return defineConfig({
        plugins: [
            laravel({
                input: allPaths,
                refresh: [
                    ...refreshPaths,
                    'app/Filament/**',
                    'app/Forms/Components/**',
                    'app/Livewire/**',
                    'app/Infolists/Components/**',
                    'app/Providers/Filament/**',
                    'app/Tables/Columns/**',
                    'modules/**',
                ],
            }),
        ],
        server: {
            hmr: {
                host: null,
                clientPort: null,
                protocol: null,
            },
        },
    })
}

export default getConfig()
