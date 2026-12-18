<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,

    // A project's extensions of platform plugins go here, one provider per plugin — see
    // app/Extensions/README.md. Nothing Composer installs reaches this file.
];
