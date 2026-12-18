<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Filament;

use Devels\Beus\Machines\Filament\Resources\Machines\MachineResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * This plugin's admin, found through the manifest.
 */
final class MachinesPanelPlugin implements Plugin
{
    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'beus-machines';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([MachineResource::class]);
    }

    public function boot(Panel $panel): void {}
}
