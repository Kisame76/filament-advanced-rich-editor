<?php

declare(strict_types=1);

/**
 * Every class the package writes into markup has to exist in the stylesheet it ships.
 *
 * This is not pedantry: the emoji picker, the colour pickers, the image panels, the
 * fullscreen overlay and the shortcut list all shipped at one point with their components
 * finished, their tests green and no rules behind them at all - which the browser draws as
 * a pile of unstyled boxes. Nothing else in the suite can see that, because nothing else
 * looks at the CSS.
 */

/**
 * Classes that are hooks rather than rules: they ride on an element Filament already
 * styles, and exist so a project can reach it from its own theme. A class listed here is a
 * deliberate choice, not a gap.
 *
 * @var array<int, string>
 */
const STYLE_HOOKS = [
    // Dropdown wrappers - the menu inside each one carries the rules.
    'fi-arte-color-picker',
    'fi-arte-font-picker',
    'fi-arte-font-size',
    'fi-arte-image-panel',
    'fi-arte-list-panel',
    // A toolbar button, drawn by Filament's own `fi-fo-rich-editor-tool`.
    'fi-arte-fullscreen-toggle',
    // A second class on the find bar's own row, which `fi-arte-find-row` already styles.
    // It marks the replacing half so a project can reach it, and so the row can be shown
    // and hidden by name.
    'fi-arte-find-replacing',
    // A second class on an input that `fi-arte-image-panel-input` already styles.
    'fi-arte-image-panel-input-text',
    // Written into rendered content rather than into the editor: the anchor marker on a
    // heading and the table of contents both only exist on the page the content ends up
    // on, which this stylesheet is not loaded into. Styling them is the project's own
    // decision, and the class names are configurable for exactly that reason.
    'fi-arte-anchor',
    'fi-arte-toc',
    // The same: a mention inside the editor is drawn by Filament's own
    // `fi-fo-rich-editor-mention`, and this class only ever appears on the rendered page.
    // It exists because nothing else on that page identifies a mention - the sanitiser
    // removes every attribute a mention carries except `data-id` and `data-type`.
    'fi-arte-mention',
    // The wrapper of the infolist entry. What draws the document inside it is Filament's
    // own `fi-prose`, the same class the editor uses; this one is here so a project can
    // reach the entry from its theme without reaching every rendered document.
    'fi-arte-entry',
    // The three spans inside a document card. They carry their own inline `style`, written
    // by `Nodes/FileCard` and mirrored in `file-card.js`, because the page an attached
    // document ends up on belongs to the project and never loads this stylesheet - a card
    // that needed a rule from here would arrive there as three bare spans. The classes are
    // emitted so a project can reach them from its own theme.
    'fi-arte-file-kind',
    'fi-arte-file-text',
    'fi-arte-file-name',
    'fi-arte-file-size',
    // A card on a page whose cards open (`OpenFileCards`), for the same reason: the frame and
    // the read-out hint carry their shape inline, and the preview is drawn by the script
    // through its style, since the page it opens on may have no stylesheet of this package's.
    'fi-arte-file-openable',
    'fi-arte-file-hint',
    'fi-arte-file-preview',
    // The parts of a link card, for the same reason: the card carries its shape inline,
    // written by `Nodes/LinkPreview` and mirrored in `link-preview.js`.
    'fi-arte-link-preview-title',
    'fi-arte-link-preview-description',
    'fi-arte-link-preview-site',
    'fi-arte-link-preview-icon',
];

/**
 * Whether the stylesheet defines a rule for exactly this class.
 *
 * A plain substring test would answer yes for `fi-arte-font-size` on the strength of
 * `.fi-arte-font-size-default`, which is a different element entirely.
 */
function styleSheetDefines(string $css, string $class): bool
{
    return preg_match('/\.'.preg_quote($class, '/').'(?![a-z0-9-])/', $css) === 1;
}

/**
 * Every stylesheet as one: the page sheet, the overlay sheet and the lightbox's together are
 * what the package ships, and a class is styled when any of them has the rule.
 */
function shippedStylesheets(): string
{
    $sheets = glob(dirname(__DIR__, 2).'/resources/dist/*.css') ?: [];

    return implode("\n", array_map(static fn (string $sheet): string => (string) file_get_contents($sheet), $sheets));
}

/**
 * @return array<int, string>
 */
function emittedArteClasses(bool $pdf = false): array
{
    $root = dirname(__DIR__, 2);

    $files = [];

    // The PDF export writes its own markup for its own stylesheet, which a PDF engine reads
    // and a browser never loads. Its classes are held to that sheet, and the screen's to the
    // screen's - a rule in the wrong one styles nothing anybody sees. The Word file is written
    // from the same markup and reads the same classes, and what the two exports share sits in
    // `src/Export`.
    $isPdf = static fn (string $path): bool => str_contains($path, '/src/Pdf/') || str_contains($path, '/src/Docx/')
        || str_contains($path, '/src/Export/') || str_contains($path, '/resources/views/pdf/');

    foreach (['src', 'resources/js', 'resources/views'] as $dir) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir));

        foreach ($iterator as $file) {
            if ($file->isFile() && in_array($file->getExtension(), ['php', 'js'], strict: true) && ($isPdf($file->getPathname()) === $pdf)) {
                $files[] = $file->getPathname();
            }
        }
    }

    $classes = [];

    foreach ($files as $file) {
        // The lookbehind skips custom properties: `--fi-arte-sticky-offset` is a value
        // the markup writes, not a class the stylesheet has to define.
        preg_match_all('/(?<![-a-z0-9])fi-arte-[a-z0-9-]+/', (string) file_get_contents($file), $matches);

        foreach ($matches[0] as $class) {
            // Interpolated prefixes such as "fi-arte-toolbar-align-{$alignment}" arrive
            // here with the variable half missing; the whole names are asserted by the
            // tests that build them.
            if (! str_ends_with($class, '-')) {
                $classes[$class] = true;
            }
        }
    }

    ksort($classes);

    return array_keys($classes);
}

it('styles every class it writes into the markup', function (): void {
    $css = shippedStylesheets();

    $missing = array_values(array_filter(
        emittedArteClasses(),
        fn (string $class): bool => (! styleSheetDefines($css, $class)) && (! in_array($class, STYLE_HOOKS, strict: true)),
    ));

    expect($missing)->toBe([], 'These classes are written into the markup but have no rule: '.implode(', ', $missing));
});

it('styles every class the PDF export writes in the stylesheet it prints with', function (): void {
    // The document's sheet, and the one Chromium prints the header and the footer with.
    $css = implode("\n", array_map(
        static fn (string $sheet): string => (string) file_get_contents($sheet),
        glob(dirname(__DIR__, 2).'/resources/pdf/*.css') ?: [],
    ));

    $missing = array_values(array_filter(
        emittedArteClasses(pdf: true),
        fn (string $class): bool => ! styleSheetDefines($css, $class),
    ));

    expect(emittedArteClasses(pdf: true))->not->toBe([])
        ->and($missing)->toBe([], 'These classes are written into the PDF markup but have no rule: '.implode(', ', $missing));
});

it('keeps the published assets identical to the source ones', function (): void {
    // The browser is served the published copies, so a rule - or an extension - that only
    // ever reached `resources/css` and `resources/js` is one nobody gets. There is no build
    // step between the two, only `composer build-assets`, which is exactly why this is
    // asserted rather than assumed.
    $root = dirname(__DIR__, 2);

    $stylesheets = glob($root.'/resources/css/*.css') ?: [];

    expect(array_map('basename', $stylesheets))->toBe([
        // The page a document is published on, never the panel - see `<x-arte-lightbox />`.
        'filament-advanced-rich-editor-lightbox.css',
        'filament-advanced-rich-editor-overlays.css',
        'filament-advanced-rich-editor.css',
    ]);

    foreach ($stylesheets as $stylesheet) {
        $published = $root.'/resources/dist/'.basename($stylesheet);

        expect($published)->toBeReadableFile()
            ->and(file_get_contents($published))->toBe(file_get_contents($stylesheet), basename($stylesheet).' differs from its published copy');
    }

    expect(array_map('basename', glob($root.'/resources/dist/*.css') ?: []))
        ->toBe(array_map('basename', $stylesheets));

    $sources = glob($root.'/resources/js/*.js') ?: [];

    expect($sources)->not->toBeEmpty();

    foreach ($sources as $source) {
        $published = $root.'/resources/dist/js/'.basename($source);

        expect($published)->toBeReadableFile()
            ->and(file_get_contents($published))->toBe(file_get_contents($source), basename($source).' differs from its published copy');
    }

    // And nothing published that no longer has a source. The one file that is built rather
    // than copied has its source in a folder of its own, and CI builds it again and compares
    // - see `scripts/build-collaboration.mjs`.
    $orphans = array_map('basename', array_diff(
        glob($root.'/resources/dist/js/*.js') ?: [],
        array_map(fn (string $file): string => $root.'/resources/dist/js/'.basename($file), $sources),
    ));

    expect(array_values($orphans))->toBe(['collaboration.js'])
        ->and($root.'/resources/js/collaboration/index.js')->toBeReadableFile();
});

it('lists no hook that has since been given rules of its own', function (): void {
    // A hook that grew a rule is no longer a hook, and leaving it on the list would hide
    // the next thing that goes missing behind it.
    $css = shippedStylesheets();

    $stale = array_values(array_filter(
        STYLE_HOOKS,
        fn (string $class): bool => styleSheetDefines($css, $class),
    ));

    expect($stale)->toBe([], 'These are listed as unstyled hooks but the stylesheet defines them: '.implode(', ', $stale));
});

it('watches a list that is actually populated', function (): void {
    // A broken collector would make the coverage test above pass by finding nothing.
    expect(emittedArteClasses())->toHaveCount(count(emittedArteClasses()))
        ->and(count(emittedArteClasses()))->toBeGreaterThan(40)
        ->and(emittedArteClasses())->toContain('fi-arte-emoji-popup')
        ->and(emittedArteClasses())->toContain('fi-arte-task-item-box');
});
