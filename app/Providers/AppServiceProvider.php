<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Devels\Platform\Extension\ExtensionSources;
use Devels\Platform\Theme\Slots\RenderSlots;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Vite as FoundationVite;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();
        $this->addSiteStylesheet();
    }

    /**
     * The site's look (`resources/css/site.css`) on every page of the site, after the
     * theme's stylesheet so that it wins where both style one element. Nothing until there
     * is a build, as with the theme's own assets.
     */
    private function addSiteStylesheet(): void
    {
        $this->app->make(RenderSlots::class)->register(
            'layout.head.end',
            'site.stylesheet',
            $this->app->make(ExtensionSources::class)->project(),
            fn (): Htmlable => is_file(public_path('build/manifest.json')) || is_file(public_path('hot'))
                ? $this->app->make(FoundationVite::class)(['resources/css/site.css'])
                : new HtmlString(''),
        );
    }

    /**
     * The project's development habits.
     *
     * Outside production models are strict: a misspelt attribute or one a query did not
     * select, a silently dropped value and a relation lazy-loaded from a row of a list (the
     * N+1 query) all fail where a developer sees them, instead of a silent null or a slow
     * page on a live site. Dates are immutable everywhere: `$date->addDay()` that changes the
     * caller's date is a bug nobody spots in review.
     *
     * The production guard rails — no `migrate:fresh` or `db:wipe`, every URL HTTPS — are
     * the platform's and apply before this runs. A production site served over plain HTTP
     * says so here, with `URL::forceScheme(null)`. The panel sign-in's captcha
     * (`ADMIN_LOGIN_CAPTCHA`), the password reset and verification mails and the wording the
     * framework leaves untranslated come from the platform and the users plugin as well.
     *
     * So does the admin's look every plugin's screens share — a list's rows, its filters,
     * a switch's label, the actions' icons and questions, which dialogs slide in — changed
     * in `admin` of `config/platform.php`. A `configureUsing()` added here runs after the
     * platform's and wins.
     */
    private function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Date::use(CarbonImmutable::class);
        Vite::useAggressivePrefetching();
    }
}
