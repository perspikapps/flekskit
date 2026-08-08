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

    /**
     * An inbound DSM Package Center catalog request against a CatalogToken -
     * not an import, but logged for auditing/troubleshooting which NAS
     * devices are pulling a team's catalog.
     */
    case Synology = 'synology';
}
