<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The suites need more than PHP's 128M default, the arch analysis most of all: at least
// 512M, then. A higher limit the developer set, or none (-1), is kept.
if (ini_get('memory_limit') !== '-1' && ini_parse_quantity(ini_get('memory_limit')) < ini_parse_quantity('512M')) {
    ini_set('memory_limit', '512M');
}

/*
 * The project's tests. Feature tests boot the application on a fresh database for each test;
 * unit tests run without it. Add helpers used by more than one test file here: the suite
 * runs in parallel, and a helper defined in a test file exists only in the process that
 * happened to load that file.
 */

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

// The Starter Kit's own tests, in the skeleton's repository only: a project has no tests/Kit.
if (is_file(__DIR__.'/Kit/Pest.php')) {
    require __DIR__.'/Kit/Pest.php';
}
