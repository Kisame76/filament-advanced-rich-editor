<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Markdown;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\FootnoteLinks;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Footnotes;

/**
 * Footnotes as Markdown spells them: `[^1]` in the text, `[^1]: The note.` at the end.
 *
 * Done around the converter rather than inside it, and both halves need that. The marker is
 * a bracket, which the converter escapes in text - `\[^1\]` is a literal on the way back in.
 * And a definition belongs after everything else, while the list it is made from could have
 * been anywhere the converter met it. So the markers are swapped for a word the converter
 * passes through untouched, the list is taken out, the rest is converted, and the notes are
 * converted one by one and written underneath.
 *
 * The notes are numbered as they are written, one, two, three, whatever the document said:
 * the label is only a name in Markdown, and the order is what a reader sees.
 */
class FootnoteMarkdown
{
    /**
     * Letters and digits only, so no converter escapes it and no word in a document is one.
     */
    protected const PLACEHOLDER = 'ARTEFOOTNOTEMARKER%dEND';

    /**
     * @param  Closure(string): string  $convert  The converter, for the text and for each note.
     */
    public function convert(string $html, Closure $convert): string
    {
        if (! str_contains($html, 'data-type="footnoteReference"')) {
            return $convert($html);
        }

        $document = new DOMDocument;

        $loaded = @$document->loadHTML(
            '<?xml encoding="UTF-8"><div id="arte-footnote-markdown-root">'.$html.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        $root = $loaded ? $document->getElementById('arte-footnote-markdown-root') : null;

        if (! $root instanceof DOMElement) {
            return $convert($html);
        }

        $xpath = new DOMXPath($document);
        $notes = $this->notes($xpath);

        $definitions = [];

        foreach (iterator_to_array($xpath->query('//sup[@data-type="footnoteReference"]') ?: []) as $marker) {
            if (! $marker instanceof DOMElement || ! $marker->parentNode instanceof DOMNode) {
                continue;
            }

            $note = $notes[Footnotes::id($marker->getAttribute('data-id')) ?? ''] ?? null;

            // A marker with no note to point at is a number pointing nowhere. Markdown would
            // print `[^1]` as it is, so nothing is the more honest spelling.
            if ($note === null) {
                $marker->parentNode->removeChild($marker);

                continue;
            }

            $number = count($definitions) + 1;
            $definitions[$number] = $note;

            $marker->parentNode->replaceChild($document->createTextNode(sprintf(self::PLACEHOLDER, $number)), $marker);
        }

        $body = '';

        foreach ($root->childNodes as $child) {
            $body .= $document->saveHTML($child);
        }

        $markdown = $convert($body);

        foreach (array_keys($definitions) as $number) {
            $markdown = str_replace(sprintf(self::PLACEHOLDER, $number), "[^{$number}]", $markdown);
        }

        $written = [];

        foreach ($definitions as $number => $note) {
            $written[] = $this->definition($number, $convert($note));
        }

        return trim($markdown."\n\n".implode("\n\n", $written));
    }

    /**
     * Every note's markup by its id, with the link back to the marker gone, and every list of
     * them taken out of the document.
     *
     * @return array<string, string>
     */
    protected function notes(DOMXPath $xpath): array
    {
        $notes = [];

        foreach (iterator_to_array($xpath->query('//ol[@data-type="footnotes"]') ?: []) as $list) {
            if (! $list instanceof DOMElement) {
                continue;
            }

            foreach (iterator_to_array($list->childNodes) as $item) {
                if (! $item instanceof DOMElement || $item->getAttribute('data-type') !== 'footnote') {
                    continue;
                }

                $id = Footnotes::id($item->getAttribute('data-id'));

                if ($id === null || isset($notes[$id])) {
                    continue;
                }

                $markup = '';

                foreach ($item->childNodes as $child) {
                    $markup .= $item->ownerDocument?->saveHTML($child) ?? '';
                }

                $notes[$id] = $this->withoutLinkBack($markup);
            }

            $list->parentNode?->removeChild($list);
        }

        return $notes;
    }

    /**
     * The `↩` the renderer puts at the end of a note, and the space in front of it. A link
     * to a marker that is now `[^1]` leads nowhere in Markdown.
     */
    protected function withoutLinkBack(string $markup): string
    {
        return (string) preg_replace(
            '/(?:\x{00A0}|&nbsp;|\s)*<a\b[^>]*class="'.preg_quote(FootnoteLinks::CLASS_NAME, '/').'"[^>]*>.*?<\/a>/u',
            '',
            $markup,
        );
    }

    /**
     * `[^n]: ` in front of the first line, four spaces in front of every line after it - the
     * indentation that keeps a second paragraph inside the note.
     */
    protected function definition(int $number, string $text): string
    {
        $lines = explode("\n", trim($text));

        foreach ($lines as $index => $line) {
            if ($index > 0 && $line !== '') {
                $lines[$index] = '    '.$line;
            }
        }

        return "[^{$number}]: ".implode("\n", $lines);
    }
}
