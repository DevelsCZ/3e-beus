<?php

declare(strict_types=1);

/**
 * Tells the analyser what the platform tells the runtime.
 *
 * A plugin's views are reached through a namespace the platform registers while it works
 * out the project → theme → plugin view order. Static analysis boots a bare Testbench
 * application with no platform in it, so every `machines::` view would look like a view
 * that does not exist, and Larastan's `view-string` check would reject any mailable or
 * rendered view this package has.
 *
 * This is the same statement, made to the only other thing that needs to hear it. It is
 * not a way around the check: a typo in a view name still fails, because the directory
 * registered here is the real one.
 */

use Illuminate\Container\Container;
use Illuminate\Contracts\View\Factory;

$container = Container::getInstance();

if ($container->bound(Factory::class)) {
    $container->make(Factory::class)->addNamespace('machines', __DIR__.'/../resources/views');
}
