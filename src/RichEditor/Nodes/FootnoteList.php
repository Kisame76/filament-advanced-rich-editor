<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes;

use Tiptap\Core\Node;
use Tiptap\Utils\HTML;

/**
 * The notes, as the numbered list at the end of the document.
 *
 * Stored in the document rather than gathered from somewhere at render time, so the markup
 * is footnotes on any page: an `<ol>` after the text, one item per marker, in the order the
 * markers stand in. The editor keeps it that way - one list, last, nothing in it without a
 * marker - see `footnote.js`.
 */
class FootnoteList extends Node
{
    /**
     * @var string
     */
    public static $name = 'footnotes';

    /**
     * @var string
     */
    public static $group = 'block';

    /**
     * @return array<string, mixed>
     */
    public function addOptions(): array
    {
        return [
            'HTMLAttributes' => [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parseHTML(): array
    {
        return [
            // Above the ordered list, which reads every `<ol>` otherwise.
            ['tag' => 'ol[data-type="footnotes"]', 'priority' => 51],
        ];
    }

    /**
     * @param  object  $node
     * @param  array<string, mixed>  $HTMLAttributes
     * @return array<mixed>
     */
    public function renderHTML($node, $HTMLAttributes = [])
    {
        return [
            'ol',
            HTML::mergeAttributes(
                $this->options['HTMLAttributes'],
                $HTMLAttributes,
                ['class' => 'fi-arte-footnotes', 'data-type' => static::$name],
            ),
            0,
        ];
    }
}
