<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Devels\Beus\Machines\Filament\MachinesPanelPlugin;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Panel;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

/**
 * The application with an admin panel in it.
 *
 * The plain suite boots no Filament: a plugin's models and integrations need none, and its
 * schemas are plain objects. The admin's wording does — a resource's labels are read off
 * its screens, and a screen needs a panel. This boots Filament the way its own suite does
 * and hands a probe panel this plugin's admin, as the kit's own plugins do.
 */
abstract class FilamentTestCase extends TestCase
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            ActionsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // The panel's routes run in the `web` group, which encrypts cookies. Testbench
        // ships no key; a real application has one from `.env`.
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // Runs after every provider has registered, so the panel registry exists, and
        // before any has booted, which is when Filament reads the registry to build each
        // panel's routes. A panel registered from a test would have none.
        Filament::registerPanel(
            Panel::make()->id('probe')->path('probe')->default()->plugin(MachinesPanelPlugin::make()),
        );
    }

    /**
     * The people a list names as authors. A project has its users table; a package's test
     * application has only what it is given.
     */
    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }
}
