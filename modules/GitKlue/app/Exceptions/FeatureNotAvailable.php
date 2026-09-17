<?php

/**
 * FeatureNotAvailable exception
 *
 * @description Thrown when a user asks for a feature their lifetime tier does
 *              not include. Gating is enforced here, server-side, not merely
 *              hidden in the UI.
 */

namespace Modules\GitKlue\Exceptions;

use Modules\GitKlue\Enums\Tier;
use RuntimeException;

class FeatureNotAvailable extends RuntimeException
{
    public function __construct(
        public readonly string $feature,
        public readonly Tier $currentTier,
        public readonly Tier $requiredTier,
    ) {
        parent::__construct(
            "GitKlue: \"{$feature}\" requires the {$requiredTier->label()} tier, current tier is {$currentTier->label()}."
        );
    }
}
