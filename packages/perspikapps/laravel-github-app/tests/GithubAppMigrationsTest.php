<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('removes legacy GitHub table columns after the cleanup migration', function () {
    $repositoriesTable = config('github-app.table_names.repositories', 'github_repositories');
    $targetsTable = config('github-app.table_names.targets', 'github_targets');
    $installationsTable = config('github-app.table_names.installations', 'github_installations');

    expect(Schema::hasColumn($repositoriesTable, 'app_id'))->toBeFalse();
    expect(Schema::hasColumn($repositoriesTable, 'tenant_id'))->toBeFalse();
    expect(Schema::hasColumn($repositoriesTable, 'github_target_id'))->toBeFalse();

    expect(Schema::hasColumn($targetsTable, 'user_id'))->toBeFalse();
    expect(Schema::hasColumn($targetsTable, 'tenant_id'))->toBeFalse();

    expect(Schema::hasColumn($installationsTable, 'app_id'))->toBeFalse();
    expect(Schema::hasColumn($installationsTable, 'user_id'))->toBeFalse();
    expect(Schema::hasColumn($installationsTable, 'tenant_id'))->toBeFalse();
    expect(Schema::hasColumn($installationsTable, 'target_type'))->toBeFalse();
    expect(Schema::hasColumn($installationsTable, 'github_target_id'))->toBeFalse();
    expect(Schema::hasColumn($installationsTable, 'target_id'))->toBeTrue();
});
