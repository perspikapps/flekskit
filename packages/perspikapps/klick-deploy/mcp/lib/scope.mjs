import { execFile } from 'node:child_process';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadDeployConfig } from './deployConfig.mjs';

const __dirname = dirname(fileURLToPath(import.meta.url));
const BRIDGE = resolve(__dirname, 'scope-bridge.php');

function runBridge(alias, deployPath, scope) {
    return new Promise((resolvePromise, reject) => {
        execFile('php', [BRIDGE, alias, deployPath, scope], { timeout: 10_000 }, (error, stdout, stderr) => {
            if (error) {
                reject(new Error(stderr.trim() || error.message));
                return;
            }

            try {
                resolvePromise(JSON.parse(stdout));
            } catch {
                reject(new Error(`Unexpected output from scope-bridge.php: ${stdout}`));
            }
        });
    });
}

/**
 * Previews the alias/deploy_path/database name a preview deployment scope
 * would produce for a given host, WITHOUT touching cPanel or SSH. Delegates
 * the actual string derivation to the real PHP recipe code (scope-bridge.php)
 * so this preview can never drift from what a real `dep deploy --scope=<value>`
 * run would actually do.
 *
 * @param {object} params
 * @param {string} [params.deployFile]
 * @param {string} params.host The host alias as configured in deploy.yml (the base/template host, e.g. "taskadabra-alpha.perspikapps.fr").
 * @param {string} params.scope Identifier (typically a branch name) to preview a scope for.
 */
export async function previewScope({ deployFile = 'deploy.yml', host, scope }) {
    if (!host) {
        throw new Error('`host` is required (a host alias from deploy.yml).');
    }

    if (!scope) {
        throw new Error('`scope` is required.');
    }

    const { hosts } = loadDeployConfig(deployFile);
    const hostConfig = hosts[host];

    if (!hostConfig) {
        throw new Error(`Host [${host}] was not found in ${deployFile}.`);
    }

    // Mirrors deploy:scope's own isUnstable() check (helpers.php): preview
    // scoping is gated by env being unstable, not by host type - it's
    // host-type-agnostic, so this must not require type=cpanel.
    if (!/unstable/.test(hostConfig.labels?.env ?? '')) {
        throw new Error(`Host [${host}] is not labelled env=unstable (or a variant like "unstable-fr"); preview scoping is refused against non-preview hosts.`);
    }

    if (!hostConfig.deploy_path) {
        throw new Error(`Host [${host}] has no deploy_path configured in ${deployFile}.`);
    }

    const derived = await runBridge(host, hostConfig.deploy_path, scope);

    return {
        host,
        scope,
        ...derived,
        databaseNamingNote: hostConfig.labels?.db === 'mysql'
            ? `Database name will be "<remote_user>_<name label, lowercased>_<env label, lowercased>_${derived.scope}" (capped at 64 chars; deploy fails clearly instead of silently truncating if it would exceed that).`
            : 'This host is not labelled db=mysql; no database will be created.',
    };
}
