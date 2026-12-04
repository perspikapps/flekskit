<?php

namespace Deployer;

require_once __DIR__.'/../crypto.php';
require_once __DIR__.'/../set_env.php';

/**
 * Migrates the current host's legacy (RSA PKCS#1 v1.5) inline secrets to the
 * v2 format. Decryption and re-encryption both happen on the host; only the
 * new ciphertexts are printed, ready to paste into deploy.yml.
 */
desc('Re-encrypt legacy host secrets to the v2 format');
task('platform:reencrypt', function () {
    $secrets = currentHost()->get('secrets', []);
    $lines = [];

    foreach (resolveHostSecrets(is_array($secrets) ? $secrets : [], fn () => '') as $key => $secret) {
        if ($secret['encrypted'] && isLegacySecret($secret['value'])) {
            $lines[] = "      {$key}: '".encrypt(decrypt($secret['value']))."'";
        }
    }

    if ($lines === []) {
        info('No legacy secrets on <fg=cyan>{{alias}}</>.');

        return;
    }

    info("Replace these entries under <fg=cyan>{{alias}}</>'s secrets in deploy.yml:\n\n".implode("\n", $lines)."\n");
});
