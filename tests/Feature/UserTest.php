<?php

declare(strict_types=1);

use App\Models\User;
use Devels\Platform\Filament\AccountPanelPlugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\Gate;

/*
 * An example to start from: the project's own model, its rules asked directly.
 */

it('speaks the language its account chose, and has no preference until it chose one', function (): void {
    expect(User::factory()->make(['preferred_locale' => 'cs'])->preferredLocale())->toBe('cs')
        ->and(User::factory()->make(['preferred_locale' => ''])->preferredLocale())->toBeNull()
        ->and(User::factory()->make()->preferredLocale())->toBeNull();
});

it('lets nobody into the administration while no plugin defines who may enter', function (): void {
    // Without the users plugin nothing defines `platform.admin.access`; the model refuses.
    expect(User::factory()->create()->canAccessPanel(Filament::getPanel('admin') ?? throw new LogicException('No admin panel.')))->toBeFalse();
});

it('asks an account area for the people who sign up its own ability, never the admin\'s', function (): void {
    $area = Panel::make()->id('app')->path('app')->plugin(AccountPanelPlugin::make());
    Gate::define('platform.account.access', static fn (): bool => true);
    $user = User::factory()->create();

    expect($user->canAccessPanel($area))->toBeTrue()
        ->and($user->canAccessPanel(Filament::getPanel('admin') ?? throw new LogicException('No admin panel.')))->toBeFalse();
});

it('stores the password hashed', function (): void {
    $user = User::factory()->create(['password' => 'a long password of my own']);

    expect($user->getAuthPassword())->not->toBe('a long password of my own')
        ->and(password_verify('a long password of my own', $user->getAuthPassword()))->toBeTrue();
});
