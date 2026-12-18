<?php

declare(strict_types=1);

use Devels\Beus\Machines\Contracts\Models\Machine as MachineContract;
use Devels\Beus\Machines\Integrations\MachinesBlock;
use Devels\Beus\Machines\MachineGroup;
use Devels\Beus\Machines\Machines;
use Devels\Beus\Machines\Models\Machine;

/**
 * The machine park as the site shows it: the active machines in the admin's order, by
 * their group, and the editor's block that draws them.
 */

/**
 * @param  list<MachineContract>  $machines
 * @return list<string>
 */
function machineNames(array $machines): array
{
    return array_map(static fn (MachineContract $machine): string => $machine->name(), $machines);
}

it('lists the active machines in the order the admin arranged them', function (): void {
    machine('Second', ['position' => 20]);
    machine('Retired', ['position' => 5, 'is_active' => false]);
    machine('First', ['position' => 10]);

    expect(machineNames(app(Machines::class)->active()))->toBe(['First', 'Second']);
});

it('groups them in the groups\' order, leaving an empty group out', function (): void {
    machine('Lathe', ['group' => MachineGroup::Classic->value, 'position' => 1]);
    machine('Mill', ['group' => MachineGroup::Cnc->value, 'position' => 2]);

    $groups = app(Machines::class)->grouped();

    expect(array_map(static fn (array $entry): MachineGroup => $entry['group'], $groups))->toBe([MachineGroup::Cnc, MachineGroup::Classic])
        ->and(machineNames($groups[0]['machines']))->toBe(['Mill']);

    Machine::query()->where('name', 'Lathe')->update(['is_active' => false]);

    expect(app(Machines::class)->grouped())->toHaveCount(1);
});

it('reads a machine\'s figures, leaving out a row half written', function (): void {
    $machine = machine('Mill', ['parameters' => [
        ['label' => ' Spindle ', 'value' => '12 000 rpm'],
        ['label' => 'Table', 'value' => ''],
        ['label' => null, 'value' => 'x'],
        'not a row',
    ]]);

    expect($machine->parameters())->toBe([['label' => 'Spindle', 'value' => '12 000 rpm']])
        ->and($machine->type())->toBe('Type of Mill')
        ->and($machine->group())->toBe(MachineGroup::Cnc)
        ->and($machine->isActive())->toBeTrue()
        ->and($machine->photoUrl())->toBeNull()
        ->and(MachineGroup::options())->toHaveKeys(['cnc', 'classic']);
});

it('draws every active machine, the first one open and the rest waiting', function (): void {
    $first = machine('Hermle', ['position' => 1, 'parameters' => [['label' => 'Axes', 'value' => '5']]]);
    $second = machine('Lathe', ['position' => 2, 'group' => MachineGroup::Classic->value]);

    $html = MachinesBlock::toHtml([], []);

    expect($html)->toContain('data-block="machines.park"')
        ->toContain('Hermle')
        ->toContain('Lathe')
        ->toContain('Axes')
        ->toContain('id="machine-'.$first->uuid().'"')
        ->toContain('data-machine="'.$second->uuid().'"')
        ->and(substr_count($html, 'x-cloak'))->toBe(1);
});

it('draws nothing at all when no machine is active', function (): void {
    machine('Retired', ['is_active' => false]);

    expect(trim(MachinesBlock::toHtml([], [])))->toBe('');
});

it('says in the editor how many machines the block shows', function (): void {
    machine('One');
    machine('Two');

    expect(MachinesBlock::toPreviewHtml([]))->toContain('2 machines')
        ->and(MachinesBlock::getId())->toBe('machines.park')
        ->and(MachinesBlock::getLabel())->not->toBe('');
});
