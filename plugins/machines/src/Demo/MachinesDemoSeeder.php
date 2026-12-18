<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Demo;

use Devels\Platform\Demo\DemoSeeder;

/**
 * This plugin's demo data: what its screens and its part of the website look like before
 * anybody wrote anything.
 *
 * It runs while the plugin is enabled and the project seeds demo data (locally, unless
 * `SEED_DEMO_DATA` says otherwise), after the demos of the plugins this one requires. A
 * project changes it by copying it: `php artisan platform:publish-demo machines`.
 *
 * Write the records through the plugin's models and find each by a key that does not
 * change, so a second run changes nothing. Use nothing from this namespace — the copy lives
 * in the project's. See Core's docs/plugins/demo-data.md.
 */
final class MachinesDemoSeeder extends DemoSeeder
{
    /**
     * Nothing: the machine park is the client's real data, which the project seeds in every
     * environment (`database/seeders/Project/MachinesSeeder.php`). Demo machines beside them
     * would show on the site as machines the toolroom does not have.
     */
    public function run(): void
    {
        //
    }
}
