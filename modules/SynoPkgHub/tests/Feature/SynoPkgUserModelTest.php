<?php

use App\Models\User as BaseUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\User as SynoPkgHubUser;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a synopkg user from its factory', function () {
    $user = SynoPkgHubUser::factory()->create();

    expect($user)->toBeInstanceOf(SynoPkgHubUser::class);

    $this->assertDatabaseHas('synopkg_users', [
        'id' => $user->id,
        'display_name' => $user->display_name,
        'github_email' => $user->github_email,
    ]);
});

it('uses the module-prefixed table', function () {
    expect((new SynoPkgHubUser)->getTable())->toBe('synopkg_users');
});

it('exposes the github profile fields as fillable', function () {
    expect((new SynoPkgHubUser)->getFillable())
        ->toContain('display_name', 'github_email', 'github_username', 'github_token', 'github_data');
});

it('has no base user until one is linked', function () {
    expect(SynoPkgHubUser::factory()->create()->baseUser)->toBeNull();
});

it('links to a base user through the userable morph', function () {
    $synoPkgUser = SynoPkgHubUser::factory()->create();

    $baseUser = BaseUser::factory()->create([
        'userable_id' => $synoPkgUser->id,
        'userable_type' => SynoPkgHubUser::class,
    ]);

    expect($synoPkgUser->fresh()->baseUser->id)->toBe($baseUser->id)
        ->and($baseUser->fresh()->userable->id)->toBe($synoPkgUser->id);
});

it('applies factory states', function () {
    expect(SynoPkgHubUser::factory()->developer()->create()->display_name)->toContain('Developer')
        ->and(SynoPkgHubUser::factory()->maintainer()->create()->display_name)->toContain('Maintainer');
});

it('updates and deletes a synopkg user', function () {
    $user = SynoPkgHubUser::factory()->create(['display_name' => 'Original Name']);

    $user->update(['display_name' => 'Updated Name']);
    expect($user->fresh()->display_name)->toBe('Updated Name');

    $user->delete();
    $this->assertDatabaseMissing('synopkg_users', ['id' => $user->id]);
});
