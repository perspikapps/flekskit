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
                host: process.env.VITE_HOST
                    ? process.env.VITE_HOST
                    : 'localhost',
                clientPort: process.env.VITE_HOST ? 443 : null,
                protocol: process.env.VITE_HOST ? 'wss' : null,
            },
        },
    })
}

console.log(
    'Starting on <' +
        (process.env.VITE_HOST ? process.env.VITE_HOST : 'localhost') +
        '>'
)

export default getConfig()
