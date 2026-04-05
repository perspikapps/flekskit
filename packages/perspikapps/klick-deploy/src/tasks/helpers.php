<?php

namespace Deployer;

/**
 * Returns true when the current host is labelled as an alpha environment.
 */
function isAlpha(): bool
{
    return (currentHost()->getLabels()['env'] ?? 'production') === 'alpha';
}
