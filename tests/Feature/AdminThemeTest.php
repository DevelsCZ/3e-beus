<?php

declare(strict_types=1);

use App\Enums\AdminTheme;

/*
 * An example to start from: behaviour that comes from configuration, set in the test.
 */

it('takes the look the configuration names, and the classic one otherwise', function (mixed $configured, AdminTheme $expected): void {
    config()->set('platform.admin.theme', $configured);

    expect(AdminTheme::configured())->toBe($expected);
})->with([
    'modern' => ['modern', AdminTheme::Modern],
    'written loosely' => [' Modern ', AdminTheme::Modern],
    'classic' => ['classic', AdminTheme::Classic],
    'unknown' => ['purple', AdminTheme::Classic],
    'not set' => [null, AdminTheme::Classic],
]);

it('gives each look its stylesheet, font and colours', function (AdminTheme $theme, string $font): void {
    expect($theme->viteTheme())->toBe('resources/css/filament/admin/themes/'.$theme->value.'.css')
        ->and($theme->font())->toBe($font)
        ->and($theme->colors())->toHaveKey('primary');
})->with([
    'classic' => [AdminTheme::Classic, 'Inter Variable'],
    'modern' => [AdminTheme::Modern, 'Geist Variable'],
]);
