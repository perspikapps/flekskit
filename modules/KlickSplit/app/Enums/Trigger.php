<?php

namespace Modules\KlickSplit\Enums;

/**
 * What started a sync run.
 */
enum Trigger: string
{
    case Push = 'push';
    case Tag = 'tag';
    case PullRequestMerged = 'pr_merged';
    case Manual = 'manual';
}
