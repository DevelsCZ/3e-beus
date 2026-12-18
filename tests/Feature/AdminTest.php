<?php

declare(strict_types=1);

use App\Filament\Pages\EditProfile;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Devels\Platform\Testing\Plugins;
use Devels\Users\Roles;
use Illuminate\Support\Facades\Artisan;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * An example to start from: the administration, as the people who use it see it. The users
 * plugin gives accounts their roles; it is switched on and the roles are seeded the way an
 * installation does it (`platform:install`, `db:seed`), and a role is given through the
 * plugin's `Roles` — what `php artisan users:assign-role` does for an operator.
 */

beforeEach(function (): void {
    Plugins::enable('users');
    Artisan::call('db:seed', ['--class' => AccessSeeder::class, '--force' => true]);
});

/**
 * A user holding one of the seeded roles.
 */
function userWithRole(string $name): User
{
    $user = User::factory()->create();
    $roles = app(Roles::class);
    $role = $roles->role($name) ?? throw new RuntimeException("No role [{$name}] was seeded.");

    $roles->assign($user->id, $role);

    return $user;
}

it('sends a guest to the sign-in page', function (): void {
    get('/admin')->assertRedirect('/admin/login');
    get('/admin/login')->assertOk();
});

it('shows the dashboard to an administrator', function (): void {
    actingAs(userWithRole('super_admin'))
        ->get('/admin')
        ->assertOk()
        ->assertSee('admin-dashboard');
});

it('keeps an account without a role out of the administration', function (): void {
    actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('opens the profile of whoever is signed in', function (): void {
    actingAs(userWithRole('admin'))
        ->get(EditProfile::getUrl(panel: 'admin'))
        ->assertOk();
});
