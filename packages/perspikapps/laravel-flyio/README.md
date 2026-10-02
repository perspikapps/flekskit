# laravel-flyio

Fly.io for Laravel:

- **`FlyAccount`**: an organisation plus an encrypted API token, owned by any model (a team, a user…) or by the platform (no owner).
- **`FlyClient`**: the Machines REST API plus the GraphQL and logs APIs. It covers apps, machines, secrets, IP addresses, volumes, certificates and logs.
- **`MachineConfig`**: a fluent builder for machine configs (services, health checks, scale-to-zero…).
- **`BuildKitBuilder`**: builds images on Fly itself from a git repository and pushes them to the Fly registry.
- **Actions and policy**: `SaveFlyAccount`, `CheckFlyAccount`, `DeleteFlyAccount`, and `FlyAccountPolicy`.

The UI lives in the companion package [`perspikapps/filament-flyio`](../filament-flyio).

```php
use Perspikapps\LaravelFlyio\Facades\Flyio;
use Perspikapps\LaravelFlyio\Support\MachineConfig;

$fly = Flyio::forAccount($account);            // or Flyio::client($token, 'my-org')

$fly->createApp('my-app');
$fly->allocateIp('my-app', 'shared_v4');
$fly->setSecrets('my-app', ['API_KEY' => '…']);
$fly->createMachine('my-app', [
    'region' => 'cdg',
    'config' => MachineConfig::make('registry.fly.io/my-app:1')
        ->env(['PORT' => '8080'])
        ->httpService(8080, healthCheckPath: '/healthz')
        ->toArray(),
]);
```

More detail: [docs/SETUP.md](docs/SETUP.md) and [docs/QUICK_REFERENCE.md](docs/QUICK_REFERENCE.md).
