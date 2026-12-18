<?php

declare(strict_types=1);

namespace Devels\Beus\Machines;

use Devels\Platform\Config\ConfigSchema;
use Devels\Platform\Config\MergeStrategy;

/**
 * How a project's `config/machines.php` combines with this plugin's own.
 *
 * Without a strategy a key is replaced wholesale, which is right for a scalar and wrong
 * for a map: a project naming one model would drop every other binding the plugin
 * declares, including ones added in a later release. Say `MergeMap` for anything a
 * project extends rather than replaces.
 */
final readonly class MachinesConfigSchema implements ConfigSchema
{
    public function strategy(): array
    {
        return ['models' => MergeStrategy::MergeMap];
    }
}
