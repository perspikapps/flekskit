# Quick reference

## Client

| Area | Methods |
|---|---|
| Account | `ping()`, `org()` |
| Apps | `listApps()`, `getApp($app)`, `appExists($app)`, `createApp($app, ?$network)`, `deleteApp($app)` |
| Machines | `listMachines`, `getMachine`, `createMachine($app, $body)`, `startMachine`, `stopMachine`, `restartMachine`, `destroyMachine`, `waitForState($app, $id, $state, $timeout)`, `exitCode` |
| Secrets | `listSecrets` (names), `listSecretsDetailed`, `setSecrets($app, [k => v])`, `unsetSecrets($app, [k])` |
| IPs | `listIps`, `allocateIp($app, 'shared_v4'\|'v4'\|'v6'\|'private_v6', ?$region)`, `releaseIp($app, $address)` |
| Volumes | `listVolumes($app)` |
| Certificates | `listCertificates($app)` |
| Logs | `logs($app, ?$machineId)` |

Errors raise `FlyException`, with `->status` set to the HTTP status.

## `MachineConfig`

```php
MachineConfig::make($image)
    ->env([...])
    ->guest(cpus: 1, memoryMb: 512)
    ->httpService(8080, private: false, alwaysOn: false, healthCheckPath: '/healthz')
    ->restart('on-failure', 3)
    ->metadata([...])
    ->files(['/path' => 'contents'])
    ->init(['entrypoint'], ['cmd'])
    ->toArray();
```

## `BuildKitBuilder`

```php
$result = Flyio::builder($account, 'my-app')->build(new RemoteBuild(
    gitUrl: 'https://github.com/acme/app.git',
    tag: 'registry.fly.io/my-app:42',
    registry: FlyRegistry::forApp($account->client(), 'my-app'),
    gitRef: 'v1.2.0',
    gitToken: $githubInstallationToken,     // BuildKit secret, never in a layer
    dockerfileContents: $generatedDockerfile, // optional
), fn (string $line) => logger($line));
```

- The builder waits up to `flyio.builder.timeout` seconds.
- It throws `FlyException` on a non-zero exit code or a timeout.
- It always destroys its builder machine.

## Authorisation (`FlyAccountPolicy`)

- Global admins can do everything. They are detected through the `admin` / `super_admin` roles, `is_admin` / `is_super_admin`, or `isAdmin()` / `isSuperAdmin()`.
- The owner of an account can view, update and delete it. The owner is the model itself, or the user in `user_id` for team-like models.
- `Gate::allows('manageFor', [FlyAccount::class, $owner])` checks whether the current user may manage the accounts of `$owner`.
