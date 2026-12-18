<?php

declare(strict_types=1);

/*
 * The site's pages as the client handed them over, read by `Project\PagesSeeder`.
 *
 * Keyed by the page's address. `content` is the editor's HTML; a block the editor offers
 * is written as `[[block:N]]`, N its index in `blocks`, and the seeder writes it the way
 * the editor stores it:
 *
 * - `['contact-forms.form', 'form' => key]` — a contact form, by its key
 * - `['machines.park']` — the machine park
 * - `['rich-content.button', 'label' => …, 'page' => address]` — a button to another page
 * - `['rich-content.image-text', 'content' => HTML, 'image' => file under database/data,
 *    'alt' => …, 'position' => left|right]` — a picture beside text
 *
 * On the content pages every `<h2>` opens a column: the text under the page heading is set
 * side by side, one column per heading (resources/views/vendor/theme/partials/page-content).
 *
 * Square brackets mark what the client has not supplied yet.
 */
return [
    'home' => [
        'front' => true,
        'eyebrow' => ['cs' => 'Nástrojárna BEUS s.r.o. · od roku 2003'],
        'title' => ['cs' => 'Přesné CNC obrábění, nástroje a formy na zakázku'],
        'excerpt' => ['cs' => 'Kusová a malosériová výroba v nástrojárně se 3osými a 5osými CNC frézkami, CNC soustruhem a celou paletou klasických strojů.'],
        'image' => 'pages/hermle-c50.jpg',
        'image_alt' => '5osé frézovací centrum Hermle C50',
        'seo' => ['cs' => 'Nástrojárna BEUS – CNC obrábění, nástroje a formy na zakázku'],
        'content' => ['cs' => ''],
        'blocks' => [],
    ],

    'o-nas' => [
        'eyebrow' => ['cs' => 'O nás'],
        'title' => ['cs' => 'Strojírenská výroba od modelu po hotový díl'],
        'excerpt' => ['cs' => 'Nástrojárna BEUS s.r.o. vyrábí nástroje, formy a přípravky v Dobříni u Roudnice nad Labem od roku 2003.'],
        'seo' => ['cs' => 'O nás – Nástrojárna BEUS'],
        'content' => ['cs' => '<h2>Profil firmy</h2>'
            .'<p>Společnost BEUS s.r.o. byla založena v listopadu 2003 jako výrobní strojírenská firma. Vedle strojírenské výroby s důrazem na CNC obrábění nabízíme konstrukční a projektové práce i zpracování dat pro výrobu.</p>'
            .'<p>Technologii připravujeme v CAD/CAM systémech <strong>SolidWorks, SURFCAM a HSMWorks</strong>.</p>'
            .'[[block:0]]'
            .'<h2>Služby</h2>'
            .'<ol><li><p>Tvorba digitálních modelů</p></li><li><p>Zpracování NC kódů</p></li><li><p>Konstrukční činnost</p></li><li><p>Projektová činnost</p></li><li><p>Reverzní inženýrství</p></li><li><p>Převod datových souborů mezi formáty</p></li></ol>'
            .'<h2>Co vyrábíme</h2>'
            .'<ul><li><p>Nástroje pro stříhání, ohýbání a tváření plechů</p></li><li><p>Formy pro vstřikování a lisování plastů</p></li><li><p>Formy pro výrobu laminátových dílů</p></li><li><p>Zápustky</p></li><li><p>Formy na gumu</p></li><li><p>Formy na tlakové lití mosazi</p></li><li><p>Kontrolní a měřicí přípravky</p></li><li><p>Upínací, obráběcí a transportní přípravky</p></li><li><p>Prototypy ze speciálních plastů</p></li></ul>',
        ],
        'blocks' => [
            ['rich-content.button', 'label' => 'Strojní vybavení', 'page' => 'strojni-vybaveni'],
        ],
    ],

    'strojni-vybaveni' => [
        'eyebrow' => ['cs' => 'Strojní vybavení'],
        'title' => ['cs' => 'Stroje naší nástrojárny'],
        'excerpt' => ['cs' => 'Čtrnáct strojů pod jednou střechou. Vyberte stroj a zobrazte si jeho parametry.'],
        'seo' => ['cs' => 'Strojní vybavení – Nástrojárna BEUS'],
        'content' => ['cs' => '[[block:0]]'],
        'blocks' => [
            ['machines.park'],
        ],
    ],

    'certifikace-iso' => [
        'eyebrow' => ['cs' => 'Certifikace ISO'],
        'title' => ['cs' => 'Kvalita podložená certifikátem'],
        'excerpt' => ['cs' => 'Systém řízení máme certifikovaný podle normy [ČÍSLO NORMY ISO].'],
        'seo' => ['cs' => 'Certifikace ISO – Nástrojárna BEUS'],
        'content' => ['cs' => '[[block:0]]'],
        'blocks' => [
            ['rich-content.image-text',
                'content' => '<h2>Certifikát [ČÍSLO NORMY ISO]</h2>'
                    .'<p>Certifikát vydal [CERTIFIKAČNÍ ORGÁN], platnost do [DATUM]. Rozsah certifikace: [ROZSAH CERTIFIKACE].</p>'
                    .'<p><a href="#">Stáhnout certifikát (PDF)</a></p>',
                'image' => 'pages/certificate-placeholder.png',
                'alt' => 'Náhled certifikátu ISO',
                'position' => 'right',
            ],
        ],
    ],

    'kontakt' => [
        'eyebrow' => ['cs' => 'Kontakt'],
        'title' => ['cs' => 'Kontakt a poptávka'],
        'excerpt' => ['cs' => 'Pošlete nám popis zakázky nebo výkres – ozveme se vám s nabídkou.'],
        'seo' => ['cs' => 'Kontakt – Nástrojárna BEUS'],
        // `{{ operator_* }}` is what Settings → Operator holds, written in when the page is drawn.
        'content' => ['cs' => '<h2>{{ operator_name }}</h2>'
            .'<p>{{ operator_street }}<br>{{ operator_postal_code }} {{ operator_city }}</p>'
            .'<table><tbody>'
            .'<tr><th><p>Telefon</p></th><td><p>{{ operator_phone }}</p></td></tr>'
            .'<tr><th><p>E-mail</p></th><td><p>[E-MAIL]</p></td></tr>'
            .'<tr><th><p>Fax</p></th><td><p>+420 416 878 138</p></td></tr>'
            .'<tr><th><p>IČO</p></th><td><p>25467395</p></td></tr>'
            .'<tr><th><p>DIČ</p></th><td><p>[DIČ]</p></td></tr>'
            .'<tr><th><p>Provozní doba</p></th><td><p>[PROVOZNÍ DOBA]</p></td></tr>'
            .'</tbody></table>'
            .'<p><a href="https://mapy.com/?q=Roudnick%C3%A1%20207%2C%20Dob%C5%99%C3%AD%C5%88">Zobrazit Roudnickou 207 v Dobříni na mapě →</a></p>'
            .'<h2>Poptávkový formulář</h2>'
            .'[[block:0]]',
        ],
        'blocks' => [
            ['contact-forms.form', 'form' => 'poptavka'],
        ],
    ],
];
