<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Filament\Resources\Machines\Schemas;

use Devels\Beus\Machines\Contracts\Models\Machine as MachineContract;
use Devels\Beus\Machines\Filament\Resources\Machines\MachineResource;
use Devels\Beus\Machines\MachineGroup;
use Devels\Platform\Filament\PluginSchema;
use Devels\Platform\Filament\Tables\PlatformColumns;
use Devels\Platform\Filament\Tables\RecordActions;
use Filament\Actions\Action;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The listing of machines, published as `machines.machine.table.columns`.
 */
final readonly class MachineTable
{
    public const string POINT = 'machines.machine.table.columns';

    public const string FILTERS = 'machines.machine.table.filters';

    public const string RECORD_ACTIONS = 'machines.machine.table.record-actions';

    public const string TOOLBAR_ACTIONS = 'machines.machine.table.toolbar-actions';

    /** @return list<BaseFilter> */
    public static function filters(): array
    {
        return [
            TrashedFilter::make(),
            SelectFilter::make('group')
                ->label(__('machines::admin.machines.attributes.group'))
                ->options(MachineGroup::options()),
            TernaryFilter::make('is_active')->label(__('machines::admin.machines.attributes.is_active')),
            ...PlatformColumns::authorFilters(),
        ];
    }

    /** @return list<Action> */
    public static function recordActions(): array
    {
        return [...RecordActions::standard(MachineResource::class, MachineForm::modalWidth()), ...RecordActions::trash(MachineResource::class)];
    }

    /** @return list<Action> */
    public static function toolbarActions(): array
    {
        return [...RecordActions::activationSelected(MachineResource::class), RecordActions::deleteSelected(MachineResource::class), ...RecordActions::trashSelected(MachineResource::class)];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->recordActions(RecordActions::menu(app(PluginSchema::class)->composeOnly(Action::class, self::RECORD_ACTIONS, self::recordActions())))
            ->filters(app(PluginSchema::class)->composeOnly(BaseFilter::class, self::FILTERS, self::filters()))
            ->toolbarActions(RecordActions::bulkMenu(app(PluginSchema::class)->composeOnly(Action::class, self::TOOLBAR_ACTIONS, self::toolbarActions())))
            ->columns(app(PluginSchema::class)->composeOnly(Column::class, self::POINT, self::base()))
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('media'))
            ->defaultSort('position')
            ->reorderable('position');
    }

    /**
     * @return list<Column>
     */
    public static function base(): array
    {
        return [
            PlatformColumns::id(),
            PlatformColumns::mainImage(),
            TextColumn::make('name')
                ->label(__('machines::admin.machines.attributes.name'))
                ->searchable()
                ->sortable(),
            PlatformColumns::translated('type', (string) __('machines::admin.machines.attributes.type'))
                ->placeholder('—'),
            TextColumn::make('group')
                ->label(__('machines::admin.machines.attributes.group'))
                ->badge()
                ->formatStateUsing(static fn (mixed $state): string => is_string($state) ? (MachineGroup::tryFrom($state)?->label() ?? $state) : '—'),
            TextColumn::make('parameters_count')
                ->label(__('machines::admin.machines.attributes.parameters_count'))
                ->state(static fn (Model $record): int => $record instanceof MachineContract ? count($record->parameters()) : 0)
                ->toggleable(),
            IconColumn::make('is_active')
                ->label(__('machines::admin.machines.attributes.is_active'))
                ->boolean(),
            ...PlatformColumns::authors(),
            ...PlatformColumns::timestamps(),
        ];
    }
}
