<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// `starter-kit:sail`, the question `composer create-project` asks about Laravel Sail, is
// app/Console/Commands/SailCommand.php: a class, so it answers `--json` like the kit's commands.
