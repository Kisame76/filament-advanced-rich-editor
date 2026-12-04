<?php

declare(strict_types=1);

use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;
use Kisame76\FilamentAdvancedRichEditor\Infolists\Components\AdvancedRichEntry;
use Kisame76\FilamentAdvancedRichEditor\Pdf\RichEditorPdf;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire\TestSchemaComponent;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models\Post;

/**
 * A document card on a page, opened rather than saved.
 *
 * Only the page changes: what a save stores, what the parser reads, the Markdown and the two
 * exports stay what they were, and a stored card needs nothing done to it to be opened. The
 * hover preview itself is the script's - see `tests/js/file-preview.test.js`.
 */
beforeEach(function (): void {
    $this->card = fn (string $href = '/storage/q3.pdf', string $name = 'Bericht Q3.pdf', string $extra = ''): string => '<p><a href="'.$href.'" download="'.$name.'" class="fi-arte-file"'.$extra.'>'
        .'<span class="fi-arte-file-name">'.$name.'</span>'
        .'<span class="fi-arte-file-size">1,2 MB</span></a></p>';

    $this->opened = fn (string $html, bool $open = true, ?bool $preview = null): string => AdvancedRichContentRenderer::make($html)
        ->openFileCards($open, $preview)
        ->toHtml();
});

it('leaves cards a download unless it is asked', function (): void {
    $html = AdvancedRichContentRenderer::make(($this->card)())->toHtml();

    expect($html)->toContain('download="Bericht Q3.pdf"')
        ->not->toContain('fi-arte-file-open')
        ->not->toContain('target="_blank"');
});

it('opens a pdf in a new tab and keeps the download beside it', function (): void {
    $html = ($this->opened)(($this->card)(extra: ' data-id="q3-id"'));

    // Two links side by side in one card, never one inside the other.
    expect($html)->toMatch('#<span class="fi-arte-file fi-arte-file-openable" data-type="file" data-id="q3-id" style="[^"]+">'
        .'<a class="fi-arte-file-open" href="/storage/q3.pdf" target="_blank" rel="noopener noreferrer"[^>]*>.*?</a>'
        .'<a class="fi-arte-file-download" href="/storage/q3.pdf" download="Bericht Q3.pdf"[^>]*>.*?</a></span>#s');

    $open = preg_match('#<a class="fi-arte-file-open"[^>]*>#', $html, $matches) === 1 ? $matches[0] : '';

    expect($open)->not->toContain('download')
        // The card is still the card: the tile, the name and the size are in the link that opens.
        ->and($html)->toContain('>PDF</span>')
        ->and($html)->toContain('>Bericht Q3.pdf</span>')
        ->and($html)->toContain('>1,2 MB</span>')
        ->and(substr_count($html, '<a '))->toBe(2);
});

it('names both links for a screen reader', function (): void {
    $html = ($this->opened)(($this->card)());

    expect($html)->toContain('aria-label="Download Bericht Q3.pdf"')
        ->and($html)->toContain('title="Download"')
        ->and($html)->toContain('(opens in a new tab)')
        ->and($html)->toContain('<svg aria-hidden="true" focusable="false"');
});

it('names them in the language of the page', function (): void {
    app()->setLocale('de');

    $html = ($this->opened)(($this->card)());

    expect($html)->toContain('aria-label="Bericht Q3.pdf herunterladen"')
        ->and($html)->toContain('(öffnet in einem neuen Tab)');
});

it('leaves a file the browser cannot show a download', function (): void {
    $html = ($this->opened)(($this->card)('/storage/tabelle.xlsx', 'Tabelle.xlsx'));

    expect($html)->toContain('download="Tabelle.xlsx"')
        ->not->toContain('fi-arte-file-open')
        ->not->toContain('fi-arte-file-download');
});

it('asks the address what the file is, not the name', function (): void {
    // The name is text anybody can write. What the browser is sent is what the address says.
    expect(($this->opened)(($this->card)('/storage/tabelle.xlsx', 'Tabelle.pdf')))->not->toContain('fi-arte-file-open')
        ->and(($this->opened)(($this->card)('/storage/q3.pdf?v=2', 'Quartalsbericht')))->toContain('fi-arte-file-open');
});

it('offers the preview for its own files only', function (): void {
    config()->set('app.url', 'https://site.test');

    expect(($this->opened)(($this->card)()))->toContain('data-arte-file-preview="Preview of Bericht Q3.pdf"')
        ->and(($this->opened)(($this->card)('https://site.test/storage/q3.pdf')))->toContain('data-arte-file-preview=')
        // Somebody else's server is only asked when the reader clicks, never on a hover.
        ->and(($this->opened)(($this->card)('https://elsewhere.test/q3.pdf')))
        ->toContain('fi-arte-file-open')
        ->not->toContain('data-arte-file-preview')
        ->and(($this->opened)(($this->card)('//elsewhere.test/q3.pdf')))->not->toContain('data-arte-file-preview');
});

it('leaves the preview out where it is told to', function (): void {
    expect(($this->opened)(($this->card)(), preview: false))
        ->toContain('fi-arte-file-open')
        ->not->toContain('data-arte-file-preview');
});

it('takes its defaults from the config', function (): void {
    config()->set('filament-advanced-rich-editor.file_cards.open', true);
    config()->set('filament-advanced-rich-editor.file_cards.types', ['pdf', 'txt']);
    config()->set('filament-advanced-rich-editor.file_cards.preview', false);

    $html = AdvancedRichContentRenderer::make(($this->card)('/storage/notes.txt', 'Notes.txt'))->toHtml();

    expect($html)->toContain('fi-arte-file-open')
        ->not->toContain('data-arte-file-preview');
});

it('escapes everything it writes', function (): void {
    $html = ($this->opened)('<p><a href="/storage/q3.pdf" download="Q3 &quot;final&quot; &lt;b&gt;x&lt;/b&gt;.pdf" class="fi-arte-file">'
        .'<span class="fi-arte-file-name">Q3 "final" &lt;b&gt;x&lt;/b&gt;.pdf</span></a></p>');

    expect($html)->toContain('fi-arte-file-open')
        ->not->toContain('<b>')
        ->toContain('download="Q3 &quot;final&quot; &lt;b&gt;x&lt;/b&gt;.pdf"');
});

it('leaves an ordinary link that wears the class alone', function (): void {
    $html = ($this->opened)('<p><a href="/storage/q3.pdf" class="fi-arte-file">Report</a></p>');

    expect($html)->not->toContain('fi-arte-file-open');
});

it('remembers a render with and without it apart', function (): void {
    $html = ($this->card)();

    expect(AdvancedRichContentRenderer::make($html)->openFileCards()->getRenderFingerprint())
        ->not->toBe(AdvancedRichContentRenderer::make($html)->openFileCards(false)->getRenderFingerprint())
        ->and(AdvancedRichContentRenderer::make($html)->openFileCards(preview: false)->getRenderFingerprint())
        ->not->toBe(AdvancedRichContentRenderer::make($html)->openFileCards()->getRenderFingerprint());
});

it('caches the labels per language', function (): void {
    config()->set('cache.default', 'array');

    $render = fn (): string => AdvancedRichContentRenderer::make(($this->card)())
        ->cached()
        ->cacheKey('the-same-article')
        ->openFileCards()
        ->toHtml();

    $english = $render();

    app()->setLocale('de');

    expect($english)->toContain('aria-label="Download Bericht Q3.pdf"')
        ->and($render())->toContain('aria-label="Bericht Q3.pdf herunterladen"');
});

it('reads an opened card back as the one card it was', function (): void {
    $plain = AdvancedRichContentRenderer::make(($this->card)(extra: ' data-id="q3-id"'))->toHtml();
    $opened = ($this->opened)(($this->card)(extra: ' data-id="q3-id"'));

    // Copied off a page and pasted back in, or written into a column by a script: one card,
    // with its name, its size and its id - not a card and a link beside it.
    $again = AdvancedRichContentRenderer::make($opened)->toHtml();

    expect($again)->toBe($plain)
        ->and(substr_count($again, '<a '))->toBe(1);
});

it('keeps the Markdown what it was', function (): void {
    requires('league/html-to-markdown');

    $html = ($this->card)();

    expect(AdvancedRichContentRenderer::make($html)->openFileCards()->toMarkdown())
        ->toBe(AdvancedRichContentRenderer::make($html)->toMarkdown());
});

it('keeps the PDF what it was, even from a renderer told to open cards', function (): void {
    config()->set('filament-advanced-rich-editor.file_cards.open', true);

    $html = RichEditorPdf::fromRenderer(AdvancedRichContentRenderer::make(($this->card)())->openFileCards())->toHtml();

    expect($html)->toContain('download="Bericht Q3.pdf"')
        ->not->toContain('fi-arte-file-open')
        ->not->toContain('data-arte-file-preview');
});

describe('on a view page', function (): void {
    beforeEach(function (): void {
        $this->entry = fn (string $content): AdvancedRichEntry => AdvancedRichEntry::make('content')->container(
            Schema::make(new TestSchemaComponent)->record(new Post(['content' => $content])),
        );
    });

    it('opens cards where the entry is told to, and loads the preview with them', function (): void {
        $html = ($this->entry)(($this->card)())->openFileCards()->toEmbeddedHtml();

        expect($html)->toContain('fi-arte-file-open')
            ->toContain('x-load-js=')
            ->toContain('file-preview.js')
            ->toContain('data-js-as-module="true"');
    });

    it('loads no script where nothing is previewed', function (): void {
        expect(($this->entry)(($this->card)())->openFileCards(preview: false)->toEmbeddedHtml())
            ->toContain('fi-arte-file-open')
            ->not->toContain('file-preview');

        expect(($this->entry)(($this->card)())->toEmbeddedHtml())
            ->not->toContain('fi-arte-file-open')
            ->not->toContain('file-preview');
    });

    it('follows the config', function (): void {
        config()->set('filament-advanced-rich-editor.file_cards.open', true);

        expect(($this->entry)(($this->card)())->toEmbeddedHtml())->toContain('fi-arte-file-open');
    });
});

describe('with the content tag', function (): void {
    it('opens cards and brings the preview script along', function (): void {
        $html = Blade::render('<x-arte-content :content="$content" open-file-cards />', ['content' => ($this->card)()]);

        expect($html)->toContain('fi-arte-file-open')
            ->toContain('<script type="module" src="')
            ->toContain('advanced-rich-editor/file-preview')
            ->toContain('data-arte-file-preview');
    });

    it('brings it once however many documents ask', function (): void {
        $html = Blade::render(
            '<x-arte-content :content="$content" open-file-cards /><x-arte-content :content="$content" open-file-cards />',
            ['content' => ($this->card)()],
        );

        expect(substr_count($html, 'advanced-rich-editor/file-preview'))->toBe(1);
    });

    it('brings nothing along where it is not asked for', function (): void {
        $html = Blade::render('<x-arte-content :content="$content" />', ['content' => ($this->card)()]);

        expect($html)->not->toContain('fi-arte-file-open')
            ->not->toContain('file-preview');
    });
});
