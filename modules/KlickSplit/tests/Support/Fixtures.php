<?php

namespace Modules\KlickSplit\Tests\Support;

use App\Models\Team;
use Illuminate\Support\Facades\File;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;
use Perspikapps\LaravelGithubApp\Actions\CreateInstallationToken;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Symfony\Component\Process\Process;

/**
 * Test fixtures: GitHub App records and real local bare git repositories
 * standing in for GitHub remotes (config `klicksplit.remote_url`).
 */
class Fixtures
{
    public const TOKEN = 'ghs_fixture_secret_token';

    public static string $root;

    /**
     * Point the module at a fresh temp directory and fake installation tokens.
     */
    public static function boot(): void
    {
        static::$root = sys_get_temp_dir().'/klicksplit-tests-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists(static::$root.'/remotes');

        config([
            'klicksplit.mirror_path' => static::$root.'/mirrors',
            'klicksplit.remote_url' => static::$root.'/remotes/{repo}.git',
        ]);

        app()->instance(CreateInstallationToken::class, new class extends CreateInstallationToken
        {
            public function handle(GithubAppInstallation $installation, array $repositories = []): string
            {
                return Fixtures::TOKEN;
            }
        });
    }

    public static function cleanup(): void
    {
        File::deleteDirectory(static::$root);
    }

    /**
     * A GithubRepository reachable through an installation.
     */
    public static function repository(string $fullName): GithubRepository
    {
        static $sequence = 81000;
        $sequence++;

        $app = GithubApp::create([
            'id' => $sequence,
            'name' => "App {$sequence}",
            'client_id' => "client-{$sequence}",
            'client_secret' => 'secret',
        ]);

        $target = GithubTarget::create([
            'id' => $sequence,
            'app_id' => $app->id,
            'github_target_type' => 'organization',
            'github_target_login' => explode('/', $fullName)[0],
        ]);

        $installation = GithubAppInstallation::create([
            'id' => $sequence,
            'target_id' => $target->id,
            'status' => 'active',
        ]);

        return GithubRepository::create([
            'installation_id' => $installation->id,
            'full_name' => $fullName,
            'name' => explode('/', $fullName)[1],
            'url' => "https://github.com/{$fullName}",
        ]);
    }

    /**
     * Make a repository's GitHub App visible to a team.
     */
    public static function visibleTo(GithubRepository $repository, Team $team): GithubRepository
    {
        GithubAppVisibility::create([
            'github_app_id' => $repository->installation->target->app_id,
            'tenant_type' => $team->getMorphClass(),
            'tenant_id' => $team->id,
            'enabled' => true,
        ]);

        return $repository;
    }

    /**
     * A monorepo `acme/mono` with a mapping of `packages/lib` to `acme/lib`.
     */
    public static function mapping(array $attributes = []): Mapping
    {
        static::bare('acme/mono');
        static::bare('acme/lib');

        $monorepo = Monorepo::factory()->create([
            'team_id' => Team::factory(),
            'github_repository_id' => static::repository('acme/mono')->id,
        ]);

        return Mapping::factory()->create(array_merge([
            'monorepo_id' => $monorepo->id,
            'path' => 'packages/lib',
            'target_repository_id' => static::repository('acme/lib')->id,
        ], $attributes));
    }

    /**
     * Commit files (null content deletes) on a branch of a local remote, creating it if needed.
     *
     * @param  array<string, string|null>  $files
     */
    public static function commit(string $repo, array $files, string $branch = 'main', string $message = 'change'): string
    {
        $bare = static::bare($repo);
        $work = static::$root.'/work-'.bin2hex(random_bytes(4));

        static::git(['clone', '--quiet', $bare, $work]);

        if (static::git(['ls-remote', $bare, "refs/heads/{$branch}"]) !== '') {
            static::git(['checkout', '--quiet', $branch], $work);
        } else {
            static::git(['checkout', '--quiet', '--orphan', $branch], $work);
        }

        foreach ($files as $path => $content) {
            if ($content === null) {
                File::delete("{$work}/{$path}");

                continue;
            }

            File::ensureDirectoryExists(dirname("{$work}/{$path}"));
            File::put("{$work}/{$path}", $content);
        }

        static::git(['add', '--all'], $work);
        static::git(['-c', 'user.name=Dev', '-c', 'user.email=dev@example.com', 'commit', '--quiet', '-m', $message], $work);
        static::git(['push', '--quiet', 'origin', "HEAD:refs/heads/{$branch}"], $work);
        $sha = static::git(['rev-parse', 'HEAD'], $work);
        File::deleteDirectory($work);

        return $sha;
    }

    /**
     * Create an empty local remote, as GitHub has for a new repository.
     */
    public static function bare(string $repo): string
    {
        $bare = static::$root."/remotes/{$repo}.git";

        if (! is_dir($bare)) {
            File::ensureDirectoryExists(dirname($bare));
            static::git(['init', '--bare', '--quiet', '--initial-branch=main', $bare]);
        }

        return $bare;
    }

    public static function tag(string $repo, string $tag, string $sha): void
    {
        static::git(['--git-dir='.static::$root."/remotes/{$repo}.git", 'update-ref', "refs/tags/{$tag}", $sha]);
    }

    /**
     * Files of a remote ref, as path => content; null when the ref does not exist.
     *
     * @return array<string, string>|null
     */
    public static function files(string $repo, string $ref): ?array
    {
        $gitDir = '--git-dir='.static::$root."/remotes/{$repo}.git";

        if (static::git([$gitDir, 'ls-remote', static::$root."/remotes/{$repo}.git", $ref]) === '') {
            return null;
        }

        $files = [];

        foreach (array_filter(explode("\n", static::git([$gitDir, 'ls-tree', '-r', '--name-only', $ref]))) as $path) {
            $files[$path] = static::git([$gitDir, 'show', "{$ref}:{$path}"]);
        }

        return $files;
    }

    public static function head(string $repo, string $ref): ?string
    {
        $output = static::git(['--git-dir='.static::$root."/remotes/{$repo}.git", 'rev-parse', '--verify', '--quiet', $ref], allowFailure: true);

        return $output === '' ? null : $output;
    }

    /**
     * @param  array<int, string>  $arguments
     */
    public static function git(array $arguments, ?string $cwd = null, bool $allowFailure = false): string
    {
        $process = new Process(array_merge(['git'], $arguments), $cwd, ['GIT_TERMINAL_PROMPT' => '0']);
        $process->run();

        if (! $allowFailure && ! $process->isSuccessful()) {
            throw new \RuntimeException('git '.implode(' ', $arguments).': '.$process->getErrorOutput());
        }

        return trim($process->getOutput());
    }
}
