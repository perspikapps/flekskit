<?php

declare(strict_types=1);

namespace KlickUi\Components;

class Button extends BaseComponent
{
    public bool $canSubmit = false;

    public string $href = '';

    public string $alt = '';

    public bool $hasSpinner = false;

    public string $icon = '';

    public string $rightIcon = '';

    public string $iconColor = '';

    public string $rightIconColor = '';

    protected array $classes = [
        'hover' => 'hover:shadow-sm transition-all ease-in-out duration-200',
        'focus' => 'focus:ring-2 focus:ring-offset-2 focus:ring-offset-background-white',
        'dark' => 'dark:focus:ring-offset-background-dark',
        'disabled' => 'disabled:opacity-80 disabled:cursor-not-allowed',
        'xs' => 'text-xs',
        'xs!compact' => 'px-0 py-0',
        'xs.compact' => ' p-0',
        'sm' => 'text-sm',
        'sm!compact' => 'px-1 py-1',
        'sm.compact' => 'p-1',
        'base' => 'text-base',
        'base!compact' => 'px-2 py-2',
        'base.>compact' => 'p-3',
        'lg' => 'text-lg',
        'lg!compact' => 'px-7 py-4',
        'lg.compact' => ' p-4',
        'xl' => 'text-xl',
        'xl!compact' => 'px-5 py-5',
        'xl.compact' => 'p-5',
        'primary-solid' => 'bg-primary-500 text-primary-contrasted',
        'primary-solid.hover' => 'hover:bg-primary-600 ',
        'primary-solid.focus' => 'focus:bg-primary-600 focus:ring-primary-600',
        'primary-outline' => 'border border-primary-500 text-primary-500',
        'primary-outline.hover' => 'hover:text-primary-contrasted hover:bg-primary-600',
        'primary-outline.focus' => 'focus:text-primary-700 focus:bg-primary-400 focus:ring-primary-600',
        'secondary-solid' => 'bg-secondary-500 text-secondary-contrasted',
        'secondary-solid.hover' => 'hover:bg-secondary-600',
        'secondary-solid.focus' => 'focus:bg-secondary-600 focus:ring-secondary-600',
        'secondary-outline' => 'border border-secondary-500 text-secondary-500',
        'secondary-outline.hover' => 'hover:text-secondary-700 hover:bg-secondary-400',
        'secondary-outline.focus' => 'focus:text-secondary-700 focus:bg-secondary-400 focus:ring-secondary-600',
        'success-solid' => 'bg-success-500 text-success-contrasted',
        'success-solid.hover' => 'hover:bg-success-600',
        'success-solid.focus' => 'focus:bg-success-600 focus:ring-success-600',
        'success-outline' => 'border border-success-500 text-success-500',
        'success-outline.hover' => 'hover:text-success-700 hover:bg-success-400',
        'success-outline.focus' => 'focus:text-success-700 focus:bg-success-400 focus:ring-success-600',
        'danger-solid' => 'bg-danger-500 text-danger-contrasted',
        'danger-solid.hover' => 'hover:bg-danger-600',
        'danger-solid.focus' => 'focus:bg-danger-600 focus:ring-danger-600',
        'danger-outline' => 'border border-danger-500 text-danger-500',
        'danger-outline.hover' => 'hover:text-danger-700 hover:bg-danger-400',
        'danger-outline.focus' => 'focus:text-danger-700 focus:bg-danger-400 focus:ring-danger-600',
        'warning-solid' => 'bg-warning-500 text-warning-contrasted',
        'warning-solid.hover' => 'hover:bg-warning-600',
        'warning-solid.focus' => 'focus:bg-warning-600 focus:ring-warning-600',
        'warning-outline' => 'border border-warning-500 text-warning-500',
        'warning-outline.hover' => 'hover:text-warning-700 hover:bg-warning-400',
        'warning-outline.focus' => 'focus:text-warning-700 focus:bg-warning-400 focus:ring-warning-600',
        'info-solid' => 'bg-info-500 text-info-contrasted',
        'info-solid.hover' => 'hover:bg-info-600',
        'info-solid.focus' => 'focus:bg-info-600 focus:ring-info-600',
        'info-outline' => 'border border-info-500 text-info-500',
        'info-outline.hover' => 'hover:text-info-700 hover:bg-info-400',
        'info-outline.focus' => 'focus:text-info-700 focus:bg-info-400 focus:ring-info-600',
        'white-solid' => 'bg-white text-primary-500',
        'white-solid.hover' => 'hover:text-white hover:bg-primary-700',
        'white-solid.focus' => 'focus:bg-primary-100 focus:ring-white ',
        'white-outline' => 'text-white border border-white',
        'white-outline.hover' => 'hover:text-primary-500 hover:bg-white',
        'white-outline.focus' => 'focus:bg-primary-100 focus:ring-white ',
        'white-flat' => 'text-white ',
        'white-flat.hover' => ' hover:text-primary-500 hover:bg-white hover:border-white',
        'white-flat.focus' => 'focus:bg-primary-100 focus:ring-white',
    ];
}
