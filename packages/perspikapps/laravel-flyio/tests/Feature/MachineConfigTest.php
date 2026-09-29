<?php

use Perspikapps\LaravelFlyio\Support\FlyRegistry;
use Perspikapps\LaravelFlyio\Support\MachineConfig;
use Tests\TestCase;

uses(TestCase::class);

it('builds a scale-to-zero public HTTP machine by default', function () {
    $config = MachineConfig::make('img:1')
        ->env(['A' => 'b'])
        ->guest(cpus: 0, memoryMb: 128)
        ->httpService(8080, healthCheckPath: '/healthz')
        ->restart('on-failure', 3)
        ->metadata(['role' => 'app'])
        ->toArray();

    $service = $config['services'][0];

    expect($config['image'])->toBe('img:1')
        ->and($config['env'])->toBe(['A' => 'b'])
        ->and($config['guest'])->toBe(['cpu_kind' => 'shared', 'cpus' => 1, 'memory_mb' => 256])
        ->and($config['restart'])->toBe(['policy' => 'on-failure', 'max_retries' => 3])
        ->and($service['autostop'])->toBe('stop')
        ->and($service['min_machines_running'])->toBe(0)
        ->and($service['concurrency'])->toBe(['type' => 'requests', 'soft_limit' => 50, 'hard_limit' => 100])
        ->and($service['ports'][0])->toBe(['port' => 443, 'handlers' => ['tls', 'http']])
        ->and($service['checks'][0]['path'])->toBe('/healthz');
});

it('supports private, always-on services without health checks', function () {
    $service = MachineConfig::make('img')->httpService(3000, private: true, alwaysOn: true)->toArray()['services'][0];

    expect($service['ports'])->toBe([['port' => 80, 'handlers' => ['http']]])
        ->and($service['autostop'])->toBe('off')
        ->and($service['min_machines_running'])->toBe(1)
        ->and($service)->not->toHaveKey('checks');
});

it('encodes files and init commands', function () {
    $config = MachineConfig::make('img')->files(['/a.txt' => 'hi'])->init(['sh'], ['-c', 'x'])->autoDestroy(false)->toArray();

    expect($config['files'])->toBe([['guest_path' => '/a.txt', 'raw_value' => base64_encode('hi')]])
        ->and($config['init'])->toBe(['entrypoint' => ['sh'], 'cmd' => ['-c', 'x']])
        ->and($config['auto_destroy'])->toBeFalse();
});

it('builds registry references and docker auth', function () {
    $registry = new FlyRegistry('registry.fly.io/app', 'x', 'tok');

    expect($registry->tag('7'))->toBe('registry.fly.io/app:7')
        ->and(json_decode($registry->dockerConfigJson(), true))->toBe(['auths' => ['registry.fly.io' => ['auth' => base64_encode('x:tok')]]]);
});
