<?php

declare(strict_types=1);

use Devels\Beus\Machines\Models\Machine;
use Devels\Beus\Machines\Tests\DisabledPluginTestCase;
use Devels\Beus\Machines\Tests\FilamentTestCase;
use Devels\Beus\Machines\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

// The suites need more than PHP's 128M default, the arch analysis most of all: at least
// 512M, then. A higher limit the developer set, or none (-1), is kept.
if (ini_get('memory_limit') !== '-1' && ini_parse_quantity(ini_get('memory_limit')) < ini_parse_quantity('512M')) {
    ini_set('memory_limit', '512M');
}

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

// Whether a plugin is enabled is decided while providers register, before any hook could
// run. A separate directory is the only way to boot the application the other way round.
pest()->extend(DisabledPluginTestCase::class)->use(RefreshDatabase::class)->in('Disabled');

// The same plugin with an admin panel in it. Filament is booted only here: a screen needs
// a panel.
pest()->extend(FilamentTestCase::class)->use(RefreshDatabase::class)->in('Filament');

/**
 * One machine, kept here because several files ask for one: a helper defined inside a test
 * file exists only in the process that happened to load that file, and tests run in
 * parallel processes.
 *
 * @param  array<string, mixed>  $attributes
 */
function machine(string $name, array $attributes = []): Machine
{
    $machine = new Machine;
    $machine->forceFill(['name' => $name, 'type' => ['en' => 'Type of '.$name]] + $attributes)->save();

    return $machine;
}
