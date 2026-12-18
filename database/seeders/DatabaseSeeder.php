<?php

declare(strict_types=1);

namespace Database\Seeders;

use Devels\Platform\Demo\DemoSeeders;
use Illuminate\Database\Seeder;

/**
 * What `php artisan migrate --seed` leaves behind, in three layers.
 *
 * What every installation needs runs every time: the site's name, the reference's three
 * roles (`super_admin` holding everything, `admin` everything but the sensitive,
 * `authenticated` nothing and given on registration), the super admin named in `.env`
 * (`SUPER_ADMIN_*`), the legal pages, the countries, and the two menus a theme renders.
 *
 * Then the project's own data (`ProjectSeeder`): what the client handed over, in every
 * environment, production included — the content `site:reset` puts back on each reset
 * until the site is launched.
 *
 * Then demo data (`DemoContentSeeder`): the plugins' demos and the project's showcase,
 * where the project seeds it — locally, unless `SEED_DEMO_DATA` says otherwise; a staging
 * site may switch it on, production never: the demo seeder refuses it there.
 *
 * Menus go last on purpose: they link to pages, and a link to a page that does not exist
 * yet is dropped rather than seeded. Every seeder here finds before it creates, so running
 * this twice adds nothing, and the super admin's password stays what it was.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(DemoSeeders $demo): void
    {
        $this->call([
            BrandingSeeder::class,
            AccessSeeder::class,
            AdminUserSeeder::class,
            SystemPagesSeeder::class,
            GeographySeeder::class,
            ProjectSeeder::class,
        ]);

        if ($demo->enabled()) {
            $this->call(DemoContentSeeder::class);
        }

        $this->call(MenuSeeder::class);
    }
}
