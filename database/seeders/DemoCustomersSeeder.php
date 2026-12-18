<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\ChoosesDemoPasswords;
use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Geography\Support\Address;
use Devels\Platform\I18n\Locales;
use Devels\Platform\Models\UserId;
use Devels\Shop\Customers\AddressBook;
use Devels\Users\Contracts\Models\Role as RoleContract;
use Devels\Users\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The reference's demo customers, as its `FakeUserSeeder` makes them. Demo
 * content, local only; needs the `shop` plugin, since a customer without a shop is just a
 * stranger in the list of people who can sign in.
 *
 * `authenticated@test.com`, so the site can be looked at as a customer, and twelve more
 * speaking Czech, English and German in turn, the N-th registered N × 8 days ago. The
 * reference numbered them ("customerN@example.com"); here they have names a shop's list
 * would really show, so the demo reads like trade rather than like a fixture. Every one of them signs in with
 * the same password — `password` locally, a random one printed in the seed's output anywhere
 * else (`ChoosesDemoPasswords`) — hashed once, because hashing it thirteen times at
 * production cost is time spent on nothing. All of them hold the
 * `authenticated` role, which grants nothing — what somebody who registers on the site
 * gets. The demo administrator is `DemoAdminSeeder`'s.
 *
 * A language the site does not speak is replaced by its default one, so nobody is left
 * preferring a language they can never be written to in.
 *
 * The reference kit's ten sample addresses become the saved addresses of the first ten
 * numbered customers, the description as the address's name. Only for a customer whose
 * address book is still empty, so neither a second run nor a customer's own edits are
 * overwritten.
 *
 * Found by email: a second run neither duplicates anybody nor resets a password.
 */
final class DemoCustomersSeeder extends Seeder
{
    use ChoosesDemoPasswords;
    use SeedsPlatformContent;

    public const int COUNT = 12;

    /**
     * The reference's own sample addresses, street, number and all. Their lat/lng, purpose
     * (contact, shipping, billing) and translated descriptions have no column in a saved
     * address; the Czech description is kept as the address's name.
     *
     * @var list<array{label: string, line1: string, city: string, postal: string, country: string}>
     */
    public const array ADDRESSES = [
        ['label' => 'Hlavní obchodní centrum Prahy', 'line1' => 'Václavské náměstí 837/68', 'city' => 'Praha 1', 'postal' => '110 00', 'country' => 'CZ'],
        ['label' => 'Historické centrum města Brna', 'line1' => 'Masarykovo náměstí 1', 'city' => 'Brno', 'postal' => '602 00', 'country' => 'CZ'],
        ['label' => 'Největší náměstí v České republice', 'line1' => 'Náměstí Přemysla Otakara II. 123/1', 'city' => 'České Budějovice', 'postal' => '370 01', 'country' => 'CZ'],
        ['label' => 'Centrum Olomouce se sloupy Nejsvětější Trojice', 'line1' => 'Horní náměstí 567/8', 'city' => 'Olomouc', 'postal' => '779 00', 'country' => 'CZ'],
        ['label' => 'Historické náměstí města Pardubic', 'line1' => 'Pernštýnské náměstí 51', 'city' => 'Pardubice', 'postal' => '530 02', 'country' => 'CZ'],
        ['label' => 'Centrální náměstí města Ostravy', 'line1' => 'Náměstí Míru 729/1', 'city' => 'Ostrava', 'postal' => '702 00', 'country' => 'CZ'],
        ['label' => 'Hlavní třída města Liberce', 'line1' => 'Rooseveltova 4216/21', 'city' => 'Liberec', 'postal' => '460 01', 'country' => 'CZ'],
        ['label' => 'Významná třída v centru Plzně', 'line1' => 'Palackého třída 12', 'city' => 'Plzeň', 'postal' => '301 00', 'country' => 'CZ'],
        ['label' => 'Hlavní náměstí Bratislavy', 'line1' => 'Hlavné námestie 1', 'city' => 'Bratislava', 'postal' => '811 01', 'country' => 'SK'],
        ['label' => 'Historická hlavní ulice Košic', 'line1' => 'Hlavná ulica 59', 'city' => 'Košice', 'postal' => '040 01', 'country' => 'SK'],
    ];

    /**
     * The reference's one named account without the admin role.
     *
     * @var array{name: string, email: string}
     */
    private const array AUTHENTICATED = ['name' => 'Petra Horáková', 'email' => 'authenticated@test.com'];

    /**
     * The twelve, in the order of `LOCALES`: a Czech name, an English one, a German one.
     *
     * @var list<string>
     */
    private const array NAMES = [
        'Lucie Dvořáková', 'Oliver Bennett', 'Lena Hoffmann',
        'Tomáš Novotný', 'Emily Carter', 'Jonas Becker',
        'Kateřina Svobodová', 'James Wilson', 'Sophie Wagner',
        'Martin Procházka', 'Grace Mitchell', 'Felix Schneider',
    ];

    /**
     * The languages the reference's customers prefer, in turn.
     *
     * @var list<string>
     */
    private const array LOCALES = ['cs', 'en', 'de'];

    /**
     * The N-th numbered customer, counted from one as the reference does.
     *
     * @return array{name: string, email: string}
     */
    public static function customer(int $number): array
    {
        $name = self::NAMES[($number - 1) % count(self::NAMES)];
        $email = strtolower((string) preg_replace('/[^A-Za-z]+/', '.', Str::ascii($name))).'@example.com';

        return ['name' => $name, 'email' => $email];
    }

    public function run(): void
    {
        if (! $this->pluginEnabled('shop')) {
            return;
        }

        $locales = app(Locales::class);
        $plain = $this->demoPassword();
        $password = Hash::make($plain);
        $created = [];
        $role = AccessSeeder::role(AccessSeeder::AUTHENTICATED);

        $people = [0 => self::AUTHENTICATED];

        for ($number = 1; $number <= self::COUNT; $number++) {
            $people[$number] = self::customer($number);
        }

        foreach ($people as $number => $customer) {
            $user = User::query()->firstOrNew(['email' => $customer['email']]);

            if (! $user->exists) {
                $joined = $number === 0 ? now() : now()->subDays($number * 8);
                $locale = $number === 0 ? $locales->defaultLocale() : self::LOCALES[($number - 1) % count(self::LOCALES)];

                $user->forceFill([
                    'name' => $customer['name'],
                    'email' => $customer['email'],
                    'password' => $password,
                    'preferred_locale' => $locales->isSupported($locale) ? $locale : $locales->defaultLocale(),
                    'email_verified_at' => $joined,
                    'created_at' => $joined,
                    'updated_at' => $joined,
                ])->save();

                $created[] = $customer['email'];
            }

            if ($role instanceof RoleContract) {
                $this->assignRole($user, $role);
            }

            $address = $number === 0 ? null : (self::ADDRESSES[$number - 1] ?? null);

            if ($address !== null) {
                $this->saveAddress($user, $address);
            }
        }

        $this->announceDemoPassword($created, $plain);
    }

    private function assignRole(User $user, RoleContract $role): void
    {
        $id = UserId::ofUser($user);

        if ($id !== null) {
            app(Roles::class)->assign($id, $role);
        }
    }

    /**
     * @param  array{label: string, line1: string, city: string, postal: string, country: string}  $address
     */
    private function saveAddress(User $user, array $address): void
    {
        $id = UserId::ofUser($user);

        if ($id === null) {
            return;
        }

        $book = app(AddressBook::class);

        if ($book->forCustomer($id) !== []) {
            return;
        }

        $book->add($id, self::address($address), $address['label']);
    }

    /**
     * @param  array{label: string, line1: string, city: string, postal: string, country: string}  $address
     */
    public static function address(array $address): Address
    {
        return new Address($address['line1'], $address['city'], $address['postal'], $address['country']);
    }
}
