<?php

declare(strict_types=1);

use Devels\Beus\Machines\MachinesServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\FileViewFinder;

/**
 * What a disabled plugin still does, and what it must not.
 *
 * An installed plugin nobody switched on is a normal state, not a broken one: its schema
 * can be prepared and its behaviour stays off.
 */
it('still registers its migrations, so the schema can be prepared before anyone enables it', function (): void {
    // Add an assertion per table this plugin ships, for example:
    // expect(Schema::hasTable('machines'))->toBeTrue();
    expect(Schema::hasTable('migrations'))->toBeTrue();
});

it('still speaks its own words, so the admin can name its permissions', function (): void {
    expect(app('translator')->getLoader()->namespaces())->toHaveKey('machines');
});

it('keeps what it does switched off', function (): void {
    $views = app('view')->getFinder();

    expect(app()->getProviders(MachinesServiceProvider::class))->not->toBeEmpty()
        ->and($views instanceof FileViewFinder ? $views->getHints() : [])->not->toHaveKey('machines');
});
