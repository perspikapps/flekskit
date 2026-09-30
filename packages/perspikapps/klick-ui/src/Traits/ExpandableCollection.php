<?php

namespace KlickUi\Traits;

trait ExpandableCollection
{
    protected $showStep = 5;

    public function showMore()
    {
        $this->showLimit += $this->showStep;
    }

    public function showLess()
    {
        $this->showLimit = max($this->showStep, $this->showLimit - $this->showStep);
    }
}
