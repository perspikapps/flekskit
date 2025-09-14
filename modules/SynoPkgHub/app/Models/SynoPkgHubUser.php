<?php

/**
 * Class SynoPkgHubUser
 *
 * @description Extends the main User model for SynoPkgHub-specific logic and relationships.
 *
 * @property int $id
 * @property string $name
 * @property string $email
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
        'name',
        'email',
        // Add other SynoPkg-specific fields as needed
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
        return $this->morphOne(\App\Models\User::class, 'userable');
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
