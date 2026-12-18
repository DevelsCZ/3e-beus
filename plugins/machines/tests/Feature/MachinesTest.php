<?php

declare(strict_types=1);

use Devels\Beus\Machines\Acl\MachinesPermissions;
use Devels\Beus\Machines\Internal\MachinesPurger;
use Devels\Beus\Machines\MachinesServiceProvider;
use Devels\Platform\Acl\PermissionDefinition;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\FileViewFinder;

/**
 * What this plugin does once it is switched on.
 *
 * These are the checks every plugin starts with. Keep them as the plugin grows, and add a
 * file per thing it does next to this one.
 */
it('boots with its configuration, views and translations', function (): void {
    $views = app('view')->getFinder();

    expect(app()->getProviders(MachinesServiceProvider::class))->not->toBeEmpty()
        ->and(config('machines'))->toBeArray()
        ->and($views instanceof FileViewFinder ? $views->getHints() : [])->toHaveKey('machines')
        ->and(app('translator')->getLoader()->namespaces())->toHaveKey('machines');
});

it('declares its permissions under its own id, so the catalogue can tell whose they are', function (): void {
    $plugins = array_map(
        static fn (PermissionDefinition $definition): string => $definition->pluginId(),
        new MachinesPermissions()->definitions(),
    );

    expect(array_values(array_unique($plugins)))->toBe(['machines']);
});

it('leaves none of its tables behind when purged', function (): void {
    // List every table this plugin creates here as well as in the purger.
    $tables = ['machines'];

    app(MachinesPurger::class)->purge();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }
});
