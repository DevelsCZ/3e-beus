<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\ChoosesDemoPasswords;
use Devels\Platform\Models\UserId;
use Devels\Users\Contracts\Models\Role as RoleContract;
use Devels\Users\Roles;
use Illuminate\Database\Seeder;

/**
 * The demo administrator, `admin@test.com`, holding the `admin` role. Demo content; needs
 * the `users` plugin.
 *
 * Somebody to look at the admin as the role that runs the site day to day sees it: every
 * screen except the sensitive ones — roles, post types, API tokens, the Core settings — which
 * stay with `super_admin`, the person `.env` names. Locally the password is `password`;
 * anywhere else the demo is switched on (a staging site) it is a random one, printed in the
 * seed's output (`ChoosesDemoPasswords`).
 *
 * Found by email: a second run neither duplicates the account nor resets a password
 * somebody changed.
 */
final class DemoAdminSeeder extends Seeder
{
    use ChoosesDemoPasswords;

    public const string EMAIL = 'admin@test.com';

    public function run(): void
    {
        $role = AccessSeeder::role(AccessSeeder::ADMIN);

        if (! $role instanceof RoleContract) {
            return;
        }

        $user = User::query()->firstOrNew(['email' => self::EMAIL]);

        if (! $user->exists) {
            $password = $this->demoPassword();

            $user->forceFill([
                'name' => 'Demo administrátor',
                'email' => self::EMAIL,
                'email_verified_at' => now(),
                'password' => $password,
            ])->save();

            $this->announceDemoPassword([self::EMAIL], $password);
        }

        $id = UserId::ofUser($user);

        if ($id !== null) {
            app(Roles::class)->assign($id, $role);
        }
    }
}
