<?php

namespace Modules\KlickSplit\Enums;

/**
 * Which way a mapping synchronises a monorepo sub-directory.
 */
enum Direction: string
{
    case Split = 'split';
    case Merge = 'merge';
    case Both = 'both';

    /**
     * Whether monorepo changes are pushed to the target repository.
     */
    public function splits(): bool
    {
        return $this !== self::Merge;
    }

    /**
     * Whether merged target changes are brought back into the monorepo.
     */
    public function merges(): bool
    {
        return $this !== self::Split;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Split => 'Split only',
            self::Merge => 'Merge back only',
            self::Both => 'Split and merge back',
        };
    }
}
