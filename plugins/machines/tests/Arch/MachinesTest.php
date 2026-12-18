<?php

declare(strict_types=1);

use Devels\Platform\Testing\AuthorizationArch;
use Devels\Platform\Testing\PublicSurface;
use Devels\Platform\Testing\SourceNames;

/**
 * The boundaries this plugin holds itself to.
 *
 * The one that matters most is the separation of public API from internals. What this
 * package's documentation names and its code marks `@api` is covered by its semantic
 * version; everything else — anything in `Internal`, any class without the marker — is
 * free to change in a patch.
 */
arch('the plugin declares strict types')
    ->expect('Devels\Beus\Machines')
    ->toUseStrictTypes();

arch('nothing outside the plugin may use its internals')
    ->expect('Devels\Beus\Machines\Internal')
    ->toOnlyBeUsedIn('Devels\Beus\Machines');

// Read from the tokens (`SourceNames`): an arch rule sees only classes that exist, and no
// project class exists in this package's test application.
it('never depends on a project layer', function (): void {
    expect(SourceNames::projectLayer(dirname(__DIR__, 2).'/src'))->toBe([]);
});

// Only what a package marks `@api` is its public API — Core's, another plugin's — and anything
// else changes in any of its releases.
it('uses only what other packages offer', function (string $directory): void {
    expect(SourceNames::foreignInternals(dirname(__DIR__, 2).'/'.$directory, 'Devels\Beus\Machines'))->toBe([]);
})->with(['src', 'resources/views']);

// The `@api` surface against `tests/api.json`; rewrite it on purpose with
// `UPDATE_API=1 vendor/bin/pest --filter='public API'`.
it('keeps its public API', function (): void {
    expect(PublicSurface::problems(dirname(__DIR__, 2)))->toBe([]);
});

// Rich content is read through Core's `RichContentDocument` — rendered, turned into text,
// handed to a translator — and nowhere else: each plugin decoding the editor's document
// its own way is how visitors once saw raw JSON.
it('reads rich content only through Core', function (string $directory): void {
    expect(SourceNames::richContentDecoding(dirname(__DIR__, 2).'/'.$directory))->toBe([]);
})->with(['src', 'resources/views']);

/**
 * Models stay open on purpose: extending one in the project layer and pointing the
 * resolver at it is the supported way to add to them.
 */
arch('models are extensible')
    ->expect('Devels\Beus\Machines\Models')
    ->classes()
    ->not->toBeFinal();

arch('nothing debugs in plugin code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed()
    ->ignoring(['Devels\Platform', 'Filament', 'Illuminate']);

/**
 * Every resource, relation manager, widget and page asks the permission catalogue through
 * Core's traits, and none answers Filament's authorization itself — where a forgotten
 * method would fall through to "allowed".
 */
it('asks the permission catalogue on every admin screen', function (): void {
    expect(AuthorizationArch::violations(dirname(__DIR__, 2).'/src', 'Devels\Beus\Machines'))->toBe([]);
});
