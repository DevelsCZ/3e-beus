<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\AdminTheme;
use App\Filament\Pages\Auth\Login;
use Devels\Platform\Filament\AdminNotifications;
use Devels\Platform\Filament\PlatformPanelPlugin;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Platform;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * This project's admin panel.
 *
 * The panel belongs to the project, not to the platform — its authentication, its
 * branding, its navigation. The platform offers pages and this decides to take them.
 *
 * Registering `PlatformPanelPlugin` does not by itself let anybody see them: both pages
 * ask the application's gate and deny when nothing answers.
 */
final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $theme = AdminTheme::configured();

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Authentication, as this project wants it. Filament ships every one of these
            // pages; which of them exist is a line in this file, because the panel is the
            // project's — the platform never turns them on behind your back.
            ->login(Login::class)
            ->passwordReset()
            // No `->profile()`: the profile is the platform's profile screen, which
            // `PlatformPanelPlugin` registers and links from the user menu. Its first tab is
            // `App\Filament\Pages\EditProfile`, discovered below with the other pages;
            // plugins add theirs (API tokens, the second factor) beside it.
            // `->registration()` is deliberately absent. A freshly registered user has no
            // role, so `canAccessPanel()` denies them anyway, and the first administrator
            // is made with `users:assign-role` rather than by signing up — which leaves a public
            // endpoint that creates rows anybody can create and helps nobody. Add the line
            // if this project genuinely wants self-service accounts in the admin.
            // The look: classic or modern, picked by `ADMIN_THEME`. The palettes and
            // the stylesheets are the project's; the platform contributes values (the
            // name, the logo) and never a style, because the panel is this project's.
            ->colors($theme->colors())
            // The font files are this site's own: a panel that asked a font CDN for them
            // would tell it who opens the admin, and a Content Security Policy would have
            // to let the CDN in. `LocalFontProvider` prints no link of its own — the
            // `@font-face` rules arrive with Filament's assets and the theme's stylesheet.
            ->font($theme->font(), provider: LocalFontProvider::class)
            ->brandLogoHeight('3rem')
            ->viteTheme($theme->viteTheme())

            // How the panel behaves. Every one of these is a choice this project made and
            // can unmake. The defaults every plugin's screens share — rows of a list, which
            // dialogs slide in, the icons of the actions — are the platform's, changed in
            // `admin` of config/platform.php.
            ->globalSearch()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldSuffix(fn (): ?string => match (Platform::detect()) {
                Platform::Windows, Platform::Linux => 'CTRL+K',
                Platform::Mac => '⌘K',
                default => null,
            })
            // No `->unsavedChangesAlerts()`: the platform asks before a form with something
            // typed in it is left, a page or a dialog alike (`ADMIN_UNSAVED_CHANGES_ALERT`).
            ->databaseTransactions()
            ->databaseNotifications()
            // How often new notifications are fetched — a finished export arrives without a
            // reload. `ADMIN_NOTIFICATIONS_POLLING=false` asks only when the page loads.
            ->databaseNotificationsPolling(AdminNotifications::polling())

            // The sidebar's widths: open, and narrowed to icons. Moving between screens
            // without a reload, the sidebar narrowing on a desktop and the content as wide as
            // the window are the platform's (`ADMIN_SPA`, `admin.layout` in
            // config/platform.php); a line after `->plugin()` below wins over them.
            ->sidebarWidth('20rem')
            ->collapsedSidebarWidth('4.5rem')

            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->plugin(PlatformPanelPlugin::make())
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
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
