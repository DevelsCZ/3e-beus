# This project

<!--
Fill this in once, when the project starts, and change it only when something below stops
being true. Laravel Boost puts this file into the agent instructions it generates
(`php artisan boost:install`, `boost:update`).

Write what the code cannot tell an agent: who the site is for, decisions taken on purpose,
what must not change without asking. Never list what the application answers itself —
installed plugins, versions, the active theme. A list like that is out of date after the
next `composer require`.
-->

An agent that finds a section below still holding its placeholder asks the developer
instead of guessing.

## The site

The website of Nástrojárna BEUS s.r.o., a toolroom in Dobříň near Roudnice nad Labem:
what the company makes, its machine park, its ISO certificate and open positions, and one
inquiry form (key `poptavka`) every page leads to. For buyers looking for a supplier of
tools, moulds and CNC machining. Czech only (`platform.locales.guest = ['cs']`).

The look is the design "Syntéza A+B": navy, the logo's blue and its slanted stripe, Barlow
and Barlow Semi Condensed, light only. The client edits every text, machine, position and
the menu in the administration; nothing the site shows is hard-coded except button labels
(`lang/cs/site.php`).

## Ask the application, not this file

What the project is built from changes with every update, so it is not written here:

```bash
php artisan plugin:list --json          # installed plugins and their state
php artisan theme:list                  # themes, and which one is active
composer show 'devels/*'                # Starter Kit package versions
php artisan platform:doctor             # whether the installation is healthy
```

## The project's own code

- `plugins/machines/` — the project's own plugin `devels/beus-plugin-machines` (machine
  park, the "Strojní vybavení" block), installed through a path repository. It has its own
  `composer test` (run inside `plugins/machines/`, its own `vendor/`) and its own
  CHANGELOG.
- `resources/views/vendor/` — the site's look: the theme's layout partials (`theme::`), the
  pages', custom post types' and contact form's views, and `resources/views/site/` for the
  project's own partials (page head, inquiry section).
- `resources/css/site.css` — every style of the site, plain CSS on the project's `b-…`
  classes, added to each page through the slot `layout.head.end` (AppServiceProvider),
  after the theme's stylesheet. `npm run build` after a change.
- `app/Content/PageSections.php` — a page's text split into columns at its `<h2>`
  headings, because the editor has no columns.
- `database/seeders/Project/` and `database/data/` — the client's content, seeded in
  every environment; each seeder creates only what is missing.
- Tests: `tests/Feature/BeusSiteTest.php` seeds the data and asks for every page.

## Environments and deployment

_Not decided yet: hosting and deployment are open. Locally the site runs on
`http://127.0.0.1:8104` with SQLite._

## Decisions

- Machines are a project plugin, not custom post types: the park is shown as one picker
  in the admin's order, which the post type archive (by date, 12 a page) cannot do.
- The figures band on the front page is the `usp` plugin (four items).
- Open positions are the custom post type `volna-mista`; "Mám zájem" leads to the inquiry.
- Contact details come from the operator settings; the contact page uses `{{ operator_* }}`
  merge tags. Fax, VAT number and opening hours are written in the page itself because the
  operator settings have no field for them.
- The map is a link to mapy.com, not an embed: no third-party content without consent, and
  no cookie consent on the site.
- No captcha and no cookie consent plugin: the site sets no tracking cookies.
- Light only: `theme-script` removes the dark class.

## Ask first

- The client's texts and the machine data in `database/data/` — they are the client's
  words and figures.
- The placeholders in square brackets ([E-MAIL], [DIČ], [PROVOZNÍ DOBA], the ISO
  certificate, the positions) wait for the client; never invent their values.
