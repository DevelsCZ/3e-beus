<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\ContactForms\Contracts\Models\ContactForm as ContactFormContract;
use Devels\Pages\Contracts\Models\Page as PageContract;
use Devels\Pages\Pages;
use Devels\Platform\Demo\Concerns\DrawsDemoImages;
use Devels\Platform\Filament\BlockLinks;
use Devels\Platform\I18n\Locales;
use Devels\Platform\Uploads\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * One page with every content block on it, as the reference kit's
 * "Ukázka obsahových bloků" had. Demo content, local only; needs `pages` and `rich-content`.
 *
 * Each block sits under a heading naming it, in the reference's order, the testimonials
 * and the team — blocks the reference's page did not have — after the selling points. A
 * block whose plugin is switched off is left out with its heading, so the page never shows
 * an empty section. Stored as the document the rich editor saves, so the page opens in the
 * editor unchanged. Runs after the posts and products seeders, which the "latest" blocks
 * list.
 *
 * The pictures are drawn here rather than shipped or copied: the reference's lived only in
 * its own storage, and a generated abstract picture carries no licence question. The video
 * is the reference's — Big Buck Bunny, © Blender Foundation, CC BY 3.0.
 *
 * A page that exists is left exactly as its editor left it.
 */
final class DemoBlocksSeeder extends Seeder
{
    use DrawsDemoImages;
    use SeedsPlatformContent;

    /** The English address as the reference had it, `/en/about-starter-kit/content-block-showcase`. */
    public const string KEY = 'content-block-showcase';

    /** The upload point the blocks' pictures are stored at, as the rich-content manifest names it. */
    private const string IMAGE_POINT = 'rich-content.images';

    /**
     * File, colours and the words for it: Czech, English, then German.
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    private const array IMAGES = [
        'foundation' => ['#1e3a8a', '#0ea5e9', 'Modulární základ webu', 'A modular foundation', 'Ein modularer Website-Unterbau'],
        'composition' => ['#4c1d95', '#ec4899', 'Kompozice obsahových bloků', 'Composing content blocks', 'Komposition von Inhaltsblöcken'],
        'services' => ['#064e3b', '#22c55e', 'Propojené moduly a služby', 'Connected modules and services', 'Verbundene Module und Dienste'],
        'library' => ['#7c2d12', '#f59e0b', 'Knihovna obsahu', 'A content library', 'Inhaltsbibliothek'],
        'commerce' => ['#134e4a', '#2dd4bf', 'Digitální obchod', 'Digital commerce', 'Digitaler Shop'],
        'languages' => ['#312e81', '#a78bfa', 'Propojení napříč jazyky', 'Across languages', 'Verbindungen zwischen Sprachen'],
    ];

    public function run(): void
    {
        if (! $this->pluginEnabled('pages') || ! $this->pluginEnabled('rich-content')) {
            return;
        }

        $existing = app(Pages::class)->findInAnyLanguage(self::KEY)[0] ?? null;

        if ($existing instanceof Model) {
            return;
        }

        $images = $this->images();
        $model = $this->model(PageContract::class);
        $content = [];

        foreach ($this->locales() as $locale) {
            $content[$locale] = $this->document($this->content($locale, $images));
        }

        // Under the page about the kit, where the reference kept it; a root page when the
        // demo pages were not seeded.
        $parent = app(Pages::class)->findInAnyLanguage(DemoPagesSeeder::ABOUT)[0] ?? null;

        $record = new $model()->forceFill([
            'title' => $this->translations(['cs' => 'Ukázka obsahových bloků', 'en' => 'Content block showcase', 'de' => 'Inhaltsblöcke im Überblick']),
            'content' => $content,
            'parent_id' => $parent?->pageKey(),
            // To the minute, as the editor's picker keeps it: a first save would drop the seconds.
            'published_at' => now()->subDay()->startOfMinute(),
        ]);
        $this->localiseSlugs($record, self::KEY, ['cs' => 'ukazka-obsahovych-bloku', 'de' => 'inhaltsbloecke-demo']);
        $record->save();
    }

    /**
     * @param  array<string, string>  $images  name => the stored value, `{disk}:{path}`
     */
    private function content(string $locale, array $images): string
    {
        // English for any language the demo has no words for, as `text()` has it.
        $t = static fn (string $cs, string $en, string $de): string => match ($locale) {
            'cs' => $cs,
            'de' => $de,
            default => $en,
        };
        $caption = static fn (string $name): string => $t(self::IMAGES[$name][2], self::IMAGES[$name][3], self::IMAGES[$name][4]);
        $image = static fn (string $name): array => [
            'images' => [$images[$name]],
            'alt' => $caption($name),
            'caption' => $caption($name),
        ];
        $contact = [['type' => BlockLinks::CUSTOM, 'label' => $t('Kontakt', 'Contact', 'Kontakt'), 'url' => app(Locales::class)->localized($t('kontakt', 'contact', 'kontakt'), $locale), 'new_tab' => false]];
        $gallery = static fn (string $type, string ...$names): array => ['type' => $type, 'items' => array_map($image, $names)];
        $three = ['foundation', 'composition', 'services'];

        $sections = [
            [$t('Hero', 'Hero', 'Hero'), 'rich-content.hero', [
                'heading' => $t('Prostor pro váš příběh', 'Room for your story', 'Raum für Ihre Geschichte'),
                'subheading' => $t('Úvodní sekce s obrázkem a tlačítkem.', 'An opening section with a picture and a button.', 'Ein Einstiegsbereich mit Bild und Schaltfläche.'),
                ...$image('foundation'),
                'alignment' => 'center', 'heading_alignment' => 'center', 'overlay' => 'dark',
                'buttons' => $contact, 'buttons_alignment' => 'center',
            ]],
            [$t('CTA', 'CTA', 'CTA'), 'rich-content.cta', [
                'heading' => $t('Navazující krok', 'The next step', 'Der nächste Schritt'),
                'text' => $t('Výzva k akci propojuje obsah s konkrétním cílem.', 'A call to action ties the content to a goal.', 'Ein Handlungsaufruf verbindet Inhalte mit einem konkreten Ziel.'),
                'heading_alignment' => 'left', 'buttons' => $contact, 'buttons_alignment' => 'left',
            ]],
            [$t('Obrázek s textem', 'Image with text', 'Bild mit Text'), 'rich-content.image-text', [
                'content' => $t(
                    '<h3>Obraz a sdělení vedle sebe</h3><p>Blok kombinuje formátovaný text s obrázkem, alternativním textem a popiskem.</p>',
                    '<h3>Picture and message side by side</h3><p>The block combines formatted text with a picture, its alternative text and a caption.</p>',
                    '<h3>Bild und Botschaft nebeneinander</h3><p>Dieser Block kombiniert formatierten Text mit Bild, Alternativtext und Bildunterschrift.</p>',
                ),
                ...$image('composition'),
                'position' => 'left',
            ]],
            [$t('Samostatný obrázek', 'Single image', 'Ausgerichtetes Bild'), 'rich-content.image-position', [...$image('services'), 'position' => 'center']],
            [$t('Galerie — grid', 'Gallery — grid', 'Galerie — grid'), 'rich-content.gallery', $gallery('grid', ...$three)],
            [$t('Galerie — masonry', 'Gallery — masonry', 'Galerie — masonry'), 'rich-content.gallery', $gallery('masonry', ...array_keys(self::IMAGES))],
            [$t('Galerie — lightbox', 'Gallery — lightbox', 'Galerie — lightbox'), 'rich-content.gallery', $gallery('lightbox', ...$three)],
            [$t('Galerie — slider', 'Gallery — slider', 'Galerie — slider'), 'rich-content.gallery', $gallery('slider', ...$three)],
            [$t('YouTube', 'YouTube', 'YouTube'), 'rich-content.youtube', [
                'video' => 'aqz-KE-bpKQ',
                'title' => 'Big Buck Bunny',
                'caption' => $t('Ukázka vloženého videa z YouTube.', 'An embedded YouTube video.', 'Beispiel eines eingebetteten YouTube-Videos.'),
                'start' => 0,
            ]],
        ];

        if ($this->pluginEnabled('faq')) {
            $sections[] = [$t('FAQ', 'FAQ', 'FAQ'), 'faq.questions', ['source' => 'all', 'group' => null]];
        }

        if ($this->pluginEnabled('usp')) {
            $sections[] = [$t('USP', 'USP', 'USP'), 'usp.points', ['source' => 'random', 'count' => 3]];
        }

        if ($this->pluginEnabled('testimonials')) {
            $sections[] = [$t('Reference', 'Testimonials', 'Kundenstimmen'), 'testimonials.quotes', ['count' => 3, 'show_rating' => true]];
        }

        if ($this->pluginEnabled('team')) {
            $sections[] = [$t('Tým', 'Team', 'Team'), 'team.members', ['count' => 3, 'show_contacts' => true]];
        }

        if ($this->pluginEnabled('blog')) {
            $sections[] = [$t('Nejnovější příspěvky', 'Latest posts', 'Neueste Beiträge'), 'blog.latest-posts', ['count' => 3, 'layout' => 'grid', 'show_excerpt' => true]];
        }

        if ($this->pluginEnabled('shop')) {
            $sections[] = [$t('Nejnovější produkty', 'Latest products', 'Neueste Produkte'), 'shop.latest-products', ['count' => 3, 'layout' => 'grid', 'show_excerpt' => true]];
        }

        if ($this->pluginEnabled('contact-forms')) {
            $sections[] = [$t('Kontaktní formulář', 'Contact form', 'Kontaktformular'), 'contact-forms.form', ['form' => $this->blockTarget(ContactFormContract::class, 'contact')]];
        }

        $html = '<p>'.$t(
            'Všechny obsahové bloky Rich Editoru na jedné stránce. Tato ukázka se vytváří pouze v lokálním prostředí.',
            'Every Rich Editor content block on one page. This showcase is created in the local environment only.',
            'Alle Inhaltsblöcke des Rich Editors auf einer Seite. Diese Demo wird nur in der lokalen Umgebung angelegt.',
        ).'</p>';

        foreach ($sections as [$heading, $id, $config]) {
            $html .= '<h2>'.e($heading).'</h2>'.$this->customBlock($id, $config);
        }

        return $html;
    }

    /**
     * The pictures, drawn and stored at the blocks' upload point, as an upload in the block
     * editor stores them: each value is `{disk}:{path}`, wherever the project points it.
     * Drawn only for a page this seeder creates, so a second run uploads nothing.
     *
     * @return array<string, string>
     */
    private function images(): array
    {
        $paths = [];

        foreach (self::IMAGES as $name => [$from, $to]) {
            $paths[$name] = Uploads::put(self::IMAGE_POINT, 'showcase-'.$name.'.png', $this->drawImage(crc32($name), $from, $to))->toString();
        }

        return $paths;
    }
}
