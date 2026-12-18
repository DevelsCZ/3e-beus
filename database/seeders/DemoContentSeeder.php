<?php

declare(strict_types=1);

namespace Database\Seeders;

use Devels\Platform\Demo\PluginDemoSeeder;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Everything that makes a fresh project look like the original kit did: the reference's
 * demo accounts to log in as, and content on every plugin that is switched on.
 *
 * Two layers. Each plugin brings its own demo data (`PluginDemoSeeder` runs them, the
 * plugins a plugin requires first): the questions, the selling points, the guides, the
 * shop's methods and products. What joins several plugins that do not know each other is
 * the project's, and runs after them, here: the demo accounts and roles of this project,
 * the logo and the line under the site's name, the blog's topics and tags, the pages that
 * link to everything, the custom fields on posts and products, the customers and their
 * orders, the block showcase, the pictures, and the notes in the staff's bell.
 *
 * A plugin's demo changes by copying it into `database/seeders/Demo/`
 * (`php artisan platform:publish-demo <plugin>`), where the copy runs instead; the rest
 * is this project's own and changes here.
 *
 * `DatabaseSeeder` runs this where the project seeds demo data — locally, unless
 * `SEED_DEMO_DATA` says otherwise. It can also be run on purpose anywhere:
 * `php artisan db:seed --class=DemoContentSeeder`. Every seeder in the set skips a plugin
 * that is switched off, and finds before it creates, so a second run changes nothing.
 *
 * Never in production, whatever `SEED_DEMO_DATA` says: the demo's accounts — the admin and
 * the customers — are there to be signed in to by whoever is shown the site. Locally they sign
 * in with `password`; anywhere else (a staging site) with a random password the seed prints
 * once (`ChoosesDemoPasswords`).
 *
 * The demo asks for more memory than PHP's 128M default. Every plugin's demo and the
 * showcase run in one process, beside an application that boots every plugin, and the
 * shop renders a PDF for each paid order; with all of the kit's plugins that is about
 * 130M. So the demo raises the limit to `MEMORY` for itself, never lowering one set
 * higher. The base and the project's data, which run in production too, are seeded before
 * it under whatever limit the machine has.
 */
final class DemoContentSeeder extends Seeder
{
    /** What the demo raises a lower `memory_limit` to. */
    public const string MEMORY = '256M';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data is never seeded in production: its accounts sign in with a known password. Unset SEED_DEMO_DATA, or seed a staging site instead.');
        }

        $limit = self::memoryLimitFor(ini_get('memory_limit'));

        if ($limit !== null) {
            ini_set('memory_limit', $limit);
        }

        $this->call([
            DemoAdminSeeder::class,
            DemoOperatorSeeder::class,
            // The logo, the tagline and the copyright line, naming the operator above.
            DemoBrandingSeeder::class,
            // Each plugin's own, dependencies first.
            PluginDemoSeeder::class,
            // Joins the blog's guides and the taxonomy.
            DemoTaxonomySeeder::class,
            // Links to the guides, the selling points and the contact form.
            DemoPagesSeeder::class,
            // The demo shop's own privacy and cookie policies, in place of the samples.
            DemoPoliciesSeeder::class,
            // After the posts, post types and products whose records it gives values.
            DemoCustomFieldsSeeder::class,
            // After the products they buy.
            DemoCustomersSeeder::class,
            DemoOrdersSeeder::class,
            // Last of the content: its "latest" blocks list the posts and products above.
            DemoBlocksSeeder::class,
            // Last, once everything it draws for exists.
            DemoImagesSeeder::class,
            // After the orders and messages it tells the staff about.
            DemoNotificationsSeeder::class,
        ]);
    }

    /**
     * The `memory_limit` the demo runs under when `$current` is less than it needs; null
     * when it is enough already, unlimited (`-1`) or unreadable.
     */
    public static function memoryLimitFor(string $current): ?string
    {
        if ($current === '' || $current === '-1') {
            return null;
        }

        return ini_parse_quantity($current) < ini_parse_quantity(self::MEMORY) ? self::MEMORY : null;
    }
}
