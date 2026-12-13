<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor;

use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\TipTapExtensions\Anchor;
use ReflectionException;
use ReflectionProperty;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * The `id` this package's anchors need, let back through the application's sanitiser for
 * this package's own render and nothing else.
 *
 * Filament 5.12.5 drops every `id` while sanitising: rendered content shares the page with
 * Filament and Livewire, and an `id` from it can collide with one the page relies on. That
 * also takes every anchor this package writes - a heading's, a footnote's and its marker's,
 * the one the link dialog sets - and with them every link into the page, the table of
 * contents included.
 *
 * So the ids come back, narrowly. In the renderer's own pass, not the application's: a field
 * that renders HTML a user typed keeps Filament's protection. On the elements those anchors
 * sit on, and no other. And only with a value that is a usable fragment, which is the same
 * check the anchors were written with.
 */
class AnchorIdSanitizer implements AttributeSanitizerInterface
{
    /**
     * Headings (`Anchor`), links (`Link`), a footnote's marker (`FootnoteReference`) and the
     * note it leads to (`Footnote`).
     *
     * @var array<int, string>
     */
    public const ELEMENTS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'sup', 'li'];

    /**
     * Sanitises a render the way the application does, with the anchors kept.
     *
     * Falls back to the application's sanitiser untouched where the project turned this off,
     * and where the sanitiser is not Symfony's: one the application wrote itself has no config
     * to widen, and going round it would be going round whatever it is there to enforce.
     */
    public static function sanitize(string $html): string
    {
        $config = config('filament-advanced-rich-editor.anchors.sanitizer', true)
            ? static::configOf(app(HtmlSanitizerInterface::class))
            : null;

        if (! ($config instanceof HtmlSanitizerConfig)) {
            return Str::sanitizeHtml($html);
        }

        return (new HtmlSanitizer(static::widen($config)))->sanitize($html);
    }

    /**
     * Adds `id` to the elements that carry an anchor, where the config allows the element.
     *
     * Element by element rather than with `allowAttribute()`, which also takes the attribute
     * off every element it is not named for: an application that allows `id` everywhere would
     * lose it on the ones this package does not write.
     */
    public static function widen(HtmlSanitizerConfig $config): HtmlSanitizerConfig
    {
        $allowed = $config->getAllowedElements();

        foreach (static::ELEMENTS as $element) {
            if (! isset($allowed[$element])) {
                continue;
            }

            $config = $config->allowElement($element, [...array_keys($allowed[$element]), 'id']);
        }

        return $config->withAttributeSanitizer(new self);
    }

    /**
     * The config the application's sanitiser was built with.
     *
     * Read off the sanitiser rather than resolved from the container: an application that
     * built its sanitiser by hand would otherwise be widened from a config it never used.
     */
    protected static function configOf(HtmlSanitizerInterface $sanitizer): ?HtmlSanitizerConfig
    {
        if (! ($sanitizer instanceof HtmlSanitizer)) {
            return null;
        }

        // A Symfony release that renames the property leaves the application's sanitiser in
        // charge, ids and all, rather than failing the page.
        try {
            $config = (new ReflectionProperty(HtmlSanitizer::class, 'config'))->getValue($sanitizer);
        } catch (ReflectionException) {
            return null;
        }

        return ($config instanceof HtmlSanitizerConfig) ? $config : null;
    }

    public function getSupportedElements(): ?array
    {
        return static::ELEMENTS;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['id'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return Anchor::normalise($value);
    }
}
