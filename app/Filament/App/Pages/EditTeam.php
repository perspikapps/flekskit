<?php

namespace App\Filament\App\Pages;

use App\Models\Team;
use Filament\Facades\Filament;
use Filament\Pages\Tenancy\EditTenantProfile;
use Illuminate\Database\Eloquent\Model;

class EditTeam extends EditTenantProfile
{
    protected string $view = 'filament.pages.edit-team';

    protected static ?int $navigationSort = 2;

    public static function getLabel(): string
    {
        return 'Team Settings';
    }

    public static function canView(Model $tenant): bool
    {
        if (! $tenant instanceof Team) {
            return false;
        }

        $user = Filament::auth()->user();

        return filled($user) && $user->belongsToTeam($tenant);
    }

    protected function getViewData(): array
    {
        return [
            'team' => Filament::getTenant(),
        ];
    }
}
