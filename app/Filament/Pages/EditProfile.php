<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use Devels\Users\Filament\Pages\EditProfile as UsersEditProfile;

/**
 * The first tab of the profile screen: who somebody is here, and their password.
 *
 * The page is the users plugin's and arrives with its updates — the name and address shown
 * but not changed, the language of somebody's e-mails, the password changed with the
 * current one, every other sign-in ended. This class is the project's, discovered with the
 * panel's other pages: a project that wants self-service address changes, or anything else
 * on this page, overrides it here.
 */
final class EditProfile extends UsersEditProfile {}
