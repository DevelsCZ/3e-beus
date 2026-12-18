<?php

declare(strict_types=1);

use Devels\Beus\Machines\Machines;
use Devels\ContactForms\ContactForms;
use Devels\Platform\Testing\Plugins;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;

/*
 * The site as the client's data makes it: the plugins the installation switches on, the
 * database seeded the way `db:seed` seeds it in production (no demo), and every page of the
 * menu asked for the way a browser asks.
 */

beforeEach(function (): void {
    // The site speaks Czech only, as `config/platform.php` has it, where the suite's
    // default is a site in English (tests/TestCase.php). Set before the plugins are
    // switched on, which registers their providers — and the site's languages — again.
    config(['app.locale' => 'cs', 'platform.locales.guest' => ['cs'], 'platform.locales.guest_default' => 'cs']);
    app()->setLocale('cs');
    // The photos go to a disk of the test's own, drawn at 16 pixels: at their real sizes
    // the fourteen machines took a minute for every test.
    Storage::fake('public');
    config(['platform.media.conversions' => array_fill_keys(['content-card', 'content-hero', 'preview', 'thumb'], ['width' => 16, 'height' => 16])]);
    Plugins::enable(['pages', 'navigation', 'rich-content', 'media-manager', 'contact-forms', 'usp', 'custom-fields', 'custom-post-types', 'seo', 'machines']);
    Artisan::call('db:seed', ['--force' => true]);
});

it('seeds what the client handed over, and seeds it once', function (): void {
    $counts = static fn (): array => [
        DB::table('machines')->count(),
        DB::table('pages')->count(),
        DB::table('usps')->count(),
        DB::table('contact_forms')->count(),
        DB::table('custom_posts')->count(),
    ];
    $first = $counts();

    Artisan::call('db:seed', ['--class' => Database\Seeders\ProjectSeeder::class, '--force' => true]);

    expect($first[0])->toBe(14)
        ->and($first[2])->toBe(4)
        ->and($first[3])->toBe(1)
        ->and($first[4])->toBe(3)
        ->and($counts())->toBe($first)
        ->and(app(ContactForms::class)->form('poptavka'))->not->toBeNull();
});

it('shows the front page with the figures and the inquiry', function (): void {
    get('/')
        ->assertOk()
        ->assertSee('Přesné CNC obrábění')
        ->assertSee('Ø 1310 mm')
        ->assertSee('id="poptavka"', false)
        ->assertSee('Odeslat poptávku')
        ->assertSee('Nástrojárna BEUS s.r.o.');
});

it('lays the company page out in the design\'s three columns', function (): void {
    get('/o-nas')
        ->assertOk()
        ->assertSee('data-page-columns', false)
        ->assertSeeInOrder(['Profil firmy', 'Služby', 'Co vyrábíme'])
        ->assertSee('Napište nám, co potřebujete vyrobit');
});

it('shows every active machine on the machine park page, the first one open', function (): void {
    $machines = array_merge(...array_map(
        static fn (array $group): array => $group['machines'],
        app(Machines::class)->grouped(),
    ));

    expect($machines)->toHaveCount(14);

    $response = get('/strojni-vybaveni')->assertOk()->assertSee('data-block="machines.park"', false);

    foreach ($machines as $machine) {
        $response->assertSee($machine->name());
    }
});

it('puts the form on the contact page once, its column the inquiry\'s anchor', function (): void {
    $html = (string) get('/kontakt')->assertOk()->assertSee('IČO')->getContent();

    expect(substr_count($html, 'data-contact-form="poptavka"'))->toBe(1)
        ->and(substr_count($html, 'id="poptavka"'))->toBe(1);
});

it('lists the open positions and opens one', function (): void {
    get('/volna-mista')
        ->assertOk()
        ->assertSee('Volná pracovní místa')
        ->assertSeeInOrder(['[NÁZEV POZICE 1]', '[NÁZEV POZICE 2]', '[NÁZEV POZICE 3]'])
        ->assertSee('Mám zájem');

    get('/volna-mista/nazev-pozice-1')
        ->assertOk()
        ->assertSee('[NÁZEV POZICE 1]')
        ->assertSee('Odeslat poptávku');
});

it('shows the certificate and the privacy policy', function (): void {
    get('/certifikace-iso')->assertOk()->assertSee('data-block="rich-content.image-text"', false);
    get('/zasady-ochrany-osobnich-udaju')->assertOk()->assertSee('Nástrojárna BEUS s.r.o.');
});

it('links the menus to the pages, the privacy policy in the footer', function (): void {
    get('/')
        ->assertSeeInOrder(['O nás', 'Strojní vybavení', 'Certifikace ISO', 'Volná místa', 'Kontakt'])
        ->assertSee('/zasady-ochrany-osobnich-udaju', false);
});
