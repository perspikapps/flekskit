<?php

namespace Deployer;

use RuntimeException;

function resolveCryptoKeyPath(string $key, string $fallback): string
{
    return currentHost()->get($key, $fallback);
}

function isAlreadyEncrypted(string $value, string $privateKey): bool
{
    if ($value === '') {
        return false;
    }

    if (! test('[ -f '.escapeshellarg($privateKey).' ]')) {
        return false;
    }

    $probeCommand = 'set +e; '
        .'value=$(echo \'%secret%\' | base64 -d 2>/dev/null | openssl pkeyutl -decrypt -inkey '.escapeshellarg($privateKey).' 2>/dev/null); '
        .'if [ -n "$value" ]; then echo encrypted; fi';
    $probe = trim((string) run($probeCommand, secret: $value));

    return $probe === 'encrypted';
}

/**
 * Decrypts a value using the provided private key.
 *
 * @param  string  $value  The value to decrypt (base64 encoded).
 * @param  string  $private_key  Path to the private key file.
 * @return string Decrypted value.
 *
 * @throws RuntimeException If decryption fails or value is empty.
 *
 * @desc This function uses OpenSSL to decrypt a base64-encoded value using a private key.
 *       It throws an exception if the decryption fails or the result is empty.
 */
function decrypt($value, $private_key = '~/.ssh/id_rsa')
{
    $private_key = resolveCryptoKeyPath('crypto_private_key', $private_key);

    // if value is empty, return null
    if (empty($value)) {
        return null;
    }

    if (! test('[ -f '.escapeshellarg($private_key).' ]')) {
        throw new RuntimeException("Private key file not found: {$private_key}. Set crypto_private_key in deploy.yml (example: crypto_private_key: ~/.ssh/id_rsa).");
    }

    // Run OpenSSL decryption command on the remote host
    $value = run('echo \'%secret%\' | base64 -d | openssl pkeyutl -decrypt -inkey '.escapeshellarg($private_key), secret: $value);
    if (empty($value)) {
        // Log and throw if decryption fails
        throw new RuntimeException('Value is empty');
    }

    return $value;
}

/**
 * Encrypts a value using the provided public or private key.
 *
 * @param  string  $value  The value to encrypt.
 * @param  string  $public_key  Path to the public key file.
 * @return string Encrypted value (base64 encoded).
 *
 * @throws RuntimeException If encryption fails or key file is missing.
 *
 * @desc This function uses OpenSSL to encrypt a value using a public key.
 *       It throws an exception if the key file is missing or the result is empty.
 */
function encrypt($value, $public_key = '~/.ssh/id_rsa.pub')
{
    $public_key = resolveCryptoKeyPath('crypto_public_key', $public_key);
    $private_key = resolveCryptoKeyPath('crypto_private_key', '~/.ssh/id_rsa');

    if (isAlreadyEncrypted((string) $value, $private_key)) {
        info('Value already appears encrypted for this host key, skipping re-encryption.');

        return $value;
    }

    // Check if the public key file exists
    if (! test('[ -f '.escapeshellarg($public_key).' ]')) {
        throw new RuntimeException("Public key file not found: {$public_key}. Set crypto_public_key in deploy.yml (example: crypto_public_key: ~/.ssh/id_rsa.pub).");
    }

    // Run OpenSSL encryption command on the remote host
    $value = run('echo \'%secret%\' | openssl pkeyutl -encrypt -pubin -inkey '.escapeshellarg($public_key).' | base64', secret: $value);

    if (empty($value)) {
        // Log and throw if encryption fails
        throw new RuntimeException('Value is empty after encryption');
    }

    return $value;
}
