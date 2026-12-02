<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Markdown;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Every table made into the plain grid a Markdown table is, before the converter sees it.
 *
 * A Markdown table has a header row, and every row has a cell for every column. A table in
 * the editor has neither rule:
 *
 * - Cells can be merged. Written as they stand, a merged cell is one cell short in its row,
 *   and every cell to the right of it moves a column left - a number under the wrong
 *   heading. So the merge is undone: the text stays in the cell where it started, and the
 *   places it reached over become empty cells.
 * - The header row can be switched off. Promoting the first row of data to the header would
 *   print it as a heading it never was, so a table without one gets an empty one, which is
 *   what `ImportedMarkup` drops again on the way back in.
 * - Rows can be of different lengths, and Markdown keeps as many columns as the header has.
 *   So every row is filled to the widest, the header included.
 */
class TableGrid
{
    /**
     * HTML's own cap on `colspan`: a number past it is a document that would otherwise have
     * this write a million empty cells.
     */
    protected const MAX_SPAN = 1000;

    public function apply(string $html): string
    {
        if (! str_contains($html, '<table')) {
            return $html;
        }

        $document = new DOMDocument;

        // The id is scratch inside a throwaway document; the processing instruction keeps
        // DOMDocument from reading an encoded fragment as Latin-1.
        $loaded = @$document->loadHTML(
            '<?xml encoding="UTF-8"><div id="arte-table-grid-root">'.$html.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        $root = $loaded ? $document->getElementById('arte-table-grid-root') : null;

        if (! $root instanceof DOMElement) {
            return $html;
        }

        $xpath = new DOMXPath($document);

        foreach ($this->elements($xpath, './/table', $root) as $table) {
            $this->square($document, $xpath, $table);
        }

        $rendered = '';

        foreach ($root->childNodes as $child) {
            $rendered .= $document->saveHTML($child);
        }

        return $rendered;
    }

    protected function square(DOMDocument $document, DOMXPath $xpath, DOMElement $table): void
    {
        // This table's rows and not those of a table inside one of its cells, which gets a
        // turn of its own.
        $rows = $this->elements($xpath, './tr | ./thead/tr | ./tbody/tr | ./tfoot/tr', $table);

        if ($rows === []) {
            return;
        }

        // Where each cell lands: the cell itself at the place it starts, its tag at every
        // place it reaches over.
        $grid = [];

        foreach ($rows as $r => $row) {
            $column = 0;

            foreach ($this->cells($row) as $cell) {
                while (isset($grid[$r][$column])) {
                    $column++;
                }

                $across = $this->span($cell, 'colspan');
                $down = min($this->span($cell, 'rowspan'), count($rows) - $r);

                for ($i = 0; $i < $down; $i++) {
                    for ($j = 0; $j < $across; $j++) {
                        $grid[$r + $i][$column + $j] = (($i === 0) && ($j === 0)) ? $cell : $cell->tagName;
                    }
                }

                $column += $across;
            }
        }

        $width = 0;

        foreach ($grid as $places) {
            $width = max($width, max(array_keys($places)) + 1);
        }

        if ($width === 0) {
            return;
        }

        $headed = $this->isHeader($grid[0] ?? []);

        foreach ($rows as $r => $row) {
            foreach ($this->cells($row) as $cell) {
                $row->removeChild($cell);
            }

            for ($column = 0; $column < $width; $column++) {
                $place = $grid[$r][$column] ?? 'td';

                if ($place instanceof DOMElement) {
                    $place->removeAttribute('colspan');
                    $place->removeAttribute('rowspan');
                    $row->appendChild($place);
                } else {
                    $row->appendChild($document->createElement($place));
                }
            }
        }

        if (! $headed) {
            $header = $document->createElement('tr');

            for ($column = 0; $column < $width; $column++) {
                $header->appendChild($document->createElement('th'));
            }

            $rows[0]->parentNode?->insertBefore($header, $rows[0]);
        }
    }

    /**
     * Whether a row is a header: something in it, and every place in it a header cell.
     *
     * @param  array<int, DOMElement|string>  $places
     */
    protected function isHeader(array $places): bool
    {
        if ($places === []) {
            return false;
        }

        foreach ($places as $place) {
            if (strtolower(($place instanceof DOMElement) ? $place->tagName : $place) !== 'th') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, DOMElement>
     */
    protected function cells(DOMElement $row): array
    {
        $cells = [];

        foreach ($row->childNodes as $child) {
            if (($child instanceof DOMElement) && in_array(strtolower($child->tagName), ['th', 'td'], true)) {
                $cells[] = $child;
            }
        }

        return $cells;
    }

    protected function span(DOMElement $cell, string $attribute): int
    {
        return max(1, min((int) $cell->getAttribute($attribute), self::MAX_SPAN));
    }

    /**
     * @return array<int, DOMElement>
     */
    protected function elements(DOMXPath $xpath, string $expression, DOMElement $context): array
    {
        $found = $xpath->query($expression, $context);

        if ($found === false) {
            return [];
        }

        return array_values(array_filter(
            iterator_to_array($found),
            static fn (mixed $node): bool => $node instanceof DOMElement,
        ));
    }
}
