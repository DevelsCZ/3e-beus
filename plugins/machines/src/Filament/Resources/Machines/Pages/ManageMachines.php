<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Filament\Resources\Machines\Pages;

use Devels\Beus\Machines\Filament\Resources\Machines\MachineResource;
use Devels\Beus\Machines\Filament\Resources\Machines\Schemas\MachineForm;
use Devels\Platform\Filament\Tables\Concerns\HasListTable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * One screen for every machine, editing in a modal.
 */
final class ManageMachines extends ManageRecords
{
    use HasListTable;

    protected static string $resource = MachineResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->modalWidth(MachineForm::modalWidth())];
    }
}
