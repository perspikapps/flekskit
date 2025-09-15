<?php

/**
 * Class SynoPkgHubUser
 *
 * @description Extends the main User model for SynoPkgHub-specific logic and relationships.
 *
 * @property int $id
 * @property string $display_name Display name for SynoPkg (different from base User's 'name')
 * @property string $github_email GitHub-specific email (different from base User's 'email')
 * @property string|null $github_username GitHub username
 * @property string|null $github_token GitHub access token
 * @property array|null $github_data Additional GitHub user data
 * @property-read \App\Models\User|null $baseUser
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SynoPkgHubUser query()
 */

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

class SynoPkgHubUser extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'display_name', // Changed from 'name' to avoid conflict with base User
        'github_email', // Changed from 'email' to avoid conflict with base User
        'github_username',
        'github_token',
        'github_data',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'github_data' => 'array',
    ];

    /**
     * Get the base user record (polymorphic relationship).
     *
     * This relationship links this extended user to the base User model
     * using polymorphic relationships instead of STI.
     *
     * @return MorphOne<\App\Models\User>
     */
    public function baseUser(): MorphOne
    {
        return $this->morphOne(\App\Models\User::class, 'userable')->chaperone();
    }

    /**
     * Get GitHub app installs for this user from the laravel-github-app package.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getGithubInstalls()
    {
        return GithubApp::getUserInstalls($this->id);
    }
}
