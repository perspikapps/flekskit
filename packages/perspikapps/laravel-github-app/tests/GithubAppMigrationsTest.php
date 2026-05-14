<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates the github_apps table with the expected columns', function () {
    $table = config('github-app.table_names.apps', 'github_apps');

    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, ['id', 'name', 'slug', 'client_id', 'client_secret', 'webhook_secret', 'private_key', 'permissions', 'events', 'metadata', 'sync_status', 'created_at', 'updated_at']))->toBeTrue();

    // Legacy / dropped columns must not exist
    expect(Schema::hasColumn($table, 'app_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'tenant_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'is_blocked'))->toBeFalse();
});

it('creates the github_targets table with the expected columns', function () {
    $table = config('github-app.table_names.targets', 'github_targets');

    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, ['id', 'app_id', 'owner_id', 'github_target_type', 'github_target_login', 'access_token', 'refresh_token', 'token_expires_at', 'metadata', 'created_at', 'updated_at']))->toBeTrue();

    // Legacy columns must not exist
    expect(Schema::hasColumn($table, 'user_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'tenant_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'github_target_id'))->toBeFalse();
});

it('creates the github_installations table with the expected columns', function () {
    $table = config('github-app.table_names.installations', 'github_installations');

    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, ['id', 'target_id', 'target_login', 'access_token', 'refresh_token', 'token_expires_at', 'metadata', 'status', 'installed_at', 'uninstalled_at', 'deleted_at', 'created_at', 'updated_at']))->toBeTrue();

    // Legacy columns must not exist
    expect(Schema::hasColumn($table, 'app_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'user_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'tenant_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'target_type'))->toBeFalse();
    expect(Schema::hasColumn($table, 'github_target_id'))->toBeFalse();
});

it('creates the github_repositories table with the expected columns', function () {
    $table = config('github-app.table_names.repositories', 'github_repositories');

    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, ['id', 'installation_id', 'full_name', 'name', 'description', 'url', 'allowed_event_types', 'deleted_at', 'created_at', 'updated_at']))->toBeTrue();

    // Legacy columns must not exist
    expect(Schema::hasColumn($table, 'app_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'tenant_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'github_target_id'))->toBeFalse();
    expect(Schema::hasColumn($table, 'blocked_event_types'))->toBeFalse();
});

it('creates the github_app_visibilities table with the expected columns', function () {
    $table = config('github-app.table_names.visibility_records', 'github_app_visibilities');

    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, ['id', 'github_app_id', 'tenant_type', 'tenant_id', 'enabled', 'created_at', 'updated_at']))->toBeTrue();
});
