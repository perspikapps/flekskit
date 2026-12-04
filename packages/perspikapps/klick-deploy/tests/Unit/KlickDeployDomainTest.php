<?php

namespace {
    require_once __DIR__.'/DeployerTaskStubs.php';
    require_once __DIR__.'/../../src/tasks/helpers.php';
    require_once __DIR__.'/../../src/tasks/cpanel.php';

    it('splits off the first label as the subdomain', function (string $fqdn, string $sub, string $root) {
        expect(\Deployer\getSubDomain($fqdn))->toBe($sub);
        expect(\Deployer\getRootDomain($fqdn))->toBe($root);
    })->with([
        ['taskadabra-alpha.perspikapps.fr', 'taskadabra-alpha', 'perspikapps.fr'],
        ['app-alpha.example.co.uk', 'app-alpha', 'example.co.uk'],
        ['example.com', '', 'example.com'],
        // the root's text appearing in the label must not be stripped from it
        ['example-com.example.com', 'example-com', 'example.com'],
    ]);

    it('splits on the longest matching account domain', function () {
        $domains = ['example.co.uk', null, 'perspikapps.fr', 'alpha.perspikapps.fr'];

        expect(\Deployer\splitOnAccountDomain('app.example.co.uk', $domains))->toBe(['app', 'example.co.uk']);
        expect(\Deployer\splitOnAccountDomain('x.alpha.perspikapps.fr', $domains))->toBe(['x', 'alpha.perspikapps.fr']);
        expect(\Deployer\splitOnAccountDomain('app.other.com', $domains))->toBeNull();
        expect(\Deployer\splitOnAccountDomain('notperspikapps.fr', $domains))->toBeNull();
    });

    it('keeps database user names within 32 characters', function () {
        expect(\Deployer\databaseUserSlug('qrbz9399_app_production'))->toBe('qrbz9399_app_production');

        $long = 'qrbz9399_taskadabra_production-fr';
        $user = \Deployer\databaseUserSlug($long);

        expect(strlen($user))->toBeLessThanOrEqual(32);
        expect($user)->toStartWith('qrbz9399_');
        expect($user)->toBe(\Deployer\databaseUserSlug($long));
        expect($user)->not->toBe(\Deployer\databaseUserSlug($long.'_feature-fo-c6c1d9'));
    });
}
