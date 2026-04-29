<?php

declare(strict_types=1);

namespace Deployer;

if (! class_exists(__NAMESPACE__.'\\TaskStub')) {
        class TaskStub
        {
            public function addAfter(string $task): self
            {
                return $this;
            }
        }
}

    if (! function_exists(__NAMESPACE__.'\\desc')) {
        function desc(string $description): void {
        }
    }

    if (! function_exists(__NAMESPACE__.'\\task')) {
        function task(string $name, callable $callback): TaskStub
        {
            return new TaskStub();
        }
    }

    if (! function_exists(__NAMESPACE__.'\\before')) {
        function before(string $task, string $do): void {
        }
    }

namespace ;;
    });

    it('fails on invalid %env reference syntax', static function (): void {
        expect(static fn () => \Deployer\resolveHostSecrets([
            'APP_KEY' => '%env()%',
        ], static fn (string $name): string|false => false))
            ->toThrow(RuntimeException::class, 'Invalid %env() reference for host secret [APP_KEY].');
    });

    it('fails on invalid %VAR% reference syntax', static function (): void {
        expect(static fn () => \Deployer\resolveHostSecrets([
            'APP_KEY' => '%APP_KEY',
        ], static fn (string $name): string|false => false))
            ->toThrow(RuntimeException::class, 'Invalid %VAR% reference for host secret [APP_KEY].');
    });

    it('treats keyed scalar values as encrypted inline secrets', static function (): void {
        $resolved = \Deployer\resolveHostSecrets([
            'APP_KEY' => 'encrypted-app-key',
        ], static fn (string $name): string|false => match ($name) {
            'DEPLOY_APP_KEY' => 'plain-app-key',
            default => false,
        });

        expect($resolved)->toBe([
            'APP_KEY' => [
                'value' => 'encrypted-app-key',
                'encrypted' => true,
                'source' => 'secret',
            ],
        ]);
    });

    it('falls back to current environment when inline secret is not provided', static function (): void {
        $resolved = \Deployer\resolveHostSecrets([
            'APP_KEY' => [
                'secret' => '',
                'env' => 'DEPLOY_APP_KEY',
            ],
            'MAIL_PASSWORD' => [
                'env' => 'DEPLOY_MAIL_PASSWORD',
            ],
        ], static fn (string $name): string|false => match ($name) {
            'DEPLOY_APP_KEY' => 'plain-app-key',
            'DEPLOY_MAIL_PASSWORD' => 'plain-mail-password',
            default => false,
        });

        expect($resolved)->toBe([
            'APP_KEY' => [
                'value' => 'plain-app-key',
                'encrypted' => false,
                'source' => 'DEPLOY_APP_KEY',
            ],
            'MAIL_PASSWORD' => [
                'value' => 'plain-mail-password',
                'encrypted' => false,
                'source' => 'DEPLOY_MAIL_PASSWORD',
            ],
        ]);
    });

    it('fails when a declared host secret environment variable is missing', static function (): void {
        expect(static fn () => \Deployer\resolveHostSecrets([
            'MISSING_SECRET' => null,
        ], static fn (string $name): string|false => false))
            ->toThrow(RuntimeException::class, 'Missing environment variable [MISSING_SECRET] for host secret [MISSING_SECRET].');
    });

    it('normalizes secret values for dotenv files without collapsing them', static function (): void {
        expect(\Deployer\normalizeSecretEnvFileValue(" line one\nline two "))
            ->toBe('"line one\\nline two"');
    });

    it('normalizes standard env values for dotenv files', static function (): void {
        expect(\Deployer\normalizeEnvFileValue(" hello\nworld "))
            ->toBe('"hello world"');
    });
