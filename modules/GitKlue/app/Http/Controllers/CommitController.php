<?php

/**
 * CommitController
 *
 * @description Commit detail screen: message, author, changed files and the
 *              discussion attached to the commit.
 */

namespace Modules\GitKlue\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\GitKlue\Actions\GetCommitDetail;
use Modules\GitKlue\Actions\ListCommitComments;
use Modules\GitKlue\Exceptions\GithubRateLimitExceeded;
use Modules\GitKlue\Exceptions\MissingGithubConnection;
use Modules\GitKlue\Exceptions\RepositoryLocked;
use Modules\GitKlue\Models\Repo;

class CommitController extends Controller
{
    /**
     * Render one commit.
     */
    public function __invoke(
        Request $request,
        string $owner,
        string $name,
        string $sha,
        GetCommitDetail $getCommitDetail,
        ListCommitComments $listCommitComments,
    ): View|RedirectResponse {
        $user = $request->user();
        $pullNumber = $request->integer('pull') ?: null;

        try {
            $commit = $getCommitDetail->handle($user, $owner, $name, $sha);
            $comments = $listCommitComments->handle($user, $owner, $name, $commit['sha'], $pullNumber);
            $notice = null;
        } catch (RepositoryLocked $exception) {
            return redirect()->route('gitklue.repos.index')->with('locked', $exception->getMessage());
        } catch (GithubRateLimitExceeded|MissingGithubConnection $exception) {
            $commit = null;
            $comments = collect();
            $notice = $exception->getMessage();
        }

        return view('gitklue::commits.show', [
            'repo' => Repo::query()->ownedBy($user)->where('owner', $owner)->where('name', $name)->first(),
            'owner' => $owner,
            'name' => $name,
            'commit' => $commit,
            'comments' => $comments,
            'notice' => $notice,
        ]);
    }
}
