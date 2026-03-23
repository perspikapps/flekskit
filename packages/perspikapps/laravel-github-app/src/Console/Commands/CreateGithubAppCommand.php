<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Throwable;

class CreateGithubAppCommand extends Command
{
    protected $signature = 'github-app:create-app
                            {--name= : GitHub App display name}
                            {--client-id= : GitHub App OAuth client ID}
                            {--client-secret= : GitHub App OAuth client secret}
                            {--webhook-secret= : GitHub App webhook secret}
                            {--private-key= : GitHub App private key in PEM format}
                            {--enabled-domain= : Domain where this app is enabled}
                            {--metadata= : JSON string metadata payload}
                            {--file= : Path to JSON file containing app payload}
                            {--force : Update existing app when client ID already exists}';

    protected $description = 'Create or update a GitHub App for a single enabled domain';

    public function handle(): int
    {
        $payload = $this->resolvePayload();

        if ($payload === null) {
            return self::FAILURE;
        }

        foreach (['name', 'client_id', 'client_secret'] as $requiredField) {
            if (blank($payload[$requiredField] ?? null)) {
                $this->error("Missing required field: {$requiredField}");

                return self::FAILURE;
            }
        }

        if (blank($payload['enabled_domain'] ?? null)) {
            $this->error('Missing required field: enabled_domain');

            return self::FAILURE;
        }

        $existingApp = GithubApp::query()->where('client_id', $payload['client_id'])->first();

        if ($existingApp && ! $this->option('force')) {
            $this->error('A GitHub App with this client ID already exists. Use --force to update it.');

            return self::FAILURE;
        }

        $app = GithubApp::query()->updateOrCreate(
            ['client_id' => $payload['client_id']],
            Arr::only($payload, [
                'name',
                'client_id',
                'client_secret',
                'webhook_secret',
                'private_key',
                'metadata',
            ])
        );

        $this->info("GitHub App '{$app->name}' saved successfully (id: {$app->id}).");

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolvePayload(): ?array
    {
        $payload = [];

        $filePath = $this->option('file');
        if (filled($filePath)) {
            $filePayload = $this->readPayloadFromFile((string) $filePath);

            if ($filePayload === null) {
                return null;
            }

            $payload = $filePayload;
        }

        $optionMap = [
            'name' => 'name',
            'client-id' => 'client_id',
            'client-secret' => 'client_secret',
            'webhook-secret' => 'webhook_secret',
            'private-key' => 'private_key',
            'enabled-domain' => 'enabled_domain',
        ];

        foreach ($optionMap as $option => $attribute) {
            $value = $this->option($option);

            if (filled($value)) {
                $payload[$attribute] = $value;
            }
        }

        $metadata = $this->option('metadata');
        if (filled($metadata)) {
            try {
                $decoded = json_decode((string) $metadata, true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable $throwable) {
                $this->error('Invalid --metadata JSON payload: '.$throwable->getMessage());

                return null;
            }

            if (! is_array($decoded)) {
                $this->error('The --metadata option must decode to a JSON object.');

                return null;
            }

            $payload['metadata'] = $decoded;
        }

        if (blank($payload['enabled_domain'] ?? null)) {
            $payload['enabled_domain'] = data_get($payload, 'enabled_domain', data_get($payload, 'metadata.enabled_domain'));
        }

        $existingMetadata = data_get($payload, 'metadata', []);
        if (! is_array($existingMetadata)) {
            $existingMetadata = [];
        }

        if (filled($payload['enabled_domain'] ?? null)) {
            $payload['metadata'] = array_merge($existingMetadata, [
                'enabled_domain' => (string) $payload['enabled_domain'],
            ]);
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readPayloadFromFile(string $filePath): ?array
    {
        if (! File::exists($filePath)) {
            $this->error("Payload file not found: {$filePath}");

            return null;
        }

        try {
            $content = File::get($filePath);
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $throwable) {
            $this->error("Failed to read JSON file '{$filePath}': ".$throwable->getMessage());

            return null;
        }

        if (! is_array($decoded)) {
            $this->error('The payload file must contain a JSON object.');

            return null;
        }

        return $decoded;
    }
}
