<?php

declare(strict_types=1);

use Devels\Beus\Machines\Acl\MachinesPermissions;
use Devels\Beus\Machines\Filament\Resources\Machines\Pages\ManageMachines;
use Devels\Beus\Machines\Models\Machine;
use Filament\Facades\Filament;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/**
 * The one screen the machine park is kept on, mounted through Livewire the way the panel
 * mounts it, with an administrator signed in and the abilities the screen asks for granted
 * one by one.
 */
beforeEach(function (): void {
    config()->set('platform.locales', ['guest' => ['cs']]);
    config()->set('app.locale', 'cs');
    app()->setLocale('cs');

    Filament::setCurrentPanel(Filament::getPanel('probe'));
    Pest\Laravel\actingAs(new GenericUser(['id' => 1, 'name' => 'Admin']));
});

/**
 * Grants exactly the abilities named and refuses every other declared one. No argument
 * grants every one the plugin declares.
 *
 * @param  list<string>|null  $abilities
 */
function grantMachines(?array $abilities = null): void
{
    foreach (new MachinesPermissions()->definitions() as $definition) {
        $granted = $abilities === null || in_array(substr($definition->name, strlen('machines.machines.')), $abilities, true);
        Gate::define($definition->name, static fn (): bool => $granted);
    }
}

it('lists the machines to somebody who may view them, in the order they were arranged', function (): void {
    grantMachines(['view-any', 'view']);
    $second = machine('SV 18', ['position' => 2]);
    $first = machine('Hermle C50', ['position' => 1, 'parameters' => [['label' => 'Osy', 'value' => '5']]]);

    Livewire::test(ManageMachines::class)
        ->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->assertSee('Hermle C50');
});

it('keeps the screen shut to somebody who may not view the machines', function (): void {
    grantMachines([]);

    Livewire::test(ManageMachines::class)->assertForbidden();
});

it('offers adding a machine only to whoever may create', function (): void {
    grantMachines(['view-any', 'view']);

    Livewire::test(ManageMachines::class)->assertActionHidden('create');

    grantMachines();

    Livewire::test(ManageMachines::class)->assertActionVisible('create');
});

it('adds a machine with its figures from the screen\'s modal', function (): void {
    grantMachines();

    Livewire::test(ManageMachines::class)
        ->callAction('create', data: [
            'name' => 'Hermle C50',
            'type' => ['cs' => 'CNC 5osé frézovací centrum'],
            'group' => 'cnc',
            'parameters' => [['label' => 'Osy', 'value' => '5']],
            'is_active' => true,
        ])
        ->assertHasNoFormErrors();

    $machine = Machine::query()->sole();

    expect($machine->name())->toBe('Hermle C50')
        ->and($machine->type('cs'))->toBe('CNC 5osé frézovací centrum')
        ->and($machine->parameters())->toBe([['label' => 'Osy', 'value' => '5']]);
});

it('refuses a machine without a name', function (): void {
    grantMachines();

    Livewire::test(ManageMachines::class)
        ->callAction('create', data: ['name' => ''])
        ->assertHasFormErrors(['name' => 'required']);

    expect(Machine::query()->count())->toBe(0);
});

it('edits a machine in the row\'s modal', function (): void {
    grantMachines();
    $machine = machine('Hermle');

    Livewire::test(ManageMachines::class)
        ->callTableAction('edit', $machine, data: ['name' => 'Hermle C50', 'group' => 'classic'])
        ->assertHasNoTableActionErrors();

    expect($machine->refresh()->name())->toBe('Hermle C50')
        ->and($machine->group()->value)->toBe('classic');
});
