<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Models\RequestLog;

/**
 * Delete request logs older than the configured retention window.
 */
class PruneRequestLogs
{
    public function handle(?int $days = null): int
    {
        $days ??= (int) config('kontext.log_retention_days', 35);

        return RequestLog::where('created_at', '<', now()->subDays($days))->delete();
    }
}
