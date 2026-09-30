<?php

namespace Perspikapps\KlickPlanning\Contracts;

/**
 * Implemented by models attached to a core App\Models\Task through its
 * `taskable` morph, so task UIs (Taskadabra) can render and link them
 * without knowing the owning module.
 */
interface DescribesTaskable
{
    /**
     * Human readable label (e.g. "Defect · AB-123-CD · Brakes").
     */
    public function taskableLabel(): string;

    /**
     * Heroicon name for the task card, if any.
     */
    public function taskableIcon(): ?string;

    /**
     * Absolute URL to the record in its owning module, if the viewer can open it.
     */
    public function taskableUrl(): ?string;

    /**
     * Short badge text (e.g. severity), if any.
     */
    public function taskableBadge(): ?string;
}
