<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Seller\Pages\Auth\Login;
use App\Filament\Seller\Pages\Dashboard;
use App\Filament\Seller\Pages\Tenancy\EditSellerProfile;
use App\Http\Middleware\ApplyTenantScopes;
use App\Http\Middleware\EnforceImpersonationTtl;
use App\Http\Middleware\EnsureSellerIsActive;
use App\Models\Seller;
use App\Services\Analytics\DashboardMetricsService;
use Filament\Actions\Action as UserMenuAction;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Http\Middleware\LogAccess;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

final class SellerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('seller')
            ->path('seller')
            ->login(Login::class)
            ->sidebarWidth('236px')
            ->sidebarCollapsibleOnDesktop()
            ->collapsedSidebarWidth('58px')
            ->breadcrumbs(false)
            ->tenant(Seller::class, slugAttribute: 'public_id', ownershipRelationship: 'seller')
            ->tenantMenu(false)
            ->tenantProfile(EditSellerProfile::class)
            ->tenantMiddleware([
                ApplyTenantScopes::class,
                EnsureSellerIsActive::class,
                EnforceImpersonationTtl::class,
            ], isPersistent: true)
            ->colors([
                'primary' => Color::Indigo,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->font('Inter')
            ->brandName('myPolka.')
            ->favicon(asset('favicon.svg'))
            ->viteTheme('resources/css/filament/seller/theme.css')
            ->darkMode()
            ->defaultThemeMode(ThemeMode::Light)
            ->maxContentWidth(Width::Full)
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): View => view('filament.sidebar.collapsed-boot'))
            ->renderHook(PanelsRenderHook::SIDEBAR_START, fn (): View => view('filament.sidebar.brand'))
            ->renderHook(PanelsRenderHook::TOPBAR_LOGO_AFTER, fn (): View => view('filament.topbar.breadcrumbs'))
            ->userMenuItems([
                'profile' => UserMenuAction::make('profile')
                    ->label('Профиль кабинета')
                    ->icon('heroicon-o-building-storefront')
                    ->url(fn (): string => EditSellerProfile::getUrl()),
            ])
            ->renderHook(PanelsRenderHook::USER_MENU_PROFILE_BEFORE, fn (): View => view('filament.user-menu.tenant'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn (): View => view('filament.auth.login-links'))
            ->renderHook(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, fn (): View => view('filament.seller.accounts-cards'))
            ->renderHook(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, fn (): View => view('filament.seller.section-insights'))
            ->renderHook(PanelsRenderHook::BODY_END, fn (): View => view('filament.seller.mobile-nav'))
            ->renderHook(PanelsRenderHook::FOOTER, function (): ?View {
                // На страницах входа и регистрации футер не нужен.
                if (Filament::auth()->guest()) {
                    return null;
                }

                return view('filament.footer');
            })
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, function (): View {
                $seller = Filament::getTenant();
                $periodEnd = $seller instanceof Seller
                    ? app(DashboardMetricsService::class)->latestDate($seller)
                    : null;

                return view('filament.topbar.controls', ['periodEnd' => $periodEnd]);
            })
            ->discoverResources(in: app_path('Filament/Seller/Resources'), for: 'App\\Filament\\Seller\\Resources')
            ->discoverPages(in: app_path('Filament/Seller/Pages'), for: 'App\\Filament\\Seller\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Seller/Widgets'), for: 'App\\Filament\\Seller\\Widgets')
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
                LogAccess::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
