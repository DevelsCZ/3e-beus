<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The project's own data: what the client handed over — their pages, products, people,
 * questions — seeded in every environment, production included.
 *
 * Empty in a new project. Add a seeder per kind of content under `database/seeders/Project/`,
 * extending `Devels\Platform\Seeding\ProjectDataSeeder`, put its data in `database/data/`
 * (JSON, or a PHP file returning an array, and the pictures beside it), and list it below.
 * Each finds its records by a key that does not change and creates only what is missing,
 * so the site can be seeded again — and `site:reset` run — as often as the launch needs.
 *
 * Demo data does not belong here: it is the plugins' and `DemoContentSeeder`'s, and never
 * reaches production. See Core's docs/new-project.md.
 */
final class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Project\TeamSeeder::class,
        ]);
    }
}
