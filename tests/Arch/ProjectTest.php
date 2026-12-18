<?php

declare(strict_types=1);

use Devels\Platform\Testing\SourceNames;

/**
 * Rules the project layer holds itself to.
 *
 * These matter more than the ones inside a package: a project that reaches into a
 * plugin's internals will keep working right up until the plugin's next patch release,
 * and then break in a way that looks like the plugin's fault.
 *
 * One rule per namespace, each at least two segments deep: Pest does not match a
 * one-segment target such as `App` against `App\Models`, so `expect('App')` passed over
 * the very violation it was written for.
 */

/**
 * The project's namespaces as they are on disk: `App\Models`, `App\Providers`, … and a
 * class directly in `app/`, each its own target.
 *
 * @return list<string>
 */
function projectArchNamespaces(): array
{
    $namespaces = [];

    foreach (glob(dirname(__DIR__, 2).'/app/*') ?: [] as $path) {
        $name = basename($path, '.php');

        if (is_dir($path) || str_ends_with($path, '.php')) {
            $namespaces[] = 'App\\'.$name;
        }
    }

    sort($namespaces);

    return $namespaces;
}

/**
 * The internal namespace of every installed Starter Kit package that has one — read from
 * the packages, so a plugin that gains an `Internal` namespace is covered without anybody
 * remembering this file. The kit's packages, and every plugin and theme whoever its vendor:
 * the project's own plugins are `acme/shop-plugin-*`, not `devels/*`.
 *
 * @return list<string>
 */
function projectArchInternals(): array
{
    $internals = [];

    foreach (glob(dirname(__DIR__, 2).'/vendor/*/*/composer.json') ?: [] as $manifest) {
        $decoded = json_decode((string) file_get_contents($manifest), true);
        $name = is_array($decoded) && is_string($decoded['name'] ?? null) ? $decoded['name'] : '';
        $type = is_array($decoded) ? ($decoded['type'] ?? null) : null;

        if (! str_starts_with($name, 'devels/') && ! in_array($type, ['devels-plugin', 'devels-theme'], true)) {
            continue;
        }

        $psr4 = is_array($decoded['autoload']['psr-4'] ?? null) ? $decoded['autoload']['psr-4'] : [];

        foreach ($psr4 as $prefix => $directory) {
            if (is_string($prefix) && is_string($directory) && is_dir(dirname($manifest).'/'.trim($directory, '/').'/Internal')) {
                $internals[] = rtrim($prefix, '\\').'\\Internal';
            }
        }
    }

    sort($internals);

    return $internals;
}

arch('the project finds its namespaces and the packages\' internals')
    ->expect(projectArchNamespaces() !== [] && projectArchInternals() !== [])
    ->toBeTrue();

foreach (projectArchNamespaces() as $namespace) {
    arch("{$namespace} declares strict types")
        ->expect($namespace)
        ->toUseStrictTypes();

    arch("{$namespace} never reaches into a package's internals")
        ->expect($namespace)
        ->not->toUse(projectArchInternals());
}

/**
 * What `composer create-project` hands over as the client's own code — its classes, config,
 * seeders and demo, routes and views — names only what the kit's packages mark `@api`.
 * Anything else changes in any of their releases, and the project would break on an update
 * in a way that looks like the package's fault. Read from the tokens, so a class is caught
 * however the code spells it.
 */
it('uses only what the kit\'s packages offer', function (string $directory): void {
    expect(SourceNames::foreignInternals(dirname(__DIR__, 2).'/'.$directory))->toBe([]);
})->with(['app', 'config', 'database', 'routes', 'resources/views']);

arch('project extensions live in the extensions directory')
    ->expect('App\Extensions')
    ->toOnlyBeUsedIn(['App\Extensions', 'App\Providers', 'Tests']);

arch('nothing debugs in project code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed()
    // Each package runs this rule over its own source. A project's suite checks the
    // project; auditing vendor from here would just report other people's decisions.
    ->ignoring('Devels');

arch('models are not final, so a later project layer can still extend them')
    ->expect('App\Models')
    ->classes()
    ->not->toBeFinal();

arch()->preset()->php()->ignoring('Devels');
