<?php

namespace Modules\Skedulr\Filament\Pages;

/**
 * The tasks of a month as bars that show when each one starts and ends.
 */
class Timeline extends MonthPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3-center-left';

    protected static ?int $navigationSort = 3;

    protected string $view = 'skedulr::filament.pages.timeline';
}
