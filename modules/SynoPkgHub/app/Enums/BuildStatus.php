<?php

namespace Modules\SynoPkgHub\Enums;

/**
 * Whether a Build's .spk asset has actually been fetched and parsed.
 * Written exclusively by ImportRelease. A build is only servable to DSM
 * when Ready and active - see Build::getServableAttribute().
 */
enum BuildStatus: string
{
    /**
     * The Build row exists (asset_id/url known from the GitHub release) but
     * the .spk hasn't been downloaded/parsed yet, or that attempt is still
     * in flight.
     */
    case Pending = 'pending';

    /**
     * The .spk was downloaded and its INFO manifest parsed successfully -
     * checksum/path/architecture are populated.
     */
    case Ready = 'ready';

    /**
     * The .spk could not be downloaded or failed to parse. Never servable;
     * retried on the next import attempt for this release.
     */
    case Failed = 'failed';
}
