<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/crypto.php';

    /**
     * Runs a crypto command locally in bash, substituting %secret% the way
     * Deployer's run() does.
     */
    function klickCryptoShell(string $command, ?string $secret = null): string
    {
        $command = str_replace('%secret%', $secret ?? '', $command);
        exec('bash -c '.escapeshellarg($command).' 2>/dev/null', $lines, $code);
        expect($code)->toBe(0);

        return implode("\n", $lines);
    }

    beforeAll(function () {
        $dir = sys_get_temp_dir().'/klick-crypto-'.getmypid();
        @mkdir($dir);
        exec('openssl genrsa -out '.escapeshellarg("$dir/id_rsa").' 2048 2>/dev/null && openssl rsa -in '.escapeshellarg("$dir/id_rsa").' -pubout -out '.escapeshellarg("$dir/id_rsa.pub").' 2>/dev/null');
        $GLOBALS['__klick_key_dir'] = $dir;
    });

    it('round-trips values of any size and with shell metacharacters', function (string $plain) {
        $dir = $GLOBALS['__klick_key_dir'];

        $encrypted = \Deployer\SECRET_V2_PREFIX.klickCryptoShell(\Deployer\encryptCommand("$dir/id_rsa.pub"), escapeshellarg($plain));

        expect($encrypted)->toMatch('#^v2:[A-Za-z0-9+/=]+:[A-Za-z0-9+/=]+$#');
        expect(klickCryptoShell(\Deployer\decryptCommand("$dir/id_rsa", $encrypted)))->toBe($plain);
    })->with([
        'simple' => ['base64:abc123'],
        'quotes and $' => ["it's \$HOME \"quoted\" `id`"],
        'larger than RSA can hold' => [trim(str_repeat('-----BEGIN PRIVATE KEY----- MIIEvQ ', 40))],
    ]);

    it('still decrypts legacy PKCS#1 v1.5 values', function () {
        $dir = $GLOBALS['__klick_key_dir'];
        $legacy = klickCryptoShell("printf %s legacy-secret | openssl pkeyutl -encrypt -pubin -inkey $dir/id_rsa.pub | base64");

        expect(\Deployer\isLegacySecret($legacy))->toBeTrue();
        expect(klickCryptoShell(\Deployer\legacyDecryptCommand("$dir/id_rsa"), escapeshellarg($legacy)))->toBe('legacy-secret');
    });

    it('rejects malformed v2 values', function () {
        \Deployer\decryptCommand('/k', 'v2:only-one-part');
    })->throws(RuntimeException::class);
}
