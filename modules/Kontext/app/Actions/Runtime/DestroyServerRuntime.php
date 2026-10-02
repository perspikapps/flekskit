<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Runtime\Fly\FlyMachinesDriver;
use Throwable;

/**
 * Tear down every container (and Fly app) of a server, e.g. before deleting it.
 */
class DestroyServerRuntime
{
    public function handle(McpServer $server): int
    {
        $destroyed = 0;
        $flyApps = [];

        $server->deployments()
            ->with('host')
            ->where('status', '!=', DeploymentStatus::Destroyed)
            ->get()
            ->each(function ($deployment) use (&$destroyed, &$flyApps) {
                try {
                    (new DestroyDeployment)->handle($deployment);
                    $destroyed++;

                    if ($deployment->host?->driver === DriverType::Fly && $deployment->fly_app) {
                        $flyApps[$deployment->fly_app] = $deployment->host;
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });

        foreach ($flyApps as $app => $host) {
            try {
                /** @var FlyMachinesDriver $driver */
                $driver = (new ResolveContainerDriver)->handle($host);
                $driver->destroyApp($app);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $destroyed;
    }
}
