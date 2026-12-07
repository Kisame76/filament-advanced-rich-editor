<?php

declare(strict_types=1);

/**
 * What a rule costs the page it sits on, as opposed to what it draws.
 *
 * A browser does not try every rule on every element. It files each rule under the last
 * compound of its selector - by id, class, attribute or tag - and an element is only ever
 * tried against the rules filed under something it has. A rule whose last compound names
 * none of those is filed under "anything", and every element on the page is tried against
 * it on every style recalculation.
 *
 * For most pseudo-classes that try is cheap. For `:has()` it is not: answering it means
 * walking the element's children or descendants, and a change anywhere inside them puts
 * the question to every ancestor again. A page of editors changes the inside of its
 * elements constantly while it starts - ProseMirror draws five documents, Alpine shows and
 * hides a few hundred toolbar parts - and the image float rules, written with a bare
 * `:has()`, were where most of the style work of starting those editors went.
 *
 * So a `:has()` always shares its compound with something the rule can be filed under.
 *
 * Filing is not the whole cost, though. When an attribute a `:has()` reads changes, the
 * browser has to work out which elements the rule may start or stop matching. For most
 * attributes that is rare. For `style` it is constant: a sortable list writes a transform on
 * every mouse move, a floating menu writes where it sits, an animation writes every frame.
 * The image float rules asked `:has(> [data-resize-wrapper] img[style*='float: left'])`, and
 * one application measured each of those writes in Chrome 156 as a recalculation of the whole
 * document - 5 ms on a page of 1,550 elements, 100 ms on one of 17,500, on every page of the
 * panel. The lab did not reproduce it, and the placement on an attribute of its own takes
 * inline styles out of the question whichever browser is right.
 *
 * So no `:has()` reads `style`.
 */

/**
 * The compounds of a selector, split at the combinators between them.
 *
 * A combinator inside parentheses, brackets or quotes is part of a compound rather than
 * between two: the `>` in `:has(> img)` and the space in `[style*='float: left']` are not
 * where anything ends.
 *
 * @return array<int, string>
 */
function selectorCompounds(string $selector): array
{
    $compounds = [];
    $current = '';
    $depth = 0;
    $quote = null;

    foreach (str_split(trim($selector)) as $character) {
        if ($quote !== null) {
            $current .= $character;
            $quote = $character === $quote ? null : $quote;

            continue;
        }

        if ($character === "'" || $character === '"') {
            $quote = $character;
            $current .= $character;

            continue;
        }

        $depth += match ($character) {
            '(', '[' => 1,
            ')', ']' => -1,
            default => 0,
        };

        if ($depth === 0 && in_array($character, [' ', '>', '+', '~'], strict: true)) {
            if ($current !== '') {
                $compounds[] = $current;
            }

            $current = '';

            continue;
        }

        $current .= $character;
    }

    return $current === '' ? $compounds : [...$compounds, $current];
}

/**
 * The compounds of a selector that hold a `:has()` and nothing a rule could be filed under:
 * no tag, no class, no id, no attribute.
 *
 * Only the top level of a compound is read. A class inside `:is()` or `:where()` is one of
 * several alternatives, and a rule can only be filed under what every match must have.
 *
 * @return array<int, string>
 */
function unanchoredHasCompounds(string $selector): array
{
    $unanchored = [];

    foreach (selectorCompounds($selector) as $compound) {
        $topLevel = '';
        $depth = 0;
        $quote = null;

        foreach (str_split($compound) as $character) {
            if ($quote !== null) {
                $quote = $character === $quote ? null : $quote;
            } elseif ($character === "'" || $character === '"') {
                $quote = $character;
            } elseif ($character === '(') {
                $depth++;
            } elseif ($character === ')') {
                $depth--;
            } elseif ($depth === 0) {
                $topLevel .= $character;
            }
        }

        if (str_contains($topLevel, ':has') && preg_match('/^[a-zA-Z]|[.#\[]/', $topLevel) !== 1) {
            $unanchored[] = $compound;
        }
    }

    return $unanchored;
}

/**
 * The `:has()` arguments of a selector that read the `style` attribute, nested ones included.
 *
 * The whole argument of the outermost `:has()` is read, so a `[style]` inside an `:is()`, a
 * `:not()` or a second `:has()` within it counts the same. Quoted values are read as nothing,
 * so a `[title='[style]']` is not mistaken for one.
 *
 * @return array<int, string>
 */
function styleReadInsideHas(string $selector): array
{
    $offending = [];
    $length = strlen($selector);
    $quote = null;

    for ($i = 0; $i < $length; $i++) {
        $character = $selector[$i];

        if ($quote !== null) {
            $quote = $character === $quote ? null : $quote;

            continue;
        }

        if ($character === "'" || $character === '"') {
            $quote = $character;

            continue;
        }

        if (strncasecmp(substr($selector, $i, 5), ':has(', 5) !== 0) {
            continue;
        }

        $argument = '';
        $depth = 1;
        $inner = null;

        for ($j = $i + 5; $j < $length; $j++) {
            $next = $selector[$j];

            if ($inner !== null) {
                $inner = $next === $inner ? null : $inner;

                continue;
            }

            if ($next === "'" || $next === '"') {
                $inner = $next;

                continue;
            }

            $depth += match ($next) {
                '(' => 1,
                ')' => -1,
                default => 0,
            };

            if ($depth === 0) {
                break;
            }

            $argument .= $next;
        }

        if (preg_match('/\[\s*(?:\*?\|)?style\s*(?:[~|^$*]?=|\])/i', $argument) === 1) {
            $offending[] = substr($selector, $i, $j - $i + 1);
        }

        // Whatever is nested in this one has just been read with it.
        $i = $j;
    }

    return $offending;
}

/**
 * @return array<string, array{string}>
 */
function shippedStylesheetSources(): array
{
    $sheets = [];

    foreach (glob(dirname(__DIR__, 2).'/resources/css/*.css') ?: [] as $path) {
        $sheets[basename($path)] = [$path];
    }

    return $sheets;
}

it('files every :has() under something an element has', function (string $path): void {
    $unanchored = [];

    foreach (selectorsOf((string) file_get_contents($path)) as $selector) {
        if (unanchoredHasCompounds($selector) !== []) {
            $unanchored[] = $selector;
        }
    }

    expect($unanchored)->toBe([]);
})->with(shippedStylesheetSources());

it('reads no style attribute inside a :has()', function (string $path): void {
    $offending = [];

    foreach (selectorsOf((string) file_get_contents($path)) as $selector) {
        if (styleReadInsideHas($selector) !== []) {
            $offending[] = $selector;
        }
    }

    expect($offending)->toBe([], implode(' ', [
        'A :has() that reads the style attribute puts every inline style written anywhere on the',
        'page - a drag, a tooltip, an animation frame - through Chrome\'s :has() invalidation, on',
        'every page this stylesheet loads on, and was measured as a whole-document style',
        'recalculation per write. Put what the rule needs on an attribute of its own and match',
        'that, without :has(): see the image float rules.',
    ]));
})->with(shippedStylesheetSources());

it('finds a style attribute read inside a :has(), however deep', function (): void {
    expect(styleReadInsideHas(".fi-arte [data-resize-container]:has(> [data-resize-wrapper] img[style*='float: left'])"))
        ->toBe([":has(> [data-resize-wrapper] img[style*='float: left'])"])
        ->and(styleReadInsideHas('div:has(> img[style])'))->toBe([':has(> img[style])'])
        ->and(styleReadInsideHas('div:has(:is(.a, img[STYLE^="float"]))'))->toBe([':has(:is(.a, img[STYLE^="float"]))'])
        ->and(styleReadInsideHas('div:has(> p:has(img[ style ]))'))->toBe([':has(> p:has(img[ style ]))'])
        ->and(styleReadInsideHas('div:has(img:not([style]))'))->toBe([':has(img:not([style]))'])
        ->and(styleReadInsideHas('a:has(.x), b:has(img[style])'))->toBe([':has(img[style])'])
        // Outside a :has() a style match is filed under the element it names and stays cheap.
        ->and(styleReadInsideHas(".fi-arte .fi-fo-rich-editor-floating-toolbar:not([style*='visibility'])"))->toBe([])
        ->and(styleReadInsideHas(".fi-arte [data-resize-wrapper] > img[style*='rotate(']"))->toBe([])
        ->and(styleReadInsideHas('div:has(img) [style]'))->toBe([])
        // Another attribute, or the word in a quoted value, is not the style attribute.
        ->and(styleReadInsideHas('div:has(img[data-style])'))->toBe([])
        ->and(styleReadInsideHas('div:has(img[styles])'))->toBe([])
        ->and(styleReadInsideHas("div:has(img[title='[style]'])"))->toBe([])
        ->and(styleReadInsideHas("img[title=':has([style])']"))->toBe([])
        ->and(styleReadInsideHas(".fi-arte [data-resize-container][data-float='left']"))->toBe([]);
});

it('tells a :has() that can be filed from one that cannot', function (): void {
    expect(unanchoredHasCompounds('.fi-arte :has(> [data-resize-wrapper] img)'))
        ->toBe([':has(> [data-resize-wrapper] img)'])
        ->and(unanchoredHasCompounds('*:has(.a)'))->toBe(['*:has(.a)'])
        ->and(unanchoredHasCompounds(':is(.a, .b):has(.c)'))->toBe([':is(.a, .b):has(.c)'])
        ->and(unanchoredHasCompounds(".fi-arte [data-resize-container]:has(> [data-resize-wrapper] img[data-float='left'])"))->toBe([])
        ->and(unanchoredHasCompounds('.fi-modal.fi-modal-open:has(.x) > .y'))->toBe([])
        ->and(unanchoredHasCompounds('figure:has(img)'))->toBe([])
        ->and(unanchoredHasCompounds('#a:has(img)'))->toBe([])
        ->and(unanchoredHasCompounds('.a :where(.dark, .dark *)'))->toBe([])
        // A bracket in a quoted value opens nothing: what follows it is still read.
        ->and(unanchoredHasCompounds("img[style*='rotate('] :has(.a)"))->toBe([':has(.a)']);
});

it('watches every stylesheet the package ships', function (): void {
    expect(array_keys(shippedStylesheetSources()))
        ->toContain('filament-advanced-rich-editor.css', 'filament-advanced-rich-editor-overlays.css');
});
