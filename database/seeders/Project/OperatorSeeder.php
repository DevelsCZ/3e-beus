<?php

declare(strict_types=1);

namespace Database\Seeders\Project;

use Devels\Platform\Seeding\ProjectDataSeeder;
use Devels\Platform\Settings\Settings;
use Devels\Platform\Site\OperatorSettings;

/**
 * Who runs the site — Settings → Operator — from `database/data/operator.json`: the header,
 * the footer, the inquiry's contact column and the privacy policy all read it.
 *
 * Only fields nobody has filled in are written, so what an administrator changed stays.
 */
final class OperatorSeeder extends ProjectDataSeeder
{
    public function run(): void
    {
        $settings = app(Settings::class);

        foreach ($this->data('operator') as $key => $value) {
            $current = $settings->get(OperatorSettings::GROUP, (string) $key);

            if (! is_string($value) || (is_string($current) && trim($current) !== '')) {
                continue;
            }

            $settings->set(OperatorSettings::GROUP, (string) $key, $value);
        }
    }
}
