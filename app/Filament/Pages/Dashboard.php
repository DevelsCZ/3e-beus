<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use Devels\Platform\Filament\Dashboard\DashboardLayout;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Override;

/**
 * The first screen after login.
 *
 * The project's page on the platform's grid (`DashboardLayout::GRID`): thirty columns on a
 * wide screen, so a widget can take a half, a third or the whole
 * row, and the widths plugins ask for mean the same here as everywhere. What is
 * on it is not decided here — every plugin registers its own widgets while it is enabled,
 * and Core's row of numbers at the top is filled by whichever of them own a table.
 */
final class Dashboard extends BaseDashboard
{
    /**
     * @return array<string, string>
     */
    #[Override]
    public function getExtraBodyAttributes(): array
    {
        return ['class' => 'admin-dashboard'];
    }

    /**
     * A word for somebody whose role shows no widget: an empty page under
     * "Dashboard" read like something had failed to load.
     */
    #[Override]
    public function getSubheading(): string|Htmlable|null
    {
        return $this->getVisibleWidgets() === []
            ? (string) __('There is nothing here for your role yet. The menu has everything you can work with.')
            : parent::getSubheading();
    }

    /**
     * The platform's grid, so a plugin's `DashboardLayout::half()` is half of this page.
     *
     * @return array<string, int>
     */
    #[Override]
    public function getColumns(): array
    {
        return DashboardLayout::GRID;
    }
}
