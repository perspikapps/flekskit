/** @format */

import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import { readdirSync, statSync } from 'fs'
import { join, relative, dirname } from 'path'
import { fileURLToPath } from 'url'

const __filename = fileURLToPath(import.meta.url)
const __dirname = dirname(__filename)

console.log(__dirname)

export default defineConfig({
    build: {
        outDir: '../../public/build-synopghub',
        emptyOutDir: true,
        manifest: true,
    },
    plugins: [
        laravel({
            publicDirectory: '../../public',
            buildDirectory: 'build-synopghub',
            input: [
                __dirname + '/resources/assets/sass/app.scss',
                __dirname + '/resources/assets/js/app.js',
            ],
            refresh: [
                __dirname + '/app/Filament/**/*.php',
                __dirname + '/app/View/**/*.php',
                __dirname + '/app/Livewire/**/*.php',
                __dirname + '/resources/views/**/*.blade.php',
            ],
        }),
    ],
})

// Scan all resources for assets file. Return array
function getFilePaths(dir) {
    const filePaths = []

    function walkDirectory(currentPath) {
        const files = readdirSync(currentPath)
        for (const file of files) {
            const filePath = join(currentPath, file)
            const stats = statSync(filePath)
            if (stats.isFile() && !file.startsWith('.')) {
                const relativePath =
                    'modules/SynoPkgHub/' + relative(__dirname, filePath)
                filePaths.push(relativePath)
            } else if (stats.isDirectory()) {
                walkDirectory(filePath)
            }
        }
    }

    walkDirectory(dir)
    return filePaths
}

const assetsDir = join(__dirname, 'resources/assets')
const standaloneCssPaths = ['modules/SynoPkgHub/resources/assets/css/app.css']

export const paths = [...getFilePaths(assetsDir), ...standaloneCssPaths]
