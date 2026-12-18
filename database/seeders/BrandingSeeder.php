<?php

declare(strict_types=1);

namespace Database\Seeders;

use Devels\Platform\Branding\BrandingSettings;
use Devels\Platform\Settings\Settings;
use Illuminate\Database\Seeder;

/**
 * Names the site. Runs always; needs no plugin.
 *
 * Only where nothing has named it yet. An administrator who typed a name in the settings
 * screen, or a deployment that stamped one through `SITE_NAME`, knows better than a
 * seeder does — so both are checked first and left alone.
 *
 * The name and nothing else. A tagline is the project's own sentence and stays empty until
 * somebody writes it — the theme leaves its place out meanwhile — and the copyright line
 * names the site itself until the settings name a holder (`Branding::copyright()`), linked
 * nowhere. The demo writes its own (`DemoBrandingSeeder`).
 */
final class BrandingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = app(Settings::class);

        if ($this->isSet($settings->get(BrandingSettings::GROUP, 'site_name'))
            || $this->isSet(config('platform.branding.site_name'))) {
            return;
        }

        $settings->set(BrandingSettings::GROUP, 'site_name', 'Starter Kit');
    }

    private function isSet(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
