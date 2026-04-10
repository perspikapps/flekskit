<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('marks a synced app as overwritten when saved via edit form', function () {
    $app = GithubApp::query()->create([
        'name' => 'Synced App',
        'client_id' => 'synced-client-id',
        'client_secret' => 'synced-client-secret',
        'sync_status' => SyncStatus::Synced->value,
    ]);

    $page = new EditGithubApp;

    $method = new ReflectionMethod($page, 'mutateFormDataBeforeSave');
    $method->setAccessible(true);
    $data = $method->invokeArgs(tap($page, fn ($p) => $p->record = $app), [['name' => 'Updated']]);

    expect($data['sync_status'])->toBe(SyncStatus::Overwritten->value);
});

it('preserves null status for manually created apps when saved via edit form', function () {
    $app = GithubApp::query()->create([
        'name' => 'Manual App',
        'client_id' => 'manual-client-id',
        'client_secret' => 'manual-client-secret',
        // sync_status intentionally left null
    ]);

    $page = new EditGithubApp;

    // Only user-editable fields are present in form data (sync_status is not a form field)
    $method = new ReflectionMethod($page, 'mutateFormDataBeforeSave');
    $method->setAccessible(true);
    $data = $method->invokeArgs(tap($page, fn ($p) => $p->record = $app), [['name' => 'Updated']]);

    expect($data)->not->toHaveKey('sync_status');
});

it('preserves overwritten status when already overwritten and saved via edit form', function () {
    $app = GithubApp::query()->create([
        'name' => 'Overwritten App',
        'client_id' => 'overwritten-client-id',
        'client_secret' => 'overwritten-client-secret',
        'sync_status' => SyncStatus::Overwritten->value,
    ]);

    $page = new EditGithubApp;

    // Only user-editable fields are present in form data (sync_status is not a form field)
    $method = new ReflectionMethod($page, 'mutateFormDataBeforeSave');
    $method->setAccessible(true);
    $data = $method->invokeArgs(tap($page, fn ($p) => $p->record = $app), [['name' => 'Re-edited']]);

    expect($data)->not->toHaveKey('sync_status');
});
