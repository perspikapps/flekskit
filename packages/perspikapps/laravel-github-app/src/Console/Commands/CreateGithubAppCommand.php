<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Throwable;

class CreateGithubAppCommand extends Command
{
    protected $signature = 'github-app:create-app
                            {--name= : GitHub App display name}
                            {--client-id= : GitHub App OAuth client ID}
                            {--client-secret= : GitHub App OAuth client secret}
                            {--webhook-secret= : GitHub App webhook secret}
                            {--private-key= : GitHub App private key in PEM format}
                            {--metadata= : JSON string metadata payload}
                            {--file= : Path to JSON file containing app payload}
                            {--module= : Module name used for visibility rules}
                            {--tenants=* : Tenant identifiers (related keys or tenant IDs)}
                            {--force : Update existing app when client ID already exists}';

    protected $description = 'Create or update a GitHub App and optionally enable tenant visibility';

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

        if (! $this->applyVisibility($app, $payload)) {
            return self::FAILURE;
        }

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
            'module' => 'module',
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

        $tenants = array_values(array_filter(array_merge(
            $this->normalizeToArray(data_get($payload, 'visibility.tenants', data_get($payload, 'tenants', []))),
            $this->normalizeToArray($this->option('tenants'))
        ), fn ($value) => filled($value)));

        $payload['visibility'] = [
            'enabled' => (bool) (
                data_get($payload, 'visibility.enabled')
                || data_get($payload, 'enable_visibility', false)
                || ! empty($tenants)
            ),
            'module' => data_get($payload, 'module') ?? data_get($payload, 'visibility.module'),
            'tenants' => $tenants,
        ];

        return $payload;
    }

    private function applyVisibility(GithubApp $app, array $payload): bool
    {
        if (! data_get($payload, 'visibility.enabled', false)) {
            return true;
        }

        $moduleName = data_get($payload, 'visibility.module');
        if (blank($moduleName)) {
            $this->error('Visibility requires --module or visibility.module in the payload file.');

            return false;
        }

        $tenantInputs = data_get($payload, 'visibility.tenants', []);
        $relatedKeys = $this->resolveTenantRelatedKeys($this->normalizeToArray($tenantInputs));

        if (empty($relatedKeys)) {
            $this->error('Visibility requires at least one tenant identifier via --tenants or visibility.tenants.');

            return false;
        }

        foreach ($relatedKeys as $relatedKey) {
            GithubAppVisibility::query()->updateOrCreate(
                [
                    'github_app_id' => $app->id,
                    'module_name' => $moduleName,
                    'related_key' => $relatedKey,
                ],
                [
                    'is_enabled' => true,
                    'metadata' => [
                        'managed_via_command' => true,
                        'updated_at' => now()->toISOString(),
                    ],
                ]
            );
        }

        $this->info('Visibility enabled for '.count($relatedKeys).' tenant(s).');

        return true;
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

    /**
     * @param  array<int, mixed>|mixed  $values
     * @return array<int, string>
     */
    private function normalizeToArray(mixed $values): array
    {
        if (is_string($values)) {
            $values = str_contains($values, ',') ? explode(',', $values) : [$values];
        }

        if (! is_array($values)) {
            return [];
        }

        return array_values(array_map(
            fn ($value) => trim((string) $value),
            array_filter($values, fn ($value) => filled($value))
        ));
    }

    /**
     * @param  array<int, string>  $tenantInputs
     * @return array<int, string>
     */
    private function resolveTenantRelatedKeys(array $tenantInputs): array
    {
        $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model'));
        $relatedKeyField = config('github-app.visibility.related_key_field', 'name');

        return array_values(array_unique(array_filter(array_map(function (string $input) use ($tenantModel, $relatedKeyField): ?string {
            if (blank($input)) {
                return null;
            }

            if (is_numeric($input) && $tenantModel && class_exists($tenantModel)) {
                /** @var Model $model */
                $model = $tenantModel::query()->find((int) $input);

                if ($model) {
                    $resolved = data_get($model, $relatedKeyField);

                    return is_scalar($resolved) ? (string) $resolved : null;
                }
            }

            return $input;
        }, $tenantInputs), fn ($value) => filled($value))));
    }
}
