<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\CustomPostTypes\Contracts\Models\PostType as PostTypeContract;
use Devels\Navigation\Contracts\Models\Menu as MenuContract;
use Devels\Pages\Contracts\Models\Page as PageContract;
use Devels\Pages\Pages;
use Devels\Platform\I18n\Locales;
use Illuminate\Database\Seeder;

/**
 * The two menus the theme renders: `header` and `footer`. Runs always, last; needs the
 * `navigation` plugin.
 *
 * Each item is stored as `{type, value, label}` — the shape `Navigation::render()` resolves,
 * a page by its key so that renaming its address keeps it in the menu — and points at a
 * target that exists right now: a page only when it is published, the open positions only
 * while their post type is active. An item to nowhere
 * would be dropped by the renderer anyway; not writing it keeps `brokenItems()` honest.
 *
 * A menu that already exists is not rewritten. Whatever an editor arranged stays as it is,
 * and only seeded items it does not have yet are appended. Items are matched by type and value, so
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

        $this->ensureMenu('header', ['cs' => 'Menu v záhlaví webu', 'en' => 'Header Menu'], $this->headerItems());
        $this->ensureMenu('footer', ['cs' => 'Menu v zápatí webu', 'en' => 'Footer Menu'], $this->footerItems());
    }

    /**
     * The header of the design: the four pages and the open positions, in the order a
     * visitor reads them. The front page is the logo's link, so it has no item of its own.
     *
     * @return list<array<string, mixed>>
     */
    private function headerItems(): array
    {
        return array_values(array_filter($this->mainItems()));
    }

    /**
     * The footer: the same pages as the header, and the privacy policy the inquiry form's
     * consent refers to.
     *
     * @return list<array<string, mixed>>
     */
    private function footerItems(): array
    {
        return array_values(array_filter([
            ...$this->mainItems(),
            $this->systemPage('privacy-policy', ['cs' => 'Ochrana osobních údajů', 'en' => 'Privacy policy']),
        ]));
    }

    /**
     * @return list<array<string, mixed>|null>
     */
    private function mainItems(): array
    {
        return [
            $this->page('o-nas', ['cs' => 'O nás']),
            $this->page('strojni-vybaveni', ['cs' => 'Strojní vybavení']),
            $this->page('certifikace-iso', ['cs' => 'Certifikace ISO']),
            $this->postTypeArchive('volna-mista', ['cs' => 'Volná místa']),
            $this->page('kontakt', ['cs' => 'Kontakt']),
        ];
    }

    /**
     * A system page — the privacy policy — by its key: on a Czech-only site it has no
     * address under the key in any language, so `page()` would not find it.
     *
     * @param  array<string, string>  $label
     * @return array<string, mixed>|null
     */
    private function systemPage(string $key, array $label): ?array
    {
        if (! $this->pluginEnabled('pages')) {
            return null;
        }

        $page = $this->model(PageContract::class)::query()->where('system_key', $key)->first();

        if (! $page instanceof PageContract || ! app(Pages::class)->isVisible($page) || $page->pageKey() === null) {
            return null;
        }

        $id = $page->pageKey();

        return $this->item('pages.page', ctype_digit($id) ? (int) $id : $id, $label);
    }

    /**
     * A post type's archive, when the type is there and active. Linked by the type's key,
     * which the plugin renders at the reader's address.
     *
     * @param  array<string, string>  $label
     * @return array<string, mixed>|null
     */
    private function postTypeArchive(string $key, array $label): ?array
    {
        if (! $this->pluginEnabled('custom-post-types')) {
            return null;
        }

        $type = $this->model(PostTypeContract::class)::query()->where('key', $key)->first();

        return $type instanceof PostTypeContract && $type->isActive()
            ? $this->item('custom-post-types.archive', $key, $label)
            : null;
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
