<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\CfdiResource;
use App\Filament\Widgets\CsdStatusWidget;
use App\Filament\Widgets\DashboardStatsWidget;
use App\Filament\Widgets\DashboardWelcomeWidget;
use App\Filament\Widgets\QuickActionsWidget;
use App\Filament\Widgets\RecentCfdisWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

use function Filament\Support\original_request;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('PORTAL CONTABLE')
            ->brandLogo(fn (): string => asset('images/portal-contable-logo.svg'))
            ->brandLogoHeight('2.25rem')
            ->colors([
                'primary' => '#17365D',
                'info' => '#16A6A1',
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->breadcrumbs(hasNavigationHierarchy: true)
            ->navigationGroups([
                NavigationGroup::make('Operaciones')
                    ->icon(Heroicon::OutlinedBriefcase),
            ])
            ->navigationItems([
                NavigationItem::make('Nueva factura')
                    ->group('Operaciones')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->sort(1)
                    ->url(fn (): string => CfdiResource::getUrl('create'))
                    ->isActiveWhen(fn (): bool => original_request()->routeIs('filament.admin.resources.cfdis.create')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                DashboardWelcomeWidget::class,
                DashboardStatsWidget::class,
                QuickActionsWidget::class,
                CsdStatusWidget::class,
                RecentCfdisWidget::class,
            ])
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): string => view('filament.panels.topbar-company')->render(),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => view('filament.panels.topbar-actions')->render(),
            )
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE,
                fn (): string => view('filament.panels.settings-back-link')->render(),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
