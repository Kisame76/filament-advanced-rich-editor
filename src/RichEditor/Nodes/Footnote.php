<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes;

use DOMElement;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Footnotes;
use Tiptap\Core\Node;
use Tiptap\Utils\HTML;

/**
 * One note: an item of the list at the end, holding paragraphs, carrying the id its marker
 * points at.
 *
 * The id is written twice. `data-id` is what the editor reads back; `id` is what a marker's
 * `href="#fn-…"` lands on, so the link works on a page that has never heard of this package.
 * The link back up to the marker is added on the way out - see `FootnoteLinks` - because a
 * list item cannot hold anything beside its content here.
 */
class Footnote extends Node
{
    /**
     * @var string
     */
    public static $name = 'footnote';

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
     * @return array<string, array<string, mixed>>
     */
    public function addAttributes(): array
    {
        return [
            'id' => [
                'default' => null,
                'parseHTML' => static fn (DOMElement $element): ?string => Footnotes::id($element->getAttribute('data-id')),
                'renderHTML' => static function (object $attributes): array {
                    $id = Footnotes::id($attributes->id ?? null);

                    return ($id === null) ? [] : ['data-id' => $id, 'id' => Footnotes::NOTE_PREFIX.$id];
                },
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parseHTML(): array
    {
        return [
            // Above the list item, which reads every `<li>` otherwise.
            ['tag' => 'li[data-type="footnote"]', 'priority' => 51],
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
            'li',
            HTML::mergeAttributes(
                $this->options['HTMLAttributes'],
                $HTMLAttributes,
                ['class' => 'fi-arte-footnote', 'data-type' => static::$name],
            ),
            0,
        ];
    }
}
