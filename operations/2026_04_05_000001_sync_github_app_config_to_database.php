<?php

use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppConfig;
use TimoKoerber\LaravelOneTimeOperations\OneTimeOperation;

return new class extends OneTimeOperation
{
    /**
     * Determine if the operation is being processed asynchronously.
     */
    protected bool $async = false;

    /**
     * A tag name, that this operation can be filtered by.
     */
    protected ?string $tag = 'github-app';

    /**
     * Process the operation.
     *
     * Performs an initial sync of github-app config file entries into the database.
     * Records created by this sync are flagged with sync_status = 'synced'.
     * Future CLI syncs will only update records that still carry that status.
     */
    public function process(): void
    {
        (new SyncGithubAppConfig)->handle();
    }
};
