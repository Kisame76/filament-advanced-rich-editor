<?php

declare(strict_types=1);

use Filament\Support\Facades\FilamentAsset;
use Kisame76\FilamentAdvancedRichEditor\Pdf\RichEditorPdf;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Footnotes;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Icons;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FootnotePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\SlashMenu;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\StateCasts\RichEditorStateCast;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire\EditorFormComponent;
use Livewire\Livewire;
use Smalot\PdfParser\Parser;

/**
 * Footnotes: a raised number in the text, and its note in a list at the end.
 *
 * How the editor keeps markers and notes in step is `footnote.js` - see
 * `tests/js/footnote.test.js`, and a running editor. What is tested here is the wiring, and
 * every place a stored footnote has to survive or mean something: the renderer, the field's
 * save, plain text, Markdown both ways and the PDF. The Word file is `RichEditorDocxTest`.
 */

/**
 * A document with two notes, as the editor saves it.
 *
 * @return array<string, mixed>
 */
function footnoted(?int $first = 1, ?int $second = 2): array
{
    return ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Paris'],
            ['type' => 'footnoteReference', 'attrs' => ['id' => 'capital', 'number' => $first]],
            ['type' => 'text', 'text' => ' is big'],
            ['type' => 'footnoteReference', 'attrs' => ['id' => 'size', 'number' => $second]],
            ['type' => 'text', 'text' => '.'],
        ]],
        ['type' => 'footnotes', 'content' => [
            ['type' => 'footnote', 'attrs' => ['id' => 'capital'], 'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'The capital of France.']]],
            ]],
            ['type' => 'footnote', 'attrs' => ['id' => 'size'], 'content' => [
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => 'About '],
                    ['type' => 'text', 'text' => 'two million', 'marks' => [['type' => 'bold']]],
                    ['type' => 'text', 'text' => ' people.'],
                ]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'More in the suburbs.']]],
            ]],
        ]],
    ]];
}

describe('the field', function (): void {
    it('ships off, because most fields never need one', function (): void {
        expect(editor()->hasFootnotes())->toBeFalse()
            ->and(editor()->getTools())->not->toHaveKey('footnote')
            ->and(editor()->getFootnoteSettingsForJs())->toBeNull()
            // The name stays in the overflow and the slash menu, and resolves away.
            ->and(config('filament-advanced-rich-editor.more'))->toContain('footnote')
            ->and(editor()->getTipTapJsExtensions())->not->toContain(FilamentAsset::getScriptSrc('advanced-rich-editor/footnote', 'kisame76/filament-advanced-rich-editor'));
    });

    it('offers a footnote in the overflow and the slash menu once switched on', function (): void {
        $field = editor()->footnotes();

        $items = collect(SlashMenu::for($field)['groups'])->flatMap(fn (array $group): array => $group['items']);
        $entry = $items->firstWhere('name', 'footnote');

        expect($field->getTools())->toHaveKey('footnote')
            ->and($field->getMoreTools())->toContain('footnote')
            ->and($field->getTipTapJsExtensions())->toContain(FilamentAsset::getScriptSrc('advanced-rich-editor/footnote', 'kisame76/filament-advanced-rich-editor'))
            ->and(SlashMenu::GROUPS['insert'])->toContain('footnote')
            ->and($entry['label'])->toBe('Footnote')
            ->and($entry['aliases'])->toContain('endnote');
    });

    it('reads the switch from the config file, and lets a field overrule it', function (): void {
        config()->set('filament-advanced-rich-editor.footnotes', true);

        expect(editor()->hasFootnotes())->toBeTrue()
            ->and(editor()->footnotes(false)->hasFootnotes())->toBeFalse();
    });

    it('inserts through its own command, under its own drawing', function (): void {
        $tool = FootnotePlugin::make()->getEditorTools()[0];

        expect($tool->getName())->toBe('footnote')
            ->and($tool->getJsHandler())->toBe('$getEditor()?.chain().focus().insertFootnote().run()')
            ->and($tool->getIcon())->toBe(Icons::get('footnote'))
            ->and(Icons::get('footnote'))->toBe('arte-footnote')
            ->and(file_exists(__DIR__.'/../../resources/svg/footnote.svg'))->toBeTrue();
    });

    it('hands the editor its words, in the language of whoever looks at them', function (): void {
        app()->setLocale('de');

        expect(editor()->footnotes()->getFootnoteSettingsForJs())->toBe([
            'label' => 'Fußnoten',
            'back' => 'Zurück zum Text',
            'reference' => 'Fußnote :number',
        ]);

        app()->setLocale('en');
        config()->set('filament-advanced-rich-editor.footnotes', true);

        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="utf-8"?>'.Livewire::test(EditorFormComponent::class)->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $element = (new DOMXPath($document))->query('//*[@data-arte-footnotes]')->item(0);

        assert($element instanceof DOMElement);

        expect($element->getAttribute('x-ref'))->toBe('editor')
            ->and(json_decode($element->getAttribute('data-arte-footnotes'), true))->toBe([
                'label' => 'Footnotes',
                'back' => 'Back to the text',
                'reference' => 'Footnote :number',
            ]);
    });
});

describe('stored footnotes', function (): void {
    it('render as a linked number and a list of notes with a way back, whatever the field says', function (): void {
        $html = AdvancedRichContentRenderer::make(footnoted())->toHtml();

        expect($html)->toContain(
            '<p>Paris<sup class="fi-arte-footnote-ref" data-type="footnoteReference" data-id="capital" id="fnref-capital"><a href="#fn-capital" role="doc-noteref">1</a></sup> is big',
            '<ol class="fi-arte-footnotes" data-type="footnotes"><li data-id="capital" id="fn-capital" class="fi-arte-footnote" data-type="footnote">',
            // Kept on the line of the note's last word by the space in front of it.
            "The capital of France.\u{00A0}<a href=\"#fnref-capital\" class=\"fi-arte-footnote-back\" role=\"doc-backlink\" title=\"Back to the text\">↩\u{FE0E}</a></p>",
            // In the last paragraph of a longer note, so the arrow ends the note.
            "More in the suburbs.\u{00A0}<a href=\"#fnref-size\"",
        );
    });

    it('reads back into the document it was written from, the number and link drawn rather than kept', function (): void {
        $html = AdvancedRichContentRenderer::make(footnoted())->toUnsafeHtml();

        $document = AdvancedRichContentRenderer::make($html)->toArray();

        expect($document['content'][0]['content'][1])->toBe(['type' => 'footnoteReference', 'attrs' => ['id' => 'capital', 'number' => 1]])
            ->and($document['content'][1]['type'])->toBe('footnotes')
            ->and($document['content'][1]['content'][0]['attrs'])->toBe(['id' => 'capital'])
            ->and(json_encode($document['content'][1]['content'][1]))->toContain('More in the suburbs.');
    });

    it('numbers the markers in the order they stand in, whatever the document says', function (): void {
        // A document put together by hand could carry two ones; a reader looking for note 1
        // should find one.
        $html = AdvancedRichContentRenderer::make(footnoted(3, 3))->toHtml();

        expect($html)->toContain('<a href="#fn-capital" role="doc-noteref">1</a>', '<a href="#fn-size" role="doc-noteref">2</a>');
    });

    it('links back only to a marker that is there', function (): void {
        $document = footnoted();
        unset($document['content'][0]['content'][3]);
        $document['content'][0]['content'] = array_values($document['content'][0]['content']);

        $html = AdvancedRichContentRenderer::make($document)->toHtml();

        expect($html)->toContain('href="#fnref-capital"')
            ->and($html)->not->toContain('href="#fnref-size"');
    });

    it('reaches the editor without the drawing inside the marker, which its schema has no room for', function (): void {
        $stored = AdvancedRichContentRenderer::make(footnoted())->toUnsafeHtml();

        $state = app(RichEditorStateCast::class, ['richEditor' => editor()->footnotes()])->set($stored);

        expect($state['content'][0]['content'][1])->toBe(['type' => 'footnoteReference', 'attrs' => ['id' => 'capital', 'number' => 1]])
            ->and(editor()->footnotes()->toDocument($stored)['content'][0]['content'][3])->toBe(['type' => 'footnoteReference', 'attrs' => ['id' => 'size', 'number' => 2]]);
    });

    it('comes through a save from the editor untouched', function (): void {
        $saved = app(RichEditorStateCast::class, ['richEditor' => editor()->footnotes()])->set(footnoted());

        expect($saved)->toBe(footnoted());
    });

    it('wraps a note somebody wrote as bare text in the paragraph the editor needs', function (): void {
        $html = '<p>A<sup data-type="footnoteReference" data-id="x">1</sup></p><ol data-type="footnotes"><li data-type="footnote" data-id="x">Bare</li></ol>';

        $state = app(RichEditorStateCast::class, ['richEditor' => editor()->footnotes()])->set($html);

        expect($state['content'][1]['content'][0]['content'])->toBe([
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Bare']]],
        ]);
    });

    it('accepts only ids that can stand in an attribute and after a hash', function (): void {
        expect(Footnotes::id('a-1_B'))->toBe('a-1_B')
            ->and(Footnotes::id(' x '))->toBe('x')
            ->and(Footnotes::id('a b'))->toBeNull()
            ->and(Footnotes::id('"><script>'))->toBeNull()
            ->and(Footnotes::id(str_repeat('a', 65)))->toBeNull()
            ->and(Footnotes::id(null))->toBeNull()
            ->and(Footnotes::number('3'))->toBe(3)
            ->and(Footnotes::number('0'))->toBeNull()
            ->and(Footnotes::number('1a'))->toBeNull();
    });

    it('reads as text without a digit glued to the word before it, and keeps the notes', function (): void {
        $text = AdvancedRichContentRenderer::make(footnoted())->toText();

        expect($text)->toStartWith('Paris is big.')
            ->and($text)->toContain('The capital of France.')
            ->and(AdvancedRichContentRenderer::make(footnoted())->toExcerpt(13))->toBe('Paris is big.');
    });
});

describe('in Markdown', function (): void {
    beforeEach(function (): void {
        requires('league/html-to-markdown');
    });

    it('writes a marker as [^n] and the notes at the end, a second paragraph indented', function (): void {
        expect(AdvancedRichContentRenderer::make(footnoted())->toMarkdown())->toBe(
            "Paris[^1] is big[^2].\n\n"
            ."[^1]: The capital of France.\n\n"
            ."[^2]: About **two million** people.\n\n"
            .'    More in the suburbs.',
        );
    });

    it('reads Markdown footnotes into the editor\'s, every marker with a note of its own', function (): void {
        $document = AdvancedRichContentRenderer::make()->fromMarkdown("Text[^a] and[^b] again[^a].\n\n[^a]: First *note*.\n\n[^b]: Second.");

        $markers = array_values(array_filter($document['content'][0]['content'], fn (array $node): bool => $node['type'] === 'footnoteReference'));
        $notes = $document['content'][1];

        expect(array_column($markers, 'attrs'))->toBe([
            ['id' => 'a', 'number' => 1],
            ['id' => 'b', 'number' => 2],
            // Markdown lets two markers share a note; the editor gives every marker its own.
            ['id' => 'a-2', 'number' => 3],
        ])
            // The number is the attribute's; as text inside the atom it would not load.
            ->and(array_filter($markers, fn (array $marker): bool => array_key_exists('content', $marker)))->toBe([])
            ->and($notes['type'])->toBe('footnotes')
            ->and(array_column($notes['content'], 'attrs'))->toBe([['id' => 'a'], ['id' => 'b'], ['id' => 'a-2']])
            ->and(json_encode($notes['content'][2]))->toContain('First', '"italic"')
            ->and(count($document['content']))->toBe(2);
    });

    it('comes back out as the Markdown it was read from', function (): void {
        $markdown = "Text[^1] and more[^2].\n\n[^1]: First.\n\n[^2]: Second.\n\n    Another paragraph.";

        expect(AdvancedRichContentRenderer::make(AdvancedRichContentRenderer::make()->fromMarkdown($markdown))->toMarkdown())->toBe($markdown);
    });
});

describe('in a PDF', function (): void {
    beforeEach(function (): void {
        requires('dompdf/dompdf');
        requires('smalot/pdfparser');

        config()->set('filament-advanced-rich-editor.pdf.dompdf.font_directory', sys_get_temp_dir().'/arte-pdf-fonts');
    });

    it('prints the notes at the end, without the arrow back that only a screen can follow', function (): void {
        $text = trim((string) preg_replace('/\s+/', ' ', (new Parser)->parseContent(RichEditorPdf::make(footnoted())->toString())->getText()));

        expect($text)->toContain('The capital of France.', 'More in the suburbs.')
            ->and($text)->not->toContain('↩')
            ->and(strpos($text, 'The capital of France.'))->toBeGreaterThan(strpos($text, 'is big'));
    });

    it('raises the number inside its link, the one way DomPDF lifts it', function (): void {
        // `<sup><a>1</a></sup>` prints the number on the line; the link outside and the
        // `<sup>` inside raises it.
        expect(RichEditorPdf::make(footnoted())->toHtml())
            ->toContain('<span class="fi-arte-footnote-ref" data-type="footnoteReference" data-id="capital" id="fnref-capital"><a href="#fn-capital" role="doc-noteref"><sup>1</sup></a></span>');
    });

    it('keeps two articles\' first notes apart in one document', function (): void {
        $html = RichEditorPdf::combine([
            RichEditorPdf::make(footnoted())->title('One'),
            RichEditorPdf::make(footnoted())->title('Two'),
        ])->toHtml();

        expect($html)->toContain('href="#part-1-fn-capital"', 'id="part-1-fn-capital"', 'href="#part-2-fn-capital"', 'id="part-2-fn-capital"');
    });
});
