<?php

namespace Perspikapps\LaravelGithubApp\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

abstract class ManageGithubAppVisibilityCommand extends Command
{
    public function handle(): int
    {
        $moduleName = $this->option('module');

        if (blank($moduleName)) {
            $this->error('The --module option is required.');

            return self::FAILURE;
        }

        $app = $this->resolveApp();
        if (! $app) {
            return self::FAILURE;
        }

        $relatedKeys = $this->resolveRelatedKeys();
        if (empty($relatedKeys)) {
            $this->error('Provide --tenants values or use --all-tenants.');

            return self::FAILURE;
        }

        foreach ($relatedKeys as $relatedKey) {
            GithubAppVisibility::query()->updateOrCreate(
                [
                    'github_app_id' => $app->id,
                    'module_name' => $moduleName,
                    'related_key' => $relatedKey,
                ],
                [
                    'is_enabled' => $this->targetEnabledState(),
                    'metadata' => [
                        'managed_via_command' => true,
                        'updated_at' => now()->toISOString(),
                    ],
                ]
            );
        }

        $state = $this->targetEnabledState() ? 'enabled' : 'disabled';
        $this->info("Visibility {$state} for {$app->name} on ".count($relatedKeys).' tenant(s).');

        return self::SUCCESS;
    }

    abstract protected function targetEnabledState(): bool;

    private function resolveApp(): ?GithubApp
    {
        $query = GithubApp::query();

        if (filled($this->option('app-id'))) {
            $query->whereKey((int) $this->option('app-id'));
        } elseif (filled($this->option('client-id'))) {
            $query->where('client_id', (string) $this->option('client-id'));
        } elseif (filled($this->option('name'))) {
            $query->where('name', (string) $this->option('name'));
        } else {
            $this->error('Identify an app with --app-id, --client-id, or --name.');

            return null;
        }

        $app = $query->first();

        if (! $app) {
            $this->error('GitHub App not found for the provided identifier.');

            return null;
        }

        return $app;
    }

    /**
     * @return array<int, string>
     */
    private function resolveRelatedKeys(): array
    {
        if ($this->option('all-tenants')) {
            $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model'));
            $relatedKeyField = config('github-app.visibility.related_key_field', 'name');

            if (! $tenantModel || ! class_exists($tenantModel)) {
                return [];
            }

            return $tenantModel::query()
                ->pluck($relatedKeyField)
                ->filter(fn ($value) => filled($value))
                ->map(fn ($value) => (string) $value)
                ->values()
                ->all();
        }

        $tenantInputs = $this->option('tenants');
        if (! is_array($tenantInputs)) {
            $tenantInputs = [];
        }

        $tenantModel = config('filament-github-app.tenant_model', config('github-app.tenant_model'));
        $relatedKeyField = config('github-app.visibility.related_key_field', 'name');

        return array_values(array_unique(array_filter(array_map(function ($input) use ($tenantModel, $relatedKeyField): ?string {
            $input = trim((string) $input);
            if ($input === '') {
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
