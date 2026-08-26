<?php

namespace Modules\SynoPkgHub\Enums;

/**
 * Where a Version sits in the declare → import pipeline. Written exclusively
 * by ImportRelease - the single action that owns this row's lifecycle.
 */
enum VersionStatus: string
{
    /**
     * The release is known (Package/Version rows exist) but ImportRelease
     * hasn't finished running yet. Only visible mid-job or after a crashed
     * job; every successful handle() call leaves the row in one of the
     * three terminal states below.
     */
    case Declared = 'declared';

    /**
     * The release carried no valid (non-debug) .spk asset. Re-checked on
     * every future discovery pass in case one is uploaded later.
     */
    case Missing = 'missing';

    /**
     * At least one build was downloaded and its INFO manifest parsed
     * successfully. Terminal - future discovery passes skip this tag.
     */
    case Imported = 'imported';

    /**
     * One or more .spk assets existed but none could be downloaded or
     * parsed. Re-checked on every future discovery pass.
     */
    case Failed = 'failed';
}
