<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Blog\Blog;
use Devels\Blog\Contracts\Models\Post as PostContract;
use Devels\Platform\Demo\DemoStory;
use Devels\Platform\I18n\Locales;
use Devels\Taxonomy\Contracts\Models\Category as CategoryContract;
use Devels\Taxonomy\Contracts\Models\Tag as TagContract;
use Devels\Taxonomy\Taxonomy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * The reference kit's tags and its blog category tree, and the blog's demo guides filed
 * under them. Part of the project's demo, which runs after the plugins' own: it joins two
 * plugins that know nothing of each other — the blog and the taxonomy — so neither's demo
 * seeder can do it. The shop's product categories are the shop's (`ShopDemoSeeder`), the
 * taxonomy being a plugin it requires.
 *
 * Each of the twelve themes of the demo story (`database/demo/story.php`) is a blog category under the starter kit guide, and a
 * tag. A category belongs to a type some plugin registers — `blog.post` by the blog — so the
 * tree is seeded only when the blog is on: a category whose type nothing registered is
 * what `Taxonomy::orphanedTypes()` exists to report, and seeding one would be seeding a
 * warning. Tags carry no type and are seeded whenever tagging is possible at all.
 *
 * Slugs are written per language as the reference has them: the Czech one derived from
 * the Czech name, the English one the feature's key — `/en/blog/tag/content` is the CMS
 * tag. A second run finds each record by its address in the site's default language.
 *
 * @phpstan-type Term array{name: array<string, string>, slug: array<string, string>, description: array<string, string>, color: string|null, children?: array<string, array{name: array<string, string>, slug: array<string, string>, description: array<string, string>, color: string|null}>}
 */
final class DemoTaxonomySeeder extends Seeder
{
    use SeedsPlatformContent;

    public const string GUIDE = 'starter-kit-guide';

    public function run(): void
    {
        if (! $this->pluginEnabled('taxonomy')) {
            return;
        }

        $this->seedTags();

        if ($this->pluginEnabled('blog')) {
            $this->seedCategories(Blog::CONTENT_TYPE, self::postCategories());
        }

        if ($this->pluginEnabled('blog')) {
            $this->classifyPosts();
        }
    }

    /**
     * Files each of the blog's demo guides under its feature's topic and gives it its tag;
     * a topic brings the guide above it along, as the reference's
     * `syncCategoriesWithAncestors()` did. Only a post with none yet is given them: what an
     * editor chose stays.
     */
    private function classifyPosts(): void
    {
        $model = $this->model(PostContract::class);
        $taxonomy = app(Taxonomy::class);
        $tags = self::tags();
        $topics = self::postCategories()[self::GUIDE]['children'] ?? [];

        // The blog's demo writes a guide for each theme of the story, at the address its
        // title derives in each language.
        foreach (app(DemoStory::class)->features() as $feature) {
            $record = $this->post($model, self::slugs($feature->title));

            if (! $record instanceof Model) {
                continue;
            }

            if ($taxonomy->categoriesOf($record) === []) {
                $ids = $this->termKeys($this->model(CategoryContract::class), [$topics[$feature->key]['slug'] ?? []], Blog::CONTENT_TYPE);

                if ($ids !== []) {
                    $taxonomy->syncCategories($record, Blog::CONTENT_TYPE, $ids);
                }
            }

            if ($taxonomy->tagsOf($record) === []) {
                $ids = $this->termKeys($this->model(TagContract::class), [$tags[$feature->key]['slug'] ?? []]);

                if ($ids !== []) {
                    $taxonomy->syncTags($record, $ids);
                }
            }
        }
    }

    /**
     * The seeded post with this address in the site's default language.
     *
     * @param  class-string<Model>  $model
     * @param  array<string, string>  $slugs
     */
    private function post(string $model, array $slugs): ?Model
    {
        $locale = app(Locales::class)->defaultLocale();

        return $model::query()->whereTranslation('slug', $this->text($slugs, $locale), $locale)->first();
    }

    /**
     * The keys of the terms with these addresses, found in the site's default language.
     *
     * @param  class-string<Model>  $model
     * @param  list<array<string, string>>  $slugs
     * @return list<int|string>
     */
    private function termKeys(string $model, array $slugs, ?string $type = null): array
    {
        $locale = app(Locales::class)->defaultLocale();
        $keys = [];

        foreach ($slugs as $slug) {
            if ($slug === []) {
                continue;
            }

            $query = $model::query()->whereTranslation('slug', $this->text($slug, $locale), $locale);

            if ($type !== null) {
                $query->where('type', $type);
            }

            $key = $query->value($query->getModel()->getKeyName());

            if (is_int($key) || is_string($key)) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    private function seedTags(): void
    {
        $model = $this->model(TagContract::class);
        $locale = app(Locales::class)->defaultLocale();

        foreach (self::tags() as $tag) {
            // Not `firstOrNew(['slug' => …])`: a slug is a map of locales, so a raw
            // comparison never matches and every re-seed would make a second copy.
            if ($model::query()->whereTranslation('slug', $this->text($tag['slug'], $locale), $locale)->exists()) {
                continue;
            }

            new $model()->forceFill([
                'slug' => $this->translations($tag['slug']),
                'name' => $this->translations($tag['name']),
                'description' => $this->translations($tag['description']),
                'color' => $tag['color'],
            ])->save();
        }
    }

    /**
     * @param  array<string, Term>  $tree
     */
    private function seedCategories(string $type, array $tree, ?Model $parent = null): void
    {
        // Siblings numbered in the order the reference listed them: by the Czech name, byte
        // by byte — its sidebar sorted the stored JSON, whose first language is Czech. So
        // "API…" comes before "Administrace…" there, and here, in every language.
        uasort($tree, static fn (array $a, array $b): int => strcmp($a['name']['cs'] ?? '', $b['name']['cs'] ?? ''));

        $position = 0;

        foreach ($tree as $category) {
            $position++;
            $row = $this->category($type, $category['slug']);

            if (! $row instanceof Model) {
                $row = new ($this->model(CategoryContract::class))();
                $row->forceFill([
                    'type' => $type,
                    'parent_id' => $parent?->getKey(),
                    'slug' => $this->translations($category['slug']),
                    'name' => $this->translations($category['name']),
                    'description' => $this->translations($category['description']),
                    'color' => $category['color'],
                    'position' => $position,
                ])->save();
            }

            $this->seedCategories($type, $category['children'] ?? [], $row);
        }
    }

    /**
     * A category of this type already seeded, found by its address in the default language.
     *
     * @param  array<string, string>  $slugs
     */
    private function category(string $type, array $slugs): ?Model
    {
        $locale = app(Locales::class)->defaultLocale();

        return $this->model(CategoryContract::class)::query()
            ->where('type', $type)
            ->whereTranslation('slug', $this->text($slugs, $locale), $locale)
            ->first();
    }

    /**
     * The blog's tree: the starter kit guide, and a topic under it for each feature.
     *
     * Keyed by the English slug, which is what the guides are filed by.
     *
     * @return array<string, Term>
     */
    public static function postCategories(): array
    {
        $colors = [
            'content' => '#0891B2', 'editor' => '#7C3AED', 'localization' => '#059669', 'seo' => '#D97706',
            'admin' => '#4F46E5', 'media' => '#DB2777', 'forms' => '#0D9488', 'shop' => '#EA580C',
            'custom' => '#9333EA', 'api' => '#0284C7', 'integrations' => '#65A30D', 'development' => '#DC2626',
        ];

        $topics = [];

        foreach (app(DemoStory::class)->features() as $feature) {
            $topics[$feature->key] = self::term($feature->key, $feature->title, $feature->excerpt, $colors[$feature->key] ?? null);
        }

        $guide = self::term(self::GUIDE, ['cs' => 'Průvodce starter kitem', 'en' => 'Starter kit guide', 'de' => 'Starter-Kit-Leitfaden'], [
            'cs' => 'Praktické postupy pro správu obsahu, publikaci a rozvoj vašeho webu.',
            'en' => 'Practical guidance for managing content, publishing and developing your website.',
            'de' => 'Praktische Anleitungen für Inhalte, Veröffentlichung und Weiterentwicklung Ihrer Website.',
        ], '#2563EB');

        return [self::GUIDE => [...$guide, 'children' => $topics]];
    }

    /**
     * A tag for each feature, described by it. Keyed by the English slug — the feature's
     * key, not always the name's: the CMS tag lives at `content`.
     *
     * @return array<string, Term>
     */
    public static function tags(): array
    {
        $tags = [
            'content' => [['cs' => 'CMS', 'en' => 'CMS', 'de' => 'CMS'], '#C026D3'],
            'editor' => [['cs' => 'Rich Editor', 'en' => 'Rich Editor', 'de' => 'Rich Editor'], '#16A34A'],
            'localization' => [['cs' => 'Lokalizace', 'en' => 'Localization', 'de' => 'Lokalisierung'], '#E11D48'],
            'seo' => [['cs' => 'SEO', 'en' => 'SEO', 'de' => 'SEO'], '#0369A1'],
            'admin' => [['cs' => 'Filament', 'en' => 'Filament', 'de' => 'Filament'], '#CA8A04'],
            'media' => [['cs' => 'Media Library', 'en' => 'Media Library', 'de' => 'Media Library'], '#475569'],
            'forms' => [['cs' => 'Formuláře', 'en' => 'Forms', 'de' => 'Formulare'], '#B45309'],
            'shop' => [['cs' => 'E-shop', 'en' => 'Shop', 'de' => 'Shop'], '#6D28D9'],
            'custom' => [['cs' => 'Vlastní pole', 'en' => 'Custom fields', 'de' => 'Eigene Felder'], '#0E7490'],
            'api' => [['cs' => 'API', 'en' => 'API', 'de' => 'API'], '#BE185D'],
            'integrations' => [['cs' => 'Integrace', 'en' => 'Integrations', 'de' => 'Integrationen'], '#4338CA'],
            'development' => [['cs' => 'Laravel', 'en' => 'Laravel', 'de' => 'Laravel'], '#15803D'],
        ];

        $terms = [];

        foreach (app(DemoStory::class)->features() as $feature) {
            // A theme the project added to its story is tagged by its own title.
            [$name, $color] = $tags[$feature->key] ?? [$feature->title, null];
            $terms[$feature->key] = self::term($feature->key, $name, $feature->excerpt, $color);
        }

        return $terms;
    }

    /**
     * A term as the reference wrote it: the English address is the key, every other
     * language's derives from its own name.
     *
     * @param  array<string, string>  $name
     * @param  array<string, string>  $description
     * @return array{name: array<string, string>, slug: array<string, string>, description: array<string, string>, color: string|null}
     */
    private static function term(string $key, array $name, array $description, ?string $color): array
    {
        $slug = self::slugs($name);
        $slug['en'] = $key;

        return ['name' => $name, 'slug' => $slug, 'description' => $description, 'color' => $color];
    }
}
