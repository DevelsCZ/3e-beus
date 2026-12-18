<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use Devels\Platform\Filament\Auth\Login as PlatformLogin;

/**
 * The panel's sign-in, with a captcha when this project asked for one.
 *
 * `ADMIN_LOGIN_CAPTCHA` names the provider (`turnstile` or `hcaptcha`, from the captcha
 * plugin); the behaviour is the platform's and arrives with its updates. This class is the
 * project's: `AdminPanelProvider` signs in through it, and whatever the project wants to
 * change on the page — another field, its own wording — it changes here.
 */
final class Login extends PlatformLogin {}
