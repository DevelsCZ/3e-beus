<?php

declare(strict_types=1);

namespace Database\Seeders\Project;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\CustomPostTypes\Contracts\Models\CustomPost;
use Devels\CustomPostTypes\Contracts\Models\PostType;
use Devels\Platform\Seeding\ProjectDataSeeder;

/**
 * Volná místa: a post type of its own, archived at `/volna-mista`, and its positions, from
 * `database/data/jobs.json`. The type is found by its key, a position by the address its
 * title derives, and they are listed in the file's order.
 */
final class JobsSeeder extends ProjectDataSeeder
{
    use SeedsPlatformContent;

    public function run(): void
    {
        if (! $this->pluginEnabled('custom-post-types')) {
            return;
        }

        $data = $this->data('jobs');
        $definition = is_array($data['type'] ?? null) ? $data['type'] : [];
        $positions = is_array($data['positions'] ?? null) ? array_values($data['positions']) : [];

        $type = $this->record(PostType::class, ['key' => $definition['key'] ?? 'volna-mista'], [
            'name' => $this->translations($this->texts($definition['name'] ?? null)),
            'description' => $this->translations($this->texts($definition['description'] ?? null)),
            'slug' => $this->translations($this->texts($definition['slug'] ?? null)),
            'has_seo' => true,
            'active' => true,
            'position' => 10,
        ]);

        $posts = $this->model(CustomPost::class);

        foreach ($positions as $index => $position) {
            if (! is_array($position)) {
                continue;
            }

            $title = $this->texts($position['title'] ?? null);

            if ($this->alreadySeeded($posts, $title, ['post_type_id' => $type->getKey()])) {
                continue;
            }

            new $posts()->forceFill([
                'post_type_id' => $type->getKey(),
                'title' => $this->translations($title),
                'excerpt' => $this->translations($this->texts($position['excerpt'] ?? null)),
                'content' => $this->documents($this->translations($this->texts($position['content'] ?? null))),
                // The archive lists the newest first: the file's first position is the newest.
                // To the minute, as the editor's picker keeps it.
                'published_at' => now()->subDays($index + 1)->startOfMinute(),
            ])->save();
        }
    }

    /**
     * @return array<string, string>
     */
    private function texts(mixed $value): array
    {
        $texts = [];

        foreach (is_array($value) ? $value : [] as $locale => $text) {
            if (is_string($locale) && is_string($text)) {
                $texts[$locale] = $text;
            }
        }

        return $texts;
    }
}
