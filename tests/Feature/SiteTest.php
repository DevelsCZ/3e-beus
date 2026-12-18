<?php

declare(strict_types=1);

use function Pest\Laravel\get;

/*
 * An example to start from: a page of the public site, asked for the way a browser asks.
 * Each feature test boots the application on its own fresh database (tests/Pest.php), with
 * no plugin switched on until the test switches it on — see AdminTest for how.
 */

it('serves the home page', function (): void {
    get('/')->assertOk();
});

it('answers a page that does not exist with the theme\'s not-found page', function (): void {
    get('/a-page-nobody-wrote')->assertNotFound();
});
