<?php

declare(strict_types=1);

use Devels\Platform\Theme\Slots\RenderSlots;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\File;

/*
 * The site's look (`resources/css/site.css`) reaches the head of every page after the
 * theme's stylesheet, once there is a build — as the theme's own assets do.
 */

beforeEach(function (): void {
    // The real Vite, reading a manifest in a public directory of the test's own.
    app()->forgetInstance(Vite::class);
    app()->usePublicPath(sys_get_temp_dir().'/beus-public-'.bin2hex(random_bytes(6)));
    File::ensureDirectoryExists(public_path('build'));
});

afterEach(function (): void {
    File::deleteDirectory(public_path());
});

it('links the built stylesheet at the end of the head', function (): void {
    File::put(public_path('build/manifest.json'), (string) json_encode([
        'resources/css/site.css' => ['file' => 'assets/site-abc123.css', 'src' => 'resources/css/site.css', 'isEntry' => true],
    ]));

    expect(app(RenderSlots::class)->render('layout.head.end')->toHtml())
        ->toContain('/build/assets/site-abc123.css');
});

it('links nothing before there is a build', function (): void {
    expect(app(RenderSlots::class)->render('layout.head.end')->toHtml())
        ->not->toContain('site');
});
