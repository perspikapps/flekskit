<?php

/**
 * RegisterApp Action
 *
 * @description Action to register a new GitHub App.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Validator;
use Perspikapps\LaravelGithubApp\Models\GitHubApp;

class RegisterApp
{
    /**
     * Register a new GitHub App.
     *
     * @return \Perspikapps\LaravelGithubApp\Models\GitHubApp
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function execute(array $data)
    {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'string', 'unique:'.config('github-app.table_names.apps', 'github_apps').',client_id'],
            'client_secret' => ['required', 'string'],
            'webhook_secret' => ['nullable', 'string'],
            'app_id' => ['nullable', 'string'],
            'private_key' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ]);

        $validator->validate();

        return GitHubApp::create([
            'name' => $data['name'],
            'client_id' => $data['client_id'],
            'client_secret' => $data['client_secret'],
            'webhook_secret' => $data['webhook_secret'] ?? null,
            'app_id' => $data['app_id'] ?? null,
            'private_key' => $data['private_key'] ?? null,
            'metadata' => $data['metadata'] ?? [],
            'is_active' => $data['is_active'] ?? true,
        ]);
    }
}
