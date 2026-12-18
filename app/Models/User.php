<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Devels\Platform\Filament\AccountPanelPlugin;
use Devels\Users\HasRoles;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'preferred_locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    // Applied by the project, which owns this model; a plugin never reaches out and attaches
    // itself to models it does not own. Only what every installation has: Sanctum is the
    // project's own dependency (it owns the tokens table too), so the model works with or
    // without the API plugin; roles come from the users plugin, which every site needs. For
    // custom fields on users add `Devels\CustomFields\HasCustomFields` here — or call
    // `CustomFieldValues` — once the custom-fields plugin is installed.
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The language mail to this person is written in, when they chose one — a password
     * reset, a verification link, a sign-in code.
     */
    public function preferredLocale(): ?string
    {
        $locale = $this->getAttribute('preferred_locale');

        return is_string($locale) && $locale !== '' ? $locale : null;
    }

    /**
     * Whether this user may open a panel at all.
     *
     * Delegated to an ability the project defines, not decided here. The platform grants
     * nobody anything and the panel is the project's, so this is the one place that
     * says who gets in — and it says nothing until somebody defines the ability. Each panel
     * asks its own (`AccountPanelPlugin::abilityFor()`): the admin `platform.admin.access`,
     * an account area for the people who sign up `platform.account.access`.
     *
     * Asked **about this user** rather than about whoever is signed in. `Gate::allows()`
     * answers for the current request's user, and Filament calls this for people who are
     * not signed in at all: the password reset form checks it before it will notify
     * anybody. Answering from the session there means answering about the guest, which is
     * always no — and an administrator who forgot their password could never be sent a
     * link.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        $ability = AccountPanelPlugin::abilityFor($panel);

        return Gate::has($ability) && Gate::forUser($this)->allows($ability);
    }
}
