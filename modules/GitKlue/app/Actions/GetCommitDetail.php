<?php

/**
 * GetCommitDetail Action
 *
 * @description Fetches one commit with its changed files, and precomputes the
 *              two GitHub links the file action sheet offers: "View file" (the
 *              blob at this commit) and "View diff" (the file's anchor inside
 *              the commit page).
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Support\GithubUserClient;

class GetCommitDetail
{
    public function __construct(private readonly AuthorizeRepositoryAccess $authorize) {}

    /**
     * Fetch a commit and normalise it for the commit detail screen.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     * @param  string  $sha  Commit SHA or ref
     * @return array<string, mixed>
     */
    public function handle(User $user, string $owner, string $name, string $sha): array
    {
        $this->authorize->handle($user, $owner, $name);

        $commit = GithubUserClient::for($user)->get("/repos/{$owner}/{$name}/commits/{$sha}");

        $resolvedSha = (string) ($commit['sha'] ?? $sha);
        $message = (string) ($commit['commit']['message'] ?? '');

        return [
            'sha' => $resolvedSha,
            'short_sha' => mb_substr($resolvedSha, 0, 7),
            'message' => $message,
            'subject' => str($message)->before("\n")->toString(),
            'body' => str($message)->after("\n")->trim()->toString(),
            'author_name' => $commit['commit']['author']['name'] ?? null,
            'author_email' => $commit['commit']['author']['email'] ?? null,
            'author_login' => $commit['author']['login'] ?? null,
            'author_avatar' => $commit['author']['avatar_url'] ?? null,
            'authored_at' => $commit['commit']['author']['date'] ?? null,
            'html_url' => $commit['html_url'] ?? $this->commitUrl($owner, $name, $resolvedSha),
            'parents' => collect($commit['parents'] ?? [])->pluck('sha')->filter()->values()->all(),
            'stats' => [
                'additions' => (int) ($commit['stats']['additions'] ?? 0),
                'deletions' => (int) ($commit['stats']['deletions'] ?? 0),
                'total' => (int) ($commit['stats']['total'] ?? 0),
            ],
            'files' => collect($commit['files'] ?? [])
                ->map(fn (array $file) => $this->file($file, $owner, $name, $resolvedSha))
                ->values()
                ->all(),
        ];
    }

    /**
     * Normalise one changed file and attach its two GitHub destinations.
     *
     * @param  array<string, mixed>  $file
     * @return array<string, mixed>
     */
    private function file(array $file, string $owner, string $name, string $sha): array
    {
        $path = (string) ($file['filename'] ?? '');

        return [
            'path' => $path,
            'basename' => basename($path),
            'directory' => trim(dirname($path), '.'),
            'status' => (string) ($file['status'] ?? 'modified'),
            'additions' => (int) ($file['additions'] ?? 0),
            'deletions' => (int) ($file['deletions'] ?? 0),
            'changes' => (int) ($file['changes'] ?? 0),
            'previous_path' => $file['previous_filename'] ?? null,
            // "View file on GitHub" - the blob as of this commit.
            'file_url' => $file['blob_url'] ?? $this->blobUrl($owner, $name, $sha, $path),
            // "View diff on GitHub" - GitHub anchors each file's diff by the
            // SHA-256 of its path on the commit page.
            'diff_url' => $this->commitUrl($owner, $name, $sha).'#diff-'.hash('sha256', $path),
        ];
    }

    /**
     * The commit's page on GitHub.
     */
    private function commitUrl(string $owner, string $name, string $sha): string
    {
        return $this->webUrl()."/{$owner}/{$name}/commit/{$sha}";
    }

    /**
     * A file's blob page at a given commit.
     */
    private function blobUrl(string $owner, string $name, string $sha, string $path): string
    {
        return $this->webUrl()."/{$owner}/{$name}/blob/{$sha}/".ltrim($path, '/');
    }

    /**
     * Configured GitHub web origin, without a trailing slash.
     */
    private function webUrl(): string
    {
        return rtrim((string) config('gitklue.github.web_url', 'https://github.com'), '/');
    }
}
