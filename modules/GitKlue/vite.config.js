/** @format */

import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import { readdirSync, statSync } from 'fs'
import { join, relative, dirname } from 'path'
import { fileURLToPath } from 'url'

const __filename = fileURLToPath(import.meta.url)
const __dirname = dirname(__filename)

export default defineConfig({
    build: {
        outDir: '../../public/build-gitklue',
        emptyOutDir: true,
        manifest: true,
    },
    plugins: [
        laravel({
            publicDirectory: '../../public',
            buildDirectory: 'build-gitklue',
            input: [
                __dirname + '/resources/assets/css/app.css',
                __dirname + '/resources/assets/js/app.js',
            ],
            refresh: [
                __dirname + '/app/Filament/**/*.php',
                __dirname + '/app/Http/**/*.php',
                __dirname + '/resources/views/**/*.blade.php',
            ],
        }),
    ],
})

// Scan all module assets so the root Vite build can pick them up.
function getFilePaths(dir) {
    const filePaths = []

    function walkDirectory(currentPath) {
        const files = readdirSync(currentPath)
        for (const file of files) {
            const filePath = join(currentPath, file)
            const stats = statSync(filePath)
            if (stats.isFile() && !file.startsWith('.')) {
                const relativePath =
                    'modules/GitKlue/' + relative(__dirname, filePath)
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
export const paths = getFilePaths(assetsDir)
