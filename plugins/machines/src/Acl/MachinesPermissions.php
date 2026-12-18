<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Acl;

use Devels\Beus\Machines\Models\Machine;
use Devels\Platform\Acl\PermissionProvider;
use Devels\Platform\Acl\ResourcePermissions;

/**
 * The permissions this plugin owns.
 *
 * Registering them grants them to nobody. An administrator decides who gets what.
 *
 * Machines go to a bin and are arranged by dragging, so both are declared.
 */
final readonly class MachinesPermissions implements PermissionProvider
{
    public function definitions(): array
    {
        return ResourcePermissions::for('machines.machines', 'Machines', Machine::class)
            ->reorderable()
            ->definitions();
    }
}
