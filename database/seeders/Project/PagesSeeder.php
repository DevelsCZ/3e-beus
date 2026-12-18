<?php

declare(strict_types=1);

namespace Database\Seeders\Project;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\ContactForms\Contracts\Models\ContactForm;
use Devels\Pages\Contracts\Models\Page;
use Devels\Pages\Pages;
use Devels\Platform\I18n\Locales;
use Devels\Platform\Seeding\ProjectDataSeeder;
use Devels\Platform\Uploads\Uploads;
use Illuminate\Database\Eloquent\Model;

/**
 * The site's pages — the front page, O nás, Strojní vybavení, Certifikace ISO and Kontakt —
 * from `database/data/pages.php`, with the blocks the file names written the way the
 * editor stores them.
 *
 * A page is found by its address in any language and created only when missing: what an
 * editor wrote after the first seed stays. The front page is the system page the site's
 * root serves.
 */
final class PagesSeeder extends ProjectDataSeeder
{
    use SeedsPlatformContent;

    /** Where the editor's image blocks keep their pictures. */
    private const string IMAGE_POINT = 'rich-content.images';

    public function run(): void
    {
        if (! $this->pluginEnabled('pages')) {
            return;
        }

        foreach ($this->data('pages') as $slug => $page) {
            if (is_string($slug) && is_array($page)) {
                $this->ensure($slug, $page);
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $page
     */
    private function ensure(string $slug, array $page): void
    {
        $pages = app(Pages::class);
        $locale = app(Locales::class)->defaultLocale();
        $title = $this->texts($page['title'] ?? null);

        if (($page['front'] ?? false) === true) {
            $existed = $this->model(Page::class)::query()->where('system_key', Pages::FRONT_PAGE)->exists()
                || $pages->findInAnyLanguage($slug) !== null;
            $record = $pages->ensureSystemPage(Pages::FRONT_PAGE, $this->text($title, $locale), $locale, slug: $slug);
        } else {
            $found = $pages->findInAnyLanguage($slug)[0] ?? null;
            $existed = $found !== null;
            $record = $found ?? new ($this->model(Page::class))();
        }

        if (! $record instanceof Model) {
            return;
        }

        if (! $existed) {
            $record->forceFill([
                'title' => $this->translations($title),
                'eyebrow' => $this->translations($this->texts($page['eyebrow'] ?? null)),
                'excerpt' => $this->translations($this->texts($page['excerpt'] ?? null)),
                'content' => $this->documents($this->translations($this->content($page))),
                // To the minute, as the editor's picker keeps it: a first save would drop the seconds.
                'published_at' => now()->subDay()->startOfMinute(),
            ]);
            $this->localiseSlugs($record, $slug, [$locale => $slug]);
            $record->save();

            if (is_string($page['image'] ?? null)) {
                $this->image($record, $page['image']);
            }
        }

        $this->seedSeo($record, $this->texts($page['seo'] ?? null) ?: $title, $this->texts($page['excerpt'] ?? null), [
            'robots' => 'index, follow',
            'og_type' => 'website',
            'twitter_card' => 'summary_large_image',
        ]);
    }

    /**
     * The page's HTML in each language, its `[[block:N]]` markers replaced by the blocks.
     *
     * @param  array<array-key, mixed>  $page
     * @return array<string, string>
     */
    private function content(array $page): array
    {
        $blocks = is_array($page['blocks'] ?? null) ? array_values($page['blocks']) : [];
        $html = [];

        foreach ($this->texts($page['content'] ?? null) as $locale => $text) {
            $html[$locale] = (string) preg_replace_callback(
                '/\[\[block:(\d+)]]/',
                fn (array $match): string => is_array($blocks[(int) $match[1]] ?? null) ? $this->block($blocks[(int) $match[1]], $locale) : '',
                $text,
            );
        }

        return $html;
    }

    /**
     * @param  array<array-key, mixed>  $block
     */
    private function block(array $block, string $locale): string
    {
        $id = $block[0] ?? null;
        $string = static fn (string $key): string => is_string($block[$key] ?? null) ? $block[$key] : '';

        return match ($id) {
            'contact-forms.form' => $this->customBlock($id, ['form' => $this->blockTarget(ContactForm::class, $string('form'))]),
            'rich-content.button' => $this->customBlock($id, [
                'label' => $string('label'),
                'url' => app(Locales::class)->localized('/'.$string('page'), $locale),
                'new_tab' => false,
            ]),
            'rich-content.image-text' => $this->customBlock($id, [
                'content' => $string('content'),
                'images' => [Uploads::put(self::IMAGE_POINT, basename($string('image')), (string) file_get_contents($this->dataPath($string('image'))))->toString()],
                'alt' => $string('alt'),
                'caption' => '',
                'position' => $string('position') === 'left' ? 'left' : 'right',
            ]),
            // A block without settings, as the machine park: `match` compares, so the test
            // for a string goes in the default arm.
            default => is_string($id) ? $this->customBlock($id, []) : '',
        };
    }

    /**
     * @return array<string, string>
     */
    private function texts(mixed $value): array
    {
        $texts = [];

        foreach (is_array($value) ? $value : [] as $locale => $text) {
            if (is_string($locale) && is_string($text)) {
                $texts[$locale] = $text;
            }
        }

        return $texts;
    }
}
