<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Blog\BlogSettings;
use Devels\CustomPostTypes\Contracts\Models\PostType as PostTypeContract;
use Devels\Navigation\Contracts\Models\Menu as MenuContract;
use Devels\Pages\Pages;
use Devels\Platform\I18n\Locales;
use Illuminate\Database\Seeder;

/**
 * The two menus the theme renders: `header` and `footer`. Runs always, last; needs the
 * `navigation` plugin.
 *
 * Each item is stored as `{type, value, label}` — the shape `Navigation::render()` resolves,
 * a page by its key so that renaming its address keeps it in the menu — and points at a
 * target that exists right now: the blog archive and the shop catalogue
 * only when those plugins are on, a page only when it is published. An item to nowhere
 * would be dropped by the renderer anyway; not writing it keeps `brokenItems()` honest.
 *
 * A menu that already exists is not rewritten. Whatever an editor arranged stays as it is,
 * and only seeded items it does not have yet — a shop switched on after the first seed,
 * the demo pages seeded after it — are appended. Items are matched by type and value, so
 * running this twice adds nothing.
 */
final class MenuSeeder extends Seeder
{
    use SeedsPlatformContent;

    public function run(): void
    {
        if (! $this->pluginEnabled('navigation')) {
            return;
        }

        $this->ensureMenu('header', ['cs' => 'Menu v záhlaví webu', 'en' => 'Header Menu', 'de' => 'Kopfzeilenmenü'], $this->headerItems());
        $this->ensureMenu('footer', ['cs' => 'Menu v zápatí webu', 'en' => 'Footer Menu', 'de' => 'Fußzeilenmenü'], $this->footerItems());
    }

    /**
     * The reference kit's header: home; "About the starter kit" with three of its feature
     * pages, the questions, the block showcase and the custom post type archives under it;
     * the blog; the shop; and contact. Labelled as the reference's items read, which is
     * each page's own title.
     *
     * @return list<array<string, mixed>>
     */
    private function headerItems(): array
    {
        $items = [
            $this->link('/', ['cs' => 'Úvodní stránka', 'en' => 'Homepage', 'de' => 'Startseite']),
            $this->withChildren(
                $this->page(DemoPagesSeeder::ABOUT, ['cs' => 'O starter kitu', 'en' => 'About the starter kit', 'de' => 'Über das Starter Kit']),
                $this->page('content-under-control', ['cs' => 'Obsah pod kontrolou', 'en' => 'Content under control', 'de' => 'Inhalte unter Kontrolle']),
                $this->page('pages-built-from-content-blocks', ['cs' => 'Stránky z obsahových bloků', 'en' => 'Pages built from content blocks', 'de' => 'Seiten aus Inhaltsblöcken']),
                $this->page('seo-from-the-first-page', ['cs' => 'SEO od první stránky', 'en' => 'SEO from the first page', 'de' => 'SEO ab der ersten Seite']),
                $this->page('faq', ['cs' => 'Otázky ke starter kitu', 'en' => 'Starter kit questions', 'de' => 'Fragen zum Starter Kit']),
                $this->page(DemoBlocksSeeder::KEY, ['cs' => 'Ukázka obsahových bloků', 'en' => 'Content block showcase', 'de' => 'Inhaltsblöcke im Überblick']),
                ...$this->postTypeArchives(),
            ),
            $this->pluginEnabled('blog')
                ? $this->item('blog.archive', 'archive', $this->blogLabel())
                : null,
            $this->pluginEnabled('shop')
                ? $this->item('shop.destination', 'catalogue', ['cs' => 'Produkty', 'en' => 'Products', 'de' => 'Produkte'])
                : null,
            $this->page('contact', ['cs' => 'Kontakt', 'en' => 'Contact', 'de' => 'Kontakt']),
        ];

        return array_values(array_filter($items));
    }

    /**
     * The blog's item, called what its archive is called: the heading written under the
     * blog's settings — the demo's "Guides" — and plain "Blog" on a site that wrote none, so
     * the menu and the page it opens never disagree.
     *
     * @return array<string, string>
     */
    private function blogLabel(): array
    {
        $labels = [];

        foreach ($this->locales() as $locale) {
            $labels[$locale] = BlogSettings::page($locale)['index_title'] ?? 'Blog';
        }

        return $labels;
    }

    /**
     * The reference kit's footer: the two legal pages.
     *
     * @return list<array<string, mixed>>
     */
    private function footerItems(): array
    {
        $items = [
            $this->page('privacy-policy', ['cs' => 'Zásady ochrany osobních údajů', 'en' => 'Privacy policy', 'de' => 'Datenschutzerklärung']),
            $this->page('cookie-policy', ['cs' => 'Zásady používání cookies', 'en' => 'Cookie policy', 'de' => 'Cookie-Richtlinie']),
        ];

        return array_values(array_filter($items));
    }

    /**
     * The archive of every active custom post type, in the local environment only.
     *
     * Only there, as in the reference: the types that exist locally are the demo's, and a
     * production seed must not put a project's own types into its menu behind its back.
     * Linked by the type's key, which the plugin renders at the reader's address: a custom
     * link would hold the default language's, and the German menu would point at the Czech
     * archive.
     *
     * @return list<array<string, mixed>>
     */
    private function postTypeArchives(): array
    {
        if (! app()->environment('local') || ! $this->pluginEnabled('custom-post-types')) {
            return [];
        }

        $items = [];

        foreach ($this->model(PostTypeContract::class)::query()->orderBy('position')->get() as $type) {
            if (! $type->isActive()) {
                continue;
            }

            $names = [];
            foreach ($this->locales() as $locale) {
                $names[$locale] = $type->typeName($locale) ?? $type->typeKey();
            }

            $items[] = $this->item('custom-post-types.archive', $type->typeKey(), $names);
        }

        return $items;
    }

    /**
     * @param  array<string, string>  $name
     * @param  list<array<string, mixed>>  $items
     */
    private function ensureMenu(string $key, array $name, array $items): void
    {
        $model = $this->model(MenuContract::class);

        $menu = $model::query()->firstOrNew(['key' => $key]);

        $existing = $menu->exists ? $menu->menuItems() : [];
        $merged = $existing;

        foreach ($items as $item) {
            if (! $this->contains($existing, $item)) {
                $merged[] = $item;
            }
        }

        if ($menu->exists && $merged === $existing) {
            return;
        }

        if (! $menu->exists) {
            $menu->setAttribute('name', $this->translations($name));
        }

        $menu->setAttribute('items', $merged);
        $menu->save();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $item
     */
    private function contains(array $items, array $item): bool
    {
        return array_any($items, fn (array $candidate): bool => ($candidate['type'] ?? null) === $item['type'] && $this->same($candidate['value'] ?? null, $item['value']));
    }

    /**
     * Whether two stored values are one target: a page's key is a number as the editor and
     * this seeder write it, and may be text in a menu written otherwise; a typed address may
     * be one string, the address in every language, or per language — the default
     * language's alone is the same target.
     */
    private function same(mixed $stored, mixed $seeded): bool
    {
        $default = app(Locales::class)->defaultLocale();
        $text = static function (mixed $value) use ($default): mixed {
            if (is_int($value)) {
                return (string) $value;
            }

            return is_array($value) && array_keys($value) === [$default] ? $value[$default] : $value;
        };

        return $text($stored) === $text($seeded);
    }

    /**
     * @param  array<string, string>  $label
     * @return array<string, mixed>
     */
    private function link(string $url, array $label): array
    {
        // Per language, as the menu editor stores a typed address: the default language's,
        // which the others fall back to. One string means the same to the site, but the
        // editor would rewrite it on the first save and record an edit nobody made.
        return $this->item('navigation.custom', [app(Locales::class)->defaultLocale() => $url], $label);
    }

    /**
     * A page, when it is there to be linked to.
     *
     * @param  array<string, string>  $label
     * @return array<string, mixed>|null
     */
    private function page(string $slug, array $label): ?array
    {
        // In any language: the Czech page answers to `kontakt`, and a seed run in Czech
        // asking for `contact` must still find it.
        $found = $this->pluginEnabled('pages') ? app(Pages::class)->findInAnyLanguage($slug) : null;

        if ($found === null || ! app(Pages::class)->isVisible($found[0])) {
            return null;
        }

        // Stored by the page's key, as the menu editor stores it: an editor renaming the
        // page's address in any language leaves the item where it is. A numeric key as a
        // number, as the editor's picker gives it back: written as text ("1"), the first
        // save without a change rewrote it and the activity log recorded an edit.
        $key = $found[0]->pageKey();

        if ($key === null) {
            return null;
        }

        return $this->item('pages.page', ctype_digit($key) ? (int) $key : $key, $label);
    }

    /**
     * An item with the pages under it that are there to be linked to.
     *
     * @param  array<string, mixed>|null  $item
     * @param  array<string, mixed>|null  ...$children
     * @return array<string, mixed>|null
     */
    private function withChildren(?array $item, ?array ...$children): ?array
    {
        if ($item === null) {
            return null;
        }

        $item['children'] = array_values(array_filter($children));

        return $item;
    }

    /**
     * @param  int|string|array<string, string>  $value
     * @param  array<string, string>  $label
     * @return array<string, mixed>
     */
    private function item(string $type, int|string|array $value, array $label): array
    {
        return [
            'type' => $type,
            'value' => $value,
            'label' => $this->translations($label),
            'new_tab' => false,
            'children' => [],
        ];
    }
}
