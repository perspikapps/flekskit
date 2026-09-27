<?php

namespace Modules\Kontext\Actions\Runtime;

use Illuminate\Support\Facades\DB;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Make a healthy deployment the one the gateway proxies to, then retire the
 * previous current deployment (zero-downtime cut-over).
 */
class PromoteDeployment
{
    public function handle(Deployment $deployment): Deployment
    {
        $previous = DB::transaction(function () use ($deployment) {
            $previous = Deployment::where('server_id', $deployment->server_id)
                ->where('is_current', true)
                ->whereKeyNot($deployment->id)
                ->get();

            Deployment::whereIn('id', $previous->modelKeys())->update(['is_current' => false]);

            $deployment->forceFill(['is_current' => true, 'error' => null])->save();
            $deployment->transitionTo(DeploymentStatus::Healthy);

            return $previous;
        });

        foreach ($previous as $old) {
            try {
                (new DestroyDeployment)->handle($old);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $deployment;
    }
}
