<?php

namespace Modules\SynoPkgHub\Enums;

/**
 * Outcome of a single ImportLog entry.
 */
enum ImportStatus: string
{
    case Successful = 'successful';

    /**
     * Nothing to do - the release tag (sync_release) or build (import_package)
     * was already present, so no new record was created.
     */
    case Skipped = 'skipped';

    case Failed = 'failed';
}
