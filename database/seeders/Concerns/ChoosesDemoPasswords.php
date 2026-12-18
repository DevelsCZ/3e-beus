<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use Illuminate\Support\Str;

/**
 * The password a demo account is created with.
 *
 * Locally, and in the test suite, `password`: the demo is there to be signed in to, and
 * everybody who has seen it knows that one. Anywhere else — a staging site the project
 * switched the demo on for, which strangers may reach — a random password for each seed
 * that creates accounts, printed once in the seed's output for whoever ran it. It is never
 * logged and never stored but hashed.
 */
trait ChoosesDemoPasswords
{
    /** What the demo accounts sign in with locally. */
    public const string LOCAL_PASSWORD = 'password';

    protected function demoPassword(): string
    {
        if (app()->environment(['local', 'testing'])) {
            return self::LOCAL_PASSWORD;
        }

        return Str::password(24, symbols: false);
    }

    /**
     * Tells whoever ran the seed how the accounts it just created sign in — only where the
     * password is not the known one.
     *
     * @param  list<string>  $emails
     */
    protected function announceDemoPassword(array $emails, string $password): void
    {
        if ($emails === [] || $password === self::LOCAL_PASSWORD) {
            return;
        }

        $this->command?->warn('Demo accounts created with a random password (shown only now):');

        foreach ($emails as $email) {
            $this->command?->line("  {$email}  {$password}");
        }
    }
}
