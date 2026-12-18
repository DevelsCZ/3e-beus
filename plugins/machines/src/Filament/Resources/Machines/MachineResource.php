<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Filament\Resources\Machines;

use BackedEnum;
use Devels\Beus\Machines\Contracts\Models\Machine as MachineContract;
use Devels\Beus\Machines\Filament\Resources\Machines\Pages\ManageMachines;
use Devels\Beus\Machines\Filament\Resources\Machines\Schemas\MachineForm;
use Devels\Beus\Machines\Filament\Resources\Machines\Schemas\MachineTable;
use Devels\Platform\Filament\Concerns\AuthorizesByAbilities;
use Devels\Platform\Filament\LocalizedLabelCase;
use Devels\Platform\Filament\Navigation\NavigationGroup;
use Devels\Platform\Models\ModelResolver;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * The machines in the admin.
 *
 * One screen, edited in a modal: a machine is a name, a type, a photo and its figures,
 * which is not worth three pages. Arranged by dragging, because the order of the site's
 * list is somebody's decision, not the date a machine was typed in.
 *
 * @extends resource<Model>
 */
final class MachineResource extends Resource
{
    use AuthorizesByAbilities;
    use LocalizedLabelCase;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Content;

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getRecordTitle(?Model $record): string
    {
        $name = $record instanceof MachineContract ? $record->name() : '';

        return $name !== '' ? $name : self::getModelLabel();
    }

    /** @return array<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return self::getUrl('index');
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('machines::admin.machines.navigation');
    }

    public static function getModelLabel(): string
    {
        return (string) __('machines::admin.machines.model');
    }

    /** "Vytvořit stroj": the object of a sentence, in Czech the accusative. */
    public static function getAccusativeModelLabel(): string
    {
        return (string) __('machines::admin.machines.model_accusative');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('machines::admin.machines.models');
    }

    /**
     * @return class-string<Model>
     */
    public static function getModel(): string
    {
        return app(ModelResolver::class)->resolve(MachineContract::class);
    }

    public static function form(Schema $schema): Schema
    {
        return MachineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MachineTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageMachines::route('/')];
    }

    public static function abilityPrefix(): string
    {
        return 'machines.machines';
    }

    /**
     * Deleted ones stay findable in the bin.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * The panel's search leaves the bin out: a hit opens the list, where a deleted one is
     * not, and nobody searching expects what they threw away.
     *
     * @return Builder<Model>
     */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->whereNull('deleted_at');
    }
}
