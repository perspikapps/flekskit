<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('rolls back synopkg maintainer pivot table migration', function () {
    Schema::dropIfExists('synopkg_user_maintainer');

    if (! Schema::hasTable('synopkg_packages')) {
        Schema::create('synopkg_packages', function (Blueprint $table) {
            $table->id();
        });
    }

    $migration = require base_path('modules/SynoPkgHub/database/migrations/2023_10_10_000006_create_package_user_maintainer_table.php');

    $migration->up();

    expect(Schema::hasTable('synopkg_user_maintainer'))->toBeTrue();

    $migration->down();

    expect(Schema::hasTable('synopkg_user_maintainer'))->toBeFalse();
});
