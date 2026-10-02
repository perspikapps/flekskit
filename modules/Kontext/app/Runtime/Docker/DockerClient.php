<?php

namespace Modules\Kontext\Runtime\Docker;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Thin Docker Engine API client over Laravel's HTTP client.
 *
 * Unix-socket endpoints go through curl's CURLOPT_UNIX_SOCKET_PATH; TCP
 * endpoints use mutual TLS with the PEM material stored (encrypted) on the
 * runtime host, materialised into private temp files for the request.
 */
class DockerClient
{
    /**
     * @var array<int, string>
     */
    protected array $tempFiles = [];

    public function __construct(protected RuntimeHost $host) {}

    public function __destruct()
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    public function request(int $timeout = 30): PendingRequest
    {
        $version = config('kontext.runtime.docker_api_version', 'v1.45');

        if ($this->host->usesUnixSocket()) {
            $socket = preg_replace('#^unix://#', '', $this->host->endpoint ?? '/var/run/docker.sock');

            return Http::baseUrl("http://localhost/{$version}")
                ->timeout($timeout)
                ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]]);
        }

        $options = [];

        if ($ca = $this->host->credential('ca_cert')) {
            $options['verify'] = $this->tempFile($ca);
        }

        if (($cert = $this->host->credential('client_cert')) && ($key = $this->host->credential('client_key'))) {
            $options['cert'] = $this->tempFile($cert);
            $options['ssl_key'] = $this->tempFile($key);
        }

        return Http::baseUrl(rtrim((string) $this->host->endpoint, '/')."/{$version}")
            ->timeout($timeout)
            ->withOptions($options);
    }

    public function ping(): bool
    {
        return $this->request(5)->get('/_ping')->successful();
    }

    public function ensureNetwork(string $name): void
    {
        if ($this->request()->get("/networks/{$name}")->successful()) {
            return;
        }

        $this->expect($this->request()->post('/networks/create', [
            'Name' => $name,
            'Driver' => 'bridge',
            'Labels' => ['kontext.managed' => 'true'],
        ]), 'create network');
    }

    public function pullImage(string $image, ?string $registryAuth = null): void
    {
        [$repository, $tag] = $this->splitImage($image);

        $this->expect($this->request(600)
            ->withHeaders(array_filter(['X-Registry-Auth' => $registryAuth]))
            ->post('/images/create?'.http_build_query(['fromImage' => $repository, 'tag' => $tag])), 'pull image');
    }

    public function imageExists(string $image): bool
    {
        return $this->request()->get('/images/'.$image.'/json')->successful();
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function createContainer(string $name, array $body): string
    {
        $response = $this->expect($this->request()->post('/containers/create?'.http_build_query(['name' => $name]), $body), 'create container');

        return (string) $response->json('Id');
    }

    public function startContainer(string $id): void
    {
        $response = $this->request()->post("/containers/{$id}/start");

        // 304: already started.
        if ($response->status() !== 304) {
            $this->expect($response, 'start container');
        }
    }

    public function stopContainer(string $id): void
    {
        $response = $this->request(40)->post("/containers/{$id}/stop?t=10");

        if (! in_array($response->status(), [304, 404], true)) {
            $this->expect($response, 'stop container');
        }
    }

    public function removeContainer(string $id): void
    {
        $response = $this->request()->delete("/containers/{$id}?force=true&v=true");

        if ($response->status() !== 404) {
            $this->expect($response, 'remove container');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function inspectContainer(string $id): ?array
    {
        $response = $this->request()->get("/containers/{$id}/json");

        return $response->status() === 404 ? null : $this->expect($response, 'inspect container')->json();
    }

    public function logs(string $id, int $tail = 200): string
    {
        $response = $this->request()->get("/containers/{$id}/logs", [
            'stdout' => 1,
            'stderr' => 1,
            'timestamps' => 1,
            'tail' => $tail,
        ]);

        return $response->status() === 404 ? '' : self::demultiplex($this->expect($response, 'read logs')->body());
    }

    /**
     * Build an image from a tar context and return the daemon's JSON-lines output.
     */
    public function build(string $contextPath, string $dockerfile, string $tag): string
    {
        $stream = fopen($contextPath, 'rb');

        try {
            $response = $this->request(1800)
                ->withBody($stream, 'application/x-tar')
                ->post('/build?'.http_build_query([
                    't' => $tag,
                    'dockerfile' => $dockerfile,
                    'rm' => 1,
                    'forcerm' => 1,
                    'pull' => 1,
                ]));
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $this->expect($response, 'build image')->body();
    }

    public function push(string $image, string $registryAuth): string
    {
        [$repository, $tag] = $this->splitImage($image);

        return $this->expect($this->request(1800)
            ->withHeaders(['X-Registry-Auth' => $registryAuth])
            ->post("/images/{$repository}/push?".http_build_query(['tag' => $tag])), 'push image')->body();
    }

    /**
     * Strip Docker's 8-byte multiplexed stream frame headers (non-TTY containers).
     */
    public static function demultiplex(string $raw): string
    {
        $output = '';
        $offset = 0;
        $length = strlen($raw);

        while ($offset + 8 <= $length && in_array(ord($raw[$offset]), [0, 1, 2], true) && substr($raw, $offset + 1, 3) === "\0\0\0") {
            $size = unpack('N', substr($raw, $offset + 4, 4))[1];
            $output .= substr($raw, $offset + 8, $size);
            $offset += 8 + $size;
        }

        return $offset === 0 ? $raw : $output;
    }

    /**
     * Surface errors reported inside a streamed JSON-lines body (build / push / pull).
     *
     * @return array<int, string>
     */
    public static function streamLines(string $body): array
    {
        $lines = [];

        foreach (preg_split('/\r?\n/', trim($body)) as $line) {
            $event = json_decode($line, true);

            if (! is_array($event)) {
                continue;
            }

            if (isset($event['error'])) {
                throw new DeploymentException((string) $event['error']);
            }

            $text = $event['stream'] ?? $event['status'] ?? null;

            if (is_string($text) && trim($text) !== '') {
                $lines[] = rtrim($text);
            }
        }

        return $lines;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function splitImage(string $image): array
    {
        $lastColon = strrpos($image, ':');
        $lastSlash = strrpos($image, '/');

        if ($lastColon !== false && ($lastSlash === false || $lastColon > $lastSlash)) {
            return [substr($image, 0, $lastColon), substr($image, $lastColon + 1)];
        }

        return [$image, 'latest'];
    }

    protected function expect(Response $response, string $operation): Response
    {
        if ($response->failed()) {
            throw new DeploymentException(sprintf(
                'Docker %s failed (HTTP %d): %s',
                $operation,
                $response->status(),
                $response->json('message') ?? substr($response->body(), 0, 500),
            ));
        }

        return $response;
    }

    protected function tempFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kontext-tls-');
        chmod($path, 0600);
        file_put_contents($path, $contents);

        return $this->tempFiles[] = $path;
    }
}
