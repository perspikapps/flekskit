<?php

declare(strict_types=1);

/**
 * CreateGithubProject Action
 *
 * @description Handles creation of a GithubProject.
 */

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Models\GithubProject;

class DeclareRepository
{
    /**
     * Handle the action.
     *
     * @throws Exception
     */
    public function handle(array $data): GithubProject
    {
        try {
            return GithubProject::create($data);
        } catch (Exception $e) {
            Log::error('Failed to create GithubProject', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
