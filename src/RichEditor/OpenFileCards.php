<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\FileTypes;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes\FileCard;

/**
 * Document cards on a page that open the file rather than save it.
 *
 * A card is one `<a download>`, and `download` is the whole reason it saves: a pdf the server
 * would happily show is put in the downloads folder instead. Where the browser can show the
 * file, this makes the card two links side by side in one frame - the card itself, which
 * opens the file in a new tab, and a small button beside it that still saves it under the
 * card's name. Two siblings and never one inside the other, because a link inside a link is
 * markup no browser agrees on.
 *
 * **Only the page.** This runs on what `toHtml()` already sanitised, at the very end, and on
 * nothing else: a save stores the card as it always did, the parser reads it as it always
 * did, and the Markdown and both exports never see the result. A card stored before this
 * existed opens the day the option is turned on. The parser still knows the opened shape -
 * see `FileCard::parseHTML()` - because a page can be copied and pasted back into an editor.
 *
 * **After the sanitiser, deliberately.** An `aria-label`, a drawn icon and `download` on a
 * project that turned `link.sanitizer` off are all things the sanitiser takes off a link.
 * None of it comes from the document: every value is read off a card that already came
 * through, and is escaped again on the way out.
 *
 * **The address decides.** Whether a card opens is asked of the ending its address has, never
 * of the name on it - the name is text a writer can set to anything, and what the browser is
 * sent is whatever the address serves.
 *
 * **The preview is for this application's files.** It loads the file the moment a pointer
 * rests on the card, without a click, so it is only offered for a card that carries an
 * attachment id, points at a path on this site, or at a host the project named in
 * `file_cards.hosts`. A file on somebody else's server opens when it is clicked and not
 * before.
 */
class OpenFileCards
{
    /**
     * The frame around both links: the card's own border and corners, without its padding,
     * which moves into the link so the whole card is something to click.
     */
    public const WRAPPER_STYLE = 'box-sizing: border-box; display: inline-flex; align-items: center; vertical-align: top; max-width: 100%; margin: 0.25rem 0.5rem 0.25rem 0; border: 1px solid rgba(113, 113, 122, 0.25); border-radius: 0.5rem; color: inherit;';

    /**
     * The card, as the link that opens it. The padding is the card's, short on the right where
     * the button takes over, so the card is no wider than its contents and the button.
     */
    public const OPEN_STYLE = 'box-sizing: border-box; display: inline-flex; align-items: center; gap: 0.75rem; min-width: 0; margin: 0; padding: 0.75rem 0.5rem 0.75rem 0.75rem; border-radius: 0.5rem; color: inherit; text-decoration: none;';

    public const DOWNLOAD_STYLE = 'flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; margin: 0 0.5rem 0 0; border-radius: 0.375rem; color: inherit; text-decoration: none;';

    /**
     * Read out, never drawn: that the card leaves the page. The usual visually-hidden rules,
     * inline because the page the card lands on may have no class for them.
     */
    public const HINT_STYLE = 'position: absolute; width: 1px; height: 1px; margin: -1px; padding: 0; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;';

    /**
     * Heroicons' `arrow-down-tray`, the drawing the editor's own Download button uses. Drawn
     * here rather than resolved through Blade Icons: the page this lands on may not be
     * Filament's, and the icon has to come with the card.
     */
    public const DOWNLOAD_ICON = '<svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width: 1.25rem; height: 1.25rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>';

    /**
     * A card as `FileCard::renderHTML()` writes it: an `<a>` carrying the class among its
     * classes. The sanitiser encodes `>` inside a value, so `[^>]*` cannot stop early, and a
     * card holds spans only, so the first `</a>` is its own.
     */
    protected const CARD = '#<a\b(?=[^>]*\sclass="(?:[^"]*\s)?fi-arte-file(?:\s[^"]*)?")[^>]*>.*?</a>#s';

    /**
     * @param  array<int, string>  $types  the endings that open rather than save
     * @param  array<int, string>  $hosts  hosts whose files may be previewed
     */
    public function __construct(
        protected array $types = ['pdf'],
        protected bool $preview = true,
        protected array $hosts = [],
    ) {}

    public function apply(string $html): string
    {
        if ($this->types === [] || ! str_contains($html, 'fi-arte-file')) {
            return $html;
        }

        return preg_replace_callback(
            static::CARD,
            fn (array $match): string => $this->open($match[0]) ?? $match[0],
            $html,
        ) ?? $html;
    }

    /**
     * The hosts a preview may load from: the application's own, as `app.url` and the request
     * name it, and whatever the project added - the bucket or the CDN its disks hand out
     * addresses on.
     *
     * @return array<int, string>
     */
    public static function ownHosts(): array
    {
        $hosts = [parse_url((string) config('app.url'), PHP_URL_HOST)];

        if (app()->bound('request')) {
            $hosts[] = request()->getHost();
        }

        $configured = config('filament-advanced-rich-editor.file_cards.hosts', []);

        foreach (is_array($configured) ? $configured : [] as $host) {
            $hosts[] = $host;
        }

        $hosts = array_values(array_unique(array_filter(array_map(
            static fn (mixed $host): string => is_string($host) ? Str::lower(trim($host)) : '',
            $hosts,
        ))));

        sort($hosts);

        return $hosts;
    }

    /**
     * The opened card, or null where this one stays a download.
     */
    protected function open(string $card): ?string
    {
        $link = static::linkIn($card);

        if (! $link instanceof DOMElement || $link->getAttribute('data-type') !== 'file') {
            return null;
        }

        $href = MediaUrl::src($link->getAttribute('href'));

        if ($href === null || ! in_array(FileTypes::extensionOf($href), $this->types, strict: true)) {
            return null;
        }

        $name = FileCard::filename(FileCard::name($link), $href);
        $id = trim($link->getAttribute('data-id'));

        $inside = '';

        foreach ($link->childNodes as $child) {
            $inside .= $link->ownerDocument?->saveHTML($child) ?: '';
        }

        $preview = ($this->preview && $this->isOwn($href, $id !== ''))
            ? ' data-arte-file-preview="'.static::escape(__('filament-advanced-rich-editor::advanced-rich-editor.file_card.preview', ['name' => $name])).'"'
            : '';

        return '<span class="fi-arte-file fi-arte-file-openable" data-type="file"'
            .($id !== '' ? ' data-id="'.static::escape($id).'"' : '')
            .' style="'.static::WRAPPER_STYLE.'">'
            .'<a class="fi-arte-file-open" href="'.static::escape($href).'" target="_blank" rel="noopener noreferrer"'.$preview
            .' style="'.static::OPEN_STYLE.'">'
            .$inside
            .'<span class="fi-arte-file-hint" style="'.static::HINT_STYLE.'"> '
            .static::escape(__('filament-advanced-rich-editor::advanced-rich-editor.file_card.new_tab'))
            .'</span></a>'
            .'<a class="fi-arte-file-download" href="'.static::escape($href).'" download="'.static::escape($name).'"'
            .' aria-label="'.static::escape(__('filament-advanced-rich-editor::advanced-rich-editor.file_card.download', ['name' => $name])).'"'
            .' title="'.static::escape(__('filament-advanced-rich-editor::advanced-rich-editor.file_card.download_title')).'"'
            .' style="'.static::DOWNLOAD_STYLE.'">'
            .static::DOWNLOAD_ICON
            .'</a></span>';
    }

    /**
     * Whether a preview may load the file: a path on this site, one of the hosts above, or a
     * card carrying an attachment id - a file this application stored, wherever its disk keeps
     * it.
     */
    protected function isOwn(string $href, bool $hasId): bool
    {
        if ($hasId) {
            return true;
        }

        // Protocol-relative is another host's, written short.
        if (str_starts_with($href, '//')) {
            return false;
        }

        $host = parse_url($href, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return true;
        }

        return in_array(Str::lower($host), $this->hosts, strict: true);
    }

    protected static function linkIn(string $card): ?DOMElement
    {
        $document = new DOMDocument;

        $loaded = @$document->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$card.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        if (! $loaded) {
            return null;
        }

        $link = $document->getElementsByTagName('a')->item(0);

        return $link instanceof DOMElement ? $link : null;
    }

    protected static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
