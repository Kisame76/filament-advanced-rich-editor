<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes;

use DOMElement;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Footnotes;
use Tiptap\Core\Node;
use Tiptap\Utils\HTML;

/**
 * The marker in the text: a raised number that links to its note at the end of the
 * document.
 *
 * An atom holding two attributes - which note it belongs to, and the number it shows - and
 * written out whole, number and link included, so stored markup reads as footnotes on a page
 * that never loads this package: `<sup><a href="#fn-…">1</a></sup>` is what a footnote looks
 * like anywhere. The number is the editor's to keep in order (`footnote.js`); the renderer
 * counts again on the way out, so a document put together by hand cannot print two ones.
 *
 * Its text is drawing, not content. The parser reads the children of every element it maps,
 * so the `<a>` inside comes back as linked text in an atom that holds none - which the
 * editor's schema does not allow. `Footnotes::withoutDrawnContent()` takes it out wherever
 * stored markup is read.
 */
class FootnoteReference extends Node
{
    /**
     * @var string
     */
    public static $name = 'footnoteReference';

    /**
     * @var string
     */
    public static $group = 'inline';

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
                'rendered' => false,
            ],
            'number' => [
                'default' => null,
                'parseHTML' => static fn (DOMElement $element): ?int => Footnotes::number($element->textContent),
                'rendered' => false,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parseHTML(): array
    {
        return [
            // Above the superscript mark, which would otherwise take the element for a raised
            // number and keep the link inside it.
            ['tag' => 'sup[data-type="footnoteReference"]', 'priority' => 51],
        ];
    }

    /**
     * @param  object  $node
     * @param  array<string, mixed>  $HTMLAttributes
     * @return array{content: string}
     */
    public function renderHTML($node, $HTMLAttributes = [])
    {
        $attributes = (array) ($node->attrs ?? []);
        $id = Footnotes::id($attributes['id'] ?? null);
        $number = Footnotes::number($attributes['number'] ?? null);

        $sup = HTML::mergeAttributes(
            $this->options['HTMLAttributes'],
            $HTMLAttributes,
            [
                'class' => 'fi-arte-footnote-ref',
                'data-type' => static::$name,
                'data-id' => $id,
                'id' => ($id !== null) ? Footnotes::REFERENCE_PREFIX.$id : null,
            ],
        );

        $link = HTML::renderAttributes([
            'href' => ($id !== null) ? '#'.Footnotes::NOTE_PREFIX.$id : null,
            'role' => 'doc-noteref',
        ]);

        return ['content' => '<sup'.HTML::renderAttributes($sup)."><a{$link}>".($number ?? '*').'</a></sup>'];
    }
}
