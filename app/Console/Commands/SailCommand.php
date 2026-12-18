<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Devels\Platform\Console\AnswersInJson;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Whether this project runs locally on Laravel Sail is the developer's call:
 * `composer create-project` asks once, and a run without anybody at the keyboard — CI, a
 * script, `--json` — leaves it out. Either way `php artisan sail:install` adds it later, and
 * deleting `compose.yaml` takes it away again. The platform itself does not care how PHP is
 * run.
 *
 * With `--json` it answers like every command of the kit, and asks nothing:
 * `{"format": 1, "available": …, "set_up": …}` — whether `sail:install` is there (not after
 * a `--no-dev` install) and whether the project has a `compose.yaml`.
 */
final class SailCommand extends Command
{
    use AnswersInJson;

    protected $signature = 'starter-kit:sail';

    protected $description = 'Choose whether this project runs locally on Laravel Sail';

    public function handle(): int
    {
        $state = [
            'available' => array_key_exists('sail:install', Artisan::all()),
            'set_up' => file_exists(base_path('compose.yaml')),
        ];

        if (! $state['available']) {
            return $this->answer($state, 'Laravel Sail is not installed (a --no-dev install); nothing to choose.');
        }

        if ($this->wantsJson() || ! $this->input->isInteractive()) {
            return $this->answer($state, $state['set_up']
                ? 'Laravel Sail: set up (compose.yaml).'
                : 'Laravel Sail: not set up. Run `php artisan sail:install` whenever you want it.');
        }

        if (! $this->confirm('Run this project locally on Laravel Sail (Docker)?', false)) {
            $this->line('Without Sail. Add it any time with `php artisan sail:install`.');

            return self::EXIT_OK;
        }

        return $this->call('sail:install');
    }
}
