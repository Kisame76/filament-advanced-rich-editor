<?php

declare(strict_types=1);

use Filament\Support\Facades\FilamentAsset;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;

/**
 * What the browser needs to hold a stored document the field does not offer every part of.
 *
 * The server reads every node and mark this package has, whatever the field offers; the
 * browser knows only what the field loaded, and given one node it cannot read it drops the
 * whole document rather than the node - the editor opened empty, and the first keystroke made
 * that what a save would store. So the field loads the script for what the document holds,
 * without the button that would add more of it.
 */
function script(string $asset): string
{
    return FilamentAsset::getScriptSrc("advanced-rich-editor/{$asset}", 'kisame76/filament-advanced-rich-editor');
}

/**
 * @param  array<int, array<string, mixed>>  $content
 */
function holding(AdvancedRichEditor $field, array $content): AdvancedRichEditor
{
    $field->state(['type' => 'doc', 'content' => $content]);

    return $field;
}

$glossary = ['type' => 'descriptionList', 'content' => [
    ['type' => 'descriptionTerm', 'content' => [['type' => 'text', 'text' => 'Apple']]],
    ['type' => 'descriptionDetails', 'content' => [['type' => 'text', 'text' => 'A fruit.']]],
]];

$footnoted = [
    ['type' => 'paragraph', 'content' => [
        ['type' => 'text', 'text' => 'Paris'],
        ['type' => 'footnoteReference', 'attrs' => ['id' => 'a', 'number' => 1]],
    ]],
    ['type' => 'footnotes', 'content' => [
        ['type' => 'footnote', 'attrs' => ['id' => 'a'], 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Capital.']]]]],
    ]],
];

it('loads the script for a definition list the document holds, and not the button', function () use ($glossary): void {
    $field = holding(editor(), [$glossary]);

    expect($field->hasDescriptionList())->toBeFalse()
        ->and(editor()->getTipTapJsExtensions())->not->toContain(script('description-list'))
        ->and($field->getTipTapJsExtensions())->toContain(script('description-list'))
        ->and($field->getTools())->not->toHaveKey('descriptionList');
});

it('loads the scripts for footnotes and a page break the document holds', function () use ($footnoted): void {
    $field = holding(editor(), [...$footnoted, ['type' => 'pageBreak']]);

    expect(editor()->getTipTapJsExtensions())->not->toContain(script('footnote'))
        ->and(editor()->getTipTapJsExtensions())->not->toContain(script('page-break'))
        ->and($field->getTipTapJsExtensions())->toContain(script('footnote'), script('page-break'))
        ->and($field->getTools())->not->toHaveKey('footnote')
        ->and($field->getTools())->not->toHaveKey('pageBreak');
});

it('loads the script for a mark the document holds, as well as for a node', function (): void {
    config()->set('filament-advanced-rich-editor.font_size.enabled', false);

    $field = holding(editor(), [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Big', 'marks' => [['type' => 'fontSize', 'attrs' => ['size' => '24px']]]]]],
    ]);

    expect(editor()->getTipTapJsExtensions())->not->toContain(script('font-size'))
        ->and($field->getTipTapJsExtensions())->toContain(script('font-size'));
});

it('reads a document stored as markup the same way', function (): void {
    $field = editor()->state('<dl><dt>Apple</dt><dd>A fruit.</dd></dl>');

    expect($field->getTipTapJsExtensions())->toContain(script('description-list'));
});

it('loads nothing more for a document that holds none of them', function (): void {
    $plain = editor();
    $field = holding(editor(), [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Plain']]]]);

    expect($field->getTipTapJsExtensions())->toBe($plain->getTipTapJsExtensions())
        ->and(editor()->state(null)->getTipTapJsExtensions())->toBe($plain->getTipTapJsExtensions());
});

it('loads a script once where the field already offers what the document holds', function () use ($footnoted): void {
    $extensions = holding(editor()->footnotes(), $footnoted)->getTipTapJsExtensions();

    expect(array_count_values($extensions)[script('footnote')] ?? 0)->toBe(1);
});

it('names a script for every node and mark the server reads whatever the field offers', function (): void {
    // The list is only worth something if it is whole: a node missing from it is a document
    // that still opens empty. Each script it names is one this package registered.
    foreach (AdvancedRichEditor::CONTENT_SCRIPTS as $type => $assets) {
        foreach ($assets as $asset) {
            expect(file_exists(__DIR__."/../../resources/dist/js/{$asset}.js"))->toBeTrue("{$type}: {$asset}.js");
        }
    }

    expect(array_keys(AdvancedRichEditor::CONTENT_SCRIPTS))->toContain(
        'callout', 'embed', 'media', 'file', 'linkPreview', 'locked', 'taskList', 'taskItem',
        'descriptionList', 'descriptionTerm', 'descriptionDetails', 'pageBreak',
        'footnoteReference', 'footnotes', 'footnote',
        'fontSize', 'fontFamily', 'textBackground', 'language', 'styleClass',
    );
});
