<?php

namespace Modules\SynoPkgHub\Enums;

/**
 * Which of the two import phases an ImportLog entry belongs to.
 */
enum ImportLogType: string
{
    /**
     * GitHub-only read: discovers release tags and declares new Package /
     * Version rows for tags not seen before. No files are downloaded.
     */
    case SyncRelease = 'sync_release';

    /**
     * Downloads a release's .spk asset(s), extracts their INFO manifest,
     * and populates Build/Architecture/etc rows for the catalog.
     */
    case ImportPackage = 'import_package';
}
