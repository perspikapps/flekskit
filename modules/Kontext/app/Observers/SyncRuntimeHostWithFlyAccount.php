<?php

namespace Modules\Kontext\Observers;

use App\Models\Team;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Models\RuntimeHost;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Keeps Kontext runtime hosts in step with laravel-flyio accounts:
 *
 * - a platform account or a team's account gets a `fly` runtime host
 *   (placement is per team, so the host inherits the owning team);
 * - name / region / network / active flag are mirrored on update;
 * - deleting an account is vetoed while its host still runs deployments,
 *   otherwise the host is removed with it.
 */
class SyncRuntimeHostWithFlyAccount
{
    public function created(FlyAccount $account): void
    {
        if (! $this->isSupportedOwner($account)) {
            return;
        }

        RuntimeHost::create([
            'team_id' => $account->owner_id,
            'fly_account_id' => $account->id,
            'name' => $account->name,
            'driver' => DriverType::Fly,
            'endpoint' => config('flyio.api.machines', 'https://api.machines.dev/v1'),
            'credentials' => [],
            'region' => $account->region,
            'network' => $account->network,
            'max_containers' => (int) config('kontext.runtime.fly.max_machines', 20),
            'is_builder' => false,
            'is_active' => $account->is_active,
        ]);
    }

    public function updated(FlyAccount $account): void
    {
        RuntimeHost::where('fly_account_id', $account->id)->get()->each->update([
            'name' => $account->name,
            'region' => $account->region,
            'network' => $account->network,
            'is_active' => $account->is_active,
        ]);
    }

    public function deleting(FlyAccount $account): ?bool
    {
        $hosts = RuntimeHost::where('fly_account_id', $account->id)->get();

        $inUse = $hosts->contains(fn (RuntimeHost $host) => $host->deployments()->whereIn('status', [
            DeploymentStatus::Pending,
            DeploymentStatus::Building,
            DeploymentStatus::Pushing,
            DeploymentStatus::Starting,
            DeploymentStatus::Healthy,
            DeploymentStatus::Unhealthy,
        ])->exists());

        if ($inUse) {
            return false;
        }

        $hosts->each->delete();

        return null;
    }

    protected function isSupportedOwner(FlyAccount $account): bool
    {
        return $account->isPlatform() || $account->owner_type === (new Team)->getMorphClass();
    }
}
