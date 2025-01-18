<?php

namespace KlickUi\Traits;

trait CanBeRounded
{
    private $rounded = '';

    private function getRoundedClass()
    {
        return $this->rounded ? "rounded-{$this->rounded}" : '';
    }
}
