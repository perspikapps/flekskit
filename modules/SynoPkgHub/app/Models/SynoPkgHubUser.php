<?php

/**
 * Class SynoPkgHubUser
 *
 * @description Extends the main User model for SynoPkgHub-specific logic and relationships.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SynoPkgHubUser query()
 */

namespace Modules\SynoPkgHub\Models;

use App\Models\User;
use App\Traits\HasParentModel;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

class SynoPkgHubUser extends User
{
    use HasParentModel;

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
