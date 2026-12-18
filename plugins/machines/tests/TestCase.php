<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Tests;

use Devels\Beus\Machines\MachinesServiceProvider;
use Devels\Platform\PlatformServiceProvider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class TestCase extends Orchestra
{
    protected bool $pluginEnabled = true;

    /**
     * No test reaches the network: a request the test has not faked with `Http::fake()`
     * throws a `StrayRequestException` instead of leaving the machine. Set on the
     * application each test boots, because the HTTP client lives in its container.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Which plugins are on, set before any provider registers.
     *
     * The timing is the whole mechanism. The platform registers the provider of every
     * plugin it finds in `vendor/composer/installed.json` during its own registration, and
     * each one reads plugin state there and then to decide which of its two phases to run.
     * A provider appended to `getPackageProviders()` and `defineEnvironment()` both run
     * after that, so neither can answer the question in time. Configuration resolution can.
     *
     * A real application has no such problem: `config/platform.php` is loaded by the
     * framework before providers register. This is the same layer, at the same point,
     * reached the only way Testbench offers.
     *
     * Add the plugins this one depends on to `enabledPlugins()` as you take them on.
     */
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('platform.plugins', $this->enabledPlugins());

        // Testbench leaves foreign keys off for SQLite. Migrations here declare cascades
        // and null-on-delete, and a suite that does not enforce them cannot tell a correct
        // migration from one that leaves orphans behind in production.
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);

        // Discovery reads `vendor/composer/installed.json`, and in a Testbench application
        // `base_path()` is the skeleton inside `vendor/orchestra`, not this package. There
        // is a symlink back that usually papers over it, but it is created at runtime and
        // a package that has not got one discovers nothing — silently, because a plugin
        // that is not installed simply does not exist.
        $app['config']->set('platform.vendor_path', __DIR__.'/../vendor');

        // Each test gets its own platform cache directory. The default is `bootstrap/cache`
        // inside the Testbench skeleton, which is a real directory that outlives the
        // application object — so a test that builds the cache would hand its plugin states
        // to whatever ran next, and the suite would pass or fail by test order.
        $app['config']->set(
            'platform.cache_path',
            sys_get_temp_dir().'/platform-test-cache-'.bin2hex(random_bytes(8)),
        );
    }

    /**
     * @return array<string, bool>
     */
    protected function enabledPlugins(): array
    {
        return array_filter(['machines' => $this->pluginEnabled]);
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            // A machine has a photo, and the library that stores one is a dependency of
            // Core's media infrastructure. Testbench runs no package discovery.
            MediaLibraryServiceProvider::class,
            PlatformServiceProvider::class,
            MachinesServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // The media library ships its table as a stub for an application to publish.
        $media = require __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub';

        if ($media instanceof Migration && method_exists($media, 'up')) {
            $media->up();
        }
    }
}
