<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Colors\Color;

/**
 * The admin's two looks: `ADMIN_THEME=classic` (default) or `modern`.
 *
 * A look is three things that have to change together — the stylesheet the build compiled,
 * the font the panel loads and the palette Filament derives its shades from — so they live
 * in one place rather than as three settings somebody could mix.
 */
enum AdminTheme: string
{
    case Classic = 'classic';
    case Modern = 'modern';

    /**
     * The one `config/app.php` names, or classic for anything it does not know: a typo in
     * `.env` must not leave the admin without a stylesheet.
     */
    public static function configured(): self
    {
        $configured = config('platform.admin.theme');

        return is_string($configured) ? self::tryFrom(strtolower(trim($configured))) ?? self::Classic : self::Classic;
    }

    /**
     * The Vite entry point the build compiles for this look.
     */
    public function viteTheme(): string
    {
        return 'resources/css/filament/admin/themes/'.$this->value.'.css';
    }

    /**
     * The family the panel names, served from this site and never from a font CDN: Inter
     * comes with Filament (`filament:assets` publishes it), Geist with this project's build
     * (`@fontsource-variable/geist`, imported by the modern stylesheet). Both are variable
     * fonts, hence the names.
     */
    public function font(): string
    {
        return match ($this) {
            self::Classic => 'Inter Variable',
            self::Modern => 'Geist Variable',
        };
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function colors(): array
    {
        return match ($this) {
            self::Classic => [
                'primary' => [
                    50 => '#eff6ff',
                    100 => '#dbeafe',
                    200 => '#bfdbfe',
                    300 => '#93c5fd',
                    400 => '#60a5fa',
                    500 => '#3b82f6',
                    600 => '#2563eb',
                    700 => '#1d4ed8',
                    800 => '#1e40af',
                    900 => '#1e3a8a',
                    950 => '#172554',
                ],
            ],
            self::Modern => [
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ],
        };
    }
}
