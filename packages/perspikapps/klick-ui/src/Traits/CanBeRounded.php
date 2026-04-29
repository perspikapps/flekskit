<?php

declare(strict_types=1);

namespace KlickUi\Traits;

trait CanBeRounded
{
    private $rounded = '';

    private function getRoundedClass()
    {
        return $this->rounded ? "rounded-{$this->rounded}" : '';
    }
}
