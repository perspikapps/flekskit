<?php

/**
 * DeclareRepository Action
 *
 * @description Handles creation of a GithubRepository.
 */

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class DeclareRepository
{
    /**
     * Handle the action.
     *
     * @throws Exception
     */
    public function handle(array $data): GithubRepository
    {
        try {
            return GithubRepository::create($data);
        } catch (Exception $e) {
            Log::error('Failed to create GithubRepository', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
