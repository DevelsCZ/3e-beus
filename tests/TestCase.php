<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Pagination\PaginationState;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Http;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The application, speaking one language unless a test says otherwise.
     *
     * The kit ships speaking Czech, English and German, and a project trims or extends
     * that list in `config/platform.php`. A test about the basket or the blog should not
     * pass or fail with that edit, so the suite runs a site with no language list of its
     * own — the application's locale, English (`phpunit.xml`), and no prefixes — and a
     * test about languages sets the list it is about. Set as the configuration loads,
     * because the list shapes the routes the providers register at boot; a test changing
     * it later re-registers the providers, as `SeedersTest` does.
     */
    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        if (! $app instanceof Application) {
            throw new LogicException('bootstrap/app.php did not return the application.');
        }

        $app->afterBootstrapping(LoadConfiguration::class, static function (Application $app): void {
            $app->make('config')->set('platform.locales.guest', []);
            $app->make('config')->set('platform.locales.guest_default', null);
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The tests do not need a front-end build. The admin panel takes a Vite theme and
        // the site's layout loads the theme's entrypoints, and both would throw over a
        // missing `public/build/manifest.json` — which a checkout has only after
        // `npm run build`. A test that is about what `@vite` prints puts the real Vite
        // back with `app()->forgetInstance(Vite::class)`.
        $this->withoutVite();

        // Livewire swaps the paginator's views for its own while a component renders and
        // puts them back when it is destroyed. A mount aborted with a 403 is never
        // destroyed, and the paginator is static: every later page in the same process
        // drew Livewire's links. Each test starts from Laravel's own.
        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::simple-tailwind');
        PaginationState::resolveUsing($this->app);

        // No test reaches the network: a request the test has not faked with `Http::fake()`
        // throws a `StrayRequestException` instead of leaving the machine — a test that
        // called a payment gateway or a translation service for real would pass or fail with
        // the connection, and send what it sent.
        Http::preventStrayRequests();
    }
}
