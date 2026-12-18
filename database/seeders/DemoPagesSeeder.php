<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Blog\Paths as BlogPaths;
use Devels\ContactForms\Contracts\Models\ContactForm as ContactFormContract;
use Devels\Faq\Contracts\Models\FaqItem as FaqItemContract;
use Devels\Pages\Contracts\Models\Page as PageContract;
use Devels\Pages\Pages;
use Devels\Platform\Content\Slug;
use Devels\Platform\Filament\BlockLinks;
use Devels\Platform\I18n\Locales;
use Devels\Usp\Contracts\Models\Usp as UspContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * The pages the reference kit's demo shows. Demo content, local only; needs the `pages`
 * plugin.
 *
 * The front page; "About the starter kit" with a page for each of its twelve features and
 * the questions under it; contact; and the note on what the demonstration is. Each page is
 * keyed by its English address, which the menu seeder asks for — except `home`, which is
 * the front page: made as the system page `Pages::FRONT_PAGE`, which the front page serves
 * whatever its address becomes, and given `home` as its address in every language.
 *
 * The blocks are the reference's, with the clients' words on the front page and the people
 * under the contact form besides, and each page is stored as the document the rich editor
 * saves (`document()`), so it renders through the same block registry an editor's would
 * and opens in the editor unchanged. A block whose plugin is switched off is left out: a
 * selling-points block needs selling points to name.
 *
 * With the SEO plugin on, every page gets the search record the reference gave it — its
 * title and excerpt. A page that exists is left exactly as its editor left it; only a
 * missing SEO record is added, as the menu seeder adds only missing items.
 */
final class DemoPagesSeeder extends Seeder
{
    use SeedsPlatformContent;

    /**
     * The overview page the features sit under, by its English address.
     */
    public const string ABOUT = 'about-starter-kit';

    /**
     * The front page's address in every language.
     */
    private const string FRONT = 'home';

    public function run(): void
    {
        if (! $this->pluginEnabled('pages')) {
            return;
        }

        foreach ($this->pages() as $slug => $page) {
            $this->ensurePage($slug, $page);
        }
    }

    /**
     * @param  array{slug: array<string, string>, parent: string|null, title: array<string, string>, excerpt: array<string, string>, content: array<string, string>}  $page
     */
    private function ensurePage(string $slug, array $page): void
    {
        $pages = app(Pages::class);

        if ($slug === self::FRONT) {
            $this->ensureFrontPage($page);

            return;
        }

        // Not `firstOrNew(['slug' => …])`: a slug is a map of locales, so a raw comparison
        // never matches and every re-seed would make a second copy. Looked up in any
        // language, because the Czech one may have its own address.
        $record = $pages->findInAnyLanguage($slug)[0] ?? null;

        if (! $record instanceof Model) {
            $parent = $page['parent'] === null ? null : $pages->findInAnyLanguage($page['parent'])[0] ?? null;
            $model = $this->model(PageContract::class);

            $record = new $model()->forceFill([
                'title' => $this->translations($page['title']),
                'excerpt' => $this->translations($page['excerpt']),
                'content' => $this->documents($page['content']),
                'parent_id' => $parent?->pageKey(),
                // To the minute, as the editor's picker keeps it: a first save would drop the seconds.
                'published_at' => now()->subDay()->startOfMinute(),
            ]);
            $this->localiseSlugs($record, $slug, $page['slug']);
            $record->save();
        }

        $this->seedSeo($record, $page['title'], $page['excerpt']);
    }

    /**
     * The front page, as the system page the front page serves.
     *
     * Made through `ensureSystemPage()`, which finds it by its key, or adopts a page already
     * at `home`, and leaves either exactly as its editor left it. Only a page it has just
     * made gets the demo's texts and blocks.
     *
     * @param  array{slug: array<string, string>, parent: string|null, title: array<string, string>, excerpt: array<string, string>, content: array<string, string>}  $page
     */
    private function ensureFrontPage(array $page): void
    {
        $pages = app(Pages::class);
        $existed = $this->model(PageContract::class)::query()->where('system_key', Pages::FRONT_PAGE)->exists()
            || $pages->findInAnyLanguage(self::FRONT) !== null;
        $locale = app(Locales::class)->defaultLocale();
        $record = $pages->ensureSystemPage(Pages::FRONT_PAGE, $this->text($page['title'], $locale), $locale, slug: self::FRONT);

        if (! $record instanceof Model) {
            return;
        }

        if (! $existed) {
            $record->forceFill([
                'title' => $this->translations($page['title']),
                'excerpt' => $this->translations($page['excerpt']),
                'content' => $this->documents($page['content']),
                // To the minute, as the editor's picker keeps it: a first save would drop the seconds.
                'published_at' => now()->subDay()->startOfMinute(),
            ]);
            $this->localiseSlugs($record, self::FRONT, $page['slug']);
            $record->save();
        }

        $this->seedSeo($record, $page['title'], $page['excerpt']);
    }

    /**
     * The reference's pages, a parent before the pages under it.
     *
     * @return array<string, array{slug: array<string, string>, parent: string|null, title: array<string, string>, excerpt: array<string, string>, content: array<string, string>}>
     */
    private function pages(): array
    {
        $about = [
            'slug' => ['cs' => 'o-starter-kitu', 'en' => self::ABOUT, 'de' => 'ueber-starter-kit'],
            'title' => ['cs' => 'O starter kitu', 'en' => 'About the starter kit', 'de' => 'Über das Starter Kit'],
            'excerpt' => [
                'cs' => 'Funkční základ pro firemní web, obsahový portál i projekt s e-shopem.',
                'en' => 'A working foundation for business websites, content portals and shop projects.',
                'de' => 'Eine funktionierende Basis für Firmenwebsites, Inhaltsportale und Shop-Projekte.',
            ],
        ];
        $contact = [
            'slug' => ['cs' => 'kontakt', 'en' => 'contact', 'de' => 'kontakt'],
            'title' => ['cs' => 'Kontakt', 'en' => 'Contact', 'de' => 'Kontakt'],
        ];
        // A form is named by its key, as an editor's block names it: `contact` is the contact
        // forms demo's general form, `web-inquiry` below its inquiry.
        $contactForm = $this->customBlock('contact-forms.form', ['form' => $this->blockTarget(ContactFormContract::class, 'contact')]);

        $pages = [
            self::FRONT => [
                'slug' => [],
                'parent' => null,
                'title' => ['cs' => 'Váš další web začíná tady', 'en' => 'Your next website starts here', 'de' => 'Ihre nächste Website beginnt hier'],
                'excerpt' => [
                    'cs' => 'Laravel starter kit s administrací, vícejazyčným obsahem a volitelným e-shopem. Prozkoumejte možnosti na tomto funkčním demu.',
                    'en' => 'A Laravel starter kit with administration, multilingual content and an optional shop. Explore its capabilities in this working demo.',
                    'de' => 'Ein Laravel Starter Kit mit Administration, mehrsprachigen Inhalten und optionalem Shop. Entdecken Sie die Funktionen in diesem Demo.',
                ],
                'content' => $this->perLocale(fn (string $locale): string => $this->homeContent($locale, $about, $contact)),
            ],
            self::ABOUT => [
                'slug' => $about['slug'],
                'parent' => null,
                'title' => $about['title'],
                'excerpt' => $about['excerpt'],
                'content' => $this->perLocale(fn (string $locale): string => $this->text([
                    'cs' => '<h2>Začněte tím, co dělá váš projekt jedinečný</h2><p>Správa obsahu, přihlášení, překlady a nastavení webu se v nových projektech opakují. Tento starter kit je spojuje do jedné aplikace s administrací a veřejnou částí.</p><h3>Pro redaktory i vývojáře</h3><p>Redaktor připraví obsah a publikaci ve Filamentu. Vývojář navazuje na Laravel, Livewire a společné služby. Vlastní typy obsahu, pole a e-shop lze zapnout podle potřeb projektu.</p><h3>Prohlédněte si možnosti v praxi</h3><p>Tento web je ukázkou samotného starter kitu. Jeho stránky, články, menu, FAQ a formuláře jsou spravované v administraci. Ukázkové produkty a scénáře slouží k prozkoumání funkcí, nikoli jako skutečné reference klientů.</p>',
                    'en' => '<h2>Start with what makes your project unique</h2><p>Content management, login, translations and site settings recur in new projects. This starter kit brings them into one application with administration and a public website.</p><h3>For editors and developers</h3><p>Editors manage content and publication in Filament. Developers build on Laravel, Livewire and shared services. Enable custom content types, fields and the shop as needed.</p><h3>Explore the possibilities</h3><p>This website demonstrates the starter kit itself. Pages, articles, menus, FAQs and forms are managed in administration. Sample products and scenarios demonstrate features rather than real client references.</p>',
                    'de' => '<h2>Mit dem Besonderen Ihres Projekts beginnen</h2><p>Inhaltsverwaltung, Anmeldung, Übersetzungen und Einstellungen wiederholen sich in neuen Projekten. Dieses Starter Kit verbindet sie in einer Anwendung mit Administration und öffentlicher Website.</p><h3>Für Redaktion und Entwicklung</h3><p>Redakteure verwalten Inhalte in Filament. Entwickler bauen auf Laravel, Livewire und gemeinsamen Diensten auf. Eigene Inhaltstypen, Felder und Shop lassen sich nach Bedarf aktivieren.</p><h3>Möglichkeiten entdecken</h3><p>Diese Website demonstriert das Starter Kit selbst. Seiten, Artikel, Menüs, FAQ und Formulare werden administriert. Beispielprodukte und Szenarien zeigen Funktionen und sind keine echten Kundenreferenzen.</p>',
                ], $locale).$this->featureList($locale, $about['slug'])),
            ],
        ];

        foreach ($this->features() as $key => $feature) {
            $pages[Slug::fromTitle($feature['title']['en'])] = [
                'slug' => self::slugs($feature['title']),
                'parent' => self::ABOUT,
                'title' => $feature['title'],
                'excerpt' => $feature['excerpt'],
                'content' => $this->perLocale(fn (string $locale): string => $this->featureContent($key, $feature, $locale)),
            ];
        }

        return $pages + [
            'faq' => [
                'slug' => [],
                'parent' => self::ABOUT,
                'title' => ['cs' => 'Otázky ke starter kitu', 'en' => 'Starter kit questions', 'de' => 'Fragen zum Starter Kit'],
                'excerpt' => [
                    'cs' => 'Odpovědi k obsahu, modulům a přizpůsobení nového projektu.',
                    'en' => 'Answers about content, modules and project customization.',
                    'de' => 'Antworten zu Inhalten, Modulen und Projektanpassungen.',
                ],
                'content' => $this->perLocale(fn (string $locale): string => $this->text([
                    'cs' => '<p>FAQ se načítají z administrace. Úprava odpovědi se projeví na této stránce i v dalších FAQ blocích.</p>',
                    'en' => '<p>FAQs are loaded from administration. Updating an answer changes this page and other FAQ blocks.</p>',
                    'de' => '<p>FAQ werden aus der Administration geladen. Änderungen erscheinen auf dieser Seite und in weiteren FAQ-Blöcken.</p>',
                ], $locale).$this->faqBlock(null)),
            ],
            'contact' => [
                'slug' => $contact['slug'],
                'parent' => null,
                'title' => $contact['title'],
                'excerpt' => [
                    'cs' => 'Vyzkoušejte formulář pro dotazy k možnostem starter kitu.',
                    'en' => 'Try the inquiry form for questions about the starter kit.',
                    'de' => 'Testen Sie das Anfrageformular zu den Möglichkeiten des Starter Kits.',
                ],
                'content' => $this->perLocale(fn (string $locale): string => $this->text([
                    'cs' => '<h2>Co chcete postavit?</h2><p>Firemní prezentaci, redakční web nebo katalog s objednávkami? Popište své cíle, potřebné jazyky a funkce. Tento formulář ukazuje příjem zpráv v administraci starter kitu.</p>',
                    'en' => '<h2>What would you like to build?</h2><p>A business website, editorial portal or catalog with ordering? Describe your goals, languages and features. This form demonstrates submissions in starter kit administration.</p>',
                    'de' => '<h2>Was möchten Sie erstellen?</h2><p>Firmenwebsite, Redaktionsportal oder Katalog mit Bestellungen? Beschreiben Sie Ziele, Sprachen und Funktionen. Dieses Formular zeigt Nachrichteneingänge in der Administration.</p>',
                ], $locale).$contactForm.$this->teamBlock($locale)),
            ],
            'demonstration' => [
                'slug' => ['cs' => 'ukazkovy-provoz', 'de' => 'demobetrieb'],
                'parent' => null,
                'title' => ['cs' => 'O ukázkovém provozu', 'en' => 'About this demonstration', 'de' => 'Über den Demobetrieb'],
                'excerpt' => [
                    'cs' => 'Jak používat ukázkový obsah, produkty a scénáře na tomto webu.',
                    'en' => 'How to use the sample content, products and scenarios on this site.',
                    'de' => 'So nutzen Sie Beispielinhalte, Produkte und Szenarien dieser Website.',
                ],
                'content' => $this->translations([
                    'cs' => '<h2>Prostor pro vyzkoušení funkcí</h2><p>Tento web představuje možnosti starter kitu. Produkty, ceny, skladové počty, objednávky a kontakty v demo datech jsou ukázkové. Případové studie a portfolio popisují modelové scénáře, nikoli výsledky skutečných zakázek.</p><h3>Přechod na vlastní projekt</h3><p>Před veřejným spuštěním upravte identitu provozovatele, obsah, kontakty a obchodní podmínky podle skutečného provozu. Vyzkoušejte formuláře a objednávky v prostředí určeném pro testování.</p>',
                    'en' => '<h2>A place to try features</h2><p>This site presents starter kit capabilities. Products, prices, stock, orders and contacts are demo data. Case studies and portfolio entries describe example scenarios rather than real client results.</p><h3>Move to your own project</h3><p>Before a public launch, adapt owner details, content, contacts and commercial terms to your actual operation. Test forms and orders in a testing environment.</p>',
                    'de' => '<h2>Funktionen ausprobieren</h2><p>Diese Website zeigt das Starter Kit. Produkte, Preise, Bestand, Bestellungen und Kontakte sind Demodaten. Fallstudien und Portfolio beschreiben Beispielszenarien statt echter Kundenergebnisse.</p><h3>Zum eigenen Projekt</h3><p>Passen Sie vor dem öffentlichen Start Betreiberangaben, Inhalte, Kontakte und Geschäftsbedingungen an den tatsächlichen Betrieb an. Testen Sie Formulare und Bestellungen in einer Testumgebung.</p>',
                ]),
            ],
        ];
    }

    /**
     * The front page: three selling points, a line, a call to look around, the newest
     * guides and the questions to start with — the reference's, block for block — and what
     * the clients say before the questions, so the demo's testimonials are seen somewhere.
     *
     * @param  array{slug: array<string, string>, title: array<string, string>, excerpt: array<string, string>}  $about
     * @param  array{slug: array<string, string>, title: array<string, string>}  $contact
     */
    private function homeContent(string $locale, array $about, array $contact): string
    {
        $html = '';

        if ($this->pluginEnabled('usp')) {
            $items = [];

            foreach ($this->model(UspContract::class)::query()->orderBy('id')->limit(3)->pluck('id') as $id) {
                if (is_int($id) || is_string($id)) {
                    $items[] = $this->blockTarget(UspContract::class, $id);
                }
            }

            $html .= $this->customBlock('usp.points', ['source' => 'manual', 'items' => $items]);
        }

        $html .= '<p>'.e($this->text([
            'cs' => 'Od první stránky po každodenní správu. Vyberte si funkce, které potřebujete dnes, a nechte si prostor pro další rozvoj.',
            'en' => 'From the first page to everyday management. Choose the features you need today and leave room to grow.',
            'de' => 'Von der ersten Seite bis zur täglichen Verwaltung. Wählen Sie heute benötigte Funktionen und lassen Sie Raum für Wachstum.',
        ], $locale)).'</p>';

        $html .= $this->customBlock('rich-content.cta', [
            'heading' => $this->text(['cs' => 'Prozkoumejte starter kit', 'en' => 'Explore the starter kit', 'de' => 'Starter Kit entdecken'], $locale),
            'text' => $this->text($about['excerpt'], $locale),
            'buttons' => [
                $this->button($this->text($about['title'], $locale), $this->pageUrl($about['slug'], $locale)),
                $this->button($this->text($contact['title'], $locale), $this->pageUrl($contact['slug'], $locale)),
            ],
        ]);

        if ($this->pluginEnabled('blog')) {
            $html .= $this->customBlock('blog.latest-posts', [
                'heading' => $this->text(['cs' => 'Inspirace pro váš web', 'en' => 'Ideas for your website', 'de' => 'Ideen für Ihre Website'], $locale),
                'count' => 6,
                'layout' => 'grid',
                'show_excerpt' => true,
            ]);
        }

        // What the clients say, before the questions a visitor still has.
        if ($this->pluginEnabled('testimonials')) {
            $html .= $this->customBlock('testimonials.quotes', [
                'heading' => $this->text(['cs' => 'Co říkají klienti', 'en' => 'What our clients say', 'de' => 'Was unsere Kunden sagen'], $locale),
                'heading_alignment' => 'center',
                'count' => 3,
                'show_rating' => true,
            ]);
        }

        return $html.$this->faqBlock(['cs' => 'Začínáme se starter kitem', 'en' => 'Getting started', 'de' => 'Einstieg ins Starter Kit']);
    }

    /**
     * A feature's page: a paragraph on it, the block that shows it where there is one, and a
     * call to read the guide the blog has on it.
     *
     * @param  array{title: array<string, string>, excerpt: array<string, string>, introduction: array<string, string>}  $feature
     */
    private function featureContent(string $key, array $feature, string $locale): string
    {
        $html = '<p>'.e($this->text($feature['introduction'], $locale)).'</p>';

        $html .= match ($key) {
            // The inquiry, with its attachments: the page promises them, and the plain contact
            // form has the Contact page already.
            'forms' => $this->customBlock('contact-forms.form', ['form' => $this->blockTarget(ContactFormContract::class, 'web-inquiry')]),
            'shop' => $this->pluginEnabled('shop') ? $this->customBlock('shop.latest-products', [
                'heading' => $this->text(['cs' => 'Prohlédněte si nabídku', 'en' => 'Explore the catalog', 'de' => 'Katalog entdecken'], $locale),
                'count' => 3,
                'layout' => 'grid',
                'show_excerpt' => true,
            ]) : '',
            // The questions the reference files under these two features.
            'editor' => $this->faqBlock(['cs' => 'Obsah a redakce', 'en' => 'Content and editing', 'de' => 'Inhalte und Redaktion']),
            'custom' => $this->faqBlock(['cs' => 'Rozšíření a provoz', 'en' => 'Extensions and operation', 'de' => 'Erweiterungen und Betrieb']),
            default => '',
        };

        // The guide is the blog post of the same title; without the blog there is nothing to
        // send the reader to, and a call to action that goes nowhere is left out.
        if ($this->pluginEnabled('blog')) {
            $html .= $this->customBlock('rich-content.cta', [
                'heading' => $this->text(['cs' => 'Jak to funguje v praxi', 'en' => 'How it works in practice', 'de' => 'So funktioniert es in der Praxis'], $locale),
                'text' => $this->text([
                    'cs' => 'Projděte si podrobnosti a možnosti nastavení v navazujícím článku.',
                    'en' => 'Read the guide for details and configuration options.',
                    'de' => 'Lesen Sie den Leitfaden zu Details und Einstellungen.',
                ], $locale),
                'buttons' => [$this->button(
                    $this->text(['cs' => 'Přečíst průvodce', 'en' => 'Read the guide', 'de' => 'Leitfaden lesen'], $locale),
                    BlogPaths::forSlug(Slug::fromTitle($this->text($feature['title'], $locale), $locale), $locale),
                )],
            ]);
        }

        return $html;
    }

    /**
     * "What you can build": every feature page, linked, with its excerpt.
     *
     * @param  array<string, string>  $parent  the overview page's slugs
     */
    private function featureList(string $locale, array $parent): string
    {
        $items = '';

        foreach ($this->features() as $feature) {
            $title = $this->text($feature['title'], $locale);
            // A path, not a URL: the address the site is served at is not known to a seed.
            $url = $this->pageUrl($parent, $locale).'/'.Slug::fromTitle($title, $locale);
            // A paragraph in each item, as the editor keeps one: it wraps the item's text in
            // one when the page is opened, and the first save would have rewritten the list.
            $items .= '<li><p><a href="'.e($url).'">'.e($title).'</a> — '.e($this->text($feature['excerpt'], $locale)).'</p></li>';
        }

        return '<h2>'.e($this->text(['cs' => 'Co můžete postavit', 'en' => 'What you can build', 'de' => 'Was Sie erstellen können'], $locale)).'</h2><ul>'.$items.'</ul>';
    }

    /**
     * The people who answer, with their contacts, under the contact form.
     */
    private function teamBlock(string $locale): string
    {
        if (! $this->pluginEnabled('team')) {
            return '';
        }

        return $this->customBlock('team.members', [
            'heading' => $this->text(['cs' => 'Kdo vám odpoví', 'en' => 'Who will answer you', 'de' => 'Wer Ihnen antwortet'], $locale),
            'count' => 3,
            'show_contacts' => true,
        ]);
    }

    /**
     * The questions block: every question, or one group's.
     *
     * A group is named by its heading in the site's default language, which is how the FAQ
     * seeder writes it and the block looks it up, kept as the block keeps it (`blockTarget()`).
     *
     * @param  array<string, string>|null  $group  the group's heading, locale => text
     */
    private function faqBlock(?array $group): string
    {
        if (! $this->pluginEnabled('faq')) {
            return '';
        }

        return $group === null
            ? $this->customBlock('faq.questions', ['source' => 'all', 'group' => null])
            : $this->customBlock('faq.questions', ['source' => 'group', 'group' => $this->blockTarget(FaqItemContract::class, $this->text($group))]);
    }

    /**
     * @param  callable(string): string  $content
     * @return array<string, string>
     */
    private function perLocale(callable $content): array
    {
        $map = [];

        foreach ($this->locales() as $locale) {
            $map[$locale] = $content($locale);
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $slug  locale => slug
     */
    private function pageUrl(array $slug, string $locale): string
    {
        return app(Locales::class)->localized('/'.$this->text($slug, $locale), $locale);
    }

    /**
     * @return array{type: string, label: string, url: string, new_tab: bool}
     */
    private function button(string $label, string $url): array
    {
        return ['type' => BlockLinks::CUSTOM, 'label' => $label, 'url' => $url, 'new_tab' => false];
    }

    /**
     * The reference's twelve features: the title and excerpt it lists them by, and the
     * paragraph that opens each one's page.
     *
     * @return array<string, array{title: array<string, string>, excerpt: array<string, string>, introduction: array<string, string>}>
     */
    private function features(): array
    {
        return [
            'content' => [
                'title' => ['cs' => 'Obsah pod kontrolou', 'en' => 'Content under control', 'de' => 'Inhalte unter Kontrolle'],
                'excerpt' => [
                    'cs' => 'Stránky a články připravíte, přeložíte a publikujete z jednoho místa.',
                    'en' => 'Prepare, translate and publish pages and articles in one place.',
                    'de' => 'Seiten und Artikel an einem Ort vorbereiten, übersetzen und veröffentlichen.',
                ],
                'introduction' => [
                    'cs' => 'Dejte redaktorům prostor soustředit se na sdělení. Strukturu webu, termíny publikace i zařazení článků mají po ruce v jednom rozhraní. Stejný základ poslouží menší prezentaci i pravidelně aktualizovanému magazínu.',
                    'en' => 'Give editors room to focus on the message. Site structure, publication dates and article organization are available in one interface, supporting both small presentations and regularly updated magazines.',
                    'de' => 'Geben Sie der Redaktion Raum für ihre Botschaft. Seitenstruktur, Termine und Artikelzuordnung stehen in einer Oberfläche bereit – für kleine Präsentationen ebenso wie regelmäßig aktualisierte Magazine.',
                ],
            ],
            'editor' => [
                'title' => ['cs' => 'Stránky z obsahových bloků', 'en' => 'Pages built from content blocks', 'de' => 'Seiten aus Inhaltsblöcken'],
                'excerpt' => [
                    'cs' => 'Sestavte prezentaci pomocí Hero, CTA, galerií, FAQ a videí.',
                    'en' => 'Build a presentation with Hero sections, CTAs, galleries, FAQs and videos.',
                    'de' => 'Gestalten Sie Präsentationen mit Hero-Bereichen, CTAs, Galerien, FAQ und Videos.',
                ],
                'introduction' => [
                    'cs' => 'Dobrá stránka potřebuje jasný rytmus: představit nabídku, vysvětlit přínos a nabídnout další krok. Obsahové bloky umožňují tuto strukturu měnit přímo v editoru a průběžně ji přizpůsobovat kampaním i novým službám.',
                    'en' => 'A good page introduces the offer, explains the benefit and provides a next step. Content blocks let editors adapt that structure for campaigns and new services.',
                    'de' => 'Eine gute Seite stellt das Angebot vor, erklärt den Nutzen und bietet einen nächsten Schritt. Inhaltsblöcke ermöglichen Anpassungen für Kampagnen und neue Leistungen direkt im Editor.',
                ],
            ],
            'localization' => [
                'title' => ['cs' => 'Více jazyků, jeden web', 'en' => 'Multiple languages, one website', 'de' => 'Mehrere Sprachen, eine Website'],
                'excerpt' => [
                    'cs' => 'Český, anglický a německý obsah včetně adres a metadat.',
                    'en' => 'Czech, English and German content, including URLs and metadata.',
                    'de' => 'Tschechische, englische und deutsche Inhalte samt URLs und Metadaten.',
                ],
                'introduction' => [
                    'cs' => 'Při vstupu na další trh nemusíte zakládat druhý web. Jazykové verze zůstávají propojené a redakce pracuje se společnou strukturou. Návštěvníci přitom dostávají obsah i adresy ve svém jazyce.',
                    'en' => 'Entering a new market does not require a second website. Language versions remain connected through a shared structure while visitors receive content and URLs in their language.',
                    'de' => 'Für einen neuen Markt brauchen Sie keine zweite Website. Sprachversionen bleiben durch eine gemeinsame Struktur verbunden; Besucher erhalten Inhalte und URLs in ihrer Sprache.',
                ],
            ],
            'seo' => [
                'title' => ['cs' => 'SEO od první stránky', 'en' => 'SEO from the first page', 'de' => 'SEO ab der ersten Seite'],
                'excerpt' => [
                    'cs' => 'Metadata, kanonické adresy, přesměrování a sitemapy ve společném základu.',
                    'en' => 'Metadata, canonical URLs, redirects and sitemaps in one foundation.',
                    'de' => 'Metadaten, kanonische URLs, Weiterleitungen und Sitemaps als gemeinsame Basis.',
                ],
                'introduction' => [
                    'cs' => 'Pečujte o to, jak se váš obsah představuje ve vyhledávání a při sdílení. Redakce upravuje metadata u konkrétní stránky, zatímco společné nastavení drží jednotnou identitu webu.',
                    'en' => 'Shape how your content appears in search and when shared. Editors manage metadata on each page while shared settings maintain a consistent site identity.',
                    'de' => 'Gestalten Sie die Darstellung Ihrer Inhalte in Suche und sozialen Medien. Die Redaktion pflegt Metadaten pro Seite; gemeinsame Einstellungen sichern eine einheitliche Identität.',
                ],
            ],
            'admin' => [
                'title' => ['cs' => 'Administrace pro váš tým', 'en' => 'Administration for your team', 'de' => 'Administration für Ihr Team'],
                'excerpt' => [
                    'cs' => 'Role, oprávnění, přehledy a hromadné akce pro každodenní práci.',
                    'en' => 'Roles, permissions, dashboards and bulk actions for everyday work.',
                    'de' => 'Rollen, Berechtigungen, Übersichten und Sammelaktionen für den Alltag.',
                ],
                'introduction' => [
                    'cs' => 'Rozdělte práci podle odpovědností. Redaktor se věnuje obsahu, správce nastavení a obchodní tým objednávkám. Přístupová práva, přehledy a filtry pomáhají každému najít právě to, co potřebuje.',
                    'en' => 'Organize work around responsibilities. Editors handle content, administrators settings and sales teams orders. Permissions, dashboards and filters help everyone find what they need.',
                    'de' => 'Verteilen Sie Aufgaben nach Verantwortung. Redaktion, Administration und Vertrieb arbeiten an Inhalten, Einstellungen und Bestellungen. Berechtigungen, Übersichten und Filter helfen bei der Orientierung.',
                ],
            ],
            'media' => [
                'title' => ['cs' => 'Média na správném místě', 'en' => 'Media where it belongs', 'de' => 'Medien am richtigen Ort'],
                'excerpt' => [
                    'cs' => 'Obrázky a soubory připojené k obsahu, s převody a responzivními variantami.',
                    'en' => 'Images and files attached to content, with conversions and responsive variants.',
                    'de' => 'Bilder und Dateien am Inhalt, mit Konvertierungen und responsiven Varianten.',
                ],
                'introduction' => [
                    'cs' => 'Vizuální materiály patří k příběhu stránky. Ukládejte fotografie a přílohy přímo u obsahu, používejte galerii pro větší kolekce a doplňujte popisky tam, kde pomohou návštěvníkům porozumět.',
                    'en' => 'Visual material belongs with the story. Keep photos and attachments with their content, use galleries for collections and add captions where they help visitors understand.',
                    'de' => 'Bildmaterial gehört zur Geschichte der Seite. Speichern Sie Fotos und Anhänge am Inhalt, nutzen Sie Galerien für Sammlungen und ergänzen Sie hilfreiche Beschriftungen.',
                ],
            ],
            'forms' => [
                'title' => ['cs' => 'Formuláře a kontakt s návštěvníky', 'en' => 'Forms and visitor communication', 'de' => 'Formulare und Besucherkontakt'],
                'excerpt' => [
                    'cs' => 'Poptávky, přílohy, oznámení a newsletter se správou v administraci.',
                    'en' => 'Inquiries, attachments, notifications and newsletter management.',
                    'de' => 'Anfragen, Anhänge, Benachrichtigungen und Newsletter-Verwaltung.',
                ],
                'introduction' => [
                    'cs' => 'Proměňte zájem návštěvníka v konkrétní zadání. Vyberte vhodná pole a umístěte formulář vedle nabídky, ke které se vztahuje. Následující formulář je funkční příklad takového kontaktu.',
                    'en' => 'Turn visitor interest into a clear brief. Choose the right fields and place the form beside the relevant offer. The following form is a working example.',
                    'de' => 'Machen Sie aus Interesse eine konkrete Anfrage. Wählen Sie passende Felder und platzieren Sie das Formular beim jeweiligen Angebot. Das folgende Formular ist ein funktionierendes Beispiel.',
                ],
            ],
            'shop' => [
                'title' => ['cs' => 'E-shop jako volitelný modul', 'en' => 'An optional shop module', 'de' => 'Ein optionales Shop-Modul'],
                'excerpt' => [
                    'cs' => 'Katalog, košík, objednávky a doklady propojené s administrací.',
                    'en' => 'Catalog, cart, orders and documents connected to administration.',
                    'de' => 'Katalog, Warenkorb, Bestellungen und Dokumente mit Administration.',
                ],
                'introduction' => [
                    'cs' => 'Představte nabídku přehledně a nechte zákazníka projít od výběru až k objednávce. Katalog níže ukazuje, jak lze produkty uspořádat a propojit s obsahem stránky. Modul můžete využít, až jej váš projekt potřebuje.',
                    'en' => 'Present your offer clearly and guide visitors from selection to ordering. The catalog below shows how products connect with page content. Enable the module when your project needs it.',
                    'de' => 'Präsentieren Sie Ihr Angebot übersichtlich und führen Sie Besucher von der Auswahl zur Bestellung. Der folgende Katalog verbindet Produkte und Seiteninhalt. Aktivieren Sie das Modul nach Bedarf.',
                ],
            ],
            'custom' => [
                'title' => ['cs' => 'Vlastní typy obsahu a pole', 'en' => 'Custom content types and fields', 'de' => 'Eigene Inhaltstypen und Felder'],
                'excerpt' => [
                    'cs' => 'Portfolio, případové studie a události jako příklady rozšíření dat.',
                    'en' => 'Portfolio, case studies and events demonstrate structured extensions.',
                    'de' => 'Portfolio, Fallstudien und Veranstaltungen als strukturierte Erweiterungen.',
                ],
                'introduction' => [
                    'cs' => 'Každý obor pracuje s jinými údaji. Portfolio potřebuje informace o projektu, událost termín a kapacitu. Vlastní typy obsahu a pole dávají těmto informacím místo v administraci a připravují je pro další využití.',
                    'en' => 'Every domain needs different information. A portfolio needs project details; an event needs dates and capacity. Custom types and fields organize these records for further use.',
                    'de' => 'Jede Branche benötigt andere Angaben. Ein Portfolio braucht Projektdetails, eine Veranstaltung Termine und Kapazität. Eigene Typen und Felder ordnen diese Informationen für die weitere Nutzung.',
                ],
            ],
            'api' => [
                'title' => ['cs' => 'API a propojení aplikací', 'en' => 'API and application connections', 'de' => 'API und Anwendungsanbindung'],
                'excerpt' => [
                    'cs' => 'Verzované API, tokenové přístupy a podklady pro integraci.',
                    'en' => 'Versioned APIs, token access and integration documentation.',
                    'de' => 'Versionierte APIs, Tokenzugriffe und Integrationsunterlagen.',
                ],
                'introduction' => [
                    'cs' => 'Web nemusí fungovat odděleně od ostatních aplikací. Připravené API poskytuje výchozí bod pro sdílení dat, zatímco oprávnění určují rozsah přístupu jednotlivých klientů.',
                    'en' => 'Your website need not operate in isolation. The API provides a starting point for sharing data while permissions define each client’s access.',
                    'de' => 'Ihre Website muss nicht isoliert arbeiten. Die API bildet den Ausgangspunkt für Datenaustausch; Berechtigungen bestimmen den Zugriff jedes Clients.',
                ],
            ],
            'integrations' => [
                'title' => ['cs' => 'Nastavení a integrace', 'en' => 'Settings and integrations', 'de' => 'Einstellungen und Integrationen'],
                'excerpt' => [
                    'cs' => 'Identita webu, analytika, překlady a ochrana formulářů na jednom místě.',
                    'en' => 'Site identity, analytics, translation and form protection in one place.',
                    'de' => 'Website-Identität, Analyse, Übersetzung und Formularschutz an einem Ort.',
                ],
                'introduction' => [
                    'cs' => 'Slaďte web se svou značkou a připojte služby, které skutečně využíváte. Společná nastavení omezují opakované úpravy a integrace můžete zavádět postupně podle potřeb projektu.',
                    'en' => 'Align the website with your brand and connect services you actually use. Shared settings reduce repeated edits, and integrations can be introduced as needed.',
                    'de' => 'Stimmen Sie die Website auf Ihre Marke ab und verbinden Sie tatsächlich benötigte Dienste. Gemeinsame Einstellungen reduzieren wiederholte Anpassungen; Integrationen führen Sie nach Bedarf ein.',
                ],
            ],
            'development' => [
                'title' => ['cs' => 'Základ pro další vývoj', 'en' => 'A foundation for further development', 'de' => 'Eine Basis für die Weiterentwicklung'],
                'excerpt' => [
                    'cs' => 'Laravel, Filament, Livewire a společné postupy pro nový projekt.',
                    'en' => 'Laravel, Filament, Livewire and shared practices for new projects.',
                    'de' => 'Laravel, Filament, Livewire und gemeinsame Abläufe für neue Projekte.',
                ],
                'introduction' => [
                    'cs' => 'Společné technické základy už jsou připravené. Další práci můžete věnovat procesům, vzhledu a datům, které váš projekt odlišují. Navazujte na existující strukturu a rozšiřujte ji po ucelených částech.',
                    'en' => 'The shared technical foundation is ready. Focus further work on workflows, design and data that distinguish your project. Build on the existing structure in coherent steps.',
                    'de' => 'Die gemeinsame technische Basis steht bereit. Konzentrieren Sie sich auf Abläufe, Design und Daten Ihres Projekts. Erweitern Sie die vorhandene Struktur in zusammenhängenden Schritten.',
                ],
            ],
        ];
    }
}
