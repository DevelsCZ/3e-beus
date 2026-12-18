<?php

declare(strict_types=1);

namespace Database\Seeders\Project;

use Devels\Beus\Machines\Contracts\Models\Machine;
use Devels\Platform\Seeding\ProjectDataSeeder;

/**
 * The fourteen machines of the toolroom, with their photos and parameters, from
 * `database/data/machines.json` and the pictures in `database/data/machines/`, found by
 * name and listed in the order the file gives.
 */
final class MachinesSeeder extends ProjectDataSeeder
{
    public function run(): void
    {
        if (! $this->pluginEnabled('machines')) {
            return;
        }

        foreach ($this->data('machines') as $index => $machine) {
            if (! is_array($machine) || ! is_string($machine['name'] ?? null)) {
                continue;
            }

            $record = $this->record(Machine::class, ['name' => $machine['name']], [
                'type' => $this->translations(is_string($machine['type'] ?? null) ? ['cs' => $machine['type']] : []),
                'group' => $machine['group'],
                'parameters' => array_values(is_array($machine['parameters'] ?? null) ? $machine['parameters'] : []),
                'position' => ((int) $index + 1) * 10,
                'is_active' => true,
            ]);

            if (is_string($machine['image'] ?? null)) {
                $this->image($record, 'machines/'.$machine['image']);
            }
        }
    }
}
