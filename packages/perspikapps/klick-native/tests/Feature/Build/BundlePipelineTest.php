<?php

use Nwidart\Modules\Facades\Module;
use Perspikapps\KlickNative\Actions\ComputeBundleExclusions;
use Perspikapps\KlickNative\Actions\PrepareMobileBundle;
use Perspikapps\KlickNative\Actions\SanitizeBundleEnvironment;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use Tests\TestCase;

uses(TestCase::class);

describe('environment sanitizing', function () {
    it('builds the bundle env from the allowlist only, with a fresh key', function () {
        $env = app(SanitizeBundleEnvironment::class)->handle([
            'APP_NAME' => 'Fleet',
            'APP_KEY' => 'base64:server-key',
            'DB_PASSWORD' => 'hunter2',
            'MAIL_PASSWORD' => 'x',
            'PUSHER_APP_KEY' => 'public-key',
            'PUSHER_APP_SECRET' => 'private',
            'SYNOPKGHUB_APP_PRIVATE_KEY' => '-----BEGIN',
        ], ['KLICK_NATIVE_API_URL' => 'https://fleet.test']);

        expect($env)->toMatchArray([
            'APP_NAME' => 'Fleet',
            'PUSHER_APP_KEY' => 'public-key',
            'FLEKSKIT_SURFACE' => 'mobile',
            'DB_CONNECTION' => 'sqlite',
            'APP_DEBUG' => 'false',
            'KLICK_NATIVE_API_URL' => 'https://fleet.test',
        ])->and($env)->not->toHaveKeys(['DB_PASSWORD', 'MAIL_PASSWORD', 'PUSHER_APP_SECRET', 'SYNOPKGHUB_APP_PRIVATE_KEY'])
            ->and($env['APP_KEY'])->toStartWith('base64:')->not->toBe('base64:server-key');

        foreach (array_keys($env) as $key) {
            expect(preg_match('/SECRET|PASSWORD|PRIVATE/', $key))->toBe(0, "{$key} must not be bundled");
        }
    });

    it('refuses to bundle a denied key even when allowlisted', function () {
        config()->set('klick-native.bundle.env_allowlist', ['STRIPE_SECRET']);

        app(SanitizeBundleEnvironment::class)->handle(['STRIPE_SECRET' => 'sk_live']);
    })->throws(RuntimeException::class, 'STRIPE_SECRET');

    it('renders a valid dotenv file', function () {
        $dotenv = app(SanitizeBundleEnvironment::class)->toDotenv(['APP_NAME' => 'My Fleet', 'A' => 'b']);

        expect($dotenv)->toBe("APP_NAME=\"My Fleet\"\nA=b\n");
    });
});

describe('bundle exclusions', function () {
    it('strips tooling, secrets, panels and modules without a mobile surface', function () {
        $exclude = app(ComputeBundleExclusions::class)->handle();

        expect($exclude)->toContain('.env', '.env.*', '.github', 'tests', 'app/Filament', 'app/Providers/Filament', 'deploy.yml');

        foreach (Module::all() as $module) {
            expect($exclude)->toContain('modules/'.$module->getName());
        }
    });

    it('honours what surfaces ask to keep or strip', function () {
        $surface = new class extends TestSurface
        {
            public function bundleExcludes(): array
            {
                return ['resources/fonts'];
            }

            public function bundleIncludes(): array
            {
                return ['tests'];
            }
        };
        app(SurfaceRegistry::class)->register($surface);

        $exclude = app(ComputeBundleExclusions::class)->handle();

        expect($exclude)->toContain('resources/fonts')->not->toContain('tests');
    });

    it('matches paths, directories and globs', function (string $path, bool $excluded) {
        expect(app(PrepareMobileBundle::class)->excluded($path, ['.env', '.env.*', 'modules/Other', 'modules/Kept/database/migrations/*.php']))->toBe($excluded);
    })->with([
        ['.env', true],
        ['.env.production', true],
        ['modules/Other/app/Models/X.php', true],
        ['modules/Kept/database/migrations/2026_create.php', true],
        ['modules/Kept/database/migrations/mobile/2026_create.php', false],
        ['modules/Kept/app/Models/X.php', false],
    ]);
});

describe('prepare', function () {
    beforeEach(fn () => app(SurfaceRegistry::class)->register(new TestSurface));

    it('reports the manifest on a dry run without copying anything', function () {
        $staging = sys_get_temp_dir().'/kn-dry-'.uniqid();

        $manifest = app(PrepareMobileBundle::class)->handle('https://fleet.test', 'com.example.fleet', '1.2.3', $staging, dryRun: true);

        expect($manifest)->toMatchArray(['app_id' => 'com.example.fleet', 'version' => '1.2.3', 'api_url' => 'https://fleet.test', 'surfaces' => ['test']])
            ->and($manifest['env_keys'])->toContain('FLEKSKIT_SURFACE', 'APP_KEY')->not->toContain('DB_PASSWORD')
            ->and(is_dir($staging))->toBeFalse();
    });

    it('validates its inputs', function (string $url, string $id, string $version, string $message) {
        expect(fn () => app(PrepareMobileBundle::class)->handle($url, $id, $version, dryRun: true))->toThrow(InvalidArgumentException::class, $message);
    })->with([
        ['http://fleet.test', 'com.example.fleet', '1.0.0', 'https://'],
        ['https://fleet.test', 'Fleet App', '1.0.0', 'reverse-DNS'],
        ['https://fleet.test', 'com.example.fleet', 'v1', 'semver'],
    ]);

    it('refuses a staging directory that would wipe the source tree', function (Closure $staging) {
        expect(fn () => app(PrepareMobileBundle::class)->handle('https://fleet.test', 'com.example.fleet', '1.0.0', $staging(), dryRun: true))
            ->toThrow(InvalidArgumentException::class, 'Refusing to stage');

        expect(is_file(base_path('composer.json')))->toBeTrue();
    })->with([
        'repository root' => [fn () => base_path()],
        'repository root via ..' => [fn () => base_path('storage/..')],
        'a parent of the repository' => [fn () => dirname(base_path())],
        'a source directory' => [fn () => base_path('app')],
        'storage/klick-native itself' => [fn () => storage_path('klick-native')],
        'filesystem root' => [fn () => '/'],
    ]);

    it('accepts staging under storage/klick-native or outside the repository', function (Closure $staging) {
        expect(app(PrepareMobileBundle::class)->handle('https://fleet.test', 'com.example.fleet', '1.0.0', $staging(), dryRun: true))->toBeArray();
    })->with([
        'default' => [fn () => storage_path('klick-native/build')],
        'outside' => [fn () => sys_get_temp_dir().'/kn-staging-'.uniqid()],
    ]);

    it('requires at least one mobile surface', function () {
        app()->forgetInstance(SurfaceRegistry::class);

        app(PrepareMobileBundle::class)->handle('https://fleet.test', 'com.example.fleet', '1.0.0', dryRun: true);
    })->throws(InvalidArgumentException::class, 'No enabled module');

    it('is available as an artisan command', function () {
        $this->artisan('klick-native:prepare', ['--api-url' => 'https://fleet.test', '--app-id' => 'com.example.fleet', '--app-version' => '1.0.0', '--dry-run' => true])
            ->expectsOutputToContain('"app_id": "com.example.fleet"')
            ->assertSuccessful();

        $this->artisan('klick-native:prepare', ['--api-url' => 'http://insecure.test', '--app-id' => 'com.example.fleet', '--app-version' => '1.0.0', '--dry-run' => true])
            ->assertFailed();
    });
});
