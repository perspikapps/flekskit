<?php

/**
 * WorkflowController
 *
 * @description Pro-only manual dispatch of a GitHub Actions workflow from the
 *              repository graph toolbar.
 */

namespace Modules\GitKlue\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\GitKlue\Actions\DispatchRepositoryWorkflow;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Exceptions\GithubRateLimitExceeded;
use Modules\GitKlue\Exceptions\RepositoryLocked;

class WorkflowController extends Controller
{
    /**
     * Dispatch a workflow run.
     */
    public function __invoke(
        Request $request,
        string $owner,
        string $name,
        string $workflow,
        DispatchRepositoryWorkflow $dispatchRepositoryWorkflow,
    ): RedirectResponse {
        $validated = $request->validate([
            'ref' => ['required', 'string', 'max:255'],
        ]);

        try {
            $dispatchRepositoryWorkflow->handle($request->user(), $owner, $name, $workflow, $validated['ref']);
        } catch (FeatureNotAvailable|RepositoryLocked|GithubRateLimitExceeded $exception) {
            return back()->with('notice', $exception->getMessage());
        }

        return back()->with('status', "Workflow dispatched on {$validated['ref']}.");
    }
}
