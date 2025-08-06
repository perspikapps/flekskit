<?php

namespace App\Providers\Filament;

use App\Http\Middleware\VerifyIsAdmin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\RoleResource;
use Coolsam\Modules\ModulesPlugin;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->colors([
                'danger' => Color::Red,
                'gray' => Color::Slate,
                'info' => Color::Blue,
                'primary' => Color::Amber,
                'success' => Color::Emerald,
                'warning' => Color::Orange,
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Back to App')
                    ->icon('heroicon-o-home')
                    ->url('/app'),
            ])
            ->favicon(asset('images/favicon.ico'))
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages([
                \App\Filament\Admin\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->plugins(
                [
                    ModulesPlugin::make(),
                    FilamentShieldPlugin::make(),
                ]
            )
            ->navigationItems([
                NavigationItem::make()
                    ->group(RoleResource::getNavigationGroup())
                    ->label('Tasks')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->url(fn (): string => \App\Filament\Admin\Resources\TaskResource::getUrl('index'))
                    ->sort(5)
                    ->badge(fn (): ?string => (function () {
                        $user = \Illuminate\Support\Facades\Auth::user();
                        if (! $user || ! $user->is_admin) {
                            return null;
                        }

                        try {
                            $count = \App\Filament\Admin\Resources\TaskResource::getEloquentQuery()->count();
                        } catch (\Throwable $e) {
                            return null;
                        }

                        return $count > 0 ? (string) $count : null;
                    })()),
                NavigationItem::make()
                    ->group(RoleResource::getNavigationGroup())
                    ->label(RoleResource::getNavigationLabel())
                    ->icon(RoleResource::getNavigationIcon())
                    ->url(fn (): string => RoleResource::getUrl('index'))
                    ->sort(RoleResource::getNavigationSort())
                    ->badge(fn (): ?string => RoleResource::getNavigationBadge())
                    ->visible(fn (): bool => \Illuminate\Support\Facades\Auth::user() && \Illuminate\Support\Facades\Auth::user()->is_admin),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                VerifyIsAdmin::class,
            ]);
    }
}
