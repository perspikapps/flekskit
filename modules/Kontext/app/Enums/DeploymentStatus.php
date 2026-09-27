<?php

namespace Modules\Kontext\Enums;

/**
 * Lifecycle state of a container deployment.
 */
enum DeploymentStatus: string
{
    case Pending = 'pending';
    case Building = 'building';
    case Pushing = 'pushing';
    case Starting = 'starting';
    case Healthy = 'healthy';
    case Unhealthy = 'unhealthy';
    case Stopped = 'stopped';
    case Failed = 'failed';
    case Destroyed = 'destroyed';

    /**
     * Whether the deployment still owns a running (or starting) container.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Starting, self::Healthy, self::Unhealthy], true);
    }

    /**
     * Whether the deployment pipeline is still in progress.
     */
    public function isInProgress(): bool
    {
        return in_array($this, [self::Pending, self::Building, self::Pushing, self::Starting], true);
    }

    /**
     * Filament badge colour.
     */
    public function color(): string
    {
        return match ($this) {
            self::Healthy => 'success',
            self::Pending, self::Building, self::Pushing, self::Starting => 'info',
            self::Unhealthy => 'warning',
            self::Failed => 'danger',
            self::Stopped, self::Destroyed => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->name])
            ->all();
    }
}
