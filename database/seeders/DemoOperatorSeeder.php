<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Platform\Settings\Settings;
use Devels\Platform\Site\OperatorSettings;
use Illuminate\Database\Seeder;

/**
 * Who runs the demo site: a made-up company, so the documents and the privacy page have a
 * seller to name. Demo content, local only, like the rest of
 * `DemoContentSeeder`.
 *
 * Without it the demo invoice named "Starter Kit" with no address and no company number —
 * a document no shop could send. The reference left the operator empty too.
 *
 * Invented, and recognisably so: the company ID is the sequence 1–7 with its check digit,
 * the mail domain is `example.com`. Only fields nobody has filled in are written, so an
 * administrator's own details survive a second run.
 */
final class DemoOperatorSeeder extends Seeder
{
    use SeedsPlatformContent;

    /**
     * Not a VAT payer — the default the documents already print as "Neplátce DPH".
     *
     * @var array<string, string>
     */
    private const array OPERATOR = [
        'type' => 'Organization',
        'name' => 'Starter Kit Demo s.r.o.',
        'legal_name' => 'Starter Kit Demo s.r.o.',
        'company_id' => '12345679',
        // The section and insert, and the court by its name: one text the footer, the mails
        // and the documents print after a label in the reader's language. "Vedená u" would
        // have left a Czech sentence on the English and German pages.
        'registry_entry' => 'C 123456, Městský soud v Praze',
        'street' => 'Vinohradská 1234/56',
        'city' => 'Praha 2',
        'postal_code' => '120 00',
        'country_code' => 'CZ',
        'email' => 'obchod@example.com',
        'phone' => '+420 222 333 444',
    ];

    public function run(): void
    {
        $settings = app(Settings::class);

        foreach (self::OPERATOR as $key => $value) {
            $current = $settings->get(OperatorSettings::GROUP, $key);

            if (is_string($current) && trim($current) !== '') {
                continue;
            }

            $settings->set(OperatorSettings::GROUP, $key, $value);
        }
    }
}
