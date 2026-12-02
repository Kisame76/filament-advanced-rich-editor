<?php

declare(strict_types=1);

use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TaskListPlugin;

beforeEach(fn () => requires('league/html-to-markdown'));

it('writes the document as markdown', function (): void {
    expect(AdvancedRichContentRenderer::make('<h2>Intro</h2><p>Some <strong>bold</strong> text.</p>')->toMarkdown())
        ->toBe("## Intro\n\nSome **bold** text.");
});

it('keeps the boxes of a task list ticked', function (): void {
    // A task list is a list of decisions, and the decisions are the checkboxes. The
    // converter has never heard of `data-checked`, so left alone it writes three plain
    // bullets and throws away the only part anybody was tracking.
    $content = '<ul data-type="taskList">'
        .'<li data-type="taskItem" data-checked="true">Shipped</li>'
        .'<li data-type="taskItem" data-checked="false">Open</li>'
        .'</ul>';

    expect(AdvancedRichContentRenderer::make($content)->plugins([TaskListPlugin::make()])->toMarkdown())
        ->toBe("- [x] Shipped\n- [ ] Open");
});

it('leaves an ordinary list item alone', function (): void {
    expect(AdvancedRichContentRenderer::make('<ul><li>One</li><li>Two</li></ul>')->toMarkdown())
        ->toBe("- One\n- Two");
});

it('writes links and emphasis the way markdown spells them', function (): void {
    expect(AdvancedRichContentRenderer::make('<p><a href="https://example.com">Docs</a> and <em>stress</em>.</p>')->toMarkdown())
        ->toBe('[Docs](https://example.com) and *stress*.');
});

it('lets the caller overrule the options it defaults to', function (): void {
    expect(AdvancedRichContentRenderer::make('<h2>Intro</h2>')->toMarkdown(['header_style' => 'setext']))
        ->toBe("Intro\n-----");
});

it('has nothing to write for an empty record', function (): void {
    expect(AdvancedRichContentRenderer::make(null)->toMarkdown())->toBe('');
});

/**
 * A table the way TipTap stores one: every cell holds paragraphs, a header row is a row of
 * `th`, and there is no `thead` to say so.
 *
 * @param  array<int, array<int, string>>  $rows  A cell starting with `#` is a header cell.
 */
function tiptapTable(array $rows): string
{
    $html = '';

    foreach ($rows as $row) {
        $html .= '<tr>';

        foreach ($row as $cell) {
            $html .= str_starts_with($cell, '#')
                ? '<th><p>'.substr($cell, 1).'</p></th>'
                : '<td><p>'.$cell.'</p></td>';
        }

        $html .= '</tr>';
    }

    return '<table><tbody>'.$html.'</tbody></table>';
}

it('writes a table as a table rather than as its cells one under another', function (): void {
    // The converter strips tags it has no spelling for, and out of the box a table is one
    // of them: every cell came out as a paragraph of its own.
    $table = tiptapTable([['#Model', '#Length'], ['SB 30', '3 m'], ['SB 40', '4 m']]);

    expect(AdvancedRichContentRenderer::make('<p>Before</p>'.$table.'<p>After</p>')->toMarkdown())
        ->toBe("Before\n\n| Model | Length |\n|---|---|\n| SB 30 | 3 m |\n| SB 40 | 4 m |\n\nAfter");
});

it('gives a table without a header row an empty one, rather than promoting its first row', function (): void {
    // A Markdown table has to start with a header. Making the first row of data into one
    // would print it bold and centred as a heading it never was.
    expect(AdvancedRichContentRenderer::make(tiptapTable([['a', 'b'], ['c', 'd']]))->toMarkdown())
        ->toBe("|  |  |\n|---|---|\n| a | b |\n| c | d |");
});

it('keeps every cell in its column when cells are merged', function (): void {
    // Markdown cannot merge cells. Left to itself a merged cell is one cell short in its
    // row, and everything to the right of it moves one column left - a number under the
    // wrong heading. An empty cell where the merged one reached keeps the columns straight.
    $table = '<table><tbody>'
        .'<tr><th><p>A</p></th><th><p>B</p></th><th><p>C</p></th></tr>'
        .'<tr><td colspan="2"><p>wide</p></td><td><p>c</p></td></tr>'
        .'<tr><td rowspan="2"><p>tall</p></td><td><p>1</p></td><td><p>2</p></td></tr>'
        .'<tr><td><p>3</p></td><td><p>4</p></td></tr>'
        .'</tbody></table>';

    expect(AdvancedRichContentRenderer::make($table)->toMarkdown())
        ->toBe("| A | B | C |\n|---|---|---|\n| wide |  | c |\n| tall | 1 | 2 |\n|  | 3 | 4 |");
});

it('gives a row as many cells as the widest one, the header included', function (): void {
    // The header decides how many columns there are; a cell beyond it is dropped.
    $table = '<table><tbody>'
        .'<tr><th><p>A</p></th></tr>'
        .'<tr><td><p>1</p></td><td><p>2</p></td></tr>'
        .'</tbody></table>';

    expect(AdvancedRichContentRenderer::make($table)->toMarkdown())
        ->toBe("| A |  |\n|---|---|\n| 1 | 2 |");
});

it('writes a cell on one line and keeps a pipe in it from ending the cell', function (): void {
    // A cell of a Markdown table is one line. Its paragraphs and line breaks become spaces,
    // and a `|` in its text is escaped rather than read as the next column.
    $table = '<table><tbody><tr><th><p>Note</p></th></tr>'
        .'<tr><td><p>3 m | 4 m</p><p>second<br>line</p></td></tr></tbody></table>';

    expect(AdvancedRichContentRenderer::make($table)->toMarkdown())
        ->toBe("| Note |\n|---|\n| 3 m \\| 4 m second line |");
});

it('reads a pipe and a backslash in a cell back as they were', function (): void {
    // Whichever version of the converter escaped the text first: from 5.2 it writes `\|`
    // itself, and escaping that again gave `\\|`, a backslash and a pipe that ends the cell.
    $table = tiptapTable([['#Note'], ['3 m | 4 m'], ['C:\\dir\\|x']]);
    $markdown = AdvancedRichContentRenderer::make($table)->toMarkdown();

    expect(tableRows(AdvancedRichContentRenderer::make()->fromMarkdown($markdown)))
        ->toBe([['tableHeader: Note'], ['tableCell: 3 m | 4 m'], ['tableCell: C:\\dir\\|x']]);
});

it('escapes a pipe the way the caller asks', function (): void {
    $table = tiptapTable([['#a | b']]);

    expect(AdvancedRichContentRenderer::make($table)->toMarkdown(['table_pipe_escape' => '&#124;']))
        ->toBe("| a &#124; b |\n|---|");
});

it('reads its own table back as the table it wrote', function (): void {
    // A header row included or not: the empty one written for a table without a header is
    // not a row the document gains on the way back.
    $renderer = AdvancedRichContentRenderer::make();

    foreach ([tiptapTable([['#Model', '#Length'], ['SB 30', '3 m']]), tiptapTable([['a', 'b'], ['c', 'd']])] as $table) {
        $markdown = AdvancedRichContentRenderer::make($table)->toMarkdown();

        expect(tableRows($renderer->fromMarkdown($markdown)))
            ->toBe(tableRows(AdvancedRichContentRenderer::make()->getEditor()->setContent($table)->getDocument()));
    }
});

/**
 * A document's table as its rows, each cell as its kind and its text - what a reader of the
 * table sees, without the paragraph a cell holds its text in or not.
 *
 * @param  array<string, mixed>  $document
 * @return array<int, array<int, string>>
 */
function tableRows(array $document): array
{
    $text = static function (array $node) use (&$text): string {
        return ($node['text'] ?? '').implode('', array_map($text, $node['content'] ?? []));
    };

    $rows = [];

    foreach ($document['content'][0]['content'] ?? [] as $row) {
        $rows[] = array_map(
            static fn (array $cell): string => $cell['type'].': '.$text($cell),
            $row['content'] ?? [],
        );
    }

    return $rows;
}
