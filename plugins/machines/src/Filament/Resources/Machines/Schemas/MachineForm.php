<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Filament\Resources\Machines\Schemas;

use Devels\Beus\Machines\MachineGroup;
use Devels\Platform\Filament\ContentForm;
use Devels\Platform\Filament\Fields\MediaField;
use Devels\Platform\Filament\Fields\TranslatableField;
use Devels\Platform\Filament\FormLayout;
use Devels\Platform\Filament\PluginSchema;
use Devels\Platform\Media\MediaCollections;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

/**
 * The form for one machine, published as `machines.machine.form`.
 */
final readonly class MachineForm
{
    public const string POINT = 'machines.machine.form';

    /** The most figures one machine lists: the site shows them all side by side. */
    public const int MAX_PARAMETERS = 30;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(
            app(PluginSchema::class)->composeOnly(Component::class, self::POINT, self::base()),
        );
    }

    /**
     * As wide as the modal gets: the figures are rows of two fields side by side.
     */
    public static function modalWidth(): Width
    {
        return FormLayout::modalWidth(9);
    }

    /**
     * What the machine is, its figures, its photo, and where it stands.
     *
     * @return list<Component>
     */
    public static function base(): array
    {
        return [
            ContentForm::section('machine', (string) __('machines::admin.machines.sections.machine'), null, [
                TextInput::make('name')
                    ->label(__('machines::admin.machines.attributes.name'))
                    ->required()
                    ->maxLength(160),
                TranslatableField::make(
                    'type',
                    static fn (string $statePath): Field => TextInput::make($statePath)->maxLength(200),
                    (string) __('machines::admin.machines.attributes.type'),
                )->build(),
                Select::make('group')
                    ->label(__('machines::admin.machines.attributes.group'))
                    ->options(MachineGroup::options())
                    ->default(MachineGroup::Cnc->value)
                    ->selectablePlaceholder(false)
                    ->required(),
            ], columns: 2),
            ContentForm::section('parameters', (string) __('machines::admin.machines.attributes.parameters'), (string) __('machines::admin.machines.helper.parameters'), [
                Repeater::make('parameters')
                    ->hiddenLabel()
                    ->label(__('machines::admin.machines.attributes.parameters'))
                    ->schema([
                        TextInput::make('label')
                            ->label(__('machines::admin.machines.attributes.parameter_label'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('value')
                            ->label(__('machines::admin.machines.attributes.parameter_value'))
                            ->required()
                            ->maxLength(200),
                    ])
                    ->columns(2)
                    ->reorderable()
                    ->maxItems(self::MAX_PARAMETERS)
                    ->addActionLabel(__('machines::admin.machines.actions.add_parameter'))
                    ->defaultItems(0),
            ]),
            ContentForm::section('photo', (string) __('machines::admin.machines.attributes.photo'), null, [
                MediaField::guidance(__('machines::admin.machines.helper.photo_guidance'))->key('main_image_guidance'),
                MediaField::image('main_image', MediaCollections::MAIN_IMAGE)
                    ->hiddenLabel()
                    ->label(__('machines::admin.machines.attributes.photo')),
            ]),
            ContentForm::section('display', (string) __('machines::admin.machines.sections.display'), null, [
                FormLayout::short(TextInput::make('position')
                    ->label(__('machines::admin.machines.attributes.position'))
                    ->integer()
                    ->required()
                    ->minValue(0)
                    ->maxValue(4_294_967_295)
                    ->default(0), Width::ThreeExtraSmall),
                Toggle::make('is_active')
                    ->label(__('machines::admin.machines.attributes.is_active'))
                    ->default(true),
            ], columns: 2),
        ];
    }
}
