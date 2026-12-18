<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Platform\Acl\PermissionCatalogue;
use Devels\Platform\I18n\Locales;
use Devels\Platform\Settings\Settings;
use Devels\Users\Contracts\Models\Role as RoleContract;
use Devels\Users\RegistrationRole;
use Devels\Users\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The site's three roles. Runs always; needs the `users` plugin.
 *
 * - `super_admin`: locked — nobody deletes or edits it from a screen, and only a holder of
 *   the sensitive role permissions hands it out — and holding every permission the
 *   catalogue knows, the sensitive ones and those of plugins enabled later included.
 * - `admin`: the role that runs the site day to day — everything `super_admin` may do, except
 *   what the catalogue marks sensitive: handing out access (roles, grants, impersonation,
 *   somebody's second factor, API tokens, the mail settings), changing the installation or
 *   the code on its pages (plugins, themes, raw HTML, the site's code, integrations), and
 *   what nothing undoes (deleting for good, erasing personal data).
 * - `authenticated`: no permissions; what somebody gets by registering on the site.
 *
 * `admin` and `authenticated` are default roles: they can be edited, not deleted, since the
 * registration setting and the demo accounts name them.
 *
 * Only what is catalogued is granted. A plugin enabled after the first seed adds its
 * permissions to the catalogue: `super_admin` holds them at once, every other role nobody,
 * and seeding again does not change that — somebody who holds everything grants them to
 * `admin` on purpose, under Roles or with `users:grant`.
 *
 * Each permission is handed to `admin` once. The seeder keeps what it has handed out in
 * `seeded_role_permissions`, so the next deploy, which seeds again, gives only what was
 * declared since by a plugin `admin` was seeded with before — a new action of a plugin it
 * already runs. A permission somebody revoked under Roles stays revoked, and one somebody
 * granted stays granted. One the seeder handed and that is sensitive now, it takes back.
 *
 * No user is created here. `AdminUserSeeder` puts `super_admin` on the person `.env` names;
 * anyone else gets a role through the users screen or `users:assign-role`.
 */
final class AccessSeeder extends Seeder
{
    use SeedsPlatformContent;

    public const string ROLE = 'super_admin';

    public const string ADMIN = 'admin';

    public const string AUTHENTICATED = 'authenticated';

    /** What this seeder has handed out, by role and permission name. */
    public const string LEDGER = 'seeded_role_permissions';

    public function run(): void
    {
        if (! $this->pluginEnabled('users')) {
            return;
        }

        $roles = app(Roles::class);

        // Named in the panel's default language: a label is the operator's own
        // wording, stored once, and "Authenticated" told a Czech administrator nothing about
        // who holds the role. The names in code stay as they were, and a label somebody
        // changed under Roles since stays too.
        $locale = app(Locales::class)->defaultAdminLocale();

        // Locked, so it holds the whole catalogue by itself, the plugins enabled later
        // included; nothing to grant it.
        $roles->define(self::ROLE, __('Super administrator', locale: $locale), locked: true);
        $this->grantOnce($roles, $roles->define(self::ADMIN, __('Administrator', locale: $locale), default: true));
        $roles->define(self::AUTHENTICATED, __('Customer', locale: $locale), default: true);

        // Only while nobody has chosen: a second seed must not undo what an administrator
        // picked under Settings → Users.
        $settings = app(Settings::class);
        $current = $settings->get('users', RegistrationRole::SETTING);

        if (! is_string($current) || $current === '') {
            $settings->set('users', RegistrationRole::SETTING, self::AUTHENTICATED);
        }
    }

    /**
     * What the catalogue holds that is not sensitive and was never handed to the role by this
     * seeder before — handed now, and written down so that it is not handed again.
     *
     * The first time, everything installed. After that, only what a plugin the role was
     * seeded with declared since: a plugin enabled later is for somebody who holds everything
     * to grant. What it handed and is sensitive now is taken back, and crossed out.
     */
    private function grantOnce(Roles $roles, RoleContract $role): void
    {
        $ledger = DB::table(self::LEDGER);
        $handed = $ledger->clone()->where('role', $role->roleName())->pluck('permission')->all();
        $definitions = app(PermissionCatalogue::class)->all();

        $plugins = [];
        $sensitive = [];

        foreach ($definitions as $definition) {
            if (in_array($definition->name, $handed, true)) {
                $plugins[$definition->pluginId()] = true;

                if ($definition->sensitive) {
                    $sensitive[] = $definition->name;
                }
            }
        }

        $new = [];

        foreach ($definitions as $definition) {
            if (! $definition->sensitive
                && ! in_array($definition->name, $handed, true)
                && ($handed === [] || isset($plugins[$definition->pluginId()]))) {
                $new[] = $definition->name;
            }
        }

        if ($sensitive !== []) {
            $roles->revoke($role, $sensitive);
            $ledger->clone()->where('role', $role->roleName())->whereIn('permission', $sensitive)->delete();
        }

        if ($new === []) {
            return;
        }

        $roles->grant($role, $new);

        $now = now();
        $ledger->insert(array_map(
            static fn (string $permission): array => ['role' => $role->roleName(), 'permission' => $permission, 'seeded_at' => $now],
            $new,
        ));
    }

    /**
     * One of the three roles, for a demo seeder to put somebody in.
     *
     * Seeds them first when they are not there yet, since the demo set can also be run on
     * its own (`db:seed --class=DemoContentSeeder`). Null while the `users` plugin is off.
     */
    public static function role(string $name): ?RoleContract
    {
        $seeder = new self;

        if (! $seeder->pluginEnabled('users')) {
            return null;
        }

        $roles = app(Roles::class);

        if (! $roles->role($name) instanceof RoleContract) {
            $seeder->run();
        }

        return $roles->role($name);
    }
}
