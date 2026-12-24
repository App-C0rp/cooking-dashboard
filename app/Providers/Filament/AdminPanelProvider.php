<?php

namespace App\Providers\Filament;

use App\Filament\Support\BlockedDeleteMessages;
use App\Models\Admin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Forms\Components\Select;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Tables\Filters\SelectFilter;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Module as NwidartModule;

class AdminPanelProvider extends PanelProvider
{
    /** How many options a dropdown lists when it opens; the rest are found by searching. */
    public const DROPDOWN_OPTIONS_LIMIT = 15;

    public function boot(): void
    {
        BlockedDeleteMessages::register();
        self::allowSuperAdminsEverything();
        self::preloadDropdowns();
    }

    /**
     * Every dropdown opens with its first options already listed. Filament caps that list only for a searchable
     * dropdown, so a relationship dropdown must also be `searchable()`, or it loads every record.
     */
    private static function preloadDropdowns(): void
    {
        Select::configureUsing(fn (Select $select): Select => $select->preload()->optionsLimit(self::DROPDOWN_OPTIONS_LIMIT));
        SelectFilter::configureUsing(fn (SelectFilter $filter): SelectFilter => $filter->preload()->optionsLimit(self::DROPDOWN_OPTIONS_LIMIT));
    }

    /**
     * A super admin passes every check without needing each permission. This replaces Shield's `define_via_gate`,
     * which calls `hasRole()` on any signed-in user, including the app's subscribers, who have no roles.
     */
    private static function allowSuperAdminsEverything(): void
    {
        Gate::before(fn (object $user): ?bool => $user instanceof Admin && $user->isSuperAdmin() ? true : null);
    }

    public function panel(Panel $panel): Panel
    {
        $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->authGuard('admin')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->plugin(SpatieTranslatablePlugin::make()->defaultLocales(supportedLocales()->all()))
            ->plugin(FilamentShieldPlugin::make());

        collect(Module::allEnabled())->each(fn (NwidartModule $module) => $panel->discoverResources(
            in: "{$module->getAppPath()}/Filament/Resources",
            for: "Modules\\{$module->getStudlyName()}\\Filament\\Resources",
        ));

        return $panel;
    }
}
