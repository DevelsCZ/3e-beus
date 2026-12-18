<?php

declare(strict_types=1);

namespace Devels\Beus\Machines;

use Devels\Beus\Machines\Contracts\Models\Machine as MachineContract;
use Devels\Platform\Models\ModelResolver;

/**
 * What this plugin offers the rest of the application.
 *
 * Only reachable while the plugin is enabled — see the provider.
 *
 * @api
 */
final readonly class Machines
{
    /** @internal */
    public function __construct(private ModelResolver $models) {}

    /**
     * The active machines, in the order somebody arranged them, with their photos.
     *
     * The photos come in the same breath — one query for the machines and one for all their
     * media. A view asking each one for its picture would otherwise query once per machine,
     * and throw under `Model::shouldBeStrict()`.
     *
     * @return list<MachineContract>
     */
    public function active(): array
    {
        $model = $this->models->resolve(MachineContract::class);

        $machines = [];

        foreach ($model::query()->with('media')->where('is_active', true)->orderBy('position')->orderBy('id')->get() as $machine) {
            if ($machine instanceof MachineContract) {
                $machines[] = $machine;
            }
        }

        return $machines;
    }

    /**
     * The active machines by the list they stand in, every group in its order, an empty
     * group left out.
     *
     * @return list<array{group: MachineGroup, machines: list<MachineContract>}>
     */
    public function grouped(): array
    {
        $active = $this->active();
        $groups = [];

        foreach (MachineGroup::cases() as $group) {
            $machines = array_values(array_filter($active, static fn (MachineContract $machine): bool => $machine->group() === $group));

            if ($machines !== []) {
                $groups[] = ['group' => $group, 'machines' => $machines];
            }
        }

        return $groups;
    }
}
