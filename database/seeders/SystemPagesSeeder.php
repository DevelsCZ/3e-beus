<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Pages\Pages;
use Devels\Platform\I18n\Locales;
use Devels\Platform\I18n\Translates;
use Devels\Platform\Settings\Settings;
use Devels\Platform\Site\LegalPages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * The legal pages every site links to from its footer. Runs always; needs the `pages`
 * plugin.
 *
 * Made through `Pages::ensureSystemPage()`, which is what marks them undeletable. A page
 * that already exists keeps what its editor wrote: only a language it has no title in, and
 * an excerpt or a body that is entirely empty, are filled.
 *
 * The texts are the reference kit's: samples that say what belongs there rather than
 * pretend to be somebody's policy. With the SEO plugin on, each page also gets the search
 * record the reference gave it — its title and excerpt, indexed.
 */
final class SystemPagesSeeder extends Seeder
{
    use SeedsPlatformContent;

    public function run(): void
    {
        if (! $this->pluginEnabled('pages')) {
            return;
        }

        $pages = app(Pages::class);
        $default = app(Locales::class)->defaultLocale();

        $privacyPolicy = null;

        foreach ($this->definitions() as $slug => $definition) {
            $page = $pages->ensureSystemPage($slug, $this->text($definition['title']), $default);

            if (! $page instanceof Translates || ! $page instanceof Model) {
                continue;
            }

            if ($slug === 'privacy-policy') {
                $privacyPolicy = $page;
            }

            $this->localiseSlugs($page, $slug, $definition['slug']);

            foreach ($this->translations($definition['title']) as $locale => $title) {
                if (! $page->hasTranslation('title', $locale)) {
                    $page->setTranslation('title', $locale, $title);
                }
            }

            if ($page->translations('excerpt') === []) {
                $page->setTranslations('excerpt', $this->translations($definition['excerpt']));
            }

            if ($page->translations('content') === []) {
                $page->setTranslations('content', $this->documents($this->translations($definition['content'])));
            }

            // A page this run has just made gets its own addresses before anybody could
            // have linked to the key it was made under. Saved quietly, so the move from
            // `/cs/privacy-policy` is not announced and leaves no redirect behind: a fresh
            // install starts with none. And without touching its timestamps: what a seeder
            // fills in is not an edit, and the first-run checklist asks for the policies
            // until somebody has edited them.
            if ($page->isDirty()) {
                $page::withoutTimestamps(static fn (): bool => $page->wasRecentlyCreated ? $page->saveQuietly() : $page->save());
            }

            // The value of Devels\Seo\Robots::IndexFollow, written out: an argument is evaluated
            // before seedSeo() asks whether SEO is there, and a project without the plugin
            // has no such class — its seed stopped here.
            $this->seedSeo($page, $definition['title'], $definition['excerpt'], [
                'robots' => 'index, follow',
                'og_type' => 'website',
                'twitter_card' => 'summary',
            ]);
        }

        $this->nameThePrivacyPolicy($privacyPolicy);
    }

    /**
     * The site's privacy policy is this page until somebody names another (Settings →
     * Operator): registration, the checkout and the cookie banner link it from the start.
     */
    private function nameThePrivacyPolicy(?Model $page): void
    {
        $key = $page?->getKey();
        $settings = app(Settings::class);

        if ((! is_int($key) && ! is_string($key))
            || filled($settings->get(LegalPages::GROUP, 'privacy_page'))
            || filled($settings->get(LegalPages::GROUP, 'privacy_url'))) {
            return;
        }

        $settings->set(LegalPages::GROUP, 'privacy_page', Pages::CONTENT_TYPE.':'.$key);
    }

    /**
     * @return array<string, array{slug: array<string, string>, title: array<string, string>, excerpt: array<string, string>, content: array<string, string>}>
     */
    private function definitions(): array
    {
        return [
            'privacy-policy' => [
                'slug' => ['cs' => 'zasady-ochrany-osobnich-udaju', 'en' => 'privacy-policy', 'de' => 'datenschutz'],
                'title' => ['cs' => 'Zásady ochrany osobních údajů', 'en' => 'Privacy policy', 'de' => 'Datenschutzerklärung'],
                'excerpt' => [
                    'cs' => 'Informace o tom, jak zpracováváme vaše osobní údaje.',
                    'en' => 'Information about how we process your personal data.',
                    'de' => 'Informationen darüber, wie wir Ihre personenbezogenen Daten verarbeiten.',
                ],
                'content' => [
                    'cs' => '<h2>Ukázkové zásady ochrany osobních údajů</h2><p>Starter kit poskytuje místo pro informace provozovatele o zpracování údajů. Formuláře, registrace a objednávky mohou pracovat s osobními údaji podle zapnutých funkcí.</p><p>Před veřejným spuštěním nahraďte tento text informacemi odpovídajícími skutečnému provozu. Tento ukázkový text skutečné zásady ochrany osobních údajů nenahrazuje.</p>',
                    'en' => '<h2>Sample privacy page</h2><p>The starter kit provides a place for operator information about data processing. Forms, registration and orders may process personal data depending on enabled features.</p><p>Before public launch, replace this text with information matching actual operations. This sample is not a completed privacy policy.</p>',
                    'de' => '<h2>Beispiel-Datenschutzseite</h2><p>Das Starter Kit bietet Platz für Betreiberinformationen zur Datenverarbeitung. Formulare, Registrierung und Bestellungen können je nach Funktionen personenbezogene Daten verarbeiten.</p><p>Ersetzen Sie diesen Text vor dem öffentlichen Start durch Angaben zum tatsächlichen Betrieb. Dieses Beispiel ist keine fertige Datenschutzerklärung.</p>',
                ],
            ],
            'cookie-policy' => [
                'slug' => ['cs' => 'zasady-pouzivani-cookies', 'en' => 'cookie-policy', 'de' => 'cookie-richtlinie'],
                'title' => ['cs' => 'Zásady používání cookies', 'en' => 'Cookie policy', 'de' => 'Cookie-Richtlinie'],
                'excerpt' => [
                    'cs' => 'Informace o cookies používaných na tomto webu.',
                    'en' => 'Information about cookies used on this website.',
                    'de' => 'Informationen über die auf dieser Website verwendeten Cookies.',
                ],
                'content' => [
                    'cs' => '<h2>Nastavení cookies v ukázkovém webu</h2><p>Cookie lišta rozlišuje nezbytné cookies, preference, analytiku a marketing. Volby můžete změnit přes nastavení cookies v patičce. Analytické a marketingové integrace vyžadují konfiguraci a příslušný souhlas.</p><p>Před spuštěním vlastního webu doplňte skutečný seznam používaných služeb a cookies.</p>',
                    'en' => '<h2>Cookie settings in the demo</h2><p>The banner distinguishes necessary cookies, preferences, analytics and marketing. Change choices through cookie settings in the footer. Analytics and marketing integrations require configuration and relevant consent.</p><p>Before launching your website, add the actual services and cookies used.</p>',
                    'de' => '<h2>Cookie-Einstellungen im Demo</h2><p>Das Banner unterscheidet notwendige Cookies, Präferenzen, Analyse und Marketing. Ändern Sie Ihre Auswahl über die Cookie-Einstellungen im Footer. Analyse- und Marketingintegrationen benötigen Konfiguration und Zustimmung.</p><p>Ergänzen Sie vor dem Start die tatsächlich verwendeten Dienste und Cookies.</p>',
                ],
            ],
        ];
    }
}
