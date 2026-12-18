<?php

declare(strict_types=1);

use Devels\Platform\I18n\Http\LocaleRoutes;
use Illuminate\Support\Facades\Route;

// The front page is the theme's. A theme ships `home`, the project overrides it in
// `resources/views/vendor/theme/home.blade.php`, and a plugin never claims the root —
// which is what leaves this line the project's to change.
//
// Once per language the site speaks, like a plugin's routes: on a site that speaks Czech
// and English the front page is `/` and `/en`, and the language switch in the header
// points at the second one. A root registered once would 404 there.
app(LocaleRoutes::class)->define(static function (): void {
    Route::get('/', static fn () => view('theme::home'))->name('home');
});
