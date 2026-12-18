<?php

declare(strict_types=1);

use App\Enums\AdminTheme;

/*
 * An example to start from: a unit test runs without the application — no database, no
 * configuration — so it suits code that only computes. Anything that needs the framework
 * goes in tests/Feature.
 */

it('lists the looks the administration can take', function (): void {
    expect(array_map(static fn (AdminTheme $theme): string => $theme->value, AdminTheme::cases()))
        ->toBe(['classic', 'modern']);
});
