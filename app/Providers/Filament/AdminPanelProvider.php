<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Dashboard;
use App\Http\Middleware\VerifyIsAdmin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Coolsam\Modules\ModulesPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/app.css')
            ->userMenuItems(
                [
                    MenuItem::make()
                        ->label('Back to App')
                        ->icon('heroicon-o-home')
                        ->url('/app'),
                ]
            )
            ->favicon(asset('images/favicon.ico'))
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages(
                [
                    Dashboard::class,
                ]
            )
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->widgets(
                [
                    AccountWidget::class,
                    FilamentInfoWidget::class,
                ]
            )
            ->plugins(
                [
                    ModulesPlugin::make(),
                    FilamentShieldPlugin::make(),
                ]
            )
            ->navigationItems(
                [
                    NavigationItem::make()
                        ->group(RoleResource::getNavigationGroup())
                        ->label(RoleResource::getNavigationLabel())
                        ->icon(RoleResource::getNavigationIcon())
                        ->url(fn (): string => RoleResource::getUrl('index'))
                        ->sort(RoleResource::getNavigationSort())
                        ->badge(fn (): ?string => RoleResource::getNavigationBadge())
                        ->visible(fn (): bool => Auth::user() && Auth::user()->is_admin),
                ]
            )
            ->middleware(
                [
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
                ]
            )
            ->authMiddleware(
                [
                    // Enforces User::canAccessPanel() in addition to VerifyIsAdmin
                    Authenticate::class,
                ]
            );
    }
}
