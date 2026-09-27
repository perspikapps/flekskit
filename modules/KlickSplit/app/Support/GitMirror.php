<?php

namespace Modules\KlickSplit\Support;

use Modules\KlickSplit\Models\Monorepo;
use Perspikapps\LaravelGithubApp\Actions\CreateInstallationToken;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Bare git repository holding a monorepo and its mapped target branches.
 *
 * All work is done with git plumbing (no working tree): refs are fetched into
 * a `refs/klicksplit/*` namespace and snapshot commits are built through a
 * temporary index. Credentials are passed per command through
 * GIT_CONFIG_* environment variables, never in URLs or on disk, and are
 * redacted from the command log.
 */
class GitMirror
{
    /** @var array<int, string> */
    protected array $log = [];

    /** @var array<int, string> */
    protected array $secrets = [];

    public function __construct(protected string $gitDir) {}

    /**
     * Open (and initialise on first use) the mirror of a monorepo.
     */
    public static function for(Monorepo $monorepo): self
    {
        $mirror = new self(rtrim(config('klicksplit.mirror_path'), '/').'/'.$monorepo->id.'.git');

        if (! is_dir($mirror->gitDir)) {
            @mkdir(dirname($mirror->gitDir), 0775, true);
            $mirror->run(['init', '--bare', '--quiet', $mirror->gitDir], gitDir: false);
        }

        return $mirror;
    }

    /**
     * Fetch a remote ref into a local ref; returns false when the remote ref does not exist.
     */
    public function fetch(GithubRepository $repository, string $remoteRef, string $localRef): bool
    {
        [$url, $auth] = $this->remote($repository);

        if (trim($this->run(['ls-remote', $url, $remoteRef], $auth)) === '') {
            return false;
        }

        $this->run(['fetch', '--quiet', '--no-tags', $url, "+{$remoteRef}:{$localRef}"], $auth);

        return true;
    }

    /**
     * Push a commit to a remote ref, replacing whatever it pointed to.
     */
    public function push(GithubRepository $repository, string $sha, string $remoteRef): void
    {
        [$url, $auth] = $this->remote($repository);

        $this->run(['push', '--quiet', '--force', $url, "{$sha}:{$remoteRef}"], $auth);
    }

    /**
     * Resolve a revision to a full commit SHA, or null when it does not exist.
     */
    public function resolve(string $revision): ?string
    {
        $process = $this->process(['rev-parse', '--verify', '--quiet', $revision.'^{commit}']);
        $process->run();

        return $process->isSuccessful() ? trim($process->getOutput()) : null;
    }

    /**
     * Build a commit on top of `$base` whose `$targetPrefix` directory holds the
     * content of `$sourcePrefix` at `$source`.
     *
     * Paths matching `$exclude` (fnmatch patterns, relative to the prefixes) are
     * not copied from the source and are kept as they are in the base.
     *
     * @param  array<int, string>  $exclude
     * @return string|null The new commit SHA, or null when nothing changed.
     */
    public function snapshot(
        string $source,
        string $sourcePrefix,
        ?string $base,
        string $targetPrefix,
        array $exclude,
        string $message,
    ): ?string {
        $sourcePrefix = trim($sourcePrefix, '/');
        $targetPrefix = trim($targetPrefix, '/');
        $sourceTree = $sourcePrefix === '' ? $source : "{$source}:{$sourcePrefix}";

        if ($this->resolveTree($sourceTree) === null) {
            throw new RuntimeException("Path '{$sourcePrefix}' does not exist at {$source}");
        }

        $entries = [];

        foreach ($base ? $this->listTree($base) : [] as $path => $entry) {
            $relative = $this->relativeTo($path, $targetPrefix);

            if ($relative === null || self::excluded($relative, $exclude)) {
                $entries[$path] = $entry;
            }
        }

        foreach ($this->listTree($sourceTree) as $relative => $entry) {
            if (! self::excluded($relative, $exclude)) {
                $entries[ltrim("{$targetPrefix}/{$relative}", '/')] = $entry;
            }
        }

        $tree = $this->writeTree($entries);

        if ($base && $tree === $this->resolveTree($base)) {
            return null;
        }

        $arguments = ['commit-tree', $tree, '-m', $message];

        if ($base) {
            array_push($arguments, '-p', $base);
        }

        return trim($this->run($arguments, env: [
            'GIT_AUTHOR_NAME' => config('klicksplit.committer.name'),
            'GIT_AUTHOR_EMAIL' => config('klicksplit.committer.email'),
            'GIT_COMMITTER_NAME' => config('klicksplit.committer.name'),
            'GIT_COMMITTER_EMAIL' => config('klicksplit.committer.email'),
        ]));
    }

    /**
     * Whether a relative path, or one of its parent directories, matches an exclude pattern.
     *
     * @param  array<int, string>  $patterns
     */
    public static function excluded(string $path, array $patterns): bool
    {
        $segments = explode('/', $path);

        foreach ($patterns as $pattern) {
            for ($depth = 1; $depth <= count($segments); $depth++) {
                if (fnmatch($pattern, implode('/', array_slice($segments, 0, $depth)))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The redacted log of every git command run so far.
     */
    public function log(): string
    {
        return implode("\n", $this->log);
    }

    /**
     * Remote URL and authentication environment for a repository.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    protected function remote(GithubRepository $repository): array
    {
        $url = str_replace('{repo}', $repository->full_name, config('klicksplit.remote_url'));
        $token = app(CreateInstallationToken::class)->handle($repository->installation, [$repository->name]);
        $basic = base64_encode("x-access-token:{$token}");

        array_push($this->secrets, $token, $basic);

        return [$url, [
            'GIT_CONFIG_COUNT' => '1',
            'GIT_CONFIG_KEY_0' => 'http.extraHeader',
            'GIT_CONFIG_VALUE_0' => "Authorization: Basic {$basic}",
        ]];
    }

    /**
     * @return array<string, string> Path => "mode type sha" for every blob/commit entry.
     */
    protected function listTree(string $treeish): array
    {
        $entries = [];

        foreach (array_filter(explode("\0", $this->run(['ls-tree', '-r', '-z', $treeish]))) as $line) {
            [$meta, $path] = explode("\t", $line, 2);
            $entries[$path] = $meta;
        }

        return $entries;
    }

    /**
     * @param  array<string, string>  $entries
     */
    protected function writeTree(array $entries): string
    {
        $index = tempnam(sys_get_temp_dir(), 'klicksplit-index-');
        @unlink($index);

        try {
            $input = '';

            foreach ($entries as $path => $meta) {
                [$mode, , $sha] = explode(' ', $meta);
                $input .= "{$mode} {$sha}\t{$path}\0";
            }

            $env = ['GIT_INDEX_FILE' => $index];
            $this->run(['update-index', '-z', '--index-info'], env: $env, input: $input);

            return trim($this->run(['write-tree'], env: $env));
        } finally {
            @unlink($index);
        }
    }

    protected function resolveTree(string $treeish): ?string
    {
        // `rev:path` names the entry itself (and a `^{tree}` suffix would be read
        // as part of the path); a plain revision is peeled to its tree.
        $process = $this->process(['rev-parse', '--verify', '--quiet', str_contains($treeish, ':') ? $treeish : $treeish.'^{tree}']);
        $process->run();
        $sha = trim($process->getOutput());

        if (! $process->isSuccessful() || $sha === '') {
            return null;
        }

        $type = $this->process(['cat-file', '-t', $sha]);
        $type->run();

        return trim($type->getOutput()) === 'tree' ? $sha : null;
    }

    protected function relativeTo(string $path, string $prefix): ?string
    {
        if ($prefix === '') {
            return $path;
        }

        return str_starts_with($path, $prefix.'/') ? substr($path, strlen($prefix) + 1) : null;
    }

    /**
     * Run a git command, logging it (redacted), and return its stdout.
     *
     * @param  array<int, string>  $arguments
     * @param  array<string, string>  $env
     *
     * @throws RuntimeException When the command fails.
     */
    protected function run(array $arguments, array $env = [], ?string $input = null, bool $gitDir = true): string
    {
        $process = $this->process($arguments, $env, $gitDir);
        $process->setInput($input);
        $process->run();

        $this->log[] = $this->redact('$ git '.implode(' ', $arguments));

        if (! $process->isSuccessful()) {
            $error = $this->redact(trim($process->getErrorOutput()));
            $this->log[] = $error;

            throw new RuntimeException("git {$arguments[0]} failed: {$error}");
        }

        return $process->getOutput();
    }

    /**
     * @param  array<int, string>  $arguments
     * @param  array<string, string>  $env
     */
    protected function process(array $arguments, array $env = [], bool $gitDir = true): Process
    {
        $command = array_merge([config('klicksplit.git_binary')], $gitDir ? ['--git-dir='.$this->gitDir] : [], $arguments);

        return new Process($command, null, $env + ['GIT_TERMINAL_PROMPT' => '0'], null, config('klicksplit.timeout'));
    }

    protected function redact(string $text): string
    {
        return str_replace(array_filter($this->secrets), '***', $text);
    }
}
