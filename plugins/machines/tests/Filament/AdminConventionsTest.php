<?php

declare(strict_types=1);

use Devels\Platform\Testing\ResourceConventions;

/**
 * The admin's conventions on every resource of the plugin: deleted records kept out of the
 * panel's search, a search hit with somewhere to go, a row's actions in its menu.
 */
it('follows the admin conventions on every resource', function (): void {
    expect(ResourceConventions::violations(dirname(__DIR__, 2).'/src', 'Devels\\Beus\\Machines'))->toBe([]);
});
