<?php

declare(strict_types=1);

use Devels\Platform\Support\ProjectDefaults;

/*
|--------------------------------------------------------------------------
| Bootstrap defaults from the project manifest
|--------------------------------------------------------------------------
|
| `.starter-kit.json` records which theme and which plugins a fresh install
| should start with. Reading it here is what makes those values real: they
| become the bottom layer of state resolution, used until the platform's own
| tables exist and take over. Editing the manifest by hand is fine; changing
| state at runtime is what `theme:activate` and `plugin:enable` are for.
|
*/

$project = ProjectDefaults::for(dirname(__DIR__));

return [

    'vendor_path' => null,

    // Project-owned Vite inputs, checked alongside package declarations by the doctor.
    'assets' => [
        'entrypoints' => [
            'resources/css/app.css',
            'resources/js/app.js',
            'resources/css/filament/admin/themes/classic.css',
            'resources/css/filament/admin/themes/modern.css',
        ],
    ],

    'theme' => env('PLATFORM_THEME', $project->theme()),

    'plugins' => $project->plugins(),

    /*
    |--------------------------------------------------------------------------
    | The administration
    |--------------------------------------------------------------------------
    |
    | `theme` is the admin's look: `classic` (blue, Inter) or `modern` (Indigo
    | on Slate, Geist, light topbar and sidebar). Both are compiled by
    | `npm run build`, so switching is a line in `.env`. See
    | `App\Enums\AdminTheme`.
    |
    | `login_captcha` names a provider from the captcha plugin — `turnstile`
    | or `hcaptcha` — shown on the admin's sign-in page. Empty, the plugin
    | off, or a provider without keys: no challenge, since a broken one locks
    | out the people who would fix it. `platform:doctor` says when a named one
    | is not usable.
    |
    | `modals.overrides` opens one dialog, a screen's or a plugin's other than
    | `ADMIN_MODALS` says: by its key or its action's class, `slide-over` or
    | `modal` — `'blog.posts.edit' => 'modal'`, `'shop' => 'modal'`,
    | `'blog.blocks.latest-posts' => 'modal'`,
    | `Filament\Actions\ExportAction::class => 'modal'`. The rule for whole
    | groups of them is `ModalPresentation::resolveUsing()` in a provider.
    |
    */

    'admin' => [
        'theme' => env('ADMIN_THEME', 'classic'),
        'login_captcha' => env('ADMIN_LOGIN_CAPTCHA', ''),
        'modals' => [
            'overrides' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache directory
    |--------------------------------------------------------------------------
    |
    | Where `platform:cache` writes. Defaults to bootstrap/cache, alongside
    | Laravel's own compiled configuration. The test suite points it somewhere
    | of its own: a warm cache built from a developer's database would
    | otherwise decide which plugins the tests see, and the suite would pass
    | or fail depending on whether anyone had run `platform:cache` lately.
    |
    */

    'cache_path' => env('PLATFORM_CACHE_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | `guest` is what the site can speak to its visitors: each one gets routes,
    | a path prefix once there are two (the root redirects to the default) and
    | an input on every translatable attribute in the admin. Which of them are
    | published, and which is the default, an administrator picks under
    | Settings → Site languages — a supported language not published yet can
    | be translated first and answers visitors with a 404 meanwhile.
    | `guest_default` is the default until somebody picks one. Left empty, the
    | application's own locale and fallback are used, and nothing is prefixed.
    |
    | The kit ships speaking Czech, English and German with Czech at the root,
    | and its demo content is written in all three.
    | A project that sells in one language trims the list; one that adds a
    | language adds it here and translates its content in the admin.
    |
    | `admin` is what the panel can be read in — bounded by what the installed
    | packages ship wording for, which is English and Czech for all of them.
    | `admin_default` is the language it opens in before anybody uses the
    | switcher in the top bar; left null, the application's locale.
    |
    | The two are separate on purpose: selling in German does not translate the
    | panel into German, and a site that speaks only Czech should still be able
    | to hand an English-speaking administrator an English panel.
    |
    */

    'locales' => [

        'guest' => ['cs'],

        'guest_default' => 'cs',

        'admin' => ['en', 'cs'],

        'admin_default' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | The first administrator
    |--------------------------------------------------------------------------
    |
    | Who `php artisan db:seed` lets in. The account is created from these
    | values on the first seed, and given the `super_admin` role; a later
    | seed never changes its password. With no password configured nobody is
    | created, and in production the example's `password` or an address at
    | `test.com` is refused. Read from `.env` so a deployment decides, and so
    | the values never sit in a seeder somebody commits.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'SuperAdmin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Known logins
    |--------------------------------------------------------------------------
    |
    | The accounts the demo seeders create (`DemoAdminSeeder`,
    | `DemoCustomersSeeder`). Locally they sign in with `password`; on a
    | staging site that switched the demo on they get a random password the
    | seed prints once. Outside the local environment `platform:doctor` tries
    | each of them with `password` and reports one that still signs in. An
    | address alone is checked against that password; `address => password`
    | names another. A project that changes the demo accounts changes the
    | list with them; one that removes the demo can empty it.
    |
    */

    'known_logins' => [
        'admin@test.com',
        'authenticated@test.com',
        'lucie.dvorakova@example.com',
        'oliver.bennett@example.com',
        'lena.hoffmann@example.com',
        'tomas.novotny@example.com',
        'emily.carter@example.com',
        'jonas.becker@example.com',
        'katerina.svobodova@example.com',
        'james.wilson@example.com',
        'sophie.wagner@example.com',
        'martin.prochazka@example.com',
        'grace.mitchell@example.com',
        'felix.schneider@example.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Images
    |--------------------------------------------------------------------------
    |
    | Merged key by key with the platform's own `media` settings, so this names
    | only what the project decides; the upload disk, size limit and accepted
    | types keep their platform defaults unless they are set here too.
    |
    | `format` is what every conversion is written in — original, webp or
    | avif — and `quality` (1–100) what it is written at, unless a conversion
    | sets its own. An uploaded image is scaled down to `max_original_edge`
    | pixels on its longer side (0 keeps it) and loses its EXIF data — the
    | camera, the place — when `strip_metadata` is on.
    |
    | Conversions are registered by the platform and the plugins; one is
    | changed by its name, value by value: `width`, `height`, `fit` (contain,
    | crop, stretch), `quality` and `format`. Settings → Media lists every
    | conversion with what applies, and can override all of it again in the
    | administration. After changing a conversion here, deploy and run
    | `php artisan platform:regenerate-media --conversion=<name>` so the
    | pictures already stored follow; new uploads follow at once.
    |
    */

    'media' => [

        'format' => 'webp',

        'quality' => 82,

        'max_original_edge' => 2560,

        'strip_metadata' => true,

        'conversions' => [
            // 'content-card' => ['width' => 1000, 'height' => 750],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Where uploaded files go
    |--------------------------------------------------------------------------
    |
    | Every upload goes to an upload point, `{module}.{place}`, and is stored
    | at `{owner}/{place}/{yyyy}/{mm}/{uuid}/{name}` on PLATFORM_MEDIA_DISK
    | (public points) or PLATFORM_PRIVATE_DISK (private ones). A module's id
    | or a point's name changes that here, value by value: `disk`, `path`
    | and `naming` (slug, original or random); a module's entry takes
    | `private_disk` too. A file already stored keeps its disk and path, so
    | a change moves new uploads only — `php artisan platform:move-uploads
    | {point} --to={disk}` moves the old ones and rewrites what names them.
    |
    | What a point accepts is set the same way: `max_size` (kilobytes),
    | `types` (`image/*` allowed), `max_pixels` (width times height) and
    | `svg` (cleaned of scripts on the way in; the settings' pictures take
    | it already). System → Upload points lists every point with what
    | applies; `platform.media` takes `max_size` and `max_pixels` for all.
    | `php artisan platform:prune-uploads --dry-run` lists the files nothing
    | names any more.
    |
    */

    'uploads' => [
        // 'blog' => ['disk' => 's3'],
        // 'shop.documents' => ['disk' => 'secure', 'naming' => 'random'],
        // 'shop.product-images' => ['max_size' => 10240, 'max_pixels' => 80_000_000],
    ],

];
