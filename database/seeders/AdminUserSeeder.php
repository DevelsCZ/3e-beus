<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Platform\Models\UserId;
use Devels\Users\Contracts\Models\Role as RoleContract;
use Devels\Users\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * The first person who can log in, as `super_admin`. Runs always; the role needs the
 * `users` plugin.
 *
 * Who that is comes from `.env` — `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL`,
 * `SUPER_ADMIN_PASSWORD` — the way the original kit did it, so a fresh checkout with the
 * example file logs in the same way it always has and a deployment decides its own.
 *
 * The password is set once, when the account is created. A later seed — every deploy runs
 * one, and `site:reset` does — finds the account by its address and leaves its password
 * alone: it is the administrator's from then on, changed in the profile or reset from the
 * login page, never put back to whatever `.env` still says.
 *
 * With no email or no password configured nobody is created and the seed says so. In
 * production the example's own values are refused before anybody is created: an
 * address at `test.com` or the password `password` is a login everybody who has read
 * `.env.example` knows. `platform:doctor` reports such an account in production too.
 *
 * In production the password also has to pass `Password::defaults()`, the rule every
 * password field of the site asks: with the `users` plugin its minimum length and, unless
 * switched off, the check against known breaches; without it Laravel's own minimum. A
 * password the site would refuse on the profile does not become the super admin's either,
 * and the seed stops naming what failed. Locally and in tests the example `password`
 * still seeds, and an account that exists already is never checked: its password is not
 * the seed's any more.
 */
final class AdminUserSeeder extends Seeder
{
    use SeedsPlatformContent;

    /**
     * What `.env.example` ships with, which nobody chose.
     */
    public const string EXAMPLE_PASSWORD = 'password';

    public const string EXAMPLE_DOMAIN = '@test.com';

    public function run(): void
    {
        $configured = config('platform.super_admin');
        $configured = is_array($configured) ? $configured : [];

        $email = $configured['email'] ?? null;
        $password = $configured['password'] ?? null;
        $name = $configured['name'] ?? null;

        if (! is_string($email) || trim($email) === '' || ! is_string($password) || $password === '') {
            $this->command?->warn('No super admin seeded: set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD in .env and seed again.');

            return;
        }

        $email = trim($email);
        $user = User::query()->where('email', $email)->first();

        if (! $user instanceof User) {
            if (app()->isProduction() && ($password === self::EXAMPLE_PASSWORD || str_ends_with(strtolower($email), self::EXAMPLE_DOMAIN))) {
                throw new RuntimeException('No super admin is created in production with the example login from .env.example: set SUPER_ADMIN_EMAIL to a real address and SUPER_ADMIN_PASSWORD to a password of your own, then seed again.');
            }

            if (app()->isProduction()) {
                $this->refuseWeakPassword($password);
            }

            $user = new User;
            $user->forceFill([
                'name' => is_string($name) && trim($name) !== '' ? trim($name) : 'SuperAdmin',
                'email' => $email,
                'email_verified_at' => now(),
                'password' => $password,
            ])->save();
        }

        if (! $this->pluginEnabled('users')) {
            return;
        }

        $roles = app(Roles::class);
        $role = $roles->role(AccessSeeder::ROLE);

        if (! $role instanceof RoleContract) {
            $role = $roles->define(AccessSeeder::ROLE, 'Super Admin', locked: true);
        }

        $id = UserId::ofUser($user);

        if ($id !== null) {
            $roles->assign($id, $role);
        }
    }

    /**
     * Stops the seed when the password fails the site's own rule, with the rule's messages.
     */
    private function refuseWeakPassword(string $password): void
    {
        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', Password::defaults()]],
        );

        if ($validator->fails()) {
            throw new RuntimeException('No super admin is created in production with a password the site would refuse: '.implode(' ', $validator->errors()->all()).' Set a stronger SUPER_ADMIN_PASSWORD in .env, then seed again.');
        }
    }
}
