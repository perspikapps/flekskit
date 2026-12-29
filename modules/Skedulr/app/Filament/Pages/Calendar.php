<?php

namespace Modules\Skedulr\Filament\Pages;

/**
 * The tasks of a month on each of their days: a grid, or a list of days on a phone.
 */
class Calendar extends MonthPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar';

    protected static ?int $navigationSort = 2;

    protected string $view = 'skedulr::filament.pages.calendar';
}
