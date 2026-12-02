<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Markdown;

use League\HTMLToMarkdown\Configuration;
use League\HTMLToMarkdown\ConfigurationAwareInterface;
use League\HTMLToMarkdown\Converter\ConverterInterface;
use League\HTMLToMarkdown\ElementInterface;
use League\HTMLToMarkdown\PreConverterInterface;

/**
 * Teaches the Markdown converter what a table is.
 *
 * Out of the box the converter has no spelling for one and strips the tags, so every cell
 * came out as a paragraph of its own - a price list as a column of loose words. This writes
 * the pipe table GitHub-flavoured Markdown reads, which is the one `fromMarkdown()` reads
 * back:
 *
 * ```
 * | Model | Length |
 * |---|---|
 * | SB 30 | 3 m |
 * ```
 *
 * The rule goes under the first row, which `TableGrid` has made the header by then; a cell is
 * one line, so its paragraphs and line breaks become spaces; and a `|` in a cell's text is
 * escaped so it does not end the cell - `\|` unless the caller set `table_pipe_escape`, the
 * option `league/html-to-markdown`'s own table converter reads.
 *
 * Its own rather than the library's because that one remembers whether it has drawn the rule
 * in a flag every table shares, so a table in a cell of another switches the outer one's
 * rule back on; and it has every cell keep the paragraph breaks it came with as a run of
 * spaces.
 */
class TableConverter implements ConfigurationAwareInterface, ConverterInterface, PreConverterInterface
{
    protected const SECTIONS = ['thead', 'tbody', 'tfoot'];

    protected const CELLS = ['th', 'td'];

    protected ?Configuration $config = null;

    /**
     * How many columns each table being converted has, the innermost last.
     *
     * Counted before a table's rows are converted, because the converter replaces every
     * element it is done with by its Markdown: by the time the table itself is converted,
     * nothing in it is a cell any more. A stack because a table can sit in a cell of
     * another, and the inner one is started and finished while the outer one is open.
     *
     * @var array<int, int>
     */
    protected array $columns = [];

    public function setConfig(Configuration $config): void
    {
        $this->config = $config;
    }

    public function preConvert(ElementInterface $element): void
    {
        // The whitespace between rows and between cells is the markup's indentation, not
        // text - written out, it would sit between the pipes.
        if (in_array($element->getTagName(), self::CELLS, true)) {
            return;
        }

        if ($element->getTagName() === 'table') {
            $this->columns[] = $this->widthOf($element);
        }

        foreach ($element->getChildren() as $child) {
            if ($child->isText()) {
                $child->setFinalMarkdown('');
            }
        }
    }

    public function convert(ElementInterface $element): string
    {
        // The children arrive converted already, so the value is Markdown, marks and all.
        $value = $element->getValue();

        return match ($element->getTagName()) {
            'th', 'td' => '| '.$this->cell($value).' ',
            'tr' => $value."|\n",
            'table' => $this->table($value, (int) array_pop($this->columns)),
            'colgroup', 'col' => '',
            default => $value,
        };
    }

    /**
     * A cell on one line, with no pipe in it that could be read as the next one.
     *
     * Every pipe is escaped exactly once, whether or not the text converter escaped it first:
     * `league/html-to-markdown` writes `\|` for one in text from 5.2 on and leaves it alone
     * before that, and escaping the escaped one again gives `\\|` - a backslash, and a pipe
     * that ends the cell. So the backslash in front of a pipe is taken as its escape when it
     * is an odd one out, and kept when it belongs to a pair, which is a backslash the text
     * really holds.
     */
    protected function cell(string $value): string
    {
        $line = trim((string) preg_replace('/\s*\n\s*/', ' ', $value));
        $escape = $this->pipe();

        return (string) preg_replace_callback(
            '/(?<!\\\\)(\\\\*)\|/',
            static fn (array $match): string => substr($match[1], 0, strlen($match[1]) - (strlen($match[1]) % 2)).$escape,
            $line,
        );
    }

    protected function pipe(): string
    {
        $escape = $this->config?->getOption('table_pipe_escape');

        return is_string($escape) ? $escape : '\|';
    }

    /**
     * The rows, with the rule under the first.
     *
     * The first line is the first row: a cell is on one line by now, a table in a cell
     * included.
     */
    protected function table(string $rows, int $columns): string
    {
        $end = strpos($rows, "\n");

        if (($end === false) || ($columns === 0)) {
            return $rows."\n";
        }

        $rule = '|'.implode('|', array_fill(0, $columns, '---'))."|\n";

        // A block like a paragraph: the last row ends its line, this ends the block.
        return substr($rows, 0, $end + 1).$rule.substr($rows, $end + 1)."\n";
    }

    /**
     * The cells of the table's longest row, its own rows only.
     */
    protected function widthOf(ElementInterface $table): int
    {
        $width = 0;

        foreach ($table->getChildren() as $child) {
            $rows = in_array($child->getTagName(), self::SECTIONS, true) ? $child->getChildren() : [$child];

            foreach ($rows as $row) {
                if ($row->getTagName() !== 'tr') {
                    continue;
                }

                $width = max($width, count(array_filter(
                    $row->getChildren(),
                    static fn (ElementInterface $cell): bool => in_array($cell->getTagName(), self::CELLS, true),
                )));
            }
        }

        return $width;
    }

    /**
     * @return array<int, string>
     */
    public function getSupportedTags(): array
    {
        return ['table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'colgroup', 'col'];
    }
}
