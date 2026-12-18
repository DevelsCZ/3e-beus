<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

// The kit's rule sets come from Core and arrive with it; the paths, the cache and anything
// this project skips are its own, and no update touches them.
$platform = require __DIR__.'/vendor/devels/sk-platform-core/tooling/rector.php';

return $platform(RectorConfig::configure())
    // Its own cache, beside PHPStan's: in the shared temp directory another project's run would throw it away.
    ->withCache(__DIR__.'/storage/framework/cache/rector')
    ->withPaths([__DIR__.'/app', __DIR__.'/database', __DIR__.'/tests']);
