<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Tests;

/**
 * The application as it looks with the plugin installed but switched off.
 *
 * Installed and never prepared is where a plugin starts, so this is the state a package
 * arrives in — not a broken one to be recovered from.
 */
abstract class DisabledPluginTestCase extends TestCase
{
    protected bool $pluginEnabled = false;
}
