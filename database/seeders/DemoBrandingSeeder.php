<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Platform\Branding\BrandingSettings;
use Devels\Platform\Settings\Settings;
use Devels\Platform\Settings\SettingType;
use Devels\Platform\Uploads\Uploads;
use Illuminate\Database\Seeder;

/**
 * What the demo site says about itself: a logo in the header, a line under its name, and
 * the made-up company of `DemoOperatorSeeder` in the copyright line. Demo content, local
 * only, like the rest of `DemoContentSeeder`.
 *
 * Every installation is seeded with a name and nothing more (`BrandingSeeder`): the
 * tagline, the holder and the logo are the project's to write. The demo writes them so it
 * looks finished — and so its first-run checklist has nothing left to ask for.
 *
 * The logo is a small picture shipped with the demo (`database/demo/logo.png`), stored at
 * the settings' upload point as an uploaded logo is (`{disk}:{path}`). Only what nobody has
 * set is written, so an administrator's own logo or line survives a second run; a logo
 * whose file is gone is stored again.
 */
final class DemoBrandingSeeder extends Seeder
{
    use SeedsPlatformContent;

    public const string LOGO = 'demo-logo.png';

    /**
     * @var array<string, string>
     */
    private const array TAGLINE = [
        'cs' => 'Firemní web, obsah i e-shop na jednom základu',
        'en' => 'A company site, content and a shop on one foundation',
        'de' => 'Unternehmenswebsite, Inhalte und Shop auf einer Grundlage',
    ];

    /** The company `DemoOperatorSeeder` invents, in every language. */
    private const string HOLDER = 'Starter Kit Demo s.r.o.';

    public function run(): void
    {
        $settings = app(Settings::class);

        if (! $this->isSet($settings->get(BrandingSettings::GROUP, 'tagline'))) {
            $settings->set(BrandingSettings::GROUP, 'tagline', $this->translations(self::TAGLINE));
        }

        if (! $this->isSet($settings->get(BrandingSettings::GROUP, 'copyright'))) {
            $settings->set(BrandingSettings::GROUP, 'copyright', $this->translations(array_fill_keys(array_keys(self::TAGLINE), self::HOLDER)));
        }

        $logo = $settings->get(BrandingSettings::GROUP, 'logo');

        if (! is_string($logo) || Uploads::file(SettingType::IMAGE_POINT, $logo)?->exists() !== true) {
            $stored = Uploads::put(SettingType::IMAGE_POINT, self::LOGO, (string) file_get_contents(database_path('demo/logo.png')));
            $settings->set(BrandingSettings::GROUP, 'logo', $stored->toString());
        }
    }

    private function isSet(mixed $value): bool
    {
        if (is_array($value)) {
            return array_filter($value, static fn (mixed $text): bool => is_string($text) && trim($text) !== '') !== [];
        }

        return is_string($value) && trim($value) !== '';
    }
}
