<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor;

use Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes\FootnoteReference;

/**
 * What the three footnote nodes share: how a note is named, how a marker is numbered, and
 * how stored markup is read back into a document the editor can hold.
 *
 * A footnote is three nodes because it is three things - a marker in the text, a list at the
 * end, an item in it - and the one rule that ties them is that every marker has exactly one
 * item, by id, in the order the markers stand in. The editor keeps that rule as it is typed
 * (`footnote.js`); everything here is the server's half of the same agreement.
 */
final class Footnotes
{
    /**
     * Where a marker's link lands: `#fn-…` on the note.
     */
    public const NOTE_PREFIX = 'fn-';

    /**
     * Where a note's link back lands: `#fnref-…` on the marker.
     */
    public const REFERENCE_PREFIX = 'fnref-';

    /**
     * An id as it may stand in an attribute and after `#`: letters, digits, `-` and `_`, and
     * at most 64 of them. Anything else is no id at all rather than a mangled one, since a
     * mangled one could point at a note it was never written for.
     */
    public static function id(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1) ? $value : null;
    }

    /**
     * The number a marker shows, out of whatever it was read from: a positive whole number,
     * or none.
     */
    public static function number(mixed $value): ?int
    {
        if (is_int($value)) {
            return ($value > 0) ? $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return (ctype_digit($value) && ((int) $value > 0)) ? (int) $value : null;
    }

    /**
     * The document without the text the parser reads into a marker.
     *
     * A marker is written with its number and link inside it, and the parser maps the children
     * of every element it maps - so stored markup comes back as a marker holding linked text,
     * which is not a node the editor's schema has. Taken out wherever markup becomes a
     * document the browser is handed.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public static function withoutDrawnContent(array $document): array
    {
        if (($document['type'] ?? null) === FootnoteReference::$name) {
            unset($document['content']);

            return $document;
        }

        if (is_array($document['content'] ?? null)) {
            $document['content'] = array_map(
                static fn (mixed $node): mixed => is_array($node) ? self::withoutDrawnContent($node) : $node,
                $document['content'],
            );
        }

        return $document;
    }
}
