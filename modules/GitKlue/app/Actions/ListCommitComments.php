<?php

/**
 * ListCommitComments Action
 *
 * @description Collects the discussion attached to a commit: commit comments,
 *              plus the pull request review comments that GitHub reports against
 *              the same commit SHA. Both are merged into one chronological list.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\GitKlue\Support\GithubUserClient;
use Throwable;

class ListCommitComments
{
    public function __construct(private readonly AuthorizeRepositoryAccess $authorize) {}

    /**
     * Fetch commit comments and, optionally, linked pull request review comments.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     * @param  string  $sha  Commit SHA
     * @param  int|null  $pullNumber  Pull request to also read review comments from
     * @return Collection<int, array<string, mixed>>
     */
    public function handle(User $user, string $owner, string $name, string $sha, ?int $pullNumber = null): Collection
    {
        $this->authorize->handle($user, $owner, $name);

        $client = GithubUserClient::for($user);

        $comments = collect($client->get("/repos/{$owner}/{$name}/commits/{$sha}/comments", [
            'per_page' => (int) config('gitklue.github.per_page', 100),
        ]))->map(fn (array $comment) => $this->normalise($comment, 'commit'));

        if ($pullNumber !== null) {
            $comments = $comments->merge($this->reviewComments($client, $owner, $name, $sha, $pullNumber));
        }

        return $comments->sortBy('created_at')->values();
    }

    /**
     * Pull request review comments that point at this commit.
     *
     * A pull request the user cannot read is not an error for this screen - the
     * commit comments still render, so the failure is swallowed deliberately.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function reviewComments(GithubUserClient $client, string $owner, string $name, string $sha, int $pullNumber): Collection
    {
        try {
            return collect($client->get("/repos/{$owner}/{$name}/pulls/{$pullNumber}/comments", [
                'per_page' => (int) config('gitklue.github.per_page', 100),
            ]))
                ->filter(fn (array $comment) => ($comment['commit_id'] ?? null) === $sha
                    || ($comment['original_commit_id'] ?? null) === $sha)
                ->map(fn (array $comment) => $this->normalise($comment, 'review'));
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * Reduce a GitHub comment payload to what the UI shows.
     *
     * @param  array<string, mixed>  $comment
     * @return array<string, mixed>
     */
    private function normalise(array $comment, string $source): array
    {
        return [
            'id' => $comment['id'] ?? null,
            'source' => $source,
            'body' => (string) ($comment['body'] ?? ''),
            'author_login' => $comment['user']['login'] ?? null,
            'author_avatar' => $comment['user']['avatar_url'] ?? null,
            'path' => $comment['path'] ?? null,
            'line' => $comment['line'] ?? $comment['position'] ?? null,
            'created_at' => $comment['created_at'] ?? null,
            'html_url' => $comment['html_url'] ?? null,
        ];
    }
}
