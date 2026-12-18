<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Blog\Contracts\Models\Post as PostContract;
use Devels\CustomPostTypes\Contracts\Models\CustomPost as CustomPostContract;
use Devels\Pages\Contracts\Models\Page as PageContract;
use Devels\Pages\Pages;
use Devels\Platform\Demo\Concerns\DrawsDemoImages;
use Devels\Platform\Media\MediaCollections;
use Devels\Seo\Contracts\Models\SeoElement;
use Devels\Shop\Contracts\Models\Product as ProductContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Spatie\MediaLibrary\HasMedia;

/**
 * A main image for every demo article, product, custom post and page that has none
 *. Demo content, local only.
 *
 * Without pictures the demo site was a list of grey cards, and a card with no image is
 * not what a client is shown when somebody says "this is what the site will look like".
 * The pictures are drawn (`DrawsDemoImages`), one per record and the same every run, and a
 * record that already has a main image — somebody uploaded one — keeps it. System pages
 * (privacy, cookies) get none: they are text. The front page is a system page too, and
 * gets one: it is the hero behind its heading. Each picture is stored where the upload point
 * of the record's plugin stores its collection, as an upload in the administration is.
 *
 * With the SEO plugin on, every fourth record of each kind also gets a sharing picture of
 * its own in every language (SEED-1), as the reference's demo did, so the sharing tab and
 * `og:image` show a record's own picture rather than the site's default. A record without
 * a search record gets an empty one to carry it; one that has a sharing picture keeps it.
 */
final class DemoImagesSeeder extends Seeder
{
    use DrawsDemoImages;
    use SeedsPlatformContent;

    /**
     * Plugin => the contract of the model it draws for.
     */
    private const array MODELS = [
        'blog' => PostContract::class,
        'shop' => ProductContract::class,
        'custom-post-types' => CustomPostContract::class,
        'pages' => PageContract::class,
    ];

    public function run(): void
    {
        foreach (self::MODELS as $plugin => $contract) {
            if (! $this->pluginEnabled($plugin)) {
                continue;
            }

            $model = $this->model($contract);

            // In key order, so "every fourth" is the same records on every run.
            foreach ($model::query()->orderBy(new $model()->getKeyName())->get()->values() as $index => $record) {
                $key = $record->getKey();

                if ($record instanceof HasMedia && (is_int($key) || is_string($key)) && $this->wantsImage($record)) {
                    $name = strtolower(class_basename($record)).'-'.$key;
                    $record->addMediaFromString($this->drawImage(crc32($record::class.'#'.$key)))
                        ->usingName($name)
                        ->usingFileName($name.'.png')
                        ->toMediaCollection(MediaCollections::MAIN_IMAGE);
                }

                if ($index % 4 === 0 && (is_int($key) || is_string($key)) && $this->wantsImage($record, checkMedia: false)) {
                    $this->socialImages($record, $key);
                }
            }
        }
    }

    /**
     * A sharing picture per language on the record's search record (SEED-1).
     *
     * Drawn per language, so the Czech and the English share of one record are told apart
     * at a glance, which is what the per-language field is for.
     */
    private function socialImages(Model $record, int|string $key): void
    {
        if (! $this->pluginEnabled('seo')) {
            return;
        }

        $model = $this->model(SeoElement::class);
        $keys = ['seoable_type' => $record->getMorphClass(), 'seoable_id' => $key];
        $element = $model::query()->where($keys)->first();

        if (! $element instanceof Model) {
            $element = new $model()->forceFill($keys);
            $element->save();
        }

        if (! $element instanceof HasMedia) {
            return;
        }

        foreach ($this->locales() as $locale) {
            $collection = 'social-common-'.$locale;

            if ($element->getFirstMedia($collection) !== null) {
                continue;
            }

            $element->addMediaFromString($this->drawImage(crc32('social#'.$record::class.'#'.$key.'#'.$locale)))
                ->usingName('demo-social-'.$locale)
                ->usingFileName('demo-social-'.$locale.'.png')
                ->toMediaCollection($collection);
        }
    }

    private function wantsImage(Model $record, bool $checkMedia = true): bool
    {
        return (! $checkMedia || ($record instanceof HasMedia && $record->getFirstMedia(MediaCollections::MAIN_IMAGE) === null))
            // Only pages have the column; reading it off a post is a missing attribute.
            && (! $record->hasAttribute('system') || $record->getAttribute('system') !== true
                || $record->getAttribute('system_key') === Pages::FRONT_PAGE);
    }
}
