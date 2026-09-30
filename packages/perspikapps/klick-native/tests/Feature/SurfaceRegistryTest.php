<?php

use App\Models\User;
use Perspikapps\KlickNative\Enums\Capability;
use Perspikapps\KlickNative\Surfaces\InvalidSurfaceDeclaration;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Perspikapps\KlickNative\Tests\Fixtures\TestSurface;
use Tests\TestCase;

uses(TestCase::class);

it('has no surface while no enabled module declares one', function () {
    expect(app(SurfaceRegistry::class)->isEmpty())->toBeTrue();
});

it('exposes registered surfaces, their tabs, abilities and capabilities', function () {
    $registry = app(SurfaceRegistry::class)->register(new TestSurface);

    expect($registry->all()->keys()->all())->toBe(['test'])
        ->and($registry->find('test'))->toBeInstanceOf(TestSurface::class)
        ->and($registry->tabs())->toHaveCount(1)
        ->and($registry->abilitiesFor(new User, null))->toBe(['native:test'])
        ->and(collect($registry->capabilities())->map->value->all())->toBe([Capability::SecureStore->value, Capability::LocationBackground->value]);
});

it('merges abilities across surfaces without duplicates', function () {
    $other = new class extends TestSurface
    {
        public array $abilities = ['native:test', 'native:other'];

        public function id(): string
        {
            return 'other';
        }
    };

    $registry = app(SurfaceRegistry::class)->register(new TestSurface)->register($other);

    expect($registry->abilitiesFor(new User, null))->toBe(['native:test', 'native:other']);
});

it('refuses two surfaces with the same id', function () {
    app(SurfaceRegistry::class)->register(new TestSurface)->register(new TestSurface)->all();
})->throws(InvalidSurfaceDeclaration::class);
