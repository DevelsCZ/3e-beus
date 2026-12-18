<?php

declare(strict_types=1);

use Devels\Beus\Machines\Demo\MachinesDemoSeeder;
use Devels\Platform\Testing\DemoSeederAssertions;

/**
 * The plugin's demo data. Once the seeder writes something, check that a second run
 * changes nothing:
 *
 *     DemoSeederAssertions::assertRepeatable(MachinesDemoSeeder::class, fn (): array => [...counts]);
 */
it('can be copied into a project', function (): void {
    DemoSeederAssertions::assertCopyable(MachinesDemoSeeder::class);
});
