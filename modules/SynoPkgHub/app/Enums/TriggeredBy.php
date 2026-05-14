<?php

namespace Modules\SynoPkgHub\Enums;

/**
 * Represents the trigger source for a package import operation.
 */
enum TriggeredBy: string
{
    case Webhook = 'webhook';
    case Manual = 'manual';
    case Command = 'command';
}
