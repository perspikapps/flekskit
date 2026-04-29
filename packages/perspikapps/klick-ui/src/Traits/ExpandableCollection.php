<?php

declare(strict_types=1);

namespace KlickUi\Traits;

trait ExpandableCollection
{
    protected $showStep = 5;

    public function showMore(): void
    {
        $this->showLimit += $this->showStep;
    }

    public function showLess(): void
    {
        $this->showLimit = max($this->showStep, $this->showLimit - $this->showStep);
    }
}
