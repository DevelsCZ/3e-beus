<?php

declare(strict_types=1);

namespace Devels\Beus\Machines;

use Devels\Beus\Machines\Contracts\Models\Machine as MachineContract;
use Devels\Beus\Machines\Filament\Resources\Machines\Schemas\MachineForm;
use Devels\Beus\Machines\Filament\Resources\Machines\Schemas\MachineTable;
use Devels\Beus\Machines\Integrations\MachinesBlock;
use Devels\Beus\Machines\Models\Machine;
use Devels\Platform\Extension\ExtensionSource;
use Devels\Platform\Filament\PluginSchema;
use Devels\Platform\Filament\RichContentBlocks;
use Devels\Platform\I18n\TranslatableModels;
use Devels\Platform\Models\ModelResolver;
use Devels\Platform\Plugin\PluginId;
use Devels\Platform\Plugin\PluginServiceProvider;
use Filament\Actions\Action;
use Filament\Schemas\Components\Component;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;

/**
 * This plugin's entrypoint.
 *
 * Requires nothing and knows about no other plugin; the editor block is an optional
 * integration, registered only when an editor resolves Core's `RichContentBlocks`.
 */
final class MachinesServiceProvider extends PluginServiceProvider
{
    public function pluginId(): PluginId
    {
        return PluginId::fromString('machines');
    }

    /**
     * Declarations. True for an installed plugin whether or not it is enabled.
     */
    protected function registerAlways(): void
    {
        $this->mergePluginConfig(__DIR__.'/../config/machines.php', 'machines', new MachinesConfigSchema);
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->app->afterResolving(ModelResolver::class, function (ModelResolver $resolver): void {
            $resolver->bind(MachineContract::class, Machine::class, 'machines.models.machine');
        });

        // Asking for the service while the plugin is off says so, instead of handing back
        // an autowired one that lists machines nobody switched on.
        $this->declareEnabledOnly(Machines::class);
    }

    /**
     * Functionality. Only while the plugin is on.
     */
    protected function registerWhenEnabled(): void
    {
        $this->app->singleton(Machines::class, fn (): Machines => new Machines(
            $this->app->make(ModelResolver::class),
        ));
    }

    /**
     * Infrastructure the admin reads whether the plugin is on or not.
     */
    protected function bootAlways(): void
    {
        // Every word the admin shows for this plugin, under its own namespace — including
        // the names of its permissions, which a role form lists while the plugin is off.
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'machines');
    }

    protected function bootWhenEnabled(): void
    {
        // Counted on the settings screen before the default language changes.
        $this->app->make(TranslatableModels::class)->register(MachineContract::class, 'machines::admin.machines.models');

        $this->publishes([
            __DIR__.'/../config/machines.php' => $this->app->configPath('machines.php'),
        ], 'machines-config');

        // The platform replaces this namespace at boot with the full project → theme →
        // plugin order. Registering it here is what makes the plugin work on its own — in
        // its own test suite, and before discovery has run.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'machines');

        $schema = $this->app->make(PluginSchema::class);
        $schema->publish(MachineForm::POINT, ExtensionSource::plugin('machines'), MachineForm::base(...), 'Machine form', Component::class);
        $schema->publish(MachineTable::POINT, ExtensionSource::plugin('machines'), MachineTable::base(...), 'Machine table columns', Column::class);
        $schema->publish(MachineTable::FILTERS, ExtensionSource::plugin('machines'), MachineTable::filters(...), 'Machine table filters', BaseFilter::class);
        $schema->publish(MachineTable::RECORD_ACTIONS, ExtensionSource::plugin('machines'), MachineTable::recordActions(...), 'Machine table record actions', Action::class);
        $schema->publish(MachineTable::TOOLBAR_ACTIONS, ExtensionSource::plugin('machines'), MachineTable::toolbarActions(...), 'Machine table toolbar actions', Action::class);

        // The editor's block, through Core's interface: the plugin providing the editor binds
        // it while it is switched on. Without one nothing resolves it, this registers nothing,
        // and the plugin is exactly what it was.
        $this->callAfterResolving(RichContentBlocks::class,
            static fn (RichContentBlocks $blocks) => $blocks->register(MachinesBlock::class));
    }
}
