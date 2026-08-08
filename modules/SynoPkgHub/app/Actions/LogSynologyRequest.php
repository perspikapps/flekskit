<?php

namespace Modules\SynoPkgHub\Actions;

use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\ImportLog;

/**
 * LogSynologyRequest Action
 *
 * Records an inbound DSM Package Center catalog request as an ImportLog
 * entry, so operators can audit which NAS devices are pulling a team's
 * catalog and with what parameters.
 */
class LogSynologyRequest
{
    /**
     * @param  array<string, mixed>  $query  The request's raw query/input parameters.
     */
    public function handle(CatalogToken $catalogToken, array $query): ImportLog
    {
        return ImportLog::create([
            'team_id' => $catalogToken->team_id,
            'type' => ImportLogType::Synology,
            'status' => ImportStatus::Successful,
            'details' => json_encode($query),
        ]);
    }
}
