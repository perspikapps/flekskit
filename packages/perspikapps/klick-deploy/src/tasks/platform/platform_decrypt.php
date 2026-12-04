<?php

namespace Deployer;

// Load cryptographic helper functions for encryption/decryption tasks.
require_once __DIR__.'/../crypto.php';
require_once __DIR__.'/../set_env.php';

/**
 * Task to decrypt environment variables for the current host.
 *
 * @desc Decrypts a selected or provided encrypted environment variable using the host's private key.
 */
desc('Decrypt environment variables for the current host');
task('platform:decrypt', function () {

    $alias = get('alias');
    info('Decrypt environment variables for host <fg=cyan>'.$alias.'</>');

    // Encrypted values live in the host's `secrets` map (see set_env.php);
    // only inline encrypted entries can be decrypted, not %VAR% references.
    $secrets = currentHost()->get('secrets', []);
    $encrypted = [];
    foreach (resolveHostSecrets(is_array($secrets) ? $secrets : [], fn () => '') as $key => $secret) {
        if ($secret['encrypted']) {
            $encrypted[$key] = $secret['value'];
        }
    }

    // Let the user pick a secret, or paste any encrypted value
    $manual = '<paste an encrypted value>';
    $name = askChoice('Name of the secret to decrypt', [...array_keys($encrypted), $manual]);
    $data = $encrypted[$name] ?? ask('Encrypted value:');

    info("Decrypting environment variable:\n\n<fg=cyan>".$data.'</>');

    // Decrypt the variable with the server private key
    $decrypted = decrypt($data);

    // Show the decrypted value to the user
    info("Decrypted value:\n\n<fg=cyan>".$decrypted."</>\n\n");
});
