<?php

namespace Modules\Fiskal\Actions;

use InvalidArgumentException;
use Modules\Fiskal\Models\FiscalClosure;

/**
 * Reopen a settled period.
 *
 * The caller must echo the period label back — an accidental reopen silently
 * unfreezes filed days, so the gesture is deliberately hard to make by mistake.
 */
class ReopenFiscalPeriod
{
    public function handle(FiscalClosure $closure, string $confirmation): void
    {
        $expected = $closure->toFiscalYear()->label();

        if (trim($confirmation) !== $expected) {
            throw new InvalidArgumentException("Type {$expected} to confirm reopening this period.");
        }

        $closure->delete();
    }
}
