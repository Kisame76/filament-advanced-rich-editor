<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AnchorIdSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/**
 * Filament 5.12.5 drops every `id` in its sanitiser, so an `id` from the content cannot
 * collide with one the page or Livewire relies on. That also took the anchors this package
 * writes - a heading's, a footnote's, a link's - off every rendered page, and with them every
 * link in a table of contents. The application's own config is set to drop ids here, rather
 * than taken from whichever Filament is installed, so these mean the same on every release.
 */
beforeEach(function (): void {
    app()->extend(
        HtmlSanitizerConfig::class,
        static fn (HtmlSanitizerConfig $config): HtmlSanitizerConfig => $config->dropAttribute('id', '*'),
    );

    app()->forgetInstance(HtmlSanitizerInterface::class);
});

it('keeps the anchors this package writes where the application sanitiser drops every id', function (): void {
    $html = AdvancedRichContentRenderer::make('<h2>Intro</h2><p><a href="#intro" id="back">Up</a></p>')
        ->anchorHeadings()
        ->toHtml();

    expect($html)->toBe('<h2 id="intro">Intro</h2><p><a href="#intro" id="back">Up</a></p>');
});

it('keeps a footnote and its marker linked to each other', function (): void {
    $html = AdvancedRichContentRenderer::make(['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Paris'],
            ['type' => 'footnoteReference', 'attrs' => ['id' => 'capital', 'number' => 1]],
        ]],
        ['type' => 'footnotes', 'content' => [
            ['type' => 'footnote', 'attrs' => ['id' => 'capital'], 'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'The capital.']]],
            ]],
        ]],
    ]])->toHtml();

    expect($html)->toContain('id="fnref-capital"', 'id="fn-capital"');
});

it('leaves every other sanitised string in the application without ids', function (): void {
    // The ids come back for this package's own render, not for the application: a field
    // that renders HTML a user typed keeps Filament's protection.
    AdvancedRichContentRenderer::make('<h2>Intro</h2>')->anchorHeadings()->toHtml();

    expect(Str::sanitizeHtml('<h2 id="intro">Intro</h2><p><a href="/" id="livewireScriptConfig">x</a></p>'))
        ->toBe('<h2>Intro</h2><p><a href="/">x</a></p>');
});

it('follows the application sanitiser all the way where the project turns it off', function (): void {
    config()->set('filament-advanced-rich-editor.anchors.sanitizer', false);

    expect(AdvancedRichContentRenderer::make('<h2>Intro</h2>')->anchorHeadings()->toHtml())
        ->toBe('<h2>Intro</h2>');
});

it('never goes round a sanitiser the application wrote itself', function (): void {
    // Its config cannot be read, so there is nothing to widen: whatever it returns is the page.
    app()->instance(HtmlSanitizerInterface::class, new class implements HtmlSanitizerInterface
    {
        public function sanitize(string $input): string
        {
            return '<p>sanitised</p>';
        }

        public function sanitizeFor(string $element, string $input): string
        {
            return '<p>sanitised</p>';
        }
    });

    expect(AdvancedRichContentRenderer::make('<h2>Intro</h2>')->anchorHeadings()->toHtml())
        ->toBe('<p>sanitised</p>');
});

it('keeps an id only on the elements that carry an anchor, and only where it is a usable fragment', function (): void {
    $sanitizer = new AnchorIdSanitizer;
    $config = new HtmlSanitizerConfig;

    expect($sanitizer->sanitizeAttribute('h2', 'id', 'intro', $config))->toBe('intro')
        ->and($sanitizer->sanitizeAttribute('a', 'id', ' back ', $config))->toBe('back')
        ->and($sanitizer->sanitizeAttribute('h2', 'id', 'not valid', $config))->toBeNull()
        ->and($sanitizer->sanitizeAttribute('h2', 'id', '"><script>', $config))->toBeNull()
        ->and($sanitizer->getSupportedAttributes())->toBe(['id'])
        ->and($sanitizer->getSupportedElements())->toBe(['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'sup', 'li']);
});
