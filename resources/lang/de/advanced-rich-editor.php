<?php

declare(strict_types=1);

return [
    'slash' => [
        'groups' => [
            'style' => 'Format',
            'insert' => 'Einfügen',
        ],
        'empty' => 'Kein passender Befehl',
        'aliases' => [
            'paragraph' => 'text, absatz, fließtext',
            'h1' => 'titel, überschrift 1',
            'h2' => 'überschrift 2, untertitel',
            'h3' => 'überschrift 3',
            'h4' => 'überschrift 4',
            'h5' => 'überschrift 5',
            'h6' => 'überschrift 6',
            'bulletList' => 'ul, liste, aufzählung, punkte',
            'orderedList' => 'ol, nummeriert, nummerierung',
            'taskList' => 'todo, aufgaben, checkliste, haken',
            'descriptionList' => 'dl, glossar, definitionen, begriffe, lexikon',
            'pageBreak' => 'seitenumbruch, neue seite, umbruch, drucken, pdf, page break',
            'footnote' => 'fußnote, fussnote, anmerkung, endnote, quelle, fn, footnote',
            'blockquote' => 'zitat',
            'calloutNote' => 'hinweis, info, infobox, kasten, callout',
            'calloutTip' => 'tipp, ratschlag, kasten, callout',
            'calloutWarning' => 'warnung, achtung, vorsicht, kasten, callout',
            'calloutDanger' => 'gefahr, fehler, kritisch, kasten, callout',
            'codeBlock' => 'code, quelltext',
            'horizontalRule' => 'hr, trenner, linie',
            'details' => 'akkordeon, aufklappen, ausklappen',
            'embed' => 'video, youtube, vimeo, einbetten, iframe, spotify, tiktok, loom, codepen, maps',
            'linkPreview' => 'lesezeichen, karte, vorschau, link, url, webseite',
            'video' => 'mp4, webm, film, clip, player, medien',
            'audio' => 'mp3, ton, musik, podcast, player, medien',
            'file' => 'datei, dokument, pdf, anhang, download, word, excel, zip',
            'image' => 'bild, foto, img',
            'table' => 'tabelle, raster, spalten',
            'attachFiles' => 'hochladen, bild hochladen',
            'emoji' => 'smiley, symbol',
            'characters' => 'sonderzeichen, zeichen, strich, pfeil, währung, akzent',
            'insertDate' => 'datum, heute, tag',
            'insertTime' => 'uhrzeit, zeit, uhr, jetzt, stunde',
            'insertDateTime' => 'datum und uhrzeit, zeitstempel, jetzt',
            'customBlocks' => 'block, baustein',
            'mergeTags' => 'platzhalter, variable',
        ],
    ],
    /*
     * Die Arten von Infobox. Der Schlüssel ist der Name der Variante: wer eine eigene
     * hinzufügt, übersetzt sie mit einem Eintrag hier; ohne Übersetzung wird der Name
     * selbst als Beschriftung verwendet.
     */
    'callouts' => [
        'note' => 'Hinweis',
        'tip' => 'Tipp',
        'warning' => 'Warnung',
        'danger' => 'Gefahr',
    ],
    'tools' => [
        'image' => 'Bild',
        'media_browser' => 'Medien',
        'link' => [
            'target' => [
                'label' => 'Öffnet in',
                'self' => 'Gleichem Fenster',
                'blank' => 'Neuem Fenster',
                'parent' => 'Übergeordnetem Frame',
                'top' => 'Oberstem Frame',
            ],
            'rel' => [
                'label' => 'Beziehung (rel)',
                'new_tab_hint' => 'Ein Link, der in einem neuen Fenster öffnet, bekommt noopener und noreferrer automatisch.',
                'other' => 'Weitere rel-Werte',
            ],
            'referrerpolicy' => 'Referrer-Richtlinie',
            'hreflang' => 'Sprache der Zielseite',
            'id' => 'Anker',
            'internal' => [
                'label' => 'Auf einen Datensatz verlinken',
                'hint' => 'Die Auswahl füllt die URL darunter - das ist, was der Link speichert.',
            ],
            'check' => [
                'answers' => 'Diese Adresse antwortet mit :status.',
                'no_host' => 'Einen Host :host gibt es nicht.',
                'silent' => 'Diese Adresse hat nicht geantwortet.',
            ],
        ],
        'code_block' => [
            'plain' => 'Reiner Text',
        ],
        'embed' => [
            'label' => 'Einbetten',
            'heading' => 'Von einer anderen Seite einbetten',
            'url' => 'Link',
            'url_hint' => 'Link aus der Adresszeile oder dem Teilen-Knopf einfügen – für eine Karte ihren Einbettungscode. Eine Startzeit in einem Video-Link bleibt erhalten.',
            'title' => 'Titel',
            'title_hint' => 'Wird von einem Screenreader statt „Frame“ vorgelesen.',
            'ratio' => 'Seitenverhältnis',
            'unsupported' => 'Diesen Link kann dieser Editor nicht einbetten.',
            'providers' => [
                'youtube' => 'YouTube',
                'vimeo' => 'Vimeo',
                'spotify' => 'Spotify',
                'loom' => 'Loom',
                'codepen' => 'CodePen',
                'tiktok' => 'TikTok',
                'google_maps' => 'Google Maps',
            ],
            'replace' => 'Einbettung ersetzen',
            'delete' => 'Entfernen',
        ],
        'link_preview' => [
            'label' => 'Link-Karte',
            'heading' => 'Link als Karte zeigen',
            'url' => 'Link',
            'url_hint' => 'Die Seite wird einmal gelesen, sobald das Feld verlassen wird: ihr Titel, eine Zeile dazu und die Website. Alles darunter lässt sich korrigieren.',
            'title' => 'Titel',
            'description' => 'Beschreibung',
            'site' => 'Website',
            'unreadable' => 'Diese Seite ließ sich nicht lesen. Die Karte bitte selbst ausfüllen.',
            'not_a_page' => 'Nur eine Webadresse mit http:// oder https:// kann eine Karte sein.',
            'edit' => 'Karte bearbeiten',
            'delete' => 'Entfernen',
        ],
        'media' => [
            'label' => 'Video oder Audio',
            'heading' => 'Video oder Audio vom eigenen Server',
            'src' => 'Adresse',
            'src_hint' => 'Ein Pfad auf diesem Server, etwa /storage/clips/vortrag.mp4, oder ein vollständiger https-Link.',
            'kind' => 'Art',
            'kinds' => [
                'video' => 'Videodatei',
                'audio' => 'Audiodatei',
            ],
            'poster' => 'Vorschaubild',
            'poster_hint' => 'Zu sehen, bevor jemand auf Abspielen drückt. Ohne eines ist das Video ein schwarzes Rechteck.',
            'title' => 'Titel',
            'title_hint' => 'Wird von einem Screenreader statt des Dateinamens vorgelesen.',
            'preload' => 'Vorab laden',
            'preload_hint' => 'Wie viel ein Browser holt, bevor auf Abspielen gedrückt wird.',
            'preloads' => [
                'none' => 'Nichts',
                'metadata' => 'Nur Länge und Größe',
                'auto' => 'So viel, wie der Browser mag',
            ],
            'loop' => 'Nach dem Ende von vorn beginnen',
            'unsupported' => 'Von dieser Adresse spielt ein Browser keine Datei ab.',
            'replace' => 'Datei ersetzen',
            'download' => 'Datei herunterladen',
            'delete' => 'Entfernen',
        ],
        'file' => [
            'label' => 'Datei',
            'replace' => 'Datei ersetzen',
            'open' => 'Datei öffnen',
            'download' => 'Datei herunterladen',
            'delete' => 'Entfernen',
        ],
        'format_brush' => [
            'label' => 'Format übertragen',
            'once' => 'Für einen Strich scharf',
            'sticky' => 'Scharf, bis du es abschaltest',
        ],

        'task_list' => 'Aufgabenliste',

        'description_list' => 'Definitionsliste',

        'page_break' => 'Seitenumbruch',
        'footnote' => 'Fußnote',

        'callouts' => 'Infobox',
        'language' => 'Sprache',
        'language_none' => 'Sprache der Seite',
        'list_properties' => [
            'bullet' => 'Listeneigenschaften',
            'ordered' => 'Listeneigenschaften',
            'marker' => 'Aufzählungszeichen',
            'marker_default' => 'Standard',
            'start' => 'Beginnt bei',
            'reversed' => 'Rückwärts zählen',
            'markers' => [
                // Mit einem Beispiel benannt statt mit einem Namen: „a, b, c" sagt, was
                // die Wahl bewirkt, „Kleinbuchstaben" sagt, wie jemand sie genannt hat.
                'ordered' => [
                    '1' => '1, 2, 3',
                    'a' => 'a, b, c',
                    'A' => 'A, B, C',
                    'i' => 'i, ii, iii',
                    'I' => 'I, II, III',
                ],
                'bullet' => [
                    'disc' => 'Punkt',
                    'circle' => 'Kreis',
                    'square' => 'Quadrat',
                ],
            ],
        ],
        'characters' => [
            'label' => 'Sonderzeichen',
            'search' => 'Zeichen suchen...',
            'empty' => 'Kein passendes Zeichen',
            'empty_recent' => 'Zeichen, die du auswählst, erscheinen hier.',
            'close' => 'Schließen',
            'groups' => [
                'recent' => 'Zuletzt',
                'punctuation' => 'Interpunktion',
                'currency' => 'Währung',
                'math' => 'Mathematik',
                'arrows' => 'Pfeile',
                'symbols' => 'Symbole',
                'latin' => 'Lateinische Buchstaben',
                'greek' => 'Griechische Buchstaben',
            ],
        ],
        'heading_level' => 'Überschrift :level',
        'styles' => 'Stil',
        'styles_clear' => 'Keiner',
        'font_family' => 'Schriftart',
        'font_family_clear' => 'Standard',
        'font_size' => [
            'label' => 'Schriftgröße',
            'custom' => 'Eigene Größe',
            'default' => 'Standard',
        ],
        'alignment' => 'Ausrichtung',
        'line_height' => [
            'label' => 'Zeilenabstand',
            'single' => 'Einfach (1,0)',
            'double' => 'Doppelt (2,0)',
            'value' => ':value',
        ],
        /*
         * Die Datums-Werkzeuge. Der Schlüssel ist der des konfigurierten Formats; ein
         * Projekt, das ein viertes Format ergänzt, übersetzt es durch einen Schlüssel hier.
         * Ohne Übersetzung trägt der Eintrag das Format selbst, so gesetzt wie es aussehen
         * wird.
         */
        'date_time' => [
            'label' => 'Datum und Uhrzeit',
            // Die konfigurierten Schlüssel stehen unter einem eigenen Schlüssel und nicht
            // neben 'label', damit ein Format namens `label` nicht die Beschriftung des
            // Auslösers trifft.
            'formats' => [
                'date' => 'Datum',
                'time' => 'Uhrzeit',
                'date_time' => 'Datum und Uhrzeit',
            ],
        ],
        'text_case' => [
            'label' => 'Schreibweise ändern',
            // Jede in der Schreibweise, die sie herstellt - die Liste zeigt damit, was sie
            // tut, statt es zu behaupten.
            'sentence' => 'Erster Buchstabe groß',
            'lower' => 'kleinbuchstaben',
            'upper' => 'GROSSBUCHSTABEN',
        ],
        'align' => [
            'start' => 'Links',
            'center' => 'Zentriert',
            'end' => 'Rechts',
            'justify' => 'Blocksatz',
        ],
        'image_lock' => [
            'locked' => 'Seitenverhältnis gesperrt',
            'unlocked' => 'Seitenverhältnis frei',
        ],
        'paragraph' => 'Absatz',
        'text_color' => 'Schriftfarbe',
        'text_background' => 'Texthintergrund',
        'color_clear' => 'Keine Farbe',
        'color_custom' => 'Farbe wählen',
        'fullscreen' => [
            'enter' => 'Vollbild',
            'exit' => 'Vollbild verlassen',
        ],
        'image_replace' => 'Bild ersetzen',
        'image_edit' => [
            'label' => 'Bild bearbeiten',
            'apply' => 'Übernehmen',
            'hint' => 'Mit dem Stift auf dem Bild zuschneiden, drehen oder spiegeln. Die ursprüngliche Datei bleibt erhalten.',
        ],
        'image_download' => 'Bild herunterladen',
        'image_delete' => 'Bild löschen',
        'image_float_left' => 'Links umfließen',
        'image_float_right' => 'Rechts umfließen',
        'image_float_center' => 'Zentrieren',
        'image_decorative' => 'Dekoratives Bild',

        'image_link' => [
            'label' => 'Bild verlinken',
            'heading' => 'Wohin dieses Bild zeigt',
            'href' => 'Adresse',
            'href_help' => 'Eine vollständige Adresse oder eine innerhalb dieser Seite, etwa /artikel/7. Leer lassen entfernt den Link.',
            'new_tab' => 'In neuem Tab öffnen',
        ],
        'image_rotate_left' => 'Nach links drehen',
        'image_rotate_right' => 'Nach rechts drehen',
        'media_library' => [
            'label' => 'Bild',
            'heading' => 'Aus der Bibliothek einfügen',
            'search' => 'Dateien durchsuchen …',
            'empty_record' => 'An diesem Datensatz ist noch nichts. Eine Datei hochladen, um anzufangen.',
            'empty_library' => 'Die Mediathek ist leer. Eine Datei hochladen, um sie zu füllen.',
            'empty_search' => 'Dazu passt nichts.',
            'up' => 'Eine Ebene höher',
            'pending' => 'Noch nicht gespeichert',
            'upload' => 'Hochladen',
            'view_grid' => 'Kacheln',
            'view_list' => 'Liste',
            'filter' => 'Filter',
            'from_url' => 'Von einem Link',
            'from_url_heading' => 'Über einen Link hinzufügen',
            'from_url_label' => 'Link',
            'from_url_hint' => 'Ein Link von YouTube, Vimeo, Spotify oder einem anderen Dienst, den dieser Editor einbettet, landet in der Mediathek und kann wiederverwendet werden. Jede andere Adresse – eine Datei auf einem fremden Server – wird eingefügt, wie sie ist, ein Dokument als Karte, und hier nicht gespeichert.',
            'from_url_hint_files' => 'Eine Datei auf fremdem Server. Sie wird eingefügt, wie sie ist, ein Dokument als Karte, deine Bibliothek bleibt unberührt.',
            'from_url_no_embeds' => 'Einbettungen von anderen Seiten sind für dieses Feld ausgeschaltet.',
            'all_types' => 'Alle Typen',
            'all_kinds' => 'Alle',
            'kinds' => [
                'image' => 'Bilder',
                'video' => 'Video',
                'audio' => 'Audio',
                'file' => 'Dateien',
                'embed' => 'Einbettungen',
            ],
            'sort' => 'Sortierung',
            'previous' => 'Vorherige Seite',
            'next' => 'Nächste Seite',
            'nothing_selected' => 'Eine Datei auswählen, um die Details zu sehen.',
            // Steht vor den Namen der Uploads, die der Browser abgelehnt hat.
            'rejected' => 'Hier nicht angenommen:',
            'dismiss' => 'Ausblenden',
            'alt' => 'Alt-Text',
            'title' => 'Titel',
            'saved' => 'Gespeichert',
            'download' => 'Herunterladen',
            'play' => 'Hier abspielen',
            'delete' => 'Löschen',
            'deleting' => 'Wird gelöscht …',
            'delete_heading' => '„:name“ endgültig löschen?',
            'confirm_delete' => 'Was noch darauf zeigt, ist danach kaputt.',
            'confirm_delete_shared' => 'Sie steckt vielleicht auch in anderen Dokumenten – dort fehlt sie danach.',
            'replace' => 'Ersetzen',
            'replacing' => 'Lädt hoch …',
            'replace_heading' => '„:from“ durch „:to“ ersetzen?',
            'confirm_replace' => 'Überall, wo die Datei verwendet wird, erscheint danach die neue.',
            'replace_refused' => '„:name“ kann diese Datei nicht ersetzen. Erlaubt: :accept',
            'replace_failed' => 'Die Datei konnte nicht ersetzt werden.',
            'usage_entry' => ':model #:key „:title“',
            'usage_entry_untitled' => ':model #:key',
            'usage_more' => '+:count weitere',
            'confirm_delete_used' => 'Die Datei steckt in :count Einträgen (:entries) und wird dort ebenfalls entfernt.',
            'confirm_delete_used_one' => 'Die Datei steckt in einem Eintrag (:entries) und wird dort ebenfalls entfernt.',
            'confirm_replace_used' => 'Die Datei steckt in :count Einträgen (:entries), dort erscheint danach die neue.',
            'confirm_replace_used_one' => 'Die Datei steckt in einem Eintrag (:entries), dort erscheint danach die neue.',
            'deleted_from' => 'Gelöscht und aus :count Einträgen entfernt.',
            'deleted_from_one' => 'Gelöscht und aus einem Eintrag entfernt.',
            'replaced_in' => 'Ersetzt und in :count Einträgen aktualisiert.',
            'replaced_in_one' => 'Ersetzt und in einem Eintrag aktualisiert.',
            'already_in_library' => '„:name“ ist schon in der Mediathek, als „:existing“ – diese Datei ist ausgewählt.',
            'copy_url' => 'Link kopieren',
            'copied' => 'Kopiert',
            'drop' => 'Zum Hochladen loslassen',
            'items' => 'Dateien',
            'sorts' => [
                'newest' => 'Neueste zuerst',
                'oldest' => 'Älteste zuerst',
                'name' => 'Name',
                'largest' => 'Größte zuerst',
                'smallest' => 'Kleinste zuerst',
            ],
            'details' => [
                'name' => 'Name',
                'size' => 'Größe',
                'dimensions' => 'Abmessungen',
                'type' => 'Typ',
                'modified' => 'Geändert',
            ],
        ],
        'image_alt' => [
            'label' => 'Text',
            'alt' => 'Alt-Text',
            'hint' => 'Steht für das Bild, wo es nicht zu sehen ist. Leer lassen, um ihn zu entfernen.',
            'caption' => 'Bildunterschrift',
            'caption_hint' => 'Steht unter dem Bild. Nur für ein Bild, das allein in einer Zeile steht.',
        ],
        'image_size' => [
            'label' => 'Größe',
            'width' => 'Breite',
            'height' => 'Höhe',
            'apply' => 'Übernehmen',
            'reset' => 'Zurücksetzen',
        ],
        'headings' => 'Überschriften',
        'lists' => 'Listen',
        'more' => 'Mehr',
        'tools_menu' => 'Werkzeuge',
        'find' => [
            'label' => 'Suchen und Ersetzen',
            'find' => 'Suchen',
            'replace' => 'Ersetzen durch',
            'previous' => 'Vorheriger Treffer',
            'next' => 'Nächster Treffer',
            'replace_one' => 'Ersetzen',
            'replace_all' => 'Alle ersetzen',
            'close' => 'Schließen',
            'match_case' => 'Groß- und Kleinschreibung',
            'whole_word' => 'Nur ganze Wörter',
            'no_results' => 'Keine Treffer',
            'count' => ':current von :total',
        ],
        'source_code' => [
            'label' => 'Quellcode',
            'heading' => 'Quellcode',
            'description' => 'Das HTML in der Form, in der es gespeichert wird. Was der Editor nicht abbilden kann, fällt beim Übernehmen weg.',
            'apply' => 'Übernehmen',
        ],
        'invisible_characters' => [
            'label' => 'Formatierungszeichen anzeigen',
        ],
        'block_outlines' => [
            'label' => 'Blöcke anzeigen',
        ],
        'snippets' => [
            'label' => 'Textbausteine',
        ],
        'lock' => [
            'label' => 'Sperren',
            'badge' => 'Gesperrt',
        ],
        'focus_mode' => [
            'label' => 'Fokusmodus',
        ],
        'emoji' => [
            'label' => 'Emoji',
            'search' => 'Emoji suchen',
            'empty' => 'Dazu passt nichts.',
            'empty_recent' => 'Was du auswählst, sammelt sich hier.',
            'close' => 'Schließen',
            'groups' => [
                'recent' => 'Häufig benutzt',
                'smileys' => 'Smileys & Personen',
                'nature' => 'Tiere & Natur',
                'food' => 'Essen & Trinken',
                'activities' => 'Aktivität',
                'travel' => 'Reisen & Orte',
                'objects' => 'Objekte',
                'symbols' => 'Symbole',
                'flags' => 'Flaggen',
            ],
        ],
        'direction' => [
            'ltr' => 'Links nach rechts',
            'rtl' => 'Rechts nach links',
        ],
        'indent' => [
            'indent' => 'Einrücken',
            'outdent' => 'Ausrücken',
        ],
    ],

    'preview' => [
        'label' => 'Vorschau',
        'heading' => 'Vorschau',
        'description' => 'Das Dokument, wie das eigene Stylesheet es zeichnet. Die Gestaltung des Editors ist hier nicht geladen.',
        'frame' => 'Vorschau des Dokuments',
    ],

    'statistics' => [
        'label' => 'Statistik',
        'heading' => 'Statistik',
        'words' => 'Wörter',
        'characters' => 'Zeichen',
        'characters_without_spaces' => 'Zeichen ohne Leerzeichen',
        'paragraphs' => 'Blöcke',
        'reading_time' => 'Lesezeit',
        'reading_time_none' => '—',
        'reading_time_under' => 'unter einer Minute',
        'reading_time_minutes' => ':minutes Min.',
    ],

    'help' => [
        'label' => 'Hilfe',
        'heading' => 'Hilfe',
        'shortcuts' => 'Tastenkürzel',
        'more' => 'Weiteres',
        'editing' => [
            'line_break' => 'Zeilenumbruch ohne neuen Absatz',
            'paste_plain' => 'Als reinen Text einfügen',
            'indent_list' => 'Listenpunkt einrücken',
            'outdent_list' => 'Listenpunkt ausrücken',
            'indent_block' => 'Einrücken',
            'outdent_block' => 'Ausrücken',
            'change_case' => 'Schreibweise der Auswahl durchwechseln',
            'find' => 'Suchen',
            'find_replace' => 'Suchen und Ersetzen',
            'next_cell' => 'Nächste Tabellenzelle',
        ],
    ],

    'accessibility' => [
        'title' => 'Barrierefreiheit prüfen',
        'close' => 'Schließen',
        'empty' => 'Nichts zu beanstanden.',
        'ratio' => ':ratio von :needed nötig',
        'rules' => [
            'missing_alt' => 'Bild ohne Alternativtext',
            'decorative_link' => 'Verlinktes Bild ohne Beschriftung',
            'empty_link' => 'Link ohne Text',
            'weak_link_text' => 'Linktext sagt nichts',
            'skipped_heading' => 'Überschriftenebene übersprungen',
            'table_without_header' => 'Tabelle ohne Kopfzeile',
            'weak_contrast' => 'Textfarbe zu schwach zum Lesen',
        ],
        // Der ganze Linktext muss einer davon sein, hier gehört also hinein, was Leute als
        // vollständigen Text eines Links schreiben, und nichts Längeres.
        'weak_link_phrases' => [
            'hier', 'hier klicken', 'klicken', 'klick hier', 'dies', 'dieser link', 'link',
            'mehr', 'mehr erfahren', 'weiterlesen', 'weitere informationen', 'details',
            'los', 'download', 'herunterladen',
        ],
    ],

    'autosave' => [
        'found' => 'In diesem Browser liegt ein ungespeicherter Entwurf von :time.',
        'restore' => 'Wiederherstellen',
        'discard' => 'Verwerfen',
    ],

    'collaboration' => [
        'with' => 'Ebenfalls hier:',
        'offline' => 'Die Verbindung zu den anderen ist unterbrochen. Schreib weiter: Deine Änderungen erreichen sie, sobald sie zurück ist.',
        'unavailable' => 'Gemeinsames Bearbeiten ist gerade nicht verfügbar. Dieses Feld funktioniert wie gewohnt und wird mit dem Formular gespeichert.',
        'late' => 'Jemand anderes hat dieses Feld bereits bearbeitet, und was du während des Verbindens getippt hast, steht nur auf diesem Bildschirm. Kopiere es und lade die Seite neu, um mitzumachen.',
        'anonymous' => 'Jemand',
    ],

    'drag_handle' => [
        'drag' => 'Ziehen verschiebt diesen Block, Klicken wählt ihn aus',
        'insert' => 'Block darunter einfügen',
    ],

    'styles' => [
        'block' => 'Absatz',
        'inline' => 'Text',
    ],

    'fonts' => [
        'search' => 'Schrift suchen',
        'system' => 'System',
        'serif' => 'Serif',
        'monospace' => 'Monospace',
    ],

    'character_count' => [
        'characters' => [
            'one' => ':count Zeichen',
            'other' => ':count Zeichen',
        ],
        'characters_of_limit' => [
            'one' => ':count / :limit Zeichen',
            'other' => ':count / :limit Zeichen',
        ],
        'words' => [
            'one' => ':count Wort',
            'other' => ':count Wörter',
        ],
    ],

    'validation' => [
        'min_words' => ':attribute muss mindestens :min Wörter enthalten.',
        'max_words' => ':attribute darf höchstens :max Wörter enthalten.',
        'must_contain' => ':attribute muss :content enthalten.',
        'locked' => 'Gesperrte Teile von :attribute dürfen nicht geändert werden.',

        /*
         * Wie ein Knoten oder eine Marke in diesem Satz heißt. Ein Typ ohne Eintrag fällt auf
         * seinen eigenen Namen zurück - das ist es, was einen projekteigenen Knoten
         * abfragbar macht, ohne dass hier etwas geändert werden muss.
         */
        'content' => [
            'blockquote' => 'ein Zitat',
            'bulletList' => 'eine Aufzählung',
            'callout' => 'einen Hinweiskasten',
            'codeBlock' => 'einen Codeblock',
            'embed' => 'eine Einbettung',
            'linkPreview' => 'eine Link-Karte',
            'heading' => 'eine Überschrift',
            'horizontalRule' => 'eine Trennlinie',
            'image' => 'ein Bild',
            'link' => 'einen Link',
            'orderedList' => 'eine nummerierte Liste',
            'table' => 'eine Tabelle',
            'taskList' => 'eine Aufgabenliste',
            'descriptionList' => 'eine Definitionsliste',
        ],
    ],
    'lightbox' => [
        'close' => 'Schließen',
    ],
    'file_card' => [
        'new_tab' => '(öffnet in einem neuen Tab)',
        'download' => ':name herunterladen',
        'download_title' => 'Herunterladen',
        'preview' => 'Vorschau von :name',
    ],
    'pdf' => [
        'table_of_contents' => 'Inhalt',
        'export' => [
            'ready' => 'Deine PDF ist fertig',
            'download' => 'Herunterladen',
            'failed' => 'Deine PDF konnte nicht erstellt werden',
        ],
    ],
    'docx' => [
        'export' => [
            'ready' => 'Deine Word-Datei ist fertig',
            'failed' => 'Deine Word-Datei konnte nicht erstellt werden',
        ],
    ],
    // The heading over the notes in the editor, and the link from a note back to its marker.
    'footnotes' => [
        'label' => 'Fußnoten',
        'back' => 'Zurück zum Text',
        'reference' => 'Fußnote :number',
    ],
    'page_view' => [
        'zoom' => 'Zoom',
        'zoom_in' => 'Vergrößern',
        'zoom_out' => 'Verkleinern',
        'reset' => 'Originalgröße',
        'fit' => 'An Breite anpassen',
        'page' => 'Seite :page von :pages',
        'portrait' => 'Hochformat',
        'landscape' => 'Querformat',
    ],
];
