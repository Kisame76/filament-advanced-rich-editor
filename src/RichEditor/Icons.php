<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

/**
 * Every icon this package draws, in one place.
 *
 * Values are strings so the config file survives `config:cache`, and a bare Heroicon name
 * such as `trash` is handed back as the enum case. That distinction is not cosmetic:
 * Filament resolves its enum per size - the mini, filled variant at the size a toolbar
 * button uses - while a written-out `heroicon-o-trash` is always the 24px outline. Passing
 * the enum is therefore what keeps these buttons looking like the ones Filament draws
 * beside them.
 *
 * Anything with a set prefix is passed through untouched: `fi-o-*` (Filament's own),
 * `arte-*` (this package), `lucide-*` once that package is installed, and so on.
 */
class Icons
{
    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            // Toolbar. Outline throughout, so the package's own buttons sit together with
            // Filament's `fi-o-*` ones and with the bundled Lucide drawings, all of which
            // are stroke drawings. A bare `photo` would give Filament's filled variant.
            'headings' => 'fi-o-heading',
            'lists' => 'heroicon-o-list-bullet',
            // The spacing dropdown's trigger keeps this icon: its options are numbers, so
            // there is nothing to swap it for and it is the only thing saying what they
            // measure - lines, and the room between them.
            'line_height' => 'arte-line-spacing',
            // The indent pair. Both drawings carry the same three lines of text with an
            // arrow beside them, pointing the way the block is about to move - which is the
            // one thing that separates the two buttons and the only thing worth drawing.
            'indent' => 'arte-indent-increase',
            'outdent' => 'arte-indent-decrease',
            'task_list' => 'arte-task-list',
            // A term flush with the margin and its description indented under it, twice -
            // which is all a definition list is, drawn.
            'description_list' => 'arte-description-list',
            // Two halves of a sheet with a dashed cut between them: where one page ends and
            // the next begins, which is all the button does.
            'page_break' => 'arte-page-break',
            // Lines of text, a short rule under them and a line under that, with a raised
            // one at the end of the text: a note at the foot of a page and the mark that
            // sends a reader there.
            'footnote' => 'arte-footnote',
            'blockquote' => 'arte-message-square-quote',
            // The callouts. The dropdown's own trigger is the circled i - the sign for the
            // whole family, and the one a reader already reads as "something set apart" -
            // and each kind carries what it is: a lamp for a tip, the triangle every road
            // sign uses for a warning, and a shield for the one that says stop.
            'callouts' => 'heroicon-o-information-circle',
            'callout_note' => 'heroicon-o-information-circle',
            'callout_tip' => 'heroicon-o-light-bulb',
            'callout_warning' => 'heroicon-o-exclamation-triangle',
            'callout_danger' => 'heroicon-o-shield-exclamation',
            'image' => 'heroicon-o-photo',
            // The library button, and the same drawing as the picture button on purpose:
            // they are one door under two names, and a second icon would say otherwise.
            'media_browser' => 'heroicon-o-photo',
            'embed' => 'heroicon-o-film',
            'link_preview' => 'heroicon-o-bookmark-square',
            // A file on this server, which is a different thing from an embed and gets a
            // different sign: the button a player carries, and the note a sound is drawn
            // with everywhere. The film reel stays with the embed, because that is the one
            // that fetches something from somebody else.
            'media_video' => 'heroicon-o-play-circle',
            'media_audio' => 'heroicon-o-musical-note',
            // A document: the clip that has meant "attached" for as long as mail has had
            // attachments, and not a page, which would read as the document being written.
            'media_file' => 'heroicon-o-paper-clip',
            // The date family. The trigger carries the calendar with its days written on
            // it - the sign for "a date" without being either of the two things under it -
            // and the options carry what each one writes: a bare calendar and a clock.
            'date_time' => 'heroicon-o-calendar-days',
            'date_time_date' => 'heroicon-o-calendar',
            'date_time_time' => 'heroicon-o-clock',
            // The colour tools carry the thing they paint, not the instrument: a bare `A`
            // for the letters - the trigger already draws the current colour as a bar
            // under it, so Lucide's baseline would only repeat that stroke - a highlighter
            // for the paint behind them, and a palette for the free choice.
            'text_color' => 'arte-letter-a',
            'text_background' => 'arte-highlighter',
            'color_custom' => 'arte-palette',
            // The overflow menu. Three dots is what a toolbar has always used for "the rest
            // of it", so the trigger says what it is without a label.
            'more' => 'heroicon-o-ellipsis-horizontal',
            // Not a second set of three dots: the two menus have to look as different as
            // they are, or the bar has two doors with the same sign on them.
            'tools_menu' => 'heroicon-o-wrench-screwdriver',
            'source_code' => 'heroicon-o-code-bracket',
            // Word's pilcrow for the characters a page does not draw, and a dashed square for
            // the outline drawn round every block.
            'invisible_characters' => 'arte-pilcrow',
            'block_outlines' => 'arte-square-dashed',
            'focus_mode' => 'heroicon-o-viewfinder-circle',
            'lock' => 'heroicon-o-lock-closed',
            'snippets' => 'heroicon-o-clipboard-document-list',
            'statistics' => 'heroicon-o-chart-bar',
            'preview' => 'heroicon-o-eye',
            // Searching. The magnifier is the button, and the three inside the bar are the
            // chrome around it: two chevrons for the way through the hits and a cross for
            // the way out. The arrow curving back is the replacement, which is one thing
            // becoming another rather than a direction.
            'find' => 'heroicon-o-magnifying-glass',
            'find_previous' => 'heroicon-o-chevron-up',
            'find_next' => 'heroicon-o-chevron-down',
            'find_close' => 'heroicon-o-x-mark',
            // Lucide's own, like the rotations: Heroicons has nothing for replacing, and
            // its circular arrow reads as reload. The grip says the window can be moved.
            'find_replace' => 'arte-replace',
            'find_grip' => 'arte-grip-vertical',

            // The report reads as a list of things to check rather than as a warning,
            // which is what it is: nothing is broken, six questions have been asked.
            'accessibility' => 'heroicon-o-clipboard-document-check',
            'accessibility_grip' => 'arte-grip-vertical',
            'accessibility_close' => 'heroicon-o-x-mark',

            // The grip in the margin, and the plus that starts a block under it. The same
            // drawing as the find window's grip on purpose: both of them say the same thing
            // about the thing they sit on, which is that it can be taken hold of.
            'drag_handle' => 'arte-grip-vertical',
            'drag_handle_insert' => 'heroicon-o-plus',
            'help' => 'heroicon-o-question-mark-circle',
            'emoji' => 'heroicon-o-face-smile',

            // The language a passage is written in, and the way back to the language of the
            // page. The globe with letters on it is the sign for "this is in another one";
            // the cross is the same cross every other clearing control in here uses.
            'language' => 'heroicon-o-language',
            'language_none' => 'heroicon-o-x-mark',

            // The two list panels, each carrying the list it belongs to rather than a
            // wrench: the bubble it sits in has one button, so that button has to say which
            // kind of list is being talked about.
            'list_bullet' => 'heroicon-o-list-bullet',
            'list_ordered' => 'heroicon-o-numbered-list',

            // The special characters picker and its tabs. Drawn icons rather than a
            // representative glyph, for the reason the emoji tabs use them: a row of eight
            // characters reads as things to pick rather than as the chrome around them.
            'characters' => 'heroicon-o-hashtag',
            'characters_close' => 'heroicon-o-x-mark',
            'characters_recent' => 'heroicon-o-clock',
            'characters_punctuation' => 'heroicon-o-chat-bubble-oval-left',
            'characters_currency' => 'heroicon-o-banknotes',
            'characters_math' => 'heroicon-o-calculator',
            'characters_arrows' => 'heroicon-o-arrows-right-left',
            'characters_symbols' => 'heroicon-o-sparkles',
            // The letter this package already draws, put to a second use: the Latin tab is
            // the one holding letters.
            'characters_latin' => 'arte-letter-a',
            // Changing the case. Lucide draws the three as what they produce - Aa, AB, ab -
            // which is the one set of drawings that tells them apart without a tooltip. The
            // dropdown's trigger is the mixed one, because that is the family's sign.
            'format_brush' => 'heroicon-o-paint-brush',
            'text_case' => 'arte-case-sensitive',
            'text_case_sentence' => 'arte-case-sensitive',
            'text_case_upper' => 'arte-case-upper',
            'text_case_lower' => 'arte-case-lower',
            'characters_greek' => 'heroicon-o-academic-cap',
            // The emoji picker's tabs. Drawn icons, not emoji: nine coloured faces in a row
            // read as things to pick rather than as the chrome around them.
            'emoji_recent' => 'heroicon-o-clock',
            'emoji_smileys' => 'heroicon-o-face-smile',
            'emoji_nature' => 'heroicon-o-bug-ant',
            'emoji_food' => 'heroicon-o-cake',
            'emoji_activities' => 'heroicon-o-trophy',
            'emoji_travel' => 'heroicon-o-globe-americas',
            'emoji_objects' => 'heroicon-o-light-bulb',
            'emoji_symbols' => 'heroicon-o-hashtag',
            'emoji_flags' => 'heroicon-o-flag',
            'emoji_close' => 'heroicon-o-x-mark',
            // A pilcrow with the direction the text runs in. The alignment icons say where
            // a line sits in its box, which is a different question and already has a
            // dropdown of its own.
            'direction_ltr' => 'arte-pilcrow-right',
            'direction_rtl' => 'arte-pilcrow-left',
            'fullscreen_enter' => 'heroicon-o-arrows-pointing-out',
            'fullscreen_exit' => 'heroicon-o-arrows-pointing-in',

            // Image toolbar. The two rotations are Lucide's as well - Heroicons has no
            // rotation icon, and its arrows read as undo and redo.
            'image_rotate_left' => 'arte-rotate-ccw',
            'image_rotate_right' => 'arte-rotate-cw',
            // The two float sides are drawn for this package: an icon for "the text runs
            // past this" has to show both the picture and the text, and neither Heroicons
            // nor Lucide has one that does.
            'image_float_left' => 'arte-image-left',
            'image_float_center' => 'arte-image-center',
            'image_float_right' => 'arte-image-right',
            // An eye with a line through it: the picture is there, and there is nothing
            // in it to be told about.
            'image_decorative' => 'heroicon-o-eye-slash',
            'image_link' => 'heroicon-o-link',
            // Lucide's crop marks, which is what the editor behind it opens on.
            'image_edit' => 'arte-crop',
            'image_alt' => 'heroicon-o-chat-bubble-bottom-center-text',
            'image_size' => 'heroicon-o-arrows-pointing-out',
            'image_replace' => 'heroicon-o-arrow-path',
            'image_download' => 'heroicon-o-arrow-down-tray',
            'image_delete' => 'heroicon-o-trash',
            'image_locked' => 'heroicon-o-lock-closed',
            'image_unlocked' => 'heroicon-o-lock-open',

            // The bars over a selected card, film and embed: the arrows every file manager
            // uses for swapping one file for another, and the tray and the bin the picture
            // bar already uses - one drawing per action, whatever it acts on.
            'file_replace' => 'heroicon-o-arrow-path',
            'file_open' => 'heroicon-o-arrow-top-right-on-square',
            'file_download' => 'heroicon-o-arrow-down-tray',
            'file_delete' => 'heroicon-o-trash',
            'media_replace' => 'heroicon-o-arrow-path',
            'media_download' => 'heroicon-o-arrow-down-tray',
            'media_delete' => 'heroicon-o-trash',
            'embed_replace' => 'heroicon-o-arrow-path',
            'embed_delete' => 'heroicon-o-trash',
            'link_preview_edit' => 'heroicon-o-pencil-square',
            'link_preview_delete' => 'heroicon-o-trash',
        ];
    }

    public static function get(string $key): string|BackedEnum
    {
        $name = config('filament-advanced-rich-editor.icons.'.$key);

        if (blank($name)) {
            $name = static::defaults()[$key] ?? throw new InvalidArgumentException(
                "There is no icon named [{$key}] in the advanced rich editor.",
            );
        }

        // A bare Heroicon name becomes the enum, so Filament picks the variant that matches
        // the size it is drawn at. Everything else is a name from some other set.
        return Heroicon::tryFrom((string) $name) ?? (string) $name;
    }
}
