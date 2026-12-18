<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Integrations;

use Devels\Beus\Machines\Machines;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;

/**
 * The machine park, dropped into a page: the machines by group, one of them open with its
 * photo and figures.
 *
 * Lives in this plugin rather than in `rich-content`: the plugin that owns the data owns
 * the block, and the editor never learns that machines exist. The class names nothing from
 * `rich-content` — it extends a Filament base — so it is safe to load whether that plugin is
 * installed or not. The provider registers it through Core's `RichContentBlocks`, which
 * exists only while an editor plugin is on.
 *
 * The block stores nothing: it always shows every active machine, in the order of the
 * admin's list, so a machine added or retired there changes every page that shows it.
 */
final class MachinesBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'machines.park';
    }

    public static function getLabel(): string
    {
        return (string) __('machines::blocks.label');
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action->modalDescription(__('machines::blocks.help'));
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        return View::make('machines::blocks.machines', [
            'groups' => App::make(Machines::class)->grouped(),
        ])->render();
    }

    /**
     * In the editor a line saying what stands there and how many: the whole park with its
     * photos is a page of its own, not something to scroll past while writing.
     *
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return View::make('machines::blocks.preview', [
            'count' => count(App::make(Machines::class)->active()),
        ])->render();
    }
}
