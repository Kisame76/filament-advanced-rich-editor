<?php

declare(strict_types=1);

return [
    'slash' => [
        'groups' => [
            'style' => 'Style',
            'insert' => 'Insert',
        ],
        'empty' => 'No matching command',
        'aliases' => [
            'paragraph' => 'text, body',
            'h1' => 'title, heading 1',
            'h2' => 'heading 2, subtitle',
            'h3' => 'heading 3',
            'h4' => 'heading 4',
            'h5' => 'heading 5',
            'h6' => 'heading 6',
            'bulletList' => 'ul, bullets, unordered',
            'orderedList' => 'ol, numbered',
            'taskList' => 'todo, checkbox, checklist',
            'descriptionList' => 'dl, glossary, definitions, terms, dictionary',
            'pageBreak' => 'pagebreak, new page, break, print, pdf',
            'footnote' => 'fn, note, footnote, endnote, reference, citation',
            'blockquote' => 'quote, citation',
            'calloutNote' => 'note, info, infobox, callout, admonition',
            'calloutTip' => 'tip, hint, suggestion, callout',
            'calloutWarning' => 'warning, caution, attention, callout',
            'calloutDanger' => 'danger, error, critical, callout',
            'codeBlock' => 'code, pre, snippet',
            'horizontalRule' => 'hr, divider, separator, rule',
            'details' => 'accordion, collapse, toggle',
            'embed' => 'video, youtube, vimeo, iframe, media, spotify, tiktok, loom, codepen, maps',
            'linkPreview' => 'bookmark, card, preview, link, url, website',
            'video' => 'mp4, webm, movie, clip, player, media',
            'audio' => 'mp3, sound, music, podcast, player, media',
            'file' => 'document, pdf, attachment, download, word, excel, zip',
            'image' => 'img, picture, photo',
            'table' => 'grid, rows, columns',
            'attachFiles' => 'upload, image upload',
            'emoji' => 'smiley, icon',
            'characters' => 'symbol, special character, dash, arrow, currency, accent',
            'insertDate' => 'date, today, day',
            'insertTime' => 'time, clock, now, hour',
            'insertDateTime' => 'date and time, timestamp, now',
            'customBlocks' => 'block, component',
            'mergeTags' => 'tag, variable, placeholder',
        ],
    ],
    /*
     * The kinds of callout. The key is the variant's own name, so a project that adds one
     * translates it by adding a key here; one without a translation is titled from its
     * name.
     */
    'callouts' => [
        'note' => 'Note',
        'tip' => 'Tip',
        'warning' => 'Warning',
        'danger' => 'Danger',
    ],
    'tools' => [
        'image' => 'Image',
        // The library button. Named for the library rather than for pictures, because that
        // is what it opens onto and what it will hold more of.
        'media_browser' => 'Media',
        'link' => [
            'target' => [
                'label' => 'Opens in',
                'self' => 'Same window',
                'blank' => 'New window',
                'parent' => 'Parent frame',
                'top' => 'Top frame',
            ],
            'rel' => [
                'label' => 'Relationship (rel)',
                'new_tab_hint' => 'A link opening in a new window is given noopener and noreferrer automatically.',
                'other' => 'Other rel values',
            ],
            'referrerpolicy' => 'Referrer policy',
            'hreflang' => 'Language of the linked page',
            'id' => 'Anchor',
            'internal' => [
                'label' => 'Link to a record',
                'hint' => 'Picking one fills the URL below, which is what the link stores.',
            ],
            'check' => [
                'answers' => 'This address answers :status.',
                'no_host' => 'There is no host called :host.',
                'silent' => 'This address did not answer.',
            ],
        ],
        'code_block' => [
            'plain' => 'Plain text',
        ],
        'embed' => [
            'label' => 'Embed',
            'heading' => 'Embed from another site',
            'url' => 'Link',
            'url_hint' => 'Paste the link from the address bar or the share button — for a map, its embed code. A timestamp in a video link is kept.',
            'title' => 'Title',
            'title_hint' => 'Read out by a screen reader instead of "frame".',
            'ratio' => 'Aspect ratio',
            'unsupported' => 'That link is not one this editor can embed.',
            'providers' => [
                'youtube' => 'YouTube',
                'vimeo' => 'Vimeo',
                'spotify' => 'Spotify',
                'loom' => 'Loom',
                'codepen' => 'CodePen',
                'tiktok' => 'TikTok',
                'google_maps' => 'Google Maps',
            ],
            // The bar over a selected embed.
            'replace' => 'Replace embed',
            'delete' => 'Remove',
        ],
        'link_preview' => [
            'label' => 'Link card',
            'heading' => 'Show a link as a card',
            'url' => 'Link',
            'url_hint' => 'The page is read once, as you leave this field: its title, a line about it and the site it is on. Everything below can be corrected.',
            'title' => 'Title',
            'description' => 'Description',
            'site' => 'Site',
            'unreadable' => 'This page could not be read. Fill in the card yourself.',
            'not_a_page' => 'Only a web address starting with http:// or https:// can be a card.',
            'edit' => 'Edit card',
            'delete' => 'Remove',
        ],
        /*
         * A file on this server rather than one somebody else hosts. The two buttons open
         * this one dialog, so the strings are shared and `kinds` names both of them.
         */
        'media' => [
            'label' => 'Video or audio',
            'heading' => 'Video or audio from your server',
            'src' => 'Address',
            'src_hint' => 'A path on this server, such as /storage/clips/talk.mp4, or a full https link.',
            'kind' => 'Kind',
            'kinds' => [
                'video' => 'Video file',
                'audio' => 'Audio file',
            ],
            'poster' => 'Poster image',
            'poster_hint' => 'Shown before anyone presses play. Without one the video is a black rectangle.',
            'title' => 'Title',
            'title_hint' => 'Read out instead of the file name by a screen reader.',
            'preload' => 'Load ahead',
            'preload_hint' => 'How much a browser fetches before play is pressed.',
            'preloads' => [
                'none' => 'Nothing',
                'metadata' => 'Length and size only',
                'auto' => 'As much as the browser likes',
            ],
            'loop' => 'Play again when it ends',
            'unsupported' => 'That address is not one a browser will play a file from.',
            // The bar over a selected film or sound.
            'replace' => 'Replace file',
            'download' => 'Download file',
            'delete' => 'Remove',
        ],
        /*
         * A document in the text, drawn as a card: the button that opens the browser on the
         * documents, and the bar over a card that is selected.
         */
        'file' => [
            'label' => 'File',
            'replace' => 'Replace file',
            'open' => 'Open file',
            'download' => 'Download file',
            'delete' => 'Remove',
        ],
        'format_brush' => [
            'label' => 'Format brush',
            'once' => 'Armed for one stroke',
            'sticky' => 'Armed until you switch it off',
        ],

        'task_list' => 'Task list',

        'description_list' => 'Definition list',

        'page_break' => 'Page break',
        'footnote' => 'Footnote',

        'callouts' => 'Callout',
        'language' => 'Language',
        'language_none' => 'Page language',
        'list_properties' => [
            'bullet' => 'List properties',
            'ordered' => 'List properties',
            'marker' => 'Marker',
            'marker_default' => 'Default',
            'start' => 'Start at',
            'reversed' => 'Count backwards',
            'markers' => [
                // Named by an example rather than by a name: "a, b, c" says what the
                // choice does and "Lower alpha" says what somebody called it.
                'ordered' => [
                    '1' => '1, 2, 3',
                    'a' => 'a, b, c',
                    'A' => 'A, B, C',
                    'i' => 'i, ii, iii',
                    'I' => 'I, II, III',
                ],
                'bullet' => [
                    'disc' => 'Disc',
                    'circle' => 'Circle',
                    'square' => 'Square',
                ],
            ],
        ],
        'characters' => [
            'label' => 'Special character',
            'search' => 'Search characters...',
            'empty' => 'No matching character',
            'empty_recent' => 'Characters you pick appear here.',
            'close' => 'Close',
            'groups' => [
                'recent' => 'Recent',
                'punctuation' => 'Punctuation',
                'currency' => 'Currency',
                'math' => 'Mathematics',
                'arrows' => 'Arrows',
                'symbols' => 'Symbols',
                'latin' => 'Latin letters',
                'greek' => 'Greek letters',
            ],
        ],
        'heading_level' => 'Heading :level',
        'styles' => 'Style',
        'styles_clear' => 'None',
        'font_family' => 'Font',
        'font_family_clear' => 'Default',
        'font_size' => [
            'label' => 'Font size',
            'custom' => 'Custom size',
            'default' => 'Default',
        ],
        'alignment' => 'Alignment',
        'line_height' => [
            'label' => 'Line spacing',
            'single' => 'Single (1.0)',
            'double' => 'Double (2.0)',
            'value' => ':value',
        ],
        /*
         * The date tools. The key is the configured format's own key, so a project that
         * adds a fourth format translates it by adding a key here; one without a
         * translation is labelled with the format itself, rendered as it will read.
         */
        'date_time' => [
            'label' => 'Date and time',
            // The configured keys live under their own key rather than beside 'label', so a
            // format keyed `label` cannot resolve to the dropdown's own text.
            'formats' => [
                'date' => 'Date',
                'time' => 'Time',
                'date_time' => 'Date and time',
            ],
        ],
        'text_case' => [
            'label' => 'Change case',
            // Each one is set in the case it applies, so the list says what it does without
            // three icons that would all have to mean "the letter A, but differently".
            'sentence' => 'Sentence case',
            'lower' => 'lower case',
            'upper' => 'UPPER CASE',
        ],
        'align' => [
            'start' => 'Left',
            'center' => 'Center',
            'end' => 'Right',
            'justify' => 'Justify',
        ],
        'image_lock' => [
            'locked' => 'Aspect ratio locked',
            'unlocked' => 'Aspect ratio unlocked',
        ],
        'paragraph' => 'Paragraph',
        'text_color' => 'Text colour',
        'text_background' => 'Text background',
        'color_clear' => 'No colour',
        'color_custom' => 'Pick a colour',
        'fullscreen' => [
            'enter' => 'Fullscreen',
            'exit' => 'Leave fullscreen',
        ],
        'image_replace' => 'Replace image',
        'image_edit' => [
            'label' => 'Edit image',
            'apply' => 'Apply',
            'hint' => 'Use the pencil on the picture to crop, turn or flip it. The original file is kept.',
        ],
        'image_download' => 'Download image',
        'image_delete' => 'Delete image',
        'image_float_left' => 'Float left',
        'image_float_right' => 'Float right',
        'image_float_center' => 'Centre',
        'image_decorative' => 'Decorative image',

        'image_link' => [
            'label' => 'Link image',
            'heading' => 'Where this picture points',
            'href' => 'Address',
            'href_help' => 'A full address, or one inside this site such as /articles/7. Leave empty to remove the link.',
            'new_tab' => 'Open in a new tab',
        ],
        'image_rotate_left' => 'Rotate left',
        'image_rotate_right' => 'Rotate right',
        'media_library' => [
            'label' => 'Image',
            'heading' => 'Insert from the library',
            'search' => 'Search files...',
            'empty_record' => 'Nothing on this record yet. Upload a file to start.',
            'empty_library' => 'The library is empty. Upload a file to start it.',
            'empty_search' => 'Nothing matches that.',
            'up' => 'Up one folder',
            'pending' => 'Not saved yet',
            'upload' => 'Upload',
            'view_grid' => 'Tiles',
            'view_list' => 'List',
            'filter' => 'Filter',
            'from_url' => 'From a link',
            'from_url_heading' => 'Add from a link',
            'from_url_label' => 'Link',
            'from_url_hint' => 'A link from YouTube, Vimeo, Spotify or another service this editor embeds is added to your library and can be used again. Any other address — a file on somebody else\'s server — is inserted as it is, a document as a card, and not stored here.',
            'from_url_hint_files' => 'A file somebody else hosts. It is inserted as it is, a document as a card, and nothing is added to your library.',
            'from_url_no_embeds' => 'Embeds from other sites are switched off for this field.',
            'all_types' => 'All types',
            'all_kinds' => 'All',
            'kinds' => [
                'image' => 'Pictures',
                'video' => 'Video',
                'audio' => 'Audio',
                'file' => 'Files',
                'embed' => 'Embeds',
            ],
            'sort' => 'Sort',
            'previous' => 'Previous page',
            'next' => 'Next page',
            'nothing_selected' => 'Pick a file to see its details.',
            // Put in front of the names of the uploads the browser refused.
            'rejected' => 'Not accepted here:',
            'dismiss' => 'Dismiss',
            'alt' => 'Alt text',
            'title' => 'Title',
            'saved' => 'Saved',
            'download' => 'Download',
            'play' => 'Play it here',
            'delete' => 'Delete',
            'deleting' => 'Deleting…',
            // The confirmation is Filament's own dialog: a heading naming the file, and under it
            // what follows from it. `:name` is filled in by the browser.
            'delete_heading' => 'Delete “:name” for good?',
            'confirm_delete' => 'Anything still pointing at it will break.',
            // A library shared across records: what breaks is not on this screen.
            'confirm_delete_shared' => 'It may be in other documents too, and they will lose it.',
            // A new file in the selected one's place, under the same id. `:from` and `:to` are
            // filled in by the browser, which is where both names are known.
            'replace' => 'Replace',
            'replacing' => 'Uploading…',
            'replace_heading' => 'Replace “:from” with “:to”?',
            'confirm_replace' => 'Every document using it will show the new file.',
            'replace_refused' => '“:name” cannot take its place. It takes: :accept',
            'replace_failed' => 'The file could not be replaced.',
            // How an entry using a file is named in the question before deleting or replacing it.
            'usage_entry' => ':model #:key “:title”',
            'usage_entry_untitled' => ':model #:key',
            'usage_more' => '+:count more',
            // Where the file is used in entries the server found. They are changed too: a
            // deleted file is taken out of them, a replaced one shown in its place.
            'confirm_delete_used' => 'It is used in :count entries (:entries) and will be taken out of them as well.',
            'confirm_delete_used_one' => 'It is used in one entry (:entries) and will be taken out of it as well.',
            'confirm_replace_used' => 'It is used in :count entries (:entries), which will show the new file.',
            'confirm_replace_used_one' => 'It is used in one entry (:entries), which will show the new file.',
            'deleted_from' => 'Deleted, and taken out of :count entries.',
            'deleted_from_one' => 'Deleted, and taken out of one entry.',
            'replaced_in' => 'Replaced, and updated in :count entries.',
            'replaced_in_one' => 'Replaced, and updated in one entry.',
            // An upload the library already held, let go of in favour of the file that is there.
            // `:name` is what it was uploaded as, `:existing` what the library keeps it as.
            'already_in_library' => '“:name” is already in the library as “:existing”, so that file is selected.',
            'copy_url' => 'Copy link',
            'copied' => 'Copied',
            'drop' => 'Drop to upload',
            'items' => 'items',
            'sorts' => [
                'newest' => 'Newest first',
                'oldest' => 'Oldest first',
                'name' => 'Name',
                'largest' => 'Largest first',
                'smallest' => 'Smallest first',
            ],
            'details' => [
                'name' => 'Name',
                'size' => 'Size',
                'dimensions' => 'Dimensions',
                'type' => 'Type',
                'modified' => 'Modified',
            ],
        ],
        'image_alt' => [
            'label' => 'Text',
            'alt' => 'Alt text',
            'hint' => 'Stands in for the picture where it cannot be seen. Leave empty to remove it.',
            'caption' => 'Caption',
            'caption_hint' => 'Printed under the picture. Only for a picture on a line of its own.',
        ],
        'image_size' => [
            'label' => 'Size',
            'width' => 'Width',
            'height' => 'Height',
            'apply' => 'Apply',
            'reset' => 'Reset',
        ],
        'headings' => 'Headings',
        'lists' => 'Lists',
        'more' => 'More',
        'tools_menu' => 'Tools',
        'find' => [
            'label' => 'Find and replace',
            'find' => 'Find',
            'replace' => 'Replace with',
            'previous' => 'Previous match',
            'next' => 'Next match',
            'replace_one' => 'Replace',
            'replace_all' => 'Replace all',
            'close' => 'Close',
            'match_case' => 'Match case',
            'whole_word' => 'Whole words only',
            'no_results' => 'No matches',
            // Both numbers sit in one sentence, because where they sit in it is a question
            // about the language and not one the browser should be answering.
            'count' => ':current of :total',
        ],
        'source_code' => [
            'label' => 'Source code',
            'heading' => 'Source code',
            'description' => 'The HTML as it is stored. Anything the editor cannot hold is dropped when this is applied.',
            'apply' => 'Apply',
        ],
        'invisible_characters' => [
            'label' => 'Show invisible characters',
        ],
        'block_outlines' => [
            'label' => 'Show blocks',
        ],
        'snippets' => [
            'label' => 'Snippets',
        ],
        'lock' => [
            'label' => 'Lock',
            'badge' => 'Locked',
        ],
        'focus_mode' => [
            'label' => 'Focus mode',
        ],
        'emoji' => [
            'label' => 'Emoji',
            'search' => 'Search emoji',
            'empty' => 'Nothing matches that.',
            'empty_recent' => 'The emoji you pick collect here.',
            'close' => 'Close',
            'groups' => [
                'recent' => 'Frequently used',
                'smileys' => 'Smileys & people',
                'nature' => 'Animals & nature',
                'food' => 'Food & drink',
                'activities' => 'Activity',
                'travel' => 'Travel & places',
                'objects' => 'Objects',
                'symbols' => 'Symbols',
                'flags' => 'Flags',
            ],
        ],
        'direction' => [
            'ltr' => 'Left to right',
            'rtl' => 'Right to left',
        ],
        /*
         * The indent pair. Named for the move rather than for a state, because that is
         * what the buttons are: a block is not "indented" the way it is bold, it is one
         * step further in than it was.
         */
        'indent' => [
            'indent' => 'Increase indent',
            'outdent' => 'Decrease indent',
        ],
    ],

    'preview' => [
        'label' => 'Preview',
        'heading' => 'Preview',
        'description' => 'The document as your own stylesheet draws it. The editor\'s styling is not loaded here.',
        'frame' => 'Preview of the document',
    ],

    'statistics' => [
        'label' => 'Statistics',
        'heading' => 'Statistics',
        'words' => 'Words',
        'characters' => 'Characters',
        'characters_without_spaces' => 'Characters without spaces',
        'paragraphs' => 'Blocks',
        'reading_time' => 'Reading time',
        'reading_time_none' => '—',
        'reading_time_under' => 'under a minute',
        'reading_time_minutes' => ':minutes min',
    ],

    'help' => [
        'label' => 'Help',
        'heading' => 'Help',
        'shortcuts' => 'Shortcuts',
        'more' => 'More',
        'editing' => [
            'line_break' => 'Line break without a new paragraph',
            'paste_plain' => 'Paste as plain text',
            'indent_list' => 'Indent list item',
            'outdent_list' => 'Outdent list item',
            'indent_block' => 'Increase indent',
            'outdent_block' => 'Decrease indent',
            'change_case' => 'Cycle the case of the selection',
            'next_cell' => 'Next table cell',
            'find' => 'Find',
            'find_replace' => 'Find and replace',
        ],
    ],

    'accessibility' => [
        'title' => 'Accessibility check',
        'close' => 'Close',
        'empty' => 'Nothing to report.',
        'ratio' => ':ratio of the :needed needed',
        'rules' => [
            'missing_alt' => 'Image without alt text',
            'decorative_link' => 'Linked picture with nothing to announce',
            'empty_link' => 'Link with no text',
            'weak_link_text' => 'Link text says nothing',
            'skipped_heading' => 'Heading level skipped',
            'table_without_header' => 'Table without a header row',
            'weak_contrast' => 'Text colour too weak to read',
        ],
        // A link's whole text has to be one of these, so what belongs here is what people
        // write as the entire text of a link and nothing longer.
        'weak_link_phrases' => [
            'here', 'click here', 'click', 'this', 'this link', 'link', 'read more',
            'more', 'learn more', 'find out more', 'see more', 'details', 'go', 'download',
        ],
    ],

    'autosave' => [
        'found' => 'An unsaved draft from :time was found in this browser.',
        'restore' => 'Restore it',
        'discard' => 'Discard it',
    ],

    'collaboration' => [
        'with' => 'Also here:',
        'offline' => 'The connection to the others is lost. Keep writing: your changes reach them once it is back.',
        'unavailable' => 'Editing together is not available right now. This field works as usual and saves with the form.',
        'late' => 'Someone else was already editing this field, and what you typed while it connected is only on this screen. Copy it, then reload the page to join them.',
        'anonymous' => 'Someone',
    ],

    'drag_handle' => [
        'drag' => 'Drag to move this block, click to select it',
        'insert' => 'Add a block below',
    ],

    'styles' => [
        'block' => 'Block',
        'inline' => 'Text',
    ],

    'fonts' => [
        'search' => 'Search fonts',
        'system' => 'System',
        'serif' => 'Serif',
        'monospace' => 'Monospace',
    ],

    'character_count' => [
        'characters' => [
            'one' => ':count character',
            'other' => ':count characters',
        ],
        'characters_of_limit' => [
            'one' => ':count / :limit characters',
            'other' => ':count / :limit characters',
        ],
        'words' => [
            'one' => ':count word',
            'other' => ':count words',
        ],
    ],

    'validation' => [
        'min_words' => 'The :attribute must have at least :min words.',
        'max_words' => 'The :attribute must not have more than :max words.',
        'must_contain' => 'The :attribute must contain :content.',
        'locked' => 'Locked parts of the :attribute cannot be changed.',

        /*
         * What a node or a mark is called in that sentence. A type with no entry here falls
         * back to its own name, which is what makes a project's own node askable for without
         * an edit to this file.
         */
        'content' => [
            'blockquote' => 'a quote',
            'bulletList' => 'a bulleted list',
            'callout' => 'a callout',
            'codeBlock' => 'a code block',
            'embed' => 'an embed',
            'linkPreview' => 'a link card',
            'heading' => 'a heading',
            'horizontalRule' => 'a horizontal rule',
            'image' => 'an image',
            'link' => 'a link',
            'orderedList' => 'a numbered list',
            'table' => 'a table',
            'taskList' => 'a task list',
            'descriptionList' => 'a definition list',
        ],
    ],
    // The box a picture opens in on the page, when the renderer is asked for one.
    'lightbox' => [
        'close' => 'Close',
    ],
    // The two links of a document card on a page whose cards open, and the preview.
    'file_card' => [
        'new_tab' => '(opens in a new tab)',
        'download' => 'Download :name',
        'download_title' => 'Download',
        'preview' => 'Preview of :name',
    ],
    // The heading over the list of parts in a combined PDF.
    'pdf' => [
        'table_of_contents' => 'Contents',
        // The notification a queued export sends when it is done, or could not be.
        'export' => [
            'ready' => 'Your PDF is ready',
            'download' => 'Download',
            'failed' => 'Your PDF could not be created',
        ],
    ],
    // The notification a queued Word export sends, as the PDF one does above.
    'docx' => [
        'export' => [
            'ready' => 'Your Word file is ready',
            'failed' => 'Your Word file could not be created',
        ],
    ],
    // The heading over the notes in the editor, and the link from a note back to its marker.
    'footnotes' => [
        'label' => 'Footnotes',
        'back' => 'Back to the text',
        'reference' => 'Footnote :number',
    ],
    // The bar over a field shown as a sheet of paper.
    'page_view' => [
        'zoom' => 'Zoom',
        'zoom_in' => 'Zoom in',
        'zoom_out' => 'Zoom out',
        'reset' => 'Actual size',
        'fit' => 'Fit width',
        'page' => 'Page :page of :pages',
        'portrait' => 'Portrait',
        'landscape' => 'Landscape',
    ],
];
