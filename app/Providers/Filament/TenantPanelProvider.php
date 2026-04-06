<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use App\Filament\Tenant\Pages\Auth\LoginPage;
use App\Filament\Tenant\Pages\Dashboard;
use App\Filament\Tenant\Pages\Tenancy\RegisterTenant;
use App\Http\Middleware\BlockRootDomainAccess;
use App\Http\Middleware\RequireTenantVerification;
use App\Http\Middleware\SetSessionDomain;
use App\Http\Middleware\SetTenantConfig;
use App\Http\Middleware\VerifyDomainOwnership;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

final class TenantPanelProvider extends PanelProvider
{
    public function register(): void
    {
        Filament::registerPanel(
            fn (): Panel => $this->panel(
                Panel::make()
                    ->id('admin')
                    ->path('admin')
                    ->tenant(Tenant::class, 'domain')
                    ->tenantDomain('{tenant:domain}')
                    // ->tenantMenu(false)
                    ->middleware([
                        BlockRootDomainAccess::class,
                        VerifyDomainOwnership::class,
                    ]),
            ),
        );

        Filament::registerPanel(
            fn (): Panel => $this->panel(
                Panel::make()
                    ->id('tenant')
                    ->path('tenant')
                    ->domain(domain())
                    ->tenant(Tenant::class, 'ulid')
            ),
        );
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->login(LoginPage::class)
            ->registration()
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->font('Roboto', provider: GoogleFontProvider::class)
            // @phpstan-ignore-next-line
            ->brandLogo(fn () => Filament::getTenant()?->getFilamentLogoUrl())
            // @phpstan-ignore-next-line
            ->favicon(fn () => Filament::getTenant()?->getFilamentAvatarUrl())
            ->globalSearch()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling(null)
            ->databaseTransactions()
            ->discoverResources(in: app_path('Filament/Tenant/Resources'), for: 'App\Filament\Tenant\Resources')
            ->discoverPages(in: app_path('Filament/Tenant/Pages'), for: 'App\Filament\Tenant\Pages')
            ->discoverClusters(in: app_path('Filament/Tenant/Clusters'), for: 'App\Filament\Tenant\Clusters')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Tenant/Widgets'), for: 'App\Filament\Tenant\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                SetSessionDomain::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->tenantMiddleware([
                SetTenantConfig::class,
                RequireTenantVerification::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ])
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->recoverable(),
                EmailAuthentication::make(),
            ], isRequired: false)
            // ->strictAuthorization()
            ->tenantMenuItems([
                'register' => fn (Action $action): Action => $action->visible(fn (): bool => optional(Filament::auth()->user())->tenants()->count() < 4),
                'profile' => fn (Action $action): Action => $action->label(__('Settings')),
            ])
            ->tenantRegistration(RegisterTenant::class)
            ->tenantProfile(SettingsCluster::class)
            ->viteTheme('resources/css/filament/tenant/theme.css')
            ->unsavedChangesAlerts()
            ->spa(hasPrefetching: true)
            ->routes(function () {
                Route::get('get-started', function () {
                    // This is a placeholder route for the tenant panel's "Get Started" page.
                    // You can implement this page as needed or remove this route if not required.
                    return view('filament.tenant.get-started');
                })->name('tenant.get-started');
                Route::post('post', function () {
                    // This is a dummy route to ensure the tenant panel's routes are registered and route caching works correctly.
                })->name('tenant.dummy');
            });
    }

    public function boot(): void
    {
        Model::resolveRelationUsing('tenant', fn (Model $model) => $model->belongsTo(Tenant::class, 'tenant_id'));
    }
}
