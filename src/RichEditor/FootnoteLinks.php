<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * The way back from a note to the place it was read from: `↩` after the note's text, linked
 * to its marker.
 *
 * Written on the way out rather than stored, because a note holds paragraphs and nothing
 * beside them - there is nowhere in the document for the link to live, and a link somebody
 * could select and delete would be one more thing to keep in step. Only for a note whose
 * marker is on the page: a link to nothing is worse than none.
 *
 * Unconditional, like the caption pass: a note on a page is one a reader has to be able to
 * leave again, and nothing has to ask for that.
 */
class FootnoteLinks
{
    public const CLASS_NAME = 'fi-arte-footnote-back';

    public const ARROW = "↩\u{FE0E}";

    public function apply(string $html): string
    {
        // Most documents have no notes at all.
        if (! str_contains($html, 'data-type="footnote"')) {
            return $html;
        }

        $document = new DOMDocument;

        // The id is scratch inside a throwaway document; the processing instruction keeps
        // DOMDocument from reading an encoded fragment as Latin-1.
        $loaded = @$document->loadHTML(
            '<?xml encoding="UTF-8"><div id="arte-footnote-root">'.$html.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        if (! $loaded) {
            return $html;
        }

        $xpath = new DOMXPath($document);
        $notes = $xpath->query('//li[@data-type="footnote"][@data-id]');

        if ($notes === false) {
            return $html;
        }

        $label = (string) __('filament-advanced-rich-editor::advanced-rich-editor.footnotes.back');
        $touched = false;

        foreach (iterator_to_array($notes) as $note) {
            if (! $note instanceof DOMElement) {
                continue;
            }

            $id = Footnotes::id($note->getAttribute('data-id'));

            if ($id === null || ! $document->getElementById(Footnotes::REFERENCE_PREFIX.$id) instanceof DOMElement) {
                continue;
            }

            // Inside the last paragraph, so the arrow ends the note's last line rather than
            // standing on one of its own.
            $last = $note->lastElementChild;
            $target = (($last instanceof DOMElement) && (strtolower($last->tagName) === 'p')) ? $last : $note;

            // The arrow with the text selector after it: Apple's fonts draw the bare arrow as
            // a blue emoji tile.
            $link = $document->createElement('a', self::ARROW);
            $link->setAttribute('href', '#'.Footnotes::REFERENCE_PREFIX.$id);
            $link->setAttribute('class', self::CLASS_NAME);
            $link->setAttribute('role', 'doc-backlink');
            $link->setAttribute('title', $label);

            $target->appendChild($document->createTextNode("\u{00A0}"));
            $target->appendChild($link);

            $touched = true;
        }

        if (! $touched) {
            return $html;
        }

        $root = $document->getElementById('arte-footnote-root');

        if (! $root instanceof DOMElement) {
            return $html;
        }

        $rendered = '';

        foreach ($root->childNodes as $child) {
            $rendered .= $document->saveHTML($child);
        }

        return $rendered;
    }
}
