# beus-plugin-machines

The machine park of Nástrojárna BEUS: the machines the toolroom shows on its website, by
group, with a photo, the kind of machine and its technical figures, and the editor block
that draws them on a page. The project's own plugin — it lives in the project's `plugins/`
and is installed from there through a path repository.

- Composer: `devels/beus-plugin-machines`
- Plugin id: `machines`
- Namespace: `Devels\Beus\Machines\`

## Install

```bash
composer require devels/beus-plugin-machines
php artisan plugin:prepare machines   # migrations, permissions
php artisan plugin:enable machines
php artisan platform:cache
```

**Nobody can see anything yet.** Preparing a plugin adds its permissions to the catalogue
and grants them to no one — installing a plugin never widens anybody's access. Assign
`machines.*` to the roles that should have them.

## Configuration

The defaults are in the package's `config/machines.php`. A project publishes only the keys it
changes (`php artisan plugin:publish-config machines --only=models`), and
`php artisan platform:config machines` lists every key with its default and what the project
changed.

| Key | Default | What it sets |
|---|---|---|
| `models.machine` | `Models\Machine` | the machine model; point it at the project's subclass to extend it |

## What the plugin offers

- **`Machines`** — `active()`, the active machines in the admin's order with their photos
  loaded, and `grouped()`, the same by `MachineGroup`, an empty group left out.
- **`Contracts\Models\Machine`** — what the site reads a machine through: `name()`,
  `type()`, `group()`, `parameters()` (the rows with both a label and a value), `photoUrl()`,
  `isActive()`, `uuid()`. `Models\Machine` implements it.
- **`MachineGroup`** — the lists a machine stands in, `Cnc` and `Classic`, with their labels.
- **The block `machines.park`** ("Strojní vybavení"), registered while an editor plugin is
  on. It stores nothing and draws every active machine: `resources/views/blocks/machines.blade.php`,
  overridable as `machines::blocks.machines`, styled by the project's site stylesheet
  (`machines-block__*`).

The administration's side is in [docs/guide.md](docs/guide.md).

## Permissions

```text
machines.machines.view-any    machines.machines.delete         machines.machines.force-delete
machines.machines.view        machines.machines.delete-any     machines.machines.force-delete-any
machines.machines.create      machines.machines.restore        machines.machines.reorder
machines.machines.update      machines.machines.restore-any
```

A machine goes to a bin before it is deleted for good, and the list is arranged by dragging.

## Disabling and removing

`plugin:disable` switches the functionality off and keeps everything else — schema, data,
permissions and role assignments all stay, and re-enabling finds them as they were.

`plugin:purge --force` is the only thing that deletes. It refuses while the plugin is
enabled.

## Tests

```bash
composer test
```

Rector, Pint, PHPStan at `level: max`, 100% type coverage, the architecture suite and the
unit and feature suites.

The public extension names are kept in `tests/api-extensions.json`; review changes to this
snapshot with the changelog. Record intended changes with `UPDATE_API=1` when running the
public extension names test. Removing a point, anchor, slot or collection requires a major.
