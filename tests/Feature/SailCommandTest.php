<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

/*
 * An example to start from: an Artisan command, answered in JSON and asked interactively.
 */

it('says in JSON whether Sail is there and set up', function (): void {
    Artisan::call('starter-kit:sail', ['--json' => true]);

    $answer = json_decode(Artisan::output(), true);

    expect($answer)->toBeArray()
        ->toHaveKey('available', true)
        ->toHaveKey('set_up', file_exists(base_path('compose.yaml')));
});

it('leaves Sail out when the developer says no', function (): void {
    $command = artisan('starter-kit:sail');

    // `artisan()` answers an exit code instead when console output is not mocked.
    if (! $command instanceof PendingCommand) {
        throw new RuntimeException('Mocked console output is off.');
    }

    $command
        ->expectsConfirmation('Run this project locally on Laravel Sail (Docker)?', 'no')
        ->expectsOutputToContain('Without Sail')
        ->assertSuccessful();
});
