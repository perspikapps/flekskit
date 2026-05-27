

import preset from './vendor/filament/filament/tailwind.config.preset'
import { join, dirname } from 'path'
import { fileURLToPath } from 'url'
import fs from 'fs'

// Load module tailwind plugins
const modulesPlugins = []
const modulesDir = join(dirname(fileURLToPath(import.meta.url)), 'modules')
fs.readdirSync(modulesDir).forEach((module) => {
    const configPath = join(modulesDir, module, 'tailwind.config.js')
    if (fs.existsSync(configPath)) {
        const moduleConfig = require(configPath).default
        if (moduleConfig.plugins) {
            modulesPlugins.push(...moduleConfig.plugins)
        }
    }
})

// Merge module tailwind plugins with Filament preset
export default {
    presets: [preset],
    content: [
        './vendor/laravel/framework/src/**/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
        './modules/**/*.blade.php',
        './packages/**/*.blade.php',
    ],
    plugins: [
        ...modulesPlugins
    ],
}
