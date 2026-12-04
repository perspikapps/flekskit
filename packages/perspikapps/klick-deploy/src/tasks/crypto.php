<?php

namespace Deployer;

use RuntimeException;

/*
 * Host secrets are encrypted for one host with its RSA key pair, and only
 * ever decrypted on that host (the private key never leaves it).
 *
 * Format v2 (current): "v2:<wrapped key>:<ciphertext>", both base64.
 *   A random 256-bit key is wrapped with RSA-OAEP (SHA-256), and the value is
 *   encrypted with AES-256-CBC keyed through PBKDF2. There is no size limit.
 *   No MAC: anyone holding the public key can forge a valid ciphertext anyway,
 *   so public-key encryption gives confidentiality only, never authenticity.
 * Legacy (no prefix): raw RSA PKCS#1 v1.5, capped at ~245 bytes. Still
 *   decrypted for compatibility; `dep platform:reencrypt` migrates values.
 *
 * Needs OpenSSL >= 1.1.1 on the host (-pbkdf2, rsa_oaep_md).
 */
const SECRET_V2_PREFIX = 'v2:';

const RSA_OAEP_OPTS = '-pkeyopt rsa_padding_mode:oaep -pkeyopt rsa_oaep_md:sha256';

/**
 * Shell command printing "<wrapped key>:<ciphertext>" for the plaintext
 * passed as Deployer's %secret% (already shell-escaped). The AES key only
 * travels through an exported variable, never a command-line argument, so it
 * is not visible in the process list.
 */
function encryptCommand(string $publicKey): string
{
    return 'K=$(openssl rand -hex 32) && export K'
        .' && printf %s "$K" | openssl pkeyutl -encrypt -pubin -inkey '.$publicKey.' '.RSA_OAEP_OPTS.' | openssl base64 -A'
        .' && printf :'
        .' && printf %s %secret% | openssl enc -aes-256-cbc -pbkdf2 -salt -pass env:K | openssl base64 -A';
}

/**
 * Shell command printing the plaintext of a v2 value (prefix included).
 */
function decryptCommand(string $privateKey, string $value): string
{
    $parts = explode(':', substr($value, strlen(SECRET_V2_PREFIX)));

    if (count($parts) !== 2 || ! isBase64($parts[0]) || ! isBase64($parts[1])) {
        throw new RuntimeException('Malformed v2 encrypted value: expected "v2:<base64>:<base64>".');
    }

    return 'K=$(printf %s '.escapeshellarg($parts[0]).' | openssl base64 -d -A | openssl pkeyutl -decrypt -inkey '.$privateKey.' '.RSA_OAEP_OPTS.') && export K'
        .' && printf %s '.escapeshellarg($parts[1]).' | openssl base64 -d -A | openssl enc -d -aes-256-cbc -pbkdf2 -pass env:K';
}

/**
 * Shell command printing the plaintext of a legacy (PKCS#1 v1.5) value
 * passed as %secret%.
 */
function legacyDecryptCommand(string $privateKey): string
{
    return 'printf %s %secret% | base64 -d | openssl pkeyutl -decrypt -inkey '.$privateKey;
}

function isBase64(string $value): bool
{
    return $value !== '' && preg_match('#^[A-Za-z0-9+/]+={0,2}$#', $value) === 1;
}

function isLegacySecret(string $value): bool
{
    return ! str_starts_with(trim($value), SECRET_V2_PREFIX);
}

/**
 * Decrypts a host secret on the current host.
 *
 * @param  string|null  $value  A v2 or legacy encrypted value.
 * @param  string  $private_key  Path to the private key file on the host.
 * @return string|null Decrypted value, or null for an empty input.
 *
 * @throws RuntimeException If decryption fails or yields an empty value.
 */
function decrypt($value, $private_key = '~/.ssh/id_rsa')
{
    if (empty($value)) {
        return null;
    }

    $value = trim($value);

    if (isLegacySecret($value)) {
        warning('Legacy encrypted secret (RSA PKCS#1 v1.5): run `dep platform:reencrypt` to migrate it.');
        $value = run(legacyDecryptCommand($private_key), secret: escapeshellarg($value));
    } else {
        $value = run(decryptCommand($private_key, $value));
    }

    if (empty($value)) {
        throw new RuntimeException('Value is empty');
    }

    return $value;
}

/**
 * Encrypts a value with the current host's public key (format v2).
 *
 * @param  string  $value  The value to encrypt.
 * @param  string  $public_key  Path to the PEM public key file on the host.
 * @return string The "v2:..." encrypted value.
 *
 * @throws RuntimeException If the key file is missing or encryption fails.
 */
function encrypt($value, $public_key = '~/.ssh/id_rsa.pub')
{
    if (! test('[ -f '.$public_key.' ]')) {
        throw new RuntimeException("Public key file not found: {$public_key}.\nPlease generate it first.");
    }

    $output = trim(run(encryptCommand($public_key), secret: escapeshellarg((string) $value)));

    // sh has no pipefail: validate the shape instead of trusting exit codes.
    [$wrapped, $ciphertext] = array_pad(explode(':', $output), 2, '');
    if (! isBase64($wrapped) || ! isBase64($ciphertext)) {
        throw new RuntimeException('Encryption failed: unexpected openssl output.');
    }

    return SECRET_V2_PREFIX.$output;
}
