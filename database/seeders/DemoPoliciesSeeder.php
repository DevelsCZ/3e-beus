<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use DateTimeInterface;
use Devels\Pages\Contracts\Models\Page as PageContract;
use Devels\Platform\I18n\Translates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * The demo shop's own privacy and cookie policies, in place of the samples every
 * installation starts with (`SystemPagesSeeder`). Demo content, local only; needs the
 * `pages` plugin.
 *
 * Every installation gets the policies as samples that say what belongs there, and the
 * first-run checklist asks for them until somebody has edited them. The demo is a site
 * somebody finished, so it writes what the made-up operator of `DemoOperatorSeeder` would:
 * what it collects, why, for how long, and how to change the cookie choice. The operator's
 * details and the cookie categories are printed under the text by the theme, from the
 * settings, so the text does not repeat them.
 *
 * Only a policy nobody has edited is replaced, and it is dated so: the demo site was set up
 * a month ago and its policies written since.
 */
final class DemoPoliciesSeeder extends Seeder
{
    use SeedsPlatformContent;

    public function run(): void
    {
        if (! $this->pluginEnabled('pages')) {
            return;
        }

        // The samples first, should the demo be seeded on its own before the rest.
        $this->call(SystemPagesSeeder::class);

        $model = $this->model(PageContract::class);

        foreach ($this->policies() as $key => $content) {
            $page = $model::query()->where('system_key', $key)->first();

            if (! $page instanceof Model || ! $page instanceof Translates || $this->edited($page)) {
                continue;
            }

            $page->setTranslations('content', $this->documents($this->translations($content)));
            $page->setCreatedAt(now()->subMonth());
            $page->save();
        }
    }

    private function edited(Model $page): bool
    {
        $created = $page->getAttribute('created_at');
        $updated = $page->getAttribute('updated_at');

        return $created instanceof DateTimeInterface && $updated instanceof DateTimeInterface && $updated > $created;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function policies(): array
    {
        return [
            'privacy-policy' => [
                'cs' => '<h2>Jaké údaje zpracováváme</h2><p>Když u nás nakoupíte, založíte si účet, přihlásíte se k odběru novinek nebo nám napíšete, zpracováváme vaše jméno, e-mail, telefon, doručovací a fakturační adresu a obsah objednávky nebo zprávy.</p>'
                    .'<h2>Proč a na jakém základě</h2><p>Údaje z objednávky potřebujeme k jejímu vyřízení, doručení a vystavení dokladu: jde o plnění smlouvy a o povinnost, kterou nám ukládá zákon. Novinky posíláme jen s vaším souhlasem, který můžete kdykoli odvolat odkazem v každém e-mailu.</p>'
                    .'<h2>Komu je předáváme</h2><p>Dopravci a poskytovateli platby předáváme jen to, co potřebují k doručení a zaplacení objednávky. Vaše údaje nikomu neprodáváme.</p>'
                    .'<h2>Jak dlouho je uchováváme</h2><p>Daňové doklady uchováváme deset let, jak ukládá zákon. Účet a odběr novinek trvají, dokud je nezrušíte; zprávy z kontaktního formuláře mažeme po vyřízení.</p>'
                    .'<h2>Vaše práva</h2><p>Máte právo na přístup ke svým údajům, na jejich opravu, výmaz a přenositelnost, na omezení zpracování a právo vznést námitku. Napište nám na adresu níže. Stížnost můžete podat u Úřadu pro ochranu osobních údajů.</p>',
                'en' => '<h2>What we process</h2><p>When you buy from us, open an account, subscribe to our newsletter or write to us, we process your name, email, phone number, delivery and billing address, and what the order or the message says.</p>'
                    .'<h2>Why, and on what basis</h2><p>We need an order\'s details to fulfil it, deliver it and issue its invoice: to perform the contract and to meet our legal obligations. We send the newsletter only with your consent, which you can withdraw at any time through the link in every email.</p>'
                    .'<h2>Who we share them with</h2><p>The carrier and the payment provider receive only what they need to deliver and charge an order. We never sell your data.</p>'
                    .'<h2>How long we keep them</h2><p>Invoices are kept for ten years, as the law requires. Your account and your subscription last until you cancel them; messages from the contact form are deleted once they have been dealt with.</p>'
                    .'<h2>Your rights</h2><p>You may access your data, have it corrected, erased or handed over, restrict its processing and object to it. Write to us at the address below. You may also complain to the data protection authority.</p>',
                'de' => '<h2>Welche Daten wir verarbeiten</h2><p>Wenn Sie bei uns einkaufen, ein Konto anlegen, unseren Newsletter abonnieren oder uns schreiben, verarbeiten wir Ihren Namen, Ihre E-Mail-Adresse, Telefonnummer, Liefer- und Rechnungsadresse sowie den Inhalt der Bestellung oder Nachricht.</p>'
                    .'<h2>Wozu und auf welcher Grundlage</h2><p>Die Angaben einer Bestellung brauchen wir, um sie abzuwickeln, zu liefern und die Rechnung auszustellen: zur Erfüllung des Vertrags und unserer gesetzlichen Pflichten. Den Newsletter senden wir nur mit Ihrer Einwilligung, die Sie jederzeit über den Link in jeder E-Mail widerrufen können.</p>'
                    .'<h2>An wen wir sie weitergeben</h2><p>Der Versanddienst und der Zahlungsanbieter erhalten nur, was sie für Lieferung und Zahlung brauchen. Wir verkaufen Ihre Daten nicht.</p>'
                    .'<h2>Wie lange wir sie speichern</h2><p>Rechnungen bewahren wir zehn Jahre auf, wie es das Gesetz verlangt. Konto und Abonnement bestehen, bis Sie sie kündigen; Nachrichten aus dem Kontaktformular löschen wir, sobald sie erledigt sind.</p>'
                    .'<h2>Ihre Rechte</h2><p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung und Übertragbarkeit Ihrer Daten, auf Einschränkung der Verarbeitung und auf Widerspruch. Schreiben Sie uns an die Adresse unten. Beschweren können Sie sich bei der Datenschutzaufsichtsbehörde.</p>',
            ],
            'cookie-policy' => [
                'cs' => '<h2>Co jsou cookies</h2><p>Cookies jsou malé soubory, které si web ukládá ve vašem prohlížeči. Bez některých by nefungoval košík ani přihlášení.</p>'
                    .'<h2>Které používáme</h2><p>Nezbytné cookies drží vaše přihlášení, obsah košíku a ochranu formulářů a ukládají se vždy. Volbu jazyka a tmavého režimu si pamatuje váš prohlížeč. Analytické a marketingové cookies ukládáme jen s vaším souhlasem.</p>'
                    .'<h2>Jak volbu změnit</h2><p>Souhlas můžete kdykoli změnit odkazem Nastavení cookies v patičce webu. Uložené cookies smažete v nastavení svého prohlížeče.</p>',
                'en' => '<h2>What cookies are</h2><p>Cookies are small files a website keeps in your browser. Without some of them neither the basket nor signing in would work.</p>'
                    .'<h2>Which we use</h2><p>Necessary cookies keep you signed in, hold your basket and protect the forms, and are always stored. Your browser remembers the language and dark mode you chose. Analytics and marketing cookies are stored only with your consent.</p>'
                    .'<h2>Changing your choice</h2><p>You can change your consent at any time through Cookie settings at the foot of every page. Cookies already stored are deleted in your browser\'s settings.</p>',
                'de' => '<h2>Was Cookies sind</h2><p>Cookies sind kleine Dateien, die eine Website in Ihrem Browser speichert. Ohne einige von ihnen würden weder der Warenkorb noch die Anmeldung funktionieren.</p>'
                    .'<h2>Welche wir verwenden</h2><p>Notwendige Cookies halten Sie angemeldet, bewahren Ihren Warenkorb und schützen die Formulare; sie werden immer gespeichert. Sprache und dunklen Modus merkt sich Ihr Browser. Analyse- und Marketing-Cookies speichern wir nur mit Ihrer Einwilligung.</p>'
                    .'<h2>Auswahl ändern</h2><p>Ihre Einwilligung ändern Sie jederzeit über die Cookie-Einstellungen in der Fußzeile. Gespeicherte Cookies löschen Sie in den Einstellungen Ihres Browsers.</p>',
            ],
        ];
    }
}
