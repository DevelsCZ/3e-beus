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

_Who the site is for and what it does, in two or three sentences. The languages its content
is written in, and which one is the default._

## Ask the application, not this file

What the project is built from changes with every update, so it is not written here:

```bash
php artisan plugin:list --json          # installed plugins and their state
php artisan theme:list                  # themes, and which one is active
composer show 'devels/*'                # Starter Kit package versions
php artisan platform:doctor             # whether the installation is healthy
```

## The project's own code

_Where the project's own code lives beyond `app/Extensions/{Plugin}/`, and the conventions
it follows: naming, where tests go, what every change must come with._

## Environments and deployment

_Where the site runs, how a change reaches production and who runs the migrations, and
anything about the hosting an agent must know (for example: no symbolic links, so uploads
use a disk inside `public/`)._

## Decisions

_What the project chose deliberately and should not be "fixed": an integration, a plugin
left out on purpose, a view override that must stay. One line each, with the reason._

## Ask first

_What an agent never changes without asking: payment or shipping settings, the data of
a live site, files another team owns._
