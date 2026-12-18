<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use Devels\Platform\Content\RichContentDocument;
use Devels\Platform\Content\Slug;
use Devels\Platform\Demo\Concerns\SeedsDemoContent;
use Devels\Platform\Models\ModelResolver;
use Devels\Seo\Contracts\Models\SeoElement;
use Illuminate\Database\Eloquent\Model;

/**
 * What the project's own seeders have to know: Core's demo helpers
 * (`SeedsDemoContent` — whether a plugin is on, which class a model resolves to, the site's
 * languages and texts), rich content as the editor stores it, and the search title and
 * description the SEO plugin keeps for a record, which only a seeder that may know about
 * that plugin can write.
 */
trait SeedsPlatformContent
{
    use SeedsDemoContent;

    /**
     * Rich content as the editor stores it: the document `RichContentField` saves for this
     * HTML, blocks included.
     *
     * Written as HTML, a record renders the same, but the first save without a change
     * rewrote the column as a document and the activity log recorded an edit nobody made.
     * No content context: the column is the same whichever offers the blocks, and a page
     * seeded while the editor plugin is off keeps its blocks for when it is switched on.
     */
    protected function document(string $html): string
    {
        return RichContentDocument::fromAuthor(RichContentDocument::fromEditorHtml($html));
    }

    /**
     * One document per language, for a translated rich content column.
     *
     * @param  array<string, string>  $html  locale => HTML
     * @return array<string, string>
     */
    protected function documents(array $html): array
    {
        return array_map($this->document(...), $html);
    }

    /**
     * The address each title derives in its own language — `für` is `fuer` in German —
     * the way `HasSlug` derives it when an editor saves the record.
     *
     * @param  array<string, string>  $titles  locale => title
     * @return array<string, string> locale => slug
     */
    protected static function slugs(array $titles): array
    {
        $slugs = [];

        foreach ($titles as $locale => $title) {
            $slugs[$locale] = Slug::fromTitle($title, $locale);
        }

        return $slugs;
    }

    /**
     * A record as a block names it, `{type, value}`: the morph alias of the model bound to
     * `$contract` and the record's key — the shape the editor plugin lets go of when the
     * plugin that owns the record is purged, so a seeded block never shows a record made
     * later under the same key.
     *
     * @param  class-string  $contract
     * @return array{type: string, value: string}
     */
    protected function blockTarget(string $contract, int|string $value): array
    {
        return ['type' => app(ModelResolver::class)->morphAlias($contract), 'value' => (string) $value];
    }

    /**
     * A record's search title and description, when the SEO plugin is on and the record
     * has none yet — what the reference kit wrote for every page it seeded.
     *
     * Written to the element the plugin attaches to the record rather than through the
     * relationship: that relationship exists only at runtime, while the plugin is on, and
     * a query by the morph keys says the same thing without depending on it. An element
     * that exists is somebody's, and is left alone.
     *
     * @param  array<string, string>  $title  locale => text
     * @param  array<string, string>  $description  locale => text
     * @param  array<string, string>  $attributes  the untranslated columns — robots, card
     */
    protected function seedSeo(Model $record, array $title, array $description, array $attributes = []): void
    {
        if (! $this->pluginEnabled('seo')) {
            return;
        }

        $model = $this->model(SeoElement::class);
        $keys = ['seoable_type' => $record->getMorphClass(), 'seoable_id' => $record->getKey()];

        if ($model::query()->where($keys)->exists()) {
            return;
        }

        new $model()->forceFill([
            ...$keys,
            ...$attributes,
            'title' => $this->translations($title),
            'description' => $this->translations($description),
        ])->save();
    }
}
