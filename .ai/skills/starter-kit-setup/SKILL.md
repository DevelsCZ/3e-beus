---
name: starter-kit-setup
description: Use when a project was just downloaded from a Starter Kit (Devels) release with composer create-project --no-install --no-scripts and has to be set up — the developer wants to "set up the project" or "install the Starter Kit". Offers the plugins and themes of the catalog that came with the release, checks which of them they can reach, asks about the site, environment (Herd/Sail), database, plugins and theme, installs the base and adds the chosen packages with platform:init up to a working website and admin. An installed project needs it no more.
---

# Setting up a Starter Kit project

This skill ships with the Starter Kit release the project was downloaded from, so it
describes exactly that release. The download itself — checking the computer, GitHub access
and `composer create-project` — happens before the project exists and is not part of it.

The release is the **base** every project starts with: Platform Core, the `users` plugin
(accounts, roles, who may open the admin) and the `default` theme. Every other plugin and
theme comes from the **catalog** the release carries, `.starter-kit-catalog.json`: the
kit's packages with the versions this release was made with. `platform:init` adds the
chosen ones from it (`platform:add` underneath), each with what it needs.

The developer does not develop the kit; they build a client project on it. You ask, check
and install; they answer. Talk to them in their language (the one they write in).

**System:** the commands are for bash/zsh (macOS, Linux). **On Windows work in WSL2** (Sail
needs it anyway); Git Bash lacks `lsof`, and PowerShell runs none of this. The Starter Kit is
not verified on Windows yet — when something differs, say so.

**Already installed?** When `.env` exists and `php artisan platform:doctor` runs, the project
is set up and this skill has nothing to do. Updating the kit is the `starter-kit-updating`
skill's, and `vendor/devels/sk-platform-core/docs/updating/starter-kit.md`.

## Rules

- **Build nothing before the developer agrees with the summary** (end of step 2). Until then
  only read and check.
- **Install only released tags from GitHub** (`git@github.com:DevelsCZSkeleton/...`), never
  local copies of the packages.
- **Never print passwords or tokens.** They belong only in the project's `.env` or in
  `auth.json` outside the project. Read a token into a shell variable (`TOKEN=$(…)`); never
  put it into a command or an answer. The exception: the local sign-in
  `superadmin@test.com` / `password` is the kit's public default.
- **Stop at the first error**, say what happened and how to fix it. Do not carry on with a
  half-built project, and delete nothing without the developer's consent.
- **Done means `php artisan platform:init` exited 0** (it ends with `platform:doctor`, which
  must report no problem), **the admin sign-in page loads all its styles and scripts, and
  `composer test` passes** (step 6).
- Prefer the kit's MCP tools (`starter-kit-*`) to reading `vendor/`: which plugins are on,
  where they extend, which view file is used, what an update changes.
- Long commands (Composer, npm, seeding with the demo) need a generous time limit; give
  Composer `COMPOSER_PROCESS_TIMEOUT=1200`.
- **Node:** the kit needs Node 22.12 or newer (`node -v`). Your shell may have another
  version on `PATH` than the developer's terminal, typically an old one from nvm. Then take
  the **newest** folder in `~/.nvm/versions/node/` by version number
  (`ls ~/.nvm/versions/node | sort -V | tail -1`), check it is at least 22.12
  (`<folder>/bin/node -v`), and run every `npm` command and `platform:init` with its `bin`
  first on `PATH`. With Sail, npm and `platform:init` run in the container with its own Node
  and PHP. On an old Node the Vite build fails without a clear message, and an old npm
  rewrites `package-lock.json` into an outdated format.

All commands run in the project's folder.

---

## Step 1 — Packages and access

The developer need not have access to every package. Find out what they really see.

**1a. How Composer authenticates** — with an SSH key or a token. The check has to go the
same way Composer will:

```bash
ssh -T git@github.com 2>&1          # "Hi <name>! You've successfully authenticated" = the SSH key works
composer config --global github-oauth.github.com >/dev/null 2>&1 && echo "token in auth.json"   # never print its value
```

- **An SSH key** (with or without a token) → follow the SSH lines below.
- **Only a token** → follow the token lines. Composer then downloads the packages as archives
  through GitHub's API, even though `composer.json` names them `git@github.com:…`; it needs no
  SSH key. Read the token once into a variable and use only that:

  ```bash
  TOKEN=$(composer config --global github-oauth.github.com)
  ```

- **Neither** → stop: the developer needs access to the `DevelsCZSkeleton` organization on
  GitHub and either an SSH key in their account, or a read-only token they store outside the
  project themselves: `composer config --global github-oauth.github.com <token>` (a classic
  token with the `repo` scope, or a fine-grained one with *Contents: Read* on the
  organization's repositories). Never enter a token for them.

**1b. The plugins and themes on offer** — from the release's catalog,
`.starter-kit-catalog.json`, nowhere else. Each package has **its own version number** (one
unchanged since the last release stays on its older version). A project on a stable Platform
Core takes stable releases only, one on a release candidate the newest release; the version
of Core is the one in `composer.lock`. Set `lang` to the developer's language (`cs` or `en`):

```bash
php -r '
$lang = "en";
$core = "";
foreach (json_decode(file_get_contents("composer.lock"), true)["packages"] as $p) {
    if ($p["name"] === "devels/sk-platform-core") $core = ltrim($p["version"], "v");
}
$stable = preg_match("/^\d+\.\d+\.\d+$/", $core) === 1;
foreach (json_decode(file_get_contents(".starter-kit-catalog.json"), true)["packages"] as $p) {
    if (!in_array($p["type"], ["plugin", "theme"], true)) continue;
    $r = $stable ? $p["stable"] : ($p["latest"] ?? $p["stable"]);
    if ($r === null) continue;
    $needs = [...array_keys($r["requires"]["plugins"] ?? []), ...array_keys($r["requires"]["themes"] ?? [])];
    $repo = preg_replace("#^.*/|\.git$#", "", $p["repository"]["url"] ?? "");
    echo implode("\t", [$p["id"], $p["type"], $repo, "v" . $r["version"],
        $p["name"][$lang] ?? $p["name"]["en"], $p["description"][$lang] ?? $p["description"]["en"],
        implode(",", $needs)]), "\n";
}' > "${TMPDIR:-/tmp}/sk-catalog.txt"
cat "${TMPDIR:-/tmp}/sk-catalog.txt"
```

Columns: id, type (`plugin` or `theme`), repository, released version (tag), name,
description, the plugins and themes it needs (by id). `users` and `default` are the base: the
project has them already. A package with no release for this Core is not listed;
`platform:init` would refuse it.

**1c. Access to the base and its released tags** — `composer install` (step 3) reads these
repositories, so check them now; the other packages are checked once chosen (step 2). Read
the file line by line — `for repo in $variable` does not split the list in zsh, macOS's
default shell:

```bash
php -r '
foreach (json_decode(file_get_contents("composer.lock"), true)["packages"] as $p) {
    if (str_starts_with($p["name"], "devels/sk-")) echo substr($p["name"], 7), "\tv", ltrim($p["version"], "v"), "\n";
}' > "${TMPDIR:-/tmp}/sk-check.txt"
```

```bash
# SSH
while IFS=$'\t' read -r repo tag _; do
  ( git ls-remote --tags "git@github.com:DevelsCZSkeleton/$repo.git" "$tag" 2>/dev/null | grep -q . \
      && echo "OK $repo" || echo "NO $repo" ) &
done < "${TMPDIR:-/tmp}/sk-check.txt"; wait
# Token
while IFS=$'\t' read -r repo tag _; do
  ( code=$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $TOKEN" \
      "https://api.github.com/repos/DevelsCZSkeleton/$repo/git/ref/tags/$tag")
    [ "$code" = 200 ] && echo "OK $repo" || echo "NO $repo ($code)" ) &
done < "${TMPDIR:-/tmp}/sk-check.txt"; wait
```

`Repository not found` / `404` means "no access" (GitHub does not reveal private
repositories). `401` with a token means an invalid or expired token.

**Required:** `sk-platform-core`, `sk-plugin-users` and `sk-theme-default` — the base. Without
any of them, stop: the developer has to ask for access first.

## Step 2 — Questions

Offer a default answer to each. Ask in groups, not one by one.

1. **The site's name** ("ACME Web" — `platform:init` writes it to `APP_NAME` and
   `SITE_NAME`, in `.env` and `.env.example`), and the project's Composer `name` and
   `description`: by default `<agency>/<folder>` (ask for the agency; never `devels/sk-…`,
   the kit's own names) and a line about the site. Without them the project keeps the
   skeleton's `devels/sk-starter-kit` and the kit's description.
2. **Languages.** The site's: by default three, `cs`, `en` and `de`, with `cs` the default
   one. The admin's (and the console's): Czech by default (`--locale` in step 5).
3. **Environment:**
   - **Herd** — the domain `<folder>.test`, PHP 8.4 in Herd (`herd --version`).
   - **Sail** — Docker (`docker info`); which services (database, Redis, Mailpit) and a
     **block of ports**, so that several projects can run side by side: the application,
     database, Redis, Mailpit SMTP and dashboard, Vite. Suggest free ports and check them
     (`lsof -nP -iTCP:<port> -sTCP:LISTEN` must print nothing).
   - **Neither** — `php artisan serve` on a chosen port.
   - **Does the client's hosting support symbolic links?** Yes by default — uploaded images
     are then served through `php artisan storage:link`. Some shared hostings do not; then
     images are stored straight in `public/uploads` (step 4). Production decides, not this
     computer: the setting has to be the same everywhere. When the developer does not know,
     keep the default.
   - **Where are the production assets built?** (`npm run build` → `public/build`; the
     running site needs no Node, and `composer install` copies the admin's styles to the
     server.)
     - **On the server** (default) — the server has Node 22.12+ and the deploy, e.g.
       Deployer, runs `npm ci && npm run build`. Nothing changes.
     - **No Node on the server, the assets are committed** — built locally and committed.
     - **In CI** — the pipeline builds them and deploys a finished bundle. Nothing changes.
     When the developer does not know, keep the default.
4. **Database** — SQLite (default, nothing to set), MySQL 8.4 or MariaDB 11: host, port, name,
   user, password; create it? (`platform:init` does not create the database, it only checks
   that it can connect.)
5. **Plugins** — offer the catalog's plugins from 1b, by name and description. `users` is
   always there (the base). **`dev-tools` is pre-selected**: the kit's documentation in the
   browser, project information and the kit's tools for AI agents, on a developer's machine
   only — drop it only when the developer says so. The rest is the developer's choice; "all"
   means every plugin they can read. Add what each chosen plugin needs (the last column of
   1b, and what that needs in turn) yourself and say so.
6. **Theme** — `default` (in the base) or another theme from 1b, e.g. `corporate`, which
   builds on `default`.
7. **Demo content** — yes/no (yes by default; locally it is a good place to start).
8. **The queue in production** — a worker (default), only a crontab without a worker
   (`scheduler`), or not even a crontab, only an HTTP cron from outside (`cron`). When the
   developer does not know, a worker.
9. **Git** — create a repository and a first commit?

**Access to the chosen packages.** Before the summary, check the chosen plugins and theme
and everything they need — only those, not the whole catalog — the same way as in 1c. Put
their ids, comma-separated, into `ids`:

```bash
ids="dev-tools,pages,corporate"   # the chosen ones and what they need; every plugin and theme of 1b for "all"
awk -F'\t' -v ids=",$ids," 'index(ids, "," $1 ",") { print $3 "\t" $4 }' \
  "${TMPDIR:-/tmp}/sk-catalog.txt" > "${TMPDIR:-/tmp}/sk-check.txt"
```

Then run the SSH or token loop of 1c again. A package the developer cannot read cannot be
installed, and neither can one that needs it: show them separately, with the reason, and
leave them out of the plan — or wait while the developer asks for access. `platform:init`
checks the same before Composer runs and leaves such a package out itself (step 5), so the
check here only tells the developer before they agree. A theme they cannot read cannot be
chosen.

**Summary:** list what you will build (kit version, folder, environment, symbolic links on
the hosting, where the assets are built, database, plugins, theme, what is left out for lack
of access, demo, queue, ports) and ask: "Shall I build it?" Do not continue without a clear
yes.

## Step 3 — The base

**3a. Install the base** — with the scripts: `filament:upgrade` among them copies the admin's
styles and scripts into `public/`; without them the admin has no styles and `platform:doctor`
cannot tell:

```bash
COMPOSER_PROCESS_TIMEOUT=1200 composer install --no-interaction
```

The lock is exactly the released and tested base: **Package operations: ~190 installs**. The
chosen plugins and theme come in step 5.

- With an SSH key and no token Composer prints `Failed to download … from dist … 404` once
  per kit package and then clones it through git. **That is fine** (downloading an archive
  through the API needs a token, a clone over SSH does not); tell the developer so they are
  not alarmed. With a token the archives download straight away.
- The warning `… does not comply with psr-4 autoloading standard. Skipping.` for a test class
  of the skeleton is harmless; you delete the kit's tests in 3b.
- Check: `ls public/css/filament public/js/filament` — both folders must exist. When one is
  missing, run `php artisan filament:upgrade`.
- Then `composer audit --no-interaction`: `composer install` checks nothing on its own (only
  `composer update` does), so an advisory published after the release would go unseen. When
  it reports advisories, show them to the developer — package, advisory, affected versions —
  and update nothing on your own: a newer kit release or `composer update <package>` is their
  call. An advisory for a development tool (PHPUnit, Pest) does not reach production, which
  installs with `--no-dev`.
- The project's own description (step 2): `composer config description "<…>"`. Its name
  comes with `platform:init --package` in step 5, which keeps the lock's hash of
  `composer.json` current — `composer config name` alone leaves it out of date.

Never edit `require` or `repositories` in `composer.json` by hand to add a kit package:
`platform:init` (and later `php artisan platform:add <id>`) writes both.

**3b. The kit's tests, CI and changelog.** The skeleton carries its own tests, CI and
changelog, and the configuration the kit's developers install every package with
(`composer.workspace.json` and its lock). `create-project` deletes them with a script that
the download skipped (`--no-scripts`), so delete them now — they belong to the kit, not the
project:

```bash
php -r "require 'vendor/autoload.php'; array_map([new Illuminate\Filesystem\Filesystem, 'deleteDirectory'], ['tests/Kit', 'tests/Unit/Kit', 'tests/Feature/Kit', 'tests/Arch/Kit']); is_file('.github/workflows/skeleton.yml') && unlink('.github/workflows/skeleton.yml'); file_exists('CHANGELOG.md') && unlink('CHANGELOG.md'); array_map('unlink', array_filter(['composer.workspace.json', 'composer.workspace.lock'], 'is_file'));"
```

The remaining tests (`tests/Feature`, `tests/Unit`, `tests/Arch`) are the project's examples
and pass with any set of plugins. Do not edit the `User` model or the seeders because of the
plugins not chosen: `User` needs only `sk-plugin-users` (`HasRoles`, in the base) and
Sanctum, which the skeleton requires itself; the seeder of a plugin the project does not have
is skipped.

`.env`, the application key and the SQLite file are created by `platform:init` in step 5.

## Step 4 — Settings the command does not make

`platform:init` fills `.env` and `.starter-kit.json` (step 5). By hand only this:

1. **The site's languages** are in `config/platform.php`: `locales.guest` (default
   `['cs', 'en', 'de']`) and `locales.guest_default` (`'cs'`); change them only when the
   developer wants others. (`--locale` sets the admin's and the console's language,
   `APP_LOCALE`.)
2. **Sail** (only when chosen): Composer in the container has neither the developer's SSH
   key nor their token, so **add the chosen packages on this computer first**, with the ids
   `--plugins` and `--theme` will name, the base left out:

   ```bash
   php artisan platform:add dev-tools,pages,corporate --dry-run   # the Composer commands, and what it leaves out
   php artisan platform:add dev-tools,pages,corporate
   ```

   It leaves out what the developer cannot read, as `platform:init` would (step 5). Then
   `sail:install`. It writes into `.env`, which does not exist yet
   after a download without scripts, so copy it first,
   `php -r "file_exists('.env') || copy('.env.example', '.env');"`, then
   `php artisan sail:install --with=<mysql|mariadb>,redis,mailpit --no-interaction`. Append
   the ports to the end of `.env` (they are not in the file yet): `APP_PORT`,
   `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT`, `FORWARD_MAILPIT_PORT`,
   `FORWARD_MAILPIT_DASHBOARD_PORT`, `VITE_PORT`, and run `vendor/bin/sail up -d`. Before
   `platform:init` wait until the database is healthy (`docker ps` shows `(healthy)` on its
   container), or the command refuses an unreachable database. The site's address (`--url`)
   is then `http://127.0.0.1:<APP_PORT>`. From then on run commands through
   `vendor/bin/sail …`, `platform:init` in step 5 too. Sail writes its database into `.env`
   itself, so run `platform:init` without the `--db…` options.
3. **Hosting without symbolic links** (only when answered so in step 2): add a disk to
   `config/filesystems.php` → `disks`

   ```php
   'uploads' => [
       'driver' => 'local',
       'root' => public_path('uploads'),
       'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/uploads',
       'visibility' => 'public',
       'throw' => false,
       'report' => false,
   ],
   ```

   set `PLATFORM_MEDIA_DISK=uploads` in `.env.example` (the file has the commented line
   `# PLATFORM_MEDIA_DISK=public`) — `platform:init` copies `.env` from it; when `.env`
   already exists, set it there too — and add `/public/uploads` to `.gitignore`. Tell the
   developer that backups must include `public/uploads` and that deploying every release into
   a new folder then needs that folder shared (Core's `uploads.md`, "Hosting without symbolic
   links").
4. **The assets are committed** (only when answered so in step 2): delete the line
   `/public/build` from `.gitignore` and keep the others (`/public/css/*/`, `/public/js/*/`
   and `/public/fonts/*/` are filled on the server by `composer install`). The built files are
   committed with the project after step 5. Tell the developer that after every change of the
   look (CSS, JS, new Tailwind classes in templates), after adding or removing a plugin and
   after updating the kit, `npm run build` has to run again and its result be committed; a
   forgotten build shows the old look in production. Updating the kit (`platform:update`)
   respects the deleted line. (Core's `updating/deployment.md`, "Where the assets are built".)

## Step 5 — Install with one command

`platform:init` writes `.env` from its options — the site's name into `.env.example` as
well — and the project's name into `composer.json` and the lock's hash, then **adds from
the catalog** every chosen plugin and theme the project does not have yet, with what they
need — the repository of each one into `composer.json`, then one `composer require` for them
all, at the release the catalog names (`platform:add` underneath). Then it writes `.starter-kit.json`, creates the
SQLite file, runs `platform:install`, `platform:sync-assets` (the Tailwind sources of the
installed packages), `storage:link`, `db:seed`, `npm ci`, `npm run build` and finally
`platform:doctor`. Each step runs as its own process, so it reads the new `.env`. It stops at
the first error and shows the end of its output.

Before Composer runs it asks git about every repository it is to add. A package this
computer cannot read is **left out**, with every package that needs it, and the rest is
installed: the plan lists each under "Worth knowing:" with the reason (`skipped` in
`--json`), and what it added under "Added from the catalog:". A theme it cannot add
refuses the run instead. Compare what it left out with step 2 and tell the developer.

The catalog is the snapshot that came with the release, so the project gets the combination
the release was made with. `--live` reads the kit's public catalog instead and takes the
newest releases this Core accepts — only when the developer asks for that.

With Sail the packages were added on this computer in step 4; `platform:init` in the
container finds them installed and adds nothing.

Build the options from the answers in step 2:

| Answer | Option |
|---|---|
| site name | `--name="ACME Web"` |
| project's Composer name | `--package=<agency>/<folder>` |
| address | `--url=https://<folder>.test` (Herd) or `--url=http://127.0.0.1:<port>` |
| database | `--db=sqlite`, or `--db=mysql`/`--db=mariadb` with `--db-host`, `--db-port`, `--db-database`, `--db-username` |
| plugins | `--plugins=users,dev-tools,pages,…` (the ids of 1b, `users` included: the list is what starts enabled; what the project lacks is added, with the plugins it needs, and the plan lists them), or `--plugins=all` — every plugin and theme of the catalog the developer can read |
| theme | `--theme=default`, or another theme of 1b, e.g. `--theme=corporate` (added with the theme it builds on) |
| catalog | nothing — the snapshot of the release; `--live` only when the developer wants the newest releases from the public catalog |
| demo content | `--demo` or `--no-demo` |
| queue | `--queue=worker`, `--queue=scheduler` or `--queue=cron` |
| admin language | `--locale=cs` (`APP_LOCALE`; the site's languages are step 4) |
| administrator | nothing — locally it stays `superadmin@test.com` / `password`; otherwise `--admin-email`, `--admin-name` |
| no build here | `--skip-build`, only when the build cannot run on this computer; then `npm ci && npm run build` before step 6 |

**The database password** (and an administrator's own password) never as an option. It goes
into an environment variable of the run, which the command reads and writes into `.env`:
`PLATFORM_INIT_DB_PASSWORD`, `PLATFORM_INIT_ADMIN_PASSWORD`. Never print the password, not
even in an answer.

The command checks the Node on `PATH` against `engines` in `package.json`; run it with Node
22.12+ first on `PATH` (Rules), or it refuses.

```bash
php artisan platform:init <options> --dry-run       # the plan: what it writes and runs, or why it refuses
PLATFORM_INIT_DB_PASSWORD='…' php artisan platform:init <options>   # the variable only for MySQL/MariaDB
```

- **Exit 3 = refused, nothing written.** The reason is under "Blocked by:" (an invalid option,
  a plugin or theme the catalog does not list, a theme that cannot be added, no release for
  this Core, a missing PHP extension, an old Node, an unreachable database, an already
  installed project…). Fix it and run again.
- **Exit 1 = a step failed.** The command says which, with the end of its output. When only
  `platform:doctor` fails, fix what it reports and run just `php artisan platform:doctor`.
  When adding from the catalog fails, Composer's output says why (access, a version that
  does not fit); nothing is migrated yet, so fix it and run `platform:init` again — a
  repository already written into `composer.json` is not written twice. When a later step
  fails, the project is half installed: tell the developer and delete nothing without their
  consent. `platform:init` cannot run again once the migrations ran (it refuses an installed
  project); run the remaining steps by hand in the order of its plan.
- **Exit 0 = done**, the doctor found no error. The command lists its warnings under "The
  doctor warns:"; pass them on to the developer — typically PHP's upload limit lower than
  the kit allows. Go on with step 6.

With `--queue=cron` `.env` holds a generated `PLATFORM_CRON_TOKEN`. Never print it; tell the
developer it is in `.env` and that the outside service sends it in the `X-Cron-Token` header
to `/cron/run`.

`db:seed` in the command creates the administrator from `.env` and the roles: `super_admin`
can always do everything, `admin` gets everything that is not sensitive. The permissions of
new plugins need no care.

## Step 6 — Handover

1. **Start the site:** Herd `herd link <folder>` (then `https://<folder>.test`); Sail runs
   since step 4 (address `http://127.0.0.1:<APP_PORT>`); otherwise
   `php artisan serve --host=127.0.0.1 --port=<port>` in the background. Check
   `curl -sL -o /dev/null -w '%{http_code}'` on `/` and `/admin/login` → 200 (`/` of a
   multilingual site first redirects to `/<default language>`, hence `-L`). Then the admin's
   styles and scripts — this must print nothing:

   ```bash
   base=http://127.0.0.1:<port>   # or https://<folder>.test
   curl -s "$base/admin/login" | grep -oE '(href|src)="[^"]+\.(css|js)[^"]*"' \
     | sed -E 's/^(href|src)="//; s/"$//' \
     | while read -r u; do printf '%s %s\n' "$(curl -s -o /dev/null -w '%{http_code}' "$u")" "$u"; done \
     | grep -v '^200'
   ```

   If it prints anything with `404`, run `php artisan filament:upgrade` and check again.
2. **The project's tests:** `composer test` (with Sail `vendor/bin/sail composer test`) must
   pass — the project's CI runs the same after the first push. Show any failure to the
   developer; never fix it quietly.
3. **The project's guideline:** fill in `.ai/guidelines/project.md` from the answers in
   step 2 — "The site" (what it is, its languages and the default one) and "Environments and
   deployment" (hosting with or without symbolic links, where the assets are built, the
   queue, the database). Leave the other sections' placeholders for the developer and say so:
   every agent reads this file, and an agent that finds a placeholder asks instead of
   guessing.
4. **Git** (when wanted): `git init`, then
   `git check-ignore -v .env auth.json vendor node_modules database/database.sqlite` must name
   a rule for each one; then `git add -A` and the first commit,
   `git commit -m "Project created from Starter Kit <version>"`. When the folder lies inside
   another git repository, a nested repository appears — point it out.
5. **AI assistants (Laravel Boost):** `php artisan boost:install` asks which agents and which
   packages' guidelines and skills to install — a question you cannot answer, and with `-n`
   it installs none of the kit's. Either the developer runs it in their own terminal and picks
   every `devels/*` package it offers, or, with their consent, write `boost.json` first and
   run it without questions:

   ```json
   {
       "agents": ["claude_code", "codex", "cursor", "copilot"],
       "packages": ["devels/sk-platform-core", "devels/sk-plugin-pages"],
       "guidelines": true,
       "mcp": true,
       "cloud": false,
       "sail": false
   }
   ```

   `agents` are the ones the developer uses; `packages` every `devels/*` package the project
   requires (`composer.json`); `"sail": true` with Sail. Then `php artisan boost:install -n`
   and `php artisan platform:agents` (the kit's sub-agents for Claude Code and Codex). Boost
   copies this skill too into each agent's skills folder. The project's `README.md`, "AI
   assistants (Laravel Boost)", says more.
   With `"mcp": true` the agent's `.mcp.json` runs `php artisan boost:mcp`, and with the
   `dev-tools` plugin enabled it offers the kit's own tools beside Boost's —
   `starter-kit-plugins`, `starter-kit-extension-points`, `starter-kit-view`,
   `starter-kit-docs` and the rest ("AI agents in a project" in the Starter Kit
   documentation). After the install, check that they answer: ask for
   `starter-kit-plugins`, or run `php artisan platform:doctor`. That is why `dev-tools` is
   pre-selected in step 2: without it there are no tools.
6. **Summary:** the site's address, the admin's address (`/admin`), the sign-in
   `superadmin@test.com` / `password`, the kit version, the enabled plugins, the theme, the
   packages left out for lack of access, and what is left to do by hand:
   - a plugin added later, once access is granted:
     `php artisan platform:add <id>`, then `php artisan plugin:prepare <id>` and
     `php artisan plugin:enable <id>`, `php artisan platform:cache`,
     `php artisan platform:sync-assets` and `npm run build` (the command lists them); commit
     `composer.json`, `composer.lock` and `resources/css/platform.generated.css` together;
   - the production `.env` and access for CI and the client's server (a read-only token, see
     `distribution.md` in Core);
   - where the production assets are built and what that means for the deploy (step 2; the
     procedure and a Deployer recipe in Core's `updating/deployment.md`, "Where the assets are
     built");
   - the queue (e-mails, alerts, exports) does not run on its own locally: `composer dev`
     starts it with the server, with Sail `vendor/bin/sail artisan queue:work`; without it
     e-mails wait in the queue;
   - with Sail `public/storage` points to a path inside the container (`/var/www/html/…`):
     the site works, only from the computer the link looks broken. That is how Sail behaves.

## Known limitation

- `platform:init` does not create a MySQL/MariaDB database; create it before the run (with the
  developer's consent), or it has to exist already.
