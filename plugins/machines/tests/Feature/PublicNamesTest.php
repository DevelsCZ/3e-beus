<?php

declare(strict_types=1);

use Devels\Platform\Testing\PublicNames;

it('keeps its public names', function (): void {
    expect(PublicNames::drift(dirname(__DIR__, 2)))->toBe([]);
});

it('keeps its public extension names', function (): void {
    expect(Devels\Platform\Testing\ExtensionNames::drift(dirname(__DIR__, 2)))->toBe([]);
});
