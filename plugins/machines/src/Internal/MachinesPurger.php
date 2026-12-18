<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Internal;

use Devels\Platform\Plugin\Lifecycle\TablePurger;

/**
 * Deletes everything this plugin owns.
 *
 * Reached only from `plugin:purge`, which refuses to run on an enabled plugin and requires
 * `--force`. Nothing in disabling or uninstalling comes near it.
 */
final readonly class MachinesPurger extends TablePurger
{
    /**
     * The tables this plugin owns, dependents first so foreign keys come apart cleanly.
     *
     * List each table as its migration creates it.
     */
    protected function tables(): array
    {
        return ['machines'];
    }
}
