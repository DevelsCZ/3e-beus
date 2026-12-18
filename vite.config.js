import { platformDefaults, platformInputs } from '@devels/sk-platform-vite';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// This project's build, and its own file: no update of the kit touches it. What every
// project on the kit needs comes from Core and arrives with it — the entrypoints installed
// packages declare (`platformInputs()`) and the settings the platform depends on
// (`platformDefaults()`).
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // The site's look, added to every page after the theme's own stylesheet
                // (AppServiceProvider, slot `layout.head.end`).
                'resources/css/site.css',
                // The admin's looks — Filament themes the panel takes with `->viteTheme()`,
                // both compiled so `ADMIN_THEME` switches without a rebuild.
                'resources/css/filament/admin/themes/classic.css',
                'resources/css/filament/admin/themes/modern.css',
                // Entrypoints declared by installed plugins and themes are collected rather
                // than listed, so installing a package never means editing this file.
                ...platformInputs(),
            ],
            refresh: true,
        }),
        platformDefaults(),
        tailwindcss(),
    ],
});
