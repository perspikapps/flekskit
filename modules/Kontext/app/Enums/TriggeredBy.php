<?php

namespace Modules\Kontext\Enums;

/**
 * What initiated a deployment.
 */
enum TriggeredBy: string
{
    case User = 'user';
    case Release = 'release';
    case Reconcile = 'reconcile';
    case Rollback = 'rollback';

    /**
     * Options for Filament selects, keyed by value.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => str($case->name)->headline()->toString()])
            ->all();
    }
}
