<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Blog\Contracts\Models\Post as PostContract;
use Devels\CustomFields\Contracts\Models\CustomField as CustomFieldContract;
use Devels\CustomFields\CustomFieldValues;
use Devels\CustomPostTypes\Contracts\Models\CustomPost as CustomPostContract;
use Devels\CustomPostTypes\Contracts\Models\PostType as PostTypeContract;
use Devels\Platform\Content\Slug;
use Devels\Platform\Demo\DemoStory;
use Devels\Platform\I18n\Locales;
use Devels\Shop\Contracts\Models\Product as ProductContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * The custom fields the running reference shows, where it shows them, and their values.
 * Demo content, local only; needs the `custom-fields` plugin.
 *
 * The running site at http://localhost:8900 is the evidence, not the reference's
 * `CustomFieldGroupSeeder` (docs/final-reference-parity-progress.md): the owner replaced
 * most of the seeded groups there. What it still shows are four groups — practical
 * information on every article, and one group per post type — and the reference has since
 * added a fifth, what every product includes. The seeder's event group is
 * the one it kept, renamed, so its keys, descriptions and its registration link, which no
 * workshop fills, carry over; labels are the running site's. The texts are fixtures, which
 * AGENTS.md lets a seeder carry over.
 *
 * This platform has no field groups (an approved difference, see the theme's
 * `custom-fields/public` view), so a group survives only as the order of its fields and as
 * the place they are attached to:
 *
 * - "on every article" and "on every product" become the field's target, by morph class;
 * - "on the posts of one type" becomes a target of custom posts, plus the field's key on
 *   that type — which is how the custom-post-types plugin chooses a type's fields.
 *
 * A place whose plugin is off is left out, and its fields are not made: no targets means
 * "every model", the opposite of what the reference asked for.
 *
 * Runs after the blog, the post types and the products, whose records it fills, and finds
 * each record by its title, a product by its SKU; one that is not there is skipped. A value is written only where the record
 * has none, so a second run keeps what an editor changed. The reference showed every field
 * of a record on the site, so every field is public.
 */
final class DemoCustomFieldsSeeder extends Seeder
{
    use SeedsPlatformContent;

    public function run(): void
    {
        if (! $this->pluginEnabled('custom-fields')) {
            return;
        }

        $this->seedFields();
        $this->attachToPostTypes();
        $this->seedValues();
    }

    private function seedFields(): void
    {
        $model = $this->model(CustomFieldContract::class);
        $position = 0;

        foreach ($this->groups() as $group) {
            $targets = $this->targets($group['on']);

            foreach ($group['fields'] as $key => $field) {
                $position++;

                if ($targets === []) {
                    continue;
                }

                $row = $model::query()->firstOrNew(['key' => $key]);

                if ($row->exists) {
                    continue;
                }

                $row->forceFill([
                    'label' => $this->translations($field['label']),
                    'description' => isset($field['description']) ? $this->translations($field['description']) : null,
                    'type' => $field['type'],
                    'required' => $field['required'] ?? false,
                    'localized' => $field['localized'] ?? false,
                    'configuration' => isset($field['options']) ? ['options' => $field['options']] : null,
                    'targets' => $targets,
                    'is_public' => true,
                    'position' => $position,
                ])->save();
            }
        }
    }

    /**
     * Names each type-bound group's fields on its type, after the ones it already has.
     */
    private function attachToPostTypes(): void
    {
        if (! $this->pluginEnabled('custom-post-types')) {
            return;
        }

        $types = $this->model(PostTypeContract::class);

        foreach ($this->groups() as $group) {
            if (! str_starts_with($group['on'], 'type:')) {
                continue;
            }

            $type = $types::query()->where('key', substr($group['on'], 5))->first();

            if (! $type instanceof PostTypeContract) {
                continue;
            }

            $keys = array_values(array_unique([...$type->fieldKeys(), ...array_keys($group['fields'])]));

            if ($keys !== $type->fieldKeys()) {
                $type->forceFill(['field_keys' => $keys])->save();
            }
        }
    }

    private function seedValues(): void
    {
        $values = app(CustomFieldValues::class);

        foreach ($this->values() as $record) {
            $owner = $this->owner($record['owner']);

            if (! $owner instanceof Model) {
                continue;
            }

            foreach ($record['values'] as $key => $value) {
                // A field this run did not make, or made while the owner's plugin was off,
                // does not apply to the owner, and the service refuses a value for it.
                $field = $this->model(CustomFieldContract::class)::query()->where('key', $key)->first();

                if (! $field instanceof CustomFieldContract || ! $field->appliesTo($owner)) {
                    continue;
                }

                if (! is_array($value)) {
                    if ($values->get($owner, $key) === null) {
                        $values->set($owner, $key, $value);
                    }

                    continue;
                }

                foreach ($this->translations($value) as $locale => $text) {
                    if ($values->get($owner, $key, $locale) === null) {
                        $values->set($owner, $key, $text, $locale);
                    }
                }
            }
        }
    }

    /**
     * The morph classes a group's place stands for; none when that place's plugin is off.
     *
     * @return list<string>
     */
    private function targets(string $on): array
    {
        [$plugin, $contract] = match ($on) {
            'post' => ['blog', PostContract::class],
            'product' => ['shop', ProductContract::class],
            default => ['custom-post-types', CustomPostContract::class],
        };

        return $this->pluginEnabled($plugin) ? [new ($this->model($contract))()->getMorphClass()] : [];
    }

    /**
     * The record a set of values belongs to, found the way the seeder that made it names it.
     *
     * @param  array{on: string, titles?: array<string, string>}  $owner
     */
    private function owner(array $owner): ?Model
    {
        if ($owner['on'] === 'post') {
            return $this->pluginEnabled('blog') ? $this->byTitle($this->model(PostContract::class), $owner['titles'] ?? []) : null;
        }

        if ($owner['on'] === 'product') {
            return $this->pluginEnabled('shop') ? $this->byTitle($this->model(ProductContract::class), $owner['titles'] ?? []) : null;
        }

        if (! $this->pluginEnabled('custom-post-types')) {
            return null;
        }

        $type = $this->model(PostTypeContract::class)::query()->where('key', substr($owner['on'], 5))->first();

        return $type instanceof Model
            ? $this->byTitle($this->model(CustomPostContract::class), $owner['titles'] ?? [], ['post_type_id' => $type->getKey()])
            : null;
    }

    /**
     * Found by the address its title derives, like `alreadySeeded()` asks whether it exists.
     *
     * @param  class-string<Model>  $model
     * @param  array<string, string>  $titles
     * @param  array<string, mixed>  $scope
     */
    private function byTitle(string $model, array $titles, array $scope = []): ?Model
    {
        $locale = app(Locales::class)->defaultLocale();
        $query = $model::query()->whereTranslation('slug', Slug::fromTitle($this->text($titles, $locale), $locale), $locale);

        foreach ($scope as $column => $value) {
            $query->where($column, $value);
        }

        return $query->first();
    }

    /**
     * The groups the running site shows, each with where it is attached: `post` for every
     * article, `product` for every product, or `type:<key>` for the posts of one custom
     * post type.
     *
     * The labels are the running site's. A description is carried over only where the
     * seeder's field is the same field; the running site does not show descriptions.
     *
     * @return list<array{on: string, fields: array<string, array{label: array<string, string>, description?: array<string, string>, type: string, required?: bool, localized?: bool, options?: array<string, string>}>}>
     */
    private function groups(): array
    {
        return [
            // "Praktické informace" — Practical information.
            [
                'on' => 'post',
                'fields' => [
                    'reading-time' => [
                        'label' => ['cs' => 'Doba čtení (minuty)', 'en' => 'Reading time (minutes)', 'de' => 'Lesezeit (Minuten)'],
                        'description' => ['cs' => 'Odhadovaná doba čtení v minutách', 'en' => 'Estimated reading time in minutes', 'de' => 'Geschätzte Lesezeit in Minuten'],
                        'type' => 'number',
                    ],
                    'article-audience' => [
                        'label' => ['cs' => 'Pro koho je článek', 'en' => 'Who this guide is for', 'de' => 'Zielgruppe'],
                        'type' => 'text',
                        'localized' => true,
                    ],
                    'article-takeaway' => [
                        'label' => ['cs' => 'Co si odnesete', 'en' => 'What you will learn', 'de' => 'Was Sie lernen'],
                        'type' => 'text',
                        'localized' => true,
                    ],
                ],
            ],
            // "O realizaci" — Project details.
            [
                'on' => 'type:portfolio',
                'fields' => [
                    'portfolio-industry' => [
                        'label' => ['cs' => 'Obor', 'en' => 'Industry', 'de' => 'Branche'],
                        'type' => 'text',
                        'localized' => true,
                    ],
                    'portfolio-stack' => [
                        'label' => ['cs' => 'Použité technologie', 'en' => 'Technology stack', 'de' => 'Technologien'],
                        'type' => 'text',
                    ],
                    'portfolio-scope' => [
                        'label' => ['cs' => 'Rozsah řešení', 'en' => 'Project scope', 'de' => 'Projektumfang'],
                        'type' => 'text',
                        'localized' => true,
                    ],
                    'portfolio-completion-date' => [
                        'label' => ['cs' => 'Datum dokončení', 'en' => 'Completion date', 'de' => 'Abschlussdatum'],
                        'description' => ['cs' => 'Datum předání projektu', 'en' => 'Project delivery date', 'de' => 'Datum der Projektübergabe'],
                        'type' => 'date',
                    ],
                ],
            ],
            // "Zadání a přínos" — Challenge and value.
            [
                'on' => 'type:case-studies',
                'fields' => [
                    'case-study-starting-point' => [
                        'label' => ['cs' => 'Výchozí situace', 'en' => 'Starting point', 'de' => 'Ausgangslage'],
                        'type' => 'textarea',
                        'localized' => true,
                    ],
                    'case-study-benefits' => [
                        'label' => ['cs' => 'Přínos řešení', 'en' => 'Solution benefits', 'de' => 'Nutzen der Lösung'],
                        'type' => 'textarea',
                        'localized' => true,
                    ],
                    'case-study-scope' => [
                        'label' => ['cs' => 'Modelový rozsah (týdny)', 'en' => 'Illustrative scope (weeks)', 'de' => 'Beispielumfang (Wochen)'],
                        'type' => 'number',
                    ],
                ],
            ],
            // "Informace o workshopu" — Workshop details; the seeder's "Informace o události".
            [
                'on' => 'type:events',
                'fields' => [
                    'event-start-date' => [
                        'label' => ['cs' => 'Začátek', 'en' => 'Start', 'de' => 'Beginn'],
                        'description' => ['cs' => 'Datum a čas začátku události', 'en' => 'Event start date and time', 'de' => 'Datum und Uhrzeit des Beginns'],
                        'type' => 'datetime',
                        'required' => true,
                    ],
                    'event-end-date' => [
                        'label' => ['cs' => 'Konec', 'en' => 'End', 'de' => 'Ende'],
                        'description' => ['cs' => 'Datum a čas konce události', 'en' => 'Event end date and time', 'de' => 'Datum und Uhrzeit des Endes'],
                        'type' => 'datetime',
                    ],
                    'event-venue' => [
                        'label' => ['cs' => 'Místo konání', 'en' => 'Venue', 'de' => 'Veranstaltungsort'],
                        'description' => ['cs' => 'Fyzické nebo online místo konání', 'en' => 'Physical or online venue location', 'de' => 'Veranstaltungsort vor Ort oder online'],
                        'type' => 'text',
                        'localized' => true,
                    ],
                    'event-registration-url' => [
                        'label' => ['cs' => 'URL registrace', 'en' => 'Registration URL', 'de' => 'Anmelde-URL'],
                        'description' => ['cs' => 'Odkaz na registrační formulář', 'en' => 'Link to registration form', 'de' => 'Link zum Anmeldeformular'],
                        'type' => 'url',
                    ],
                    'event-capacity' => [
                        'label' => ['cs' => 'Kapacita účastníků', 'en' => 'Participant capacity', 'de' => 'Teilnehmerkapazität'],
                        'description' => ['cs' => 'Maximální počet účastníků', 'en' => 'Maximum number of attendees', 'de' => 'Maximale Teilnehmerzahl'],
                        'type' => 'number',
                    ],
                    'event-is-online' => [
                        'label' => ['cs' => 'Online workshop', 'en' => 'Online workshop', 'de' => 'Online-Workshop'],
                        'description' => ['cs' => 'Označit jako online událost', 'en' => 'Mark as online event', 'de' => 'Als Online-Veranstaltung kennzeichnen'],
                        'type' => 'boolean',
                    ],
                ],
            ],
            // "Co řešení obsahuje" — What is included; the reference's `product-specifications`.
            [
                'on' => 'product',
                'fields' => [
                    'product-deliverables' => [
                        'label' => ['cs' => 'Obsah balíčku', 'en' => 'Deliverables', 'de' => 'Lieferumfang'],
                        'type' => 'textarea',
                        'localized' => true,
                    ],
                    'product-compatibility' => [
                        'label' => ['cs' => 'Technický základ', 'en' => 'Technical foundation', 'de' => 'Technische Grundlage'],
                        'type' => 'text',
                    ],
                    'product-audience' => [
                        'label' => ['cs' => 'Vhodné pro', 'en' => 'Suitable for', 'de' => 'Geeignet für'],
                        'type' => 'text',
                        'localized' => true,
                    ],
                ],
            ],
        ];
    }

    /**
     * The values the running site shows, per record, the record named by its title.
     *
     * A translated value is a map of languages; anything else is one value for all.
     *
     * @return list<array{owner: array{on: string, titles?: array<string, string>}, values: array<string, scalar|array<string, string>>}>
     */
    private function values(): array
    {
        return [
            ...$this->products(),
            $this->article(['cs' => 'Administrace pro váš tým', 'en' => 'Administration for your team', 'de' => 'Administration für Ihr Team'], 8, ['cs' => 'Role, oprávnění, přehledy a hromadné akce pro každodenní práci.', 'en' => 'Roles, permissions, dashboards and bulk actions for everyday work.', 'de' => 'Rollen, Berechtigungen, Übersichten und Sammelaktionen für den Alltag.']),
            $this->article(['cs' => 'API a propojení aplikací', 'en' => 'API and application connections', 'de' => 'API und Anwendungsanbindung'], 8, ['cs' => 'Verzované API, tokenové přístupy a podklady pro integraci.', 'en' => 'Versioned APIs, token access and integration documentation.', 'de' => 'Versionierte APIs, Tokenzugriffe und Integrationsunterlagen.']),
            $this->article(['cs' => 'E-shop jako volitelný modul', 'en' => 'An optional shop module', 'de' => 'Ein optionales Shop-Modul'], 6, ['cs' => 'Katalog, košík, objednávky a doklady propojené s administrací.', 'en' => 'Catalog, cart, orders and documents connected to administration.', 'de' => 'Katalog, Warenkorb, Bestellungen und Dokumente mit Administration.']),
            $this->article(['cs' => 'Formuláře a kontakt s návštěvníky', 'en' => 'Forms and visitor communication', 'de' => 'Formulare und Besucherkontakt'], 5, ['cs' => 'Poptávky, přílohy, oznámení a newsletter se správou v administraci.', 'en' => 'Inquiries, attachments, notifications and newsletter management.', 'de' => 'Anfragen, Anhänge, Benachrichtigungen und Newsletter-Verwaltung.']),
            $this->article(['cs' => 'Média na správném místě', 'en' => 'Media where it belongs', 'de' => 'Medien am richtigen Ort'], 4, ['cs' => 'Obrázky a soubory připojené k obsahu, s převody a responzivními variantami.', 'en' => 'Images and files attached to content, with conversions and responsive variants.', 'de' => 'Bilder und Dateien am Inhalt, mit Konvertierungen und responsiven Varianten.']),
            $this->article(['cs' => 'Nastavení a integrace', 'en' => 'Settings and integrations', 'de' => 'Einstellungen und Integrationen'], 4, ['cs' => 'Identita webu, analytika, překlady a ochrana formulářů na jednom místě.', 'en' => 'Site identity, analytics, translation and form protection in one place.', 'de' => 'Website-Identität, Analyse, Übersetzung und Formularschutz an einem Ort.']),
            $this->article(['cs' => 'Obsah pod kontrolou', 'en' => 'Content under control', 'de' => 'Inhalte unter Kontrolle'], 4, ['cs' => 'Stránky a články připravíte, přeložíte a publikujete z jednoho místa.', 'en' => 'Prepare, translate and publish pages and articles in one place.', 'de' => 'Seiten und Artikel an einem Ort vorbereiten, übersetzen und veröffentlichen.']),
            $this->article(['cs' => 'SEO od první stránky', 'en' => 'SEO from the first page', 'de' => 'SEO ab der ersten Seite'], 7, ['cs' => 'Metadata, kanonické adresy, přesměrování a sitemapy ve společném základu.', 'en' => 'Metadata, canonical URLs, redirects and sitemaps in one foundation.', 'de' => 'Metadaten, kanonische URLs, Weiterleitungen und Sitemaps als gemeinsame Basis.']),
            $this->article(['cs' => 'Stránky z obsahových bloků', 'en' => 'Pages built from content blocks', 'de' => 'Seiten aus Inhaltsblöcken'], 5, ['cs' => 'Sestavte prezentaci pomocí Hero, CTA, galerií, FAQ a videí.', 'en' => 'Build a presentation with Hero sections, CTAs, galleries, FAQs and videos.', 'de' => 'Gestalten Sie Präsentationen mit Hero-Bereichen, CTAs, Galerien, FAQ und Videos.']),
            $this->article(['cs' => 'Více jazyků, jeden web', 'en' => 'Multiple languages, one website', 'de' => 'Mehrere Sprachen, eine Website'], 6, ['cs' => 'Český, anglický a německý obsah včetně adres a metadat.', 'en' => 'Czech, English and German content, including URLs and metadata.', 'de' => 'Tschechische, englische und deutsche Inhalte samt URLs und Metadaten.']),
            $this->article(['cs' => 'Vlastní typy obsahu a pole', 'en' => 'Custom content types and fields', 'de' => 'Eigene Inhaltstypen und Felder'], 7, ['cs' => 'Portfolio, případové studie a události jako příklady rozšíření dat.', 'en' => 'Portfolio, case studies and events demonstrate structured extensions.', 'de' => 'Portfolio, Fallstudien und Veranstaltungen als strukturierte Erweiterungen.']),
            $this->article(['cs' => 'Základ pro další vývoj', 'en' => 'A foundation for further development', 'de' => 'Eine Basis für die Weiterentwicklung'], 5, ['cs' => 'Laravel, Filament, Livewire a společné postupy pro nový projekt.', 'en' => 'Laravel, Filament, Livewire and shared practices for new projects.', 'de' => 'Laravel, Filament, Livewire und gemeinsame Abläufe für neue Projekte.']),
            [
                'owner' => ['on' => 'type:portfolio', 'titles' => ['cs' => 'Ateliér Forma: prostor pro architekturu', 'en' => 'Atelier Forma: space for architecture', 'de' => 'Atelier Forma: Raum für Architektur']],
                'values' => [
                    'portfolio-industry' => ['cs' => 'Architektura a interiéry', 'en' => 'Architecture and interiors', 'de' => 'Architektur und Innenräume'],
                    'portfolio-stack' => 'Laravel · Filament · Livewire',
                    'portfolio-scope' => ['cs' => '12 realizací, 3 jazyky, kontaktní formulář', 'en' => '12 projects, 3 languages, contact form', 'de' => '12 Projekte, 3 Sprachen, Kontaktformular'],
                    'portfolio-completion-date' => '2026-08-20',
                ],
            ],
            [
                'owner' => ['on' => 'type:portfolio', 'titles' => ['cs' => 'Nordic Home: katalog, který inspiruje', 'en' => 'Nordic Home: a catalog that inspires', 'de' => 'Nordic Home: ein inspirierender Katalog']],
                'values' => [
                    'portfolio-industry' => ['cs' => 'Bydlení a design', 'en' => 'Home and design', 'de' => 'Wohnen und Design'],
                    'portfolio-stack' => 'Laravel · Filament · Media Library',
                    'portfolio-scope' => ['cs' => '36 produktů, 6 kolekcí, 2 jazyky', 'en' => '36 products, 6 collections, 2 languages', 'de' => '36 Produkte, 6 Kollektionen, 2 Sprachen'],
                    'portfolio-completion-date' => '2026-09-01',
                ],
            ],
            [
                'owner' => ['on' => 'type:case-studies', 'titles' => ['cs' => 'Poptávky na jednom místě', 'en' => 'Enquiries in one place', 'de' => 'Anfragen an einem Ort']],
                'values' => [
                    'case-study-starting-point' => ['cs' => 'Roztříštěné dotazy a opakované dohledávání příloh', 'en' => 'Scattered enquiries and repeated attachment searches', 'de' => 'Verteilte Anfragen und wiederholte Suche nach Anhängen'],
                    'case-study-benefits' => ['cs' => 'Společný přehled zpráv a podkladů s řízeným přístupem', 'en' => 'One overview of messages and supporting files with controlled access', 'de' => 'Gemeinsame Übersicht der Nachrichten und Unterlagen mit geregeltem Zugriff'],
                    'case-study-scope' => 3,
                ],
            ],
            [
                'owner' => ['on' => 'type:case-studies', 'titles' => ['cs' => 'Tři jazyky, jedna redakce', 'en' => 'Three languages, one editorial team', 'de' => 'Drei Sprachen, eine Redaktion']],
                'values' => [
                    'case-study-starting-point' => ['cs' => 'Samostatné jazykové weby s odlišnou strukturou', 'en' => 'Separate language sites with inconsistent structures', 'de' => 'Getrennte Sprachwebsites mit unterschiedlicher Struktur'],
                    'case-study-benefits' => ['cs' => 'Společná administrace překladů, adres a metadat', 'en' => 'Shared administration of translations, URLs and metadata', 'de' => 'Gemeinsame Verwaltung von Übersetzungen, URLs und Metadaten'],
                    'case-study-scope' => 4,
                ],
            ],
            [
                'owner' => ['on' => 'type:events', 'titles' => ['cs' => 'Obsah pod kontrolou: redakční workshop', 'en' => 'Content in control: editorial workshop', 'de' => 'Inhalte im Griff: Redaktionsworkshop']],
                'values' => [
                    'event-start-date' => '2026-11-12 09:00:00',
                    'event-end-date' => '2026-11-12 11:00:00',
                    'event-venue' => ['cs' => 'Online, modelový termín', 'en' => 'Online, illustrative date', 'de' => 'Online, Beispieltermin'],
                    'event-capacity' => 12,
                    'event-is-online' => true,
                ],
            ],
            [
                'owner' => ['on' => 'type:events', 'titles' => ['cs' => 'Od produktu k objednávce: e-shop v praxi', 'en' => 'From product to order: shop in practice', 'de' => 'Vom Produkt zur Bestellung: Shop-Praxis']],
                'values' => [
                    'event-start-date' => '2026-11-19 09:00:00',
                    'event-end-date' => '2026-11-19 11:00:00',
                    'event-venue' => ['cs' => 'Praha, modelový workshop', 'en' => 'Prague, illustrative workshop', 'de' => 'Prag, Beispielworkshop'],
                    'event-capacity' => 8,
                    'event-is-online' => false,
                ],
            ],
        ];
    }

    /**
     * What every sample pack includes, as the reference's `DemoCustomFieldValueSeeder` has
     * it: the pack's own excerpt as its deliverables, and one stack and one audience for all.
     *
     * @return list<array{owner: array{on: string, titles: array<string, string>}, values: array<string, scalar|array<string, string>>}>
     */
    private function products(): array
    {
        $records = [];

        foreach (app(DemoStory::class)->features() as $feature) {
            // The shop's demo sells the pack under the name the story gives it, at the
            // address that name derives in each language.
            $name = DemoStory::texts($feature->extra('product')['name'] ?? null);

            if ($name === []) {
                continue;
            }

            $records[] = [
                'owner' => ['on' => 'product', 'titles' => $name],
                'values' => [
                    'product-deliverables' => $feature->excerpt,
                    'product-compatibility' => 'Laravel 13 · Filament 5 · Livewire 4',
                    'product-audience' => [
                        'cs' => 'Nové firemní weby a aplikace na společném základu',
                        'en' => 'New business websites and applications on a shared foundation',
                        'de' => 'Neue Firmenwebsites und Anwendungen auf gemeinsamer Basis',
                    ],
                ],
            ];
        }

        return $records;
    }

    /**
     * An article's practical information: every one is for the same readers.
     *
     * @param  array<string, string>  $titles
     * @param  array<string, string>  $takeaway
     * @return array{owner: array{on: string, titles: array<string, string>}, values: array<string, scalar|array<string, string>>}
     */
    private function article(array $titles, int $minutes, array $takeaway): array
    {
        return [
            'owner' => ['on' => 'post', 'titles' => $titles],
            'values' => [
                'reading-time' => $minutes,
                'article-audience' => ['cs' => 'Správci webů, redaktoři a zadavatelé nových projektů', 'en' => 'Website managers, editors and new project owners', 'de' => 'Website-Verantwortliche, Redakteure und Projektauftraggeber'],
                'article-takeaway' => $takeaway,
            ],
        ];
    }
}
