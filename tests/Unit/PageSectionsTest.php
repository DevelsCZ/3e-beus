<?php

declare(strict_types=1);

use App\Content\PageSections;

/*
 * How a page's text falls into the design's columns: every second-level heading opens one
 * when there are at least two, what comes before the first is the intro.
 */

/**
 * @param  list<mixed>  $nodes
 */
function sectionsDocument(array $nodes): string
{
    return (string) json_encode(['type' => 'doc', 'content' => $nodes]);
}

/**
 * @return array<string, mixed>
 */
function sectionsHeading(string $text, int $level = 2): array
{
    return ['type' => 'heading', 'attrs' => ['level' => $level], 'content' => [['type' => 'text', 'text' => $text]]];
}

/**
 * @return array<string, mixed>
 */
function sectionsParagraph(string $text): array
{
    return ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
}

/**
 * @return array<string, mixed>
 */
function sectionsBlock(string $id): array
{
    return ['type' => 'customBlock', 'attrs' => ['id' => $id, 'config' => []]];
}

it('splits the text at its second-level headings, the text before the first as the intro', function (): void {
    $sections = PageSections::of(sectionsDocument([
        sectionsParagraph('Intro'),
        sectionsHeading('Profil firmy'),
        sectionsParagraph('Text'),
        sectionsHeading('Detail', 3),
        sectionsHeading('Služby'),
        sectionsParagraph('Seznam'),
    ]));

    expect($sections)->not->toBeNull()
        ->and($sections?->intro)->toBe(['type' => 'doc', 'content' => [sectionsParagraph('Intro')]])
        ->and($sections?->columns)->toHaveCount(2)
        ->and($sections?->columns[0]['content'] ?? null)->toBe([sectionsHeading('Profil firmy'), sectionsParagraph('Text'), sectionsHeading('Detail', 3)])
        ->and($sections?->columns[1]['content'] ?? null)->toBe([sectionsHeading('Služby'), sectionsParagraph('Seznam')]);
});

it('keeps text with fewer than two such headings in one column', function (?string $content): void {
    expect(PageSections::of($content))->toBeNull();
})->with([
    'one heading' => [sectionsDocument([sectionsHeading('Jediný'), sectionsParagraph('Text')])],
    'no heading' => [sectionsDocument([sectionsParagraph('Text')])],
    'HTML' => ['<h2>A</h2><h2>B</h2>'],
    'not a document' => ['{"type":"paragraph"}'],
    'broken JSON' => ['{"type":'],
    'nothing' => [null],
]);

it('has no intro when the text opens with a heading', function (): void {
    expect(PageSections::of(sectionsDocument([sectionsHeading('A'), sectionsHeading('B')]))?->intro)->toBeNull();
});

it('finds a block anywhere in the text, nested ones included', function (): void {
    $content = sectionsDocument([
        sectionsParagraph('Text'),
        ['type' => 'blockquote', 'content' => [sectionsBlock('contact-forms.form')]],
        'not a node',
    ]);

    expect(PageSections::hasBlock($content, 'contact-forms.form'))->toBeTrue()
        ->and(PageSections::hasBlock($content, 'machines.park'))->toBeFalse()
        ->and(PageSections::hasBlock(null, 'contact-forms.form'))->toBeFalse()
        ->and(PageSections::documentHasBlock(['type' => 'doc', 'content' => [sectionsBlock('machines.park')]], 'machines.park'))->toBeTrue()
        ->and(PageSections::documentHasBlock(['type' => 'doc'], 'machines.park'))->toBeFalse();
});

it('tells text the editor left empty from text', function (?string $content, bool $empty): void {
    expect(PageSections::isEmpty($content))->toBe($empty);
})->with([
    'nothing' => [null, true],
    'blank' => ['  ', true],
    'an empty document' => [sectionsDocument([]), true],
    'empty paragraphs' => [sectionsDocument([['type' => 'paragraph'], ['type' => 'paragraph', 'content' => []]]), true],
    'a paragraph' => [sectionsDocument([sectionsParagraph('Text')]), false],
    'a block alone' => [sectionsDocument([sectionsBlock('machines.park')]), false],
    'HTML' => ['<p>Text</p>', false],
]);
