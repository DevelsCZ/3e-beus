# Devels Starter Kit 2.0

Laravel application skeleton composed from Platform Core, independently installed plugins,
a theme and project-owned code. A client project is created from it with
`composer create-project`; the documentation of the kit is Core's
(`vendor/devels/sk-platform-core/docs/`, shown in the browser by the dev-tools plugin).

## Start an installed project

Use PHP 8.4+ and Node.js 22.12+ (`engines` in `package.json`). Composer must be able to
reach the kit's private repositories — an SSH key or a token, see Core's
docs/getting-started.md. `composer create-project` already copies `.env`, generates the key, creates
the SQLite file and asks once whether to run the project on Laravel Sail
(`php artisan starter-kit:sail`; `php artisan sail:install` adds it later).

Name the project first, right after `composer create-project`:

```sh
composer config name acme/shop
```

Until `composer.json` carries a name of its own, the project cannot be told from the kit it
was created from (`.starter-kit.json`, `skeleton.package`). With its own name, the kit's
maintenance commands that would rewrite the update baseline — `php artisan
skeleton:manifest` — refuse to run in it.

The project starts with the base: Platform Core, the Users plugin and the Default theme.
Every other plugin and theme comes from the catalog that came with this release
(`.starter-kit-catalog.json`), with what it needs, and only what your access can read.

Then one command sets the project up — `.env`, the chosen plugins and theme added from the
catalog and written to `.starter-kit.json`, the database, `platform:install`, the seed, the
front-end build and `platform:doctor` — and refuses, writing nothing, while anything stands
in the way. Name the plugins it starts with, or `--plugins=all` for every plugin and theme
you can read:

```sh
php artisan platform:init --name="Acme Shop" --plugins=users,dev-tools,pages --dry-run
php artisan platform:init --name="Acme Shop" --plugins=users,dev-tools,pages
php artisan serve
```

Its options and what each writes are in Core's docs/getting-started.md; a password comes from
the run's environment (`PLATFORM_INIT_DB_PASSWORD`, `PLATFORM_INIT_ADMIN_PASSWORD`), never
from an option.

A plugin added later is one command (Core's docs/updating/packages.md), then the steps it
lists:

```sh
php artisan platform:add blog
```

Or step by step, after dependencies are installed:

```sh
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan platform:install --dry-run
php artisan platform:install
php artisan storage:link
npm ci
npm run build
php artisan platform:doctor
php artisan serve
```

Configure the database before installation when using something other than SQLite.
SQLite, MySQL 8.4 and MariaDB 11 are supported; PostgreSQL is not supported (translated values are JSON in `text` columns, which PostgreSQL does not query into).
Do not replace an existing `.env` or regenerate an existing application's encryption key.
`platform:install` follows `.starter-kit.json`; installed plugins are not automatically
enabled. Enable only the features this project needs, preparing their dependencies first:

```sh
php artisan plugin:prepare users
php artisan plugin:enable users
php artisan plugin:prepare pages
php artisan plugin:enable pages
```

Set `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` in `.env` before
`php artisan db:seed`. The example credentials are for local development: in production the
seed refuses the password `password` and an address at `test.com`, and `platform:doctor`
fails while the super admin still signs in with `password`. The password is set when the
account is created; a later seed leaves it alone. The admin panel is `/admin`.

Seeding creates three roles:

| Role | Holds | Who gets it |
|---|---|---|
| `super_admin` | every permission the catalogue holds, those of plugins enabled or updated later included; locked, so no screen deletes or edits it | the person `.env` names |
| `admin` | everything `super_admin` may do except the sensitive permissions: who may do what (roles and grants, impersonation, somebody's two-factor, API tokens, the mail settings), the installation and the code on its pages (plugins, themes, raw HTML, the site's code, integrations, all settings at once, dev tools), and what cannot be undone (deleting for good, erasing personal data) | assigned by hand |
| `authenticated` | nothing | whoever registers on the site |

Merely installing, enabling or updating a plugin grants its permissions to no role;
`super_admin` is locked and holds them by definition. The first `db:seed` gives `admin`
everything not sensitive; seeding again gives it only what the plugins it was seeded with
declared since. A plugin enabled later is granted on purpose: `php artisan users:grant admin
--all-except-sensitive`, or the role's form. The Roles list says which permissions no role
but `super_admin` holds yet.

Seeding writes three layers: what every installation needs, the project's own data
(`ProjectSeeder`, the client's content from `database/data/`, production included), and
demo data where it is switched on — locally, or with `SEED_DEMO_DATA=true`. Each plugin
brings its own demo; `php artisan platform:publish-demo <plugin>` copies one into
`database/seeders/Demo/` to be changed there. Before launch the server is seeded again with
`php artisan site:reset` (in production only with `SITE_RESET_ALLOWED=true`), and
`php artisan site:launch` ends that for good. See Core's docs/new-project.md (`vendor/devels/sk-platform-core/docs/`).

Local seeding also creates demo content and demo accounts — never in production, whatever
`SEED_DEMO_DATA` says — which sign in with `password` locally and, on a staging site that
switched the demo on, with a random password the seed prints once: `admin@test.com` (role `admin`), `authenticated@test.com` and twelve demo
customers with names a shop would really list, `lucie.dvorakova@example.com`,
`oliver.bennett@example.com`, `lena.hoffmann@example.com` and so on (role `authenticated`,
preferring Czech, English and German in turn; the first ten with a saved address, and
every other of the 24 demo orders theirs). The demo operator, whose company details
appear on documents and in the footer, is invented too. The demo products carry
"What is included" fields: deliverables, technical foundation and audience.

## Develop the project

- Put business code and plugin overrides in `app/Extensions/{Plugin}/`; never edit vendor.
- Use each plugin's contracts, `ModelResolver`, registries and published schema points.
- Keep persistent uploads and the database outside replaceable build artifacts.
- Run `composer dev` locally: server, queue listener, log tail (Pail) and Vite together.
  Debugbar is a dev dependency and shows while `APP_DEBUG=true`.
- Run `composer test` for the application's full gate (PHPStan at max, at least 90 % line
  coverage). Its dependencies have their own gates.
- Run a queue worker for mail and exports using the configured connection and queues.
- Run `php artisan schedule:run` every minute; plugins schedule their own daily pruning.
  A host with a crontab but no worker sets `PLATFORM_QUEUE_VIA_SCHEDULER=true`, and the
  scheduler works the queue too. A host without a scheduler can set `PLATFORM_CRON_TOKEN`
  and have an outside service call `/cron/run` with it in the `X-Cron-Token` header.
- Before going live, read Core's docs/production.md: what the server needs, the caches to
  rebuild after a plugin is switched on or off, backups, and the security checklist.
- Review `platform:doctor` after changing plugins, themes or project configuration.

## The user model and the plugins

`app/Models/User.php` is the project's own; no update changes it. It takes only what every
installation has:

- `HasRoles` from **Users** — accounts, roles and who may open the admin. Every site keeps
  this plugin; without it, give `canAccessPanel()` a rule of your own.
- `HasApiTokens` from **Sanctum**, which the skeleton requires itself (and owns the
  `personal_access_tokens` table), so the model is the same with or without the **API**
  plugin.

Custom fields on accounts are not applied by default: with **Custom Fields** installed, add
`Devels\CustomFields\HasCustomFields` to the model, or read and write the values through
`Devels\CustomFields\CustomFieldValues` anywhere. A project can therefore leave out any
plugin but Users without editing the model.

## AI assistants (Laravel Boost)

`laravel/boost` is a dev dependency of every project. Each developer installs it for their
own environment and editor, once per checkout and after pulling dependency updates:

```sh
php artisan boost:install   # pick your agents (Claude Code, Codex, Cursor…), Herd or Sail
php artisan platform:agents # the kit's sub-agents for Claude Code and Codex
php artisan boost:update    # refresh guidelines and skills after `composer update`
```

When `boost:install` asks which third-party guidelines and skills to install, select
`devels/sk-platform-core` — that is how the kit's own rules reach your agent — and the
plugins the project uses that ship a skill of their own (`boost:install` lists every
installed package that does). Boost remembers the choice in your `boost.json` for
`boost:update`.

It writes the agent files (`AGENTS.md` or `CLAUDE.md`, `.mcp.json`, `boost.json`, the
agents' skill folders) and an MCP server with the application's schema, logs and the
documentation search. Those files are generated and ignored by git. Without a `CLAUDE.md`
Boost writes Claude Code's rules into `AGENTS.md`, which Claude Code reads when the project
has no `CLAUDE.md`. Boost does not remove the skills of an agent you drop from the list on a
later run: delete that agent's skills folder yourself. `boost:install -n` installs no
package's guidelines or skills unless `boost.json` lists the packages, so an agent setting a
project up writes it first. Boost also loads the
guidelines and skills the platform packages ship (`vendor/devels/*/resources/boost`), so the
kit's own rules — plugins, themes, project extensions, permissions, settings, updating —
arrive and update with Composer.

With the `dev-tools` plugin enabled locally, the same server offers the kit's own tools —
the project's plugins and their extension points, which view file is used, the state of the
skeleton's files, the documentation — listed in "AI agents in a project" in the Starter Kit
documentation.

The project's own skills live in `.ai/skills/`, and Boost publishes them with the kit's. One
comes with the skeleton: `starter-kit-setup`, which an agent follows to set up a project
downloaded from a release, before anything is installed — it reads the file straight from
the download. It describes the release it came with, and `platform:update` brings the next
release's version unless you changed it.

`platform:agents` writes three sub-agents — `starter-kit-explorer` (where does this live,
read-only), `starter-kit-reviewer` (review a finished change, read-only) and
`starter-kit-test-designer` (writes and runs tests) — into `.claude/agents/` and
`.codex/agents/`. Run it again after a Composer update; it rewrites only the files it wrote
and leaves an agent of the same name you wrote yourself alone (`--force` overwrites,
`--dry-run` shows what it would do).

What the team shares goes into `.ai/`, which is committed:

- `.ai/guidelines/` — the project's own rules, merged by Boost into the generated files.
  `project.md` is a template to fill in once, when the project starts: what the site is,
  how it is deployed, what was decided on purpose and what an agent asks about first. It
  lists nothing the application answers itself (plugins, versions, the theme), so it does
  not go stale with updates;
- `.ai/rules/` — conventions recorded with Boost's `record-rule` tool;
- `.ai/skills/<name>/SKILL.md` — the project's own skills;
- `.ai/agents/<name>.md` — the project's own sub-agents for `platform:agents`, with the same
  frontmatter as the kit's (`name`, `description`, `mode`: `read-only` or `test-writer`); one
  with the name of a kit agent replaces it.

Do not edit `AGENTS.md`, `CLAUDE.md` or the agent folders in a project: they are rewritten.

## Support and recovery

Users offers **View as customer** with `users.users.impersonate` and panel access. It is a
read-only, audited, 30-minute session with a POST return action. Existing roles do not receive
the new permission automatically. Targets with platform permissions cannot be impersonated.

Shop tracks durable notification attempts. `shop:retry-notification ID` retries pending or
failed work. A queue/worker crash can be recovered after an hour using
`--recover-stale --accept-duplicate-risk`; check the transport and worker logs first because
SMTP may already have accepted the message. Successful deliveries cannot be requeued. The
Shop's README has the details.
