<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| The demo's story
|--------------------------------------------------------------------------
|
| What the demo tells, read by the demo seeders through Core's `DemoStory`
| (`platform.demo.story`): the kit's twelve features, each a guide on the
| blog, a selling point and a sample pack in the shop, and what the shop and
| the blog say around them. Change it to tell the project's own demo story;
| the demos read whatever is here. Demo data only — the client's content is
| in database/data/ and never here.
|
| A feature: `key`, `icon` (a Heroicon), `title`, `excerpt` and `content`
| per language, and `product` for the shop — `name`, `category` (a key of
| `shop.categories`), `price` in the minor unit, `stock`, and `published`:
| a relative date (`-30 days`, `+1 week`), or null for a draft.
|
*/

return [
    'features' => [
        [
            'key' => 'content',
            'icon' => 'document-text',
            'title' => [
                'cs' => 'Obsah pod kontrolou',
                'en' => 'Content under control',
                'de' => 'Inhalte unter Kontrolle',
            ],
            'excerpt' => [
                'cs' => 'Stránky a články připravíte, přeložíte a publikujete z jednoho místa.',
                'en' => 'Prepare, translate and publish pages and articles in one place.',
                'de' => 'Seiten und Artikel an einem Ort vorbereiten, übersetzen und veröffentlichen.',
            ],
            'content' => [
                'cs' => '<h2>Od konceptu k publikaci</h2><p>Starter kit nabízí stránky se stromovou strukturou a blog s kategoriemi a štítky. Obsah může zůstat v konceptu, být naplánovaný na později nebo ihned zveřejněný. Oprávněný redaktor si může prohlédnout náhled ještě před publikací.</p><h3>Web, který se přizpůsobí obsahu</h3><p>Vnořené stránky mají vlastní adresy. Menu odkazuje na záznamy a při změně jejich adres se umí přizpůsobit. Systémové stránky pro úvod, blog a zásady ochrany osobních údajů mají ochranu proti smazání.</p>',
                'en' => '<h2>From draft to publication</h2><p>The starter kit includes hierarchical pages and a blog with categories and tags. Keep content as a draft, schedule it for later or publish it immediately. Authorized editors can preview unpublished content.</p><h3>A website shaped by its content</h3><p>Nested pages have their own paths. Menus reference records and resolve their current addresses. System pages for the homepage, blog and privacy information are protected from deletion.</p>',
                'de' => '<h2>Vom Entwurf zur Veröffentlichung</h2><p>Das Starter Kit bietet hierarchische Seiten und einen Blog mit Kategorien und Tags. Inhalte bleiben als Entwurf gespeichert, werden geplant oder sofort veröffentlicht. Berechtigte Redakteure können unveröffentlichte Inhalte vorab ansehen.</p><h3>Eine Website passend zum Inhalt</h3><p>Unterseiten besitzen eigene Pfade. Menüs verweisen auf Datensätze und lösen deren aktuelle Adressen auf. Systemseiten für Startseite, Blog und Datenschutzinformationen sind vor dem Löschen geschützt.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Redakční web',
                    'en' => 'Editorial website',
                    'de' => 'Redaktionswebsite',
                ],
                'category' => 'content-and-presentation',
                'price' => 49000,
                'stock' => 10,
                'published' => '-30 days',
            ],
        ],
        [
            'key' => 'editor',
            'icon' => 'squares-plus',
            'title' => [
                'cs' => 'Stránky z obsahových bloků',
                'en' => 'Pages built from content blocks',
                'de' => 'Seiten aus Inhaltsblöcken',
            ],
            'excerpt' => [
                'cs' => 'Sestavte prezentaci pomocí Hero, CTA, galerií, FAQ a videí.',
                'en' => 'Build a presentation with Hero sections, CTAs, galleries, FAQs and videos.',
                'de' => 'Gestalten Sie Präsentationen mit Hero-Bereichen, CTAs, Galerien, FAQ und Videos.',
            ],
            'content' => [
                'cs' => '<h2>Rich Editor pro živý web</h2><p>Kombinujte formátovaný text s vlastními bloky: Hero, text s obrázkem, galerie, výzva k akci, kontaktní formulář, FAQ, výhody a nejnovější obsah. Náhledy v editoru pomohou orientovat se ve struktuře stránky.</p><h3>Obsah, který se aktualizuje společně</h3><p>Dynamický blok načítá články, produkty nebo FAQ ze spravovaných záznamů. YouTube video vložíte odkazem s volitelným titulkem a časem začátku. Proměnné doplní název webu a údaje jeho provozovatele ze společných nastavení.</p>',
                'en' => '<h2>A Rich Editor for a living website</h2><p>Combine formatted text with custom blocks: Hero, image and text, gallery, call to action, contact form, FAQ, benefits and latest content. Editor previews make the page structure easier to navigate.</p><h3>Content that stays connected</h3><p>Dynamic blocks load articles, products or FAQs from managed records. Embed a YouTube link with an optional caption and start time. Merge tags resolve the site name and website owner details from shared settings.</p>',
                'de' => '<h2>Ein Rich Editor für lebendige Websites</h2><p>Kombinieren Sie formatierten Text mit Hero, Bild und Text, Galerie, Handlungsaufruf, Kontaktformular, FAQ, Vorteilen und neuesten Inhalten. Vorschauen im Editor machen die Seitenstruktur übersichtlich.</p><h3>Verbundene Inhalte</h3><p>Dynamische Blöcke laden Artikel, Produkte oder FAQ aus verwalteten Datensätzen. YouTube-Links lassen sich mit Beschriftung und Startzeit einbetten. Platzhalter übernehmen Websitename und Betreiberangaben aus gemeinsamen Einstellungen.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Obsahová prezentace',
                    'en' => 'Content presentation',
                    'de' => 'Inhaltspräsentation',
                ],
                'category' => 'content-and-presentation',
                'price' => 69000,
                'stock' => 11,
                'published' => '-29 days',
            ],
        ],
        [
            'key' => 'localization',
            'icon' => 'language',
            'title' => [
                'cs' => 'Více jazyků, jeden web',
                'en' => 'Multiple languages, one website',
                'de' => 'Mehrere Sprachen, eine Website',
            ],
            'excerpt' => [
                'cs' => 'Český, anglický a německý obsah včetně adres a metadat.',
                'en' => 'Czech, English and German content, including URLs and metadata.',
                'de' => 'Tschechische, englische und deutsche Inhalte samt URLs und Metadaten.',
            ],
            'content' => [
                'cs' => '<h2>Mluvte jazykem návštěvníků</h2><p>Názvy, texty, adresy stránek i SEO metadata mají vlastní překlady. Ukázková instalace obsahuje češtinu, angličtinu a němčinu. Menu používá adresy odpovídající zvolenému jazyku.</p><h3>Redakční práce bez kopírování webu</h3><p>Překlady spravujete u jednoho záznamu a administraci si přepnete do preferovaného jazyka. Integrace DeepL může po nastavení přístupových údajů pomoci s překladem. Výsledek před publikací zkontrolujete v náhledu.</p>',
                'en' => '<h2>Speak your visitors’ language</h2><p>Titles, body text, page paths and SEO metadata have separate translations. The demo includes Czech, English and German. Menus resolve addresses for the selected language.</p><h3>Translate records instead of duplicating websites</h3><p>Manage translations on a single record and select your preferred administration language. DeepL can assist after credentials are configured. Review translated content in a preview before publication.</p>',
                'de' => '<h2>Die Sprache Ihrer Besucher</h2><p>Titel, Texte, Seitenpfade und SEO-Metadaten haben eigene Übersetzungen. Das Demo enthält Tschechisch, Englisch und Deutsch. Menüs verwenden Adressen der gewählten Sprache.</p><h3>Datensätze übersetzen statt Websites kopieren</h3><p>Verwalten Sie Übersetzungen an einem Datensatz und wählen Sie die Sprache der Administration. DeepL kann nach Einrichtung der Zugangsdaten unterstützen. Prüfen Sie Übersetzungen vor der Veröffentlichung in der Vorschau.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Vícejazyčný web',
                    'en' => 'Multilingual website',
                    'de' => 'Mehrsprachige Website',
                ],
                'category' => 'content-and-presentation',
                'price' => 89000,
                'stock' => 12,
                'published' => '-28 days',
            ],
        ],
        [
            'key' => 'seo',
            'icon' => 'magnifying-glass',
            'title' => [
                'cs' => 'SEO od první stránky',
                'en' => 'SEO from the first page',
                'de' => 'SEO ab der ersten Seite',
            ],
            'excerpt' => [
                'cs' => 'Metadata, kanonické adresy, přesměrování a sitemapy ve společném základu.',
                'en' => 'Metadata, canonical URLs, redirects and sitemaps in one foundation.',
                'de' => 'Metadaten, kanonische URLs, Weiterleitungen und Sitemaps als gemeinsame Basis.',
            ],
            'content' => [
                'cs' => '<h2>Kontrola nad výsledkem vyhledávání</h2><p>U obsahu nastavíte titulky, popisy, pravidla indexace i obrázky pro sociální sítě. Náhled výsledku vyhledávání a počítadla délky textu usnadní redakční práci. Proměnné umí doplnit například název webu nebo rok.</p><h3>Adresy, které spolu souvisí</h3><p>Starter kit řeší canonical, hreflang, lokalizované sitemapy a RSS. Při změně adres publikovaného obsahu vytváří přesměrování. Nástroj pro přesměrování nabízí ruční správu, historii změn a export. Tyto funkce tvoří technický základ; pozice ve vyhledávání závisí také na obsahu a projektu.</p>',
                'en' => '<h2>Control your search presentation</h2><p>Set titles, descriptions, indexing rules and social images. Search previews and character counters support editorial work. Variables can insert the site name or year.</p><h3>Connected URLs</h3><p>The starter kit handles canonical URLs, hreflang, localized sitemaps and RSS. Changes to published content paths create redirects. The redirect tool includes manual management, change history and export. These features provide a technical foundation; rankings also depend on content and project execution.</p>',
                'de' => '<h2>Die Suchdarstellung gestalten</h2><p>Pflegen Sie Titel, Beschreibungen, Indexierungsregeln und Social-Media-Bilder. Suchvorschauen und Zeichenzähler unterstützen die Redaktion. Variablen ergänzen etwa Websitename oder Jahr.</p><h3>Zusammenhängende URLs</h3><p>Das Starter Kit unterstützt Canonical, hreflang, lokalisierte Sitemaps und RSS. Geänderte Pfade veröffentlichter Inhalte erzeugen Weiterleitungen. Das Weiterleitungstool bietet Verwaltung, Änderungshistorie und Export. Das ist eine technische Grundlage; Rankings hängen auch von Inhalt und Umsetzung ab.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'SEO výbava',
                    'en' => 'SEO toolkit',
                    'de' => 'SEO-Werkzeuge',
                ],
                'category' => 'content-and-presentation',
                'price' => 109000,
                'stock' => 13,
                'published' => '-27 days',
            ],
        ],
        [
            'key' => 'admin',
            'icon' => 'shield-check',
            'title' => [
                'cs' => 'Administrace pro váš tým',
                'en' => 'Administration for your team',
                'de' => 'Administration für Ihr Team',
            ],
            'excerpt' => [
                'cs' => 'Role, oprávnění, přehledy a hromadné akce pro každodenní práci.',
                'en' => 'Roles, permissions, dashboards and bulk actions for everyday work.',
                'de' => 'Rollen, Berechtigungen, Übersichten und Sammelaktionen für den Alltag.',
            ],
            'content' => [
                'cs' => '<h2>Každý má své místo</h2><p>Filament administrace spojuje správu obsahu a nastavení. Role a jednotlivá oprávnění určují dostupné operace. Přihlášení, obnova hesla, ověření e-mailu a volitelné vícefaktorové ověření jsou součástí základu.</p><h3>Méně rutinních kroků</h3><p>Vyhledávání, filtry, exporty a hromadné akce usnadní práci s tabulkami. Dashboard nabízí přehledy i poslední záznamy podle oprávnění. Uživatel si nastaví profil, jazyk a hustotu administrace. Historie aktivit pomáhá dohledat změny u podporovaných záznamů.</p>',
                'en' => '<h2>A place for every team member</h2><p>Filament brings content and settings together. Roles and individual permissions determine available operations. Login, password recovery, email verification and optional multi-factor authentication are included.</p><h3>Fewer repetitive steps</h3><p>Search, filters, exports and bulk actions simplify table work. Dashboards show summaries and recent records according to permissions. Users can adjust their profile, language and interface density. Activity history helps trace changes on supported records.</p>',
                'de' => '<h2>Ein Platz für jedes Teammitglied</h2><p>Filament verbindet Inhalte und Einstellungen. Rollen und einzelne Berechtigungen bestimmen verfügbare Aktionen. Anmeldung, Passwortwiederherstellung, E-Mail-Bestätigung und optionale Mehrfaktorauthentifizierung sind enthalten.</p><h3>Weniger Routine</h3><p>Suche, Filter, Exporte und Sammelaktionen vereinfachen Tabellenarbeit. Dashboards zeigen berechtigungsabhängige Übersichten. Nutzer passen Profil, Sprache und Oberflächendichte an. Aktivitätsverläufe machen Änderungen an unterstützten Datensätzen nachvollziehbar.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Týmová administrace',
                    'en' => 'Team administration',
                    'de' => 'Teamverwaltung',
                ],
                'category' => 'management-and-communication',
                'price' => 129000,
                'stock' => 14,
                'published' => '-26 days',
            ],
        ],
        [
            'key' => 'media',
            'icon' => 'photo',
            'title' => [
                'cs' => 'Média na správném místě',
                'en' => 'Media where it belongs',
                'de' => 'Medien am richtigen Ort',
            ],
            'excerpt' => [
                'cs' => 'Obrázky a soubory připojené k obsahu, s převody a responzivními variantami.',
                'en' => 'Images and files attached to content, with conversions and responsive variants.',
                'de' => 'Bilder und Dateien am Inhalt, mit Konvertierungen und responsiven Varianten.',
            ],
            'content' => [
                'cs' => '<h2>Od souboru k prezentaci</h2><p>Knihovna médií propojuje obrázky a soubory s konkrétními záznamy. Hlavní fotografie, galerie a obrázky uvnitř Rich Editoru používají sdílené zpracování médií. Alternativní texty a popisky dávají obrázkům kontext.</p><h3>Připraveno pro různé displeje</h3><p>Konverze obrázků a responzivní varianty pomáhají obsloužit různé velikosti zobrazení. Provozovatel může spravovat logo a favicon v nastavení. Konkrétní fotografie i vizuální identitu zvolíte pro nový projekt.</p>',
                'en' => '<h2>From file to presentation</h2><p>The media library connects images and files to records. Main photos, galleries and Rich Editor images use shared media processing. Alternative text and captions add context.</p><h3>Ready for different displays</h3><p>Image conversions and responsive variants serve different display sizes. Manage the logo and favicon in settings. Choose photography and visual identity for each new project.</p>',
                'de' => '<h2>Von der Datei zur Präsentation</h2><p>Die Medienbibliothek verbindet Bilder und Dateien mit Datensätzen. Hauptbilder, Galerien und Rich-Editor-Bilder nutzen gemeinsame Medienverarbeitung. Alternativtexte und Beschriftungen geben Kontext.</p><h3>Für verschiedene Displays</h3><p>Bildkonvertierungen und responsive Varianten bedienen unterschiedliche Anzeigegrößen. Logo und Favicon werden in den Einstellungen verwaltet. Bildwelt und Identität wählen Sie für jedes neue Projekt.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Knihovna médií',
                    'en' => 'Media library',
                    'de' => 'Medienbibliothek',
                ],
                'category' => 'management-and-communication',
                'price' => 149000,
                'stock' => 15,
                'published' => '-25 days',
            ],
        ],
        [
            'key' => 'forms',
            'icon' => 'chat-bubble-bottom-center-text',
            'title' => [
                'cs' => 'Formuláře a kontakt s návštěvníky',
                'en' => 'Forms and visitor communication',
                'de' => 'Formulare und Besucherkontakt',
            ],
            'excerpt' => [
                'cs' => 'Poptávky, přílohy, oznámení a newsletter se správou v administraci.',
                'en' => 'Inquiries, attachments, notifications and newsletter management.',
                'de' => 'Anfragen, Anhänge, Benachrichtigungen und Newsletter-Verwaltung.',
            ],
            'content' => [
                'cs' => '<h2>Formulář podle potřeby</h2><p>Nastavte viditelná pole, přeložené popisky, přílohy a potvrzovací zprávu. Formulář vložíte do obsahu jako blok. Doručené zprávy spravujete v administraci a oznámení upozorní příslušné uživatele.</p><h3>Komunikace s jasnými pravidly</h3><p>Newsletter podporuje potvrzení odběru podepsaným odkazem. Cloudflare Turnstile nebo hCaptcha lze zapnout po nastavení integrace. Cookie lišta nabízí volby pro preference, analytiku a marketing; napojené marketingové skripty respektují příslušný souhlas.</p>',
                'en' => '<h2>A form for your needs</h2><p>Configure visible fields, translated labels, attachments and confirmation messages. Place the form in content as a block. Manage submissions in administration and notify relevant users.</p><h3>Communication with clear choices</h3><p>The newsletter supports subscription confirmation through a signed link. Enable Cloudflare Turnstile or hCaptcha after configuration. The cookie banner offers preferences, analytics and marketing choices; integrated marketing scripts respect the relevant consent.</p>',
                'de' => '<h2>Ein passendes Formular</h2><p>Konfigurieren Sie Felder, übersetzte Beschriftungen, Anhänge und Bestätigungen. Formulare werden als Block in Inhalte eingefügt. Eingänge werden in der Administration verwaltet und zuständige Nutzer benachrichtigt.</p><h3>Klare Auswahlmöglichkeiten</h3><p>Newsletter-Abonnements werden über signierte Links bestätigt. Cloudflare Turnstile oder hCaptcha lassen sich nach Konfiguration aktivieren. Das Cookie-Banner bietet Präferenz-, Analyse- und Marketingoptionen; integrierte Marketingskripte berücksichtigen die passende Zustimmung.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Poptávkový web',
                    'en' => 'Inquiry website',
                    'de' => 'Anfragewebsite',
                ],
                'category' => 'management-and-communication',
                'price' => 169000,
                'stock' => 16,
                'published' => '-24 days',
            ],
        ],
        [
            'key' => 'shop',
            'icon' => 'shopping-bag',
            'title' => [
                'cs' => 'E-shop jako volitelný modul',
                'en' => 'An optional shop module',
                'de' => 'Ein optionales Shop-Modul',
            ],
            'excerpt' => [
                'cs' => 'Katalog, košík, objednávky a doklady propojené s administrací.',
                'en' => 'Catalog, cart, orders and documents connected to administration.',
                'de' => 'Katalog, Warenkorb, Bestellungen und Dokumente mit Administration.',
            ],
            'content' => [
                'cs' => '<h2>Od produktu k objednávce</h2><p>Volitelný e-shop přidává produkty s kategoriemi, cenou a skladovou dostupností. Návštěvník prochází katalog, vloží zboží do košíku a odešle objednávku. Administrace poskytuje přehled stavů objednávek a souvisejících dokladů.</p><h3>Vyzkoušejte celý průchod</h3><p>Ukázkové balíčky na tomto webu slouží k předvedení katalogu. Ceny a skladové počty jsou demonstrační. Starter kit tím neslibuje konkrétní licenci, dodávku školení ani automatické doručení digitálních souborů. Platební a provozní podmínky nastavíte podle svého projektu.</p>',
                'en' => '<h2>From product to order</h2><p>The optional shop adds products with categories, prices and stock. Visitors browse the catalog, add items to a cart and submit an order. Administration provides order statuses and related documents.</p><h3>Try the complete flow</h3><p>The example packs demonstrate the catalog. Prices and stock quantities are sample data. They do not promise a license, training delivery or automatic digital downloads. Configure payment and operating conditions for your project.</p>',
                'de' => '<h2>Vom Produkt zur Bestellung</h2><p>Das optionale Shop-Modul ergänzt Produkte mit Kategorien, Preisen und Bestand. Besucher durchsuchen den Katalog, legen Artikel in den Warenkorb und bestellen. Die Administration zeigt Bestellstatus und zugehörige Dokumente.</p><h3>Den Ablauf ausprobieren</h3><p>Die Beispielpakete demonstrieren den Katalog. Preise und Bestände sind Beispieldaten. Sie versprechen keine Lizenz, Schulungsleistung oder automatischen Downloads. Zahlungs- und Betriebsbedingungen richten Sie projektspezifisch ein.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Produktový katalog',
                    'en' => 'Product catalog',
                    'de' => 'Produktkatalog',
                ],
                'category' => 'management-and-communication',
                'price' => 189000,
                'stock' => 17,
                'published' => '-23 days',
            ],
        ],
        [
            'key' => 'custom',
            'icon' => 'adjustments-horizontal',
            'title' => [
                'cs' => 'Vlastní typy obsahu a pole',
                'en' => 'Custom content types and fields',
                'de' => 'Eigene Inhaltstypen und Felder',
            ],
            'excerpt' => [
                'cs' => 'Portfolio, případové studie a události jako příklady rozšíření dat.',
                'en' => 'Portfolio, case studies and events demonstrate structured extensions.',
                'de' => 'Portfolio, Fallstudien und Veranstaltungen als strukturierte Erweiterungen.',
            ],
            'content' => [
                'cs' => '<h2>Data podle vašeho oboru</h2><p>Volitelné vlastní typy příspěvků ukazují, jak v administraci rozlišit portfolio, případové studie a události. Každý typ může mít vlastní pole a nastavení SEO. Skupiny polí se přiřazují vybraným modelům nebo typům obsahu.</p><h3>Více než běžný text</h3><p>Vlastní pole zahrnují text, čísla, data, přepínače, výběry a soubory. Demo obsahuje například datum akce, kapacitu nebo údaje o ukázkovém projektu. Veřejné výpisy pro nové typy obsahu doplníte podle potřeb projektu; standardní guest sekce zobrazuje stránky, blog a volitelný katalog.</p>',
                'en' => '<h2>Data for your domain</h2><p>Optional custom post types distinguish portfolios, case studies and events in administration. Each type can have fields and SEO settings. Field groups can be assigned to models or content types.</p><h3>Beyond plain text</h3><p>Custom fields include text, numbers, dates, toggles, selections and files. The demo uses event dates, capacity and project details. Add public listings for new content types to suit the project; the standard guest area renders pages, blog posts and the optional catalog.</p>',
                'de' => '<h2>Daten für Ihre Branche</h2><p>Optionale Inhaltstypen unterscheiden Portfolio, Fallstudien und Veranstaltungen in der Administration. Jeder Typ kann Felder und SEO-Einstellungen haben. Feldgruppen werden Modellen oder Inhaltstypen zugewiesen.</p><h3>Mehr als Text</h3><p>Eigene Felder umfassen Text, Zahlen, Daten, Schalter, Auswahlen und Dateien. Das Demo nutzt Veranstaltungstermine, Kapazitäten und Projektdetails. Öffentliche Listen neuer Typen ergänzen Sie projektspezifisch; der Standard-Gastbereich zeigt Seiten, Blog und optionalen Katalog.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Oborová aplikace',
                    'en' => 'Domain application',
                    'de' => 'Branchenanwendung',
                ],
                'category' => 'extensions-and-development',
                'price' => 209000,
                'stock' => 18,
                'published' => '-22 days',
            ],
        ],
        [
            'key' => 'api',
            'icon' => 'arrows-right-left',
            'title' => [
                'cs' => 'API a propojení aplikací',
                'en' => 'API and application connections',
                'de' => 'API und Anwendungsanbindung',
            ],
            'excerpt' => [
                'cs' => 'Verzované API, tokenové přístupy a podklady pro integraci.',
                'en' => 'Versioned APIs, token access and integration documentation.',
                'de' => 'Versionierte APIs, Tokenzugriffe und Integrationsunterlagen.',
            ],
            'content' => [
                'cs' => '<h2>Základ pro další napojení</h2><p>Starter kit obsahuje verzované API s tokenovým přístupem a samostatnými oprávněními. Dokumentace a příklady požadavků pomáhají navázat další aplikace. Dostupné zdroje lze rozšiřovat podle domény projektu.</p><h3>Stejná pravidla i mimo administraci</h3><p>Autorizace určuje, které operace smí klient provádět. Vývojář může využít existující modely a služby pro vlastní integraci. Napojení konkrétního účetního systému, ERP nebo externí služby je součástí implementace daného projektu.</p>',
                'en' => '<h2>A foundation for connections</h2><p>The starter kit includes a versioned API with token access and separate permissions. Documentation and request examples support client integration. Extend the available resources for your domain.</p><h3>Rules beyond administration</h3><p>Authorization determines which operations a client can perform. Developers can reuse existing models and services. Connecting a specific accounting system, ERP or external service is part of project implementation.</p>',
                'de' => '<h2>Eine Grundlage für Anbindungen</h2><p>Das Starter Kit enthält eine versionierte API mit Tokenzugriff und separaten Berechtigungen. Dokumentation und Beispielanfragen helfen bei der Integration. Ressourcen lassen sich für die Projektdomäne erweitern.</p><h3>Regeln außerhalb der Administration</h3><p>Autorisierung bestimmt erlaubte Clientoperationen. Entwickler nutzen vorhandene Modelle und Dienste. Die Anbindung konkreter Buchhaltungssysteme, ERP oder externer Dienste erfolgt projektspezifisch.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Datové propojení',
                    'en' => 'Data connection',
                    'de' => 'Datenanbindung',
                ],
                'category' => 'extensions-and-development',
                'price' => 229000,
                'stock' => 0,
                'published' => '-21 days',
            ],
        ],
        [
            'key' => 'integrations',
            'icon' => 'puzzle-piece',
            'title' => [
                'cs' => 'Nastavení a integrace',
                'en' => 'Settings and integrations',
                'de' => 'Einstellungen und Integrationen',
            ],
            'excerpt' => [
                'cs' => 'Identita webu, analytika, překlady a ochrana formulářů na jednom místě.',
                'en' => 'Site identity, analytics, translation and form protection in one place.',
                'de' => 'Website-Identität, Analyse, Übersetzung und Formularschutz an einem Ort.',
            ],
            'content' => [
                'cs' => '<h2>Přizpůsobte základ své značce</h2><p>Společná nastavení spravují provozovatele, logo, favicon, patičku a SEO výchozí hodnoty. Připravené integrace pokrývají analytiku, remarketing, překlady a ochranu formulářů. Jejich dostupnost vyžaduje příslušné nastavení a případně účet poskytovatele.</p><h3>Pomoc i při vývoji</h3><p>Projekt obsahuje Prism pro práci s jazykovými modely a MCP nástroje pro vývojáře. To je základ pro další vývoj AI funkcí, nikoli příslib automatického obchodního asistenta v každé nové instalaci.</p>',
                'en' => '<h2>Adapt the foundation to your brand</h2><p>Shared settings manage owner details, logo, favicon, footer and SEO defaults. Prepared integrations cover analytics, remarketing, translation and form protection. Each requires configuration and, where applicable, a provider account.</p><h3>Support for developers</h3><p>The project includes Prism for language models and MCP developer tools. These are building blocks for AI features, not a promise of an automatic business assistant in every installation.</p>',
                'de' => '<h2>Die Grundlage an Ihre Marke anpassen</h2><p>Gemeinsame Einstellungen verwalten Betreiberangaben, Logo, Favicon, Footer und SEO-Standards. Integrationen unterstützen Analyse, Remarketing, Übersetzung und Formularschutz. Sie benötigen Konfiguration und gegebenenfalls ein Anbieterkonto.</p><h3>Unterstützung bei der Entwicklung</h3><p>Das Projekt enthält Prism für Sprachmodelle und MCP-Entwicklerwerkzeuge. Das sind Bausteine für AI-Funktionen, kein automatisch verfügbarer Geschäftsassistent in jeder Installation.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Integrační balíček',
                    'en' => 'Integration pack',
                    'de' => 'Integrationspaket',
                ],
                'category' => 'extensions-and-development',
                'price' => 249000,
                'stock' => 20,
                'published' => '+1 week',
            ],
        ],
        [
            'key' => 'development',
            'icon' => 'code-bracket',
            'title' => [
                'cs' => 'Základ pro další vývoj',
                'en' => 'A foundation for further development',
                'de' => 'Eine Basis für die Weiterentwicklung',
            ],
            'excerpt' => [
                'cs' => 'Laravel, Filament, Livewire a společné postupy pro nový projekt.',
                'en' => 'Laravel, Filament, Livewire and shared practices for new projects.',
                'de' => 'Laravel, Filament, Livewire und gemeinsame Abläufe für neue Projekte.',
            ],
            'content' => [
                'cs' => '<h2>Začněte s funkční aplikací</h2><p>Laravel, Filament, Livewire, Alpine.js a Tailwind tvoří společný základ administrace a veřejného webu. Sail sjednocuje vývojové prostředí. Generátor CRUD pomáhá přidávat nové entity podle existujících konvencí.</p><h3>Udržovatelný start</h3><p>Projekt obsahuje Pest testy, statickou analýzu Larastan, formátování Pint a refaktoring Rector. Dokumentace, projektové skills a MCP nástroje podporují další práci. Příkaz dev-tools:fresh obnoví lokální demo včetně databáze a úložiště; použijte jej jen tam, kde chcete dosavadní data nahradit.</p>',
                'en' => '<h2>Start with a working application</h2><p>Laravel, Filament, Livewire, Alpine.js and Tailwind form the administration and public site foundation. Sail standardizes local development. A CRUD generator helps add entities following existing conventions.</p><h3>A maintainable start</h3><p>Pest tests, Larastan analysis, Pint formatting and Rector refactoring support development. Documentation, project skills and MCP tools help with ongoing work. The dev-tools:fresh command rebuilds the local demo, including database and storage; use it only when replacing existing data is intended.</p>',
                'de' => '<h2>Mit einer funktionierenden Anwendung starten</h2><p>Laravel, Filament, Livewire, Alpine.js und Tailwind bilden die Basis von Administration und Website. Sail vereinheitlicht die lokale Entwicklung. Ein CRUD-Generator ergänzt Entitäten nach bestehenden Konventionen.</p><h3>Ein wartbarer Start</h3><p>Pest-Tests, Larastan-Analyse, Pint und Rector unterstützen die Entwicklung. Dokumentation, Projekt-Skills und MCP-Werkzeuge helfen bei weiteren Arbeiten. dev-tools:fresh baut das lokale Demo samt Datenbank und Speicher neu auf; nutzen Sie es nur zum beabsichtigten Ersetzen vorhandener Daten.</p>',
            ],
            'product' => [
                'name' => [
                    'cs' => 'Vývojový základ',
                    'en' => 'Development foundation',
                    'de' => 'Entwicklungsbasis',
                ],
                'category' => 'extensions-and-development',
                'price' => 269000,
                'stock' => 21,
                'published' => null,
            ],
        ],
    ],
    'shop' => [
        'eyebrow' => [
            'cs' => 'Ukázkový balíček',
            'en' => 'Sample pack',
            'de' => 'Beispielpaket',
        ],
        'notice' => [
            'cs' => '<p><strong>Ukázkový produkt starter kitu.</strong> Cena a dostupnost jsou demonstrační údaje pro vyzkoušení košíku a objednávky. Nejde o nabídku licence nebo dodávky služby.</p>',
            'en' => '<p><strong>Starter kit sample product.</strong> Price and availability are demo data for testing the cart and ordering flow. This is not a license or service offer.</p>',
            'de' => '<p><strong>Starter-Kit-Beispielprodukt.</strong> Preis und Verfügbarkeit sind Demodaten für Warenkorb und Bestellung. Dies ist kein Lizenz- oder Dienstleistungsangebot.</p>',
        ],
        'categories' => [
            'content-and-presentation' => [
                'name' => [
                    'cs' => 'Obsah a prezentace',
                    'en' => 'Content and presentation',
                    'de' => 'Inhalt und Präsentation',
                ],
                'description' => [
                    'cs' => 'Balíčky pro redakční web, obsahové stránky a vícejazyčnou prezentaci.',
                    'en' => 'Packs for editorial websites, content pages and multilingual presentations.',
                    'de' => 'Pakete für Redaktionswebsites, Inhaltsseiten und mehrsprachige Präsentationen.',
                ],
                'color' => '#A16207',
            ],
            'management-and-communication' => [
                'name' => [
                    'cs' => 'Správa a komunikace',
                    'en' => 'Management and communication',
                    'de' => 'Verwaltung und Kommunikation',
                ],
                'description' => [
                    'cs' => 'Nástroje pro práci týmu, správu médií a komunikaci s návštěvníky.',
                    'en' => 'Tools for teamwork, media management and visitor communication.',
                    'de' => 'Werkzeuge für Teamarbeit, Medienverwaltung und Besucherkontakt.',
                ],
                'color' => '#0F766E',
            ],
            'extensions-and-development' => [
                'name' => [
                    'cs' => 'Rozšíření a vývoj',
                    'en' => 'Extensions and development',
                    'de' => 'Erweiterungen und Entwicklung',
                ],
                'description' => [
                    'cs' => 'Možnosti propojení dat a přizpůsobení aplikace vašemu projektu.',
                    'en' => 'Connect data and adapt the application to your project.',
                    'de' => 'Daten verbinden und die Anwendung an Ihr Projekt anpassen.',
                ],
                'color' => '#9F1239',
            ],
        ],
    ],
    'blog' => [
        'index_title' => [
            'cs' => 'Průvodce',
            'en' => 'Guides',
            'de' => 'Leitfäden',
        ],
        'index_lead' => [
            'cs' => 'Praktické průvodce funkcemi starter kitu: od obsahu a SEO po administraci a integrace.',
            'en' => 'Practical guides to starter kit features, from content and SEO to administration and integrations.',
            'de' => 'Praktische Leitfäden zum Starter Kit: von Inhalten und SEO bis Administration und Integrationen.',
        ],
    ],
];
