<?php

declare(strict_types=1);

namespace App\Content;

use JsonException;

/**
 * A page's text laid out in columns, the way the design sets "Profil firmy", "Služby" and
 * "Co vyrábíme" side by side: every top-level `<h2>` the editor writes opens a column.
 *
 * The editor stores a page as a document (`RichContentDocument`); this splits that
 * document at its second-level headings, so an editor arranges the columns by writing the
 * headings and nothing else — no layout block, no markup. Text before the first heading
 * stays above the columns. A page with fewer than two such headings is one column, drawn as
 * it always was.
 */
final readonly class PageSections
{
    /**
     * @param  array<string, mixed>|null  $intro  what comes before the first heading
     * @param  list<array<string, mixed>>  $columns  one document per heading
     */
    private function __construct(
        public ?array $intro,
        public array $columns,
    ) {}

    /**
     * The stored content split into columns, or null when it is not one document with at
     * least two top-level second-level headings.
     */
    public static function of(?string $content): ?self
    {
        $nodes = self::nodes($content);

        if ($nodes === null) {
            return null;
        }

        $intro = [];
        $columns = [];

        foreach ($nodes as $node) {
            if (self::isColumnHeading($node)) {
                $columns[] = [$node];
            } elseif ($columns === []) {
                $intro[] = $node;
            } else {
                $columns[array_key_last($columns)][] = $node;
            }
        }

        if (count($columns) < 2) {
            return null;
        }

        return new self(
            $intro === [] ? null : self::document($intro),
            array_map(self::document(...), $columns),
        );
    }

    /**
     * Whether the stored content has nothing to show: no content at all, or a document the
     * editor saved empty (`{"type":"doc","content":[]}`), or empty paragraphs only. HTML,
     * from before the editor stored documents, counts as content.
     */
    public static function isEmpty(?string $content): bool
    {
        if ($content === null || trim($content) === '') {
            return true;
        }

        $nodes = self::nodes($content);

        if ($nodes === null) {
            return false;
        }

        return array_all($nodes, fn (array $node): bool => ($node['type'] ?? null) === 'paragraph' && empty($node['content']));
    }

    /**
     * Whether the stored content holds the editor's block `$id` anywhere — a contact form.
     */
    public static function hasBlock(?string $content, string $id): bool
    {
        return self::find(self::nodes($content) ?? [], $id);
    }

    /**
     * Whether a document of this class holds the block `$id`.
     *
     * @param  array<string, mixed>  $document
     */
    public static function documentHasBlock(array $document, string $id): bool
    {
        return self::find(is_array($document['content'] ?? null) ? $document['content'] : [], $id);
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private static function nodes(?string $content): ?array
    {
        if ($content === null || $content === '' || ! str_starts_with(ltrim($content), '{')) {
            return null;
        }

        try {
            $document = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (! is_array($document) || ($document['type'] ?? null) !== 'doc' || ! is_array($document['content'] ?? null)) {
            return null;
        }

        $nodes = [];

        foreach ($document['content'] as $node) {
            if (is_array($node)) {
                /** @var array<string, mixed> $node */
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * @param  array<array-key, mixed>  $nodes
     */
    private static function find(array $nodes, string $id): bool
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $attributes = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

            if (($node['type'] ?? null) === 'customBlock' && ($attributes['id'] ?? null) === $id) {
                return true;
            }

            if (is_array($node['content'] ?? null) && self::find($node['content'], $id)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private static function isColumnHeading(array $node): bool
    {
        $attributes = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

        return ($node['type'] ?? null) === 'heading' && ($attributes['level'] ?? null) === 2;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    private static function document(array $nodes): array
    {
        return ['type' => 'doc', 'content' => $nodes];
    }
}
