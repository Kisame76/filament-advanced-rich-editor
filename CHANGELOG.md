# Changelog

All notable changes to `filament-advanced-rich-editor` will be documented in this file.

## Unreleased

### Changed

- The collaboration bundle (`resources/dist/js/collaboration.js`) is built with
  `@hocuspocus/provider` 4.11.0, and `examples/collaboration-server` runs Hocuspocus 4.11.0.
  In the bundle only the version number differs, so nothing changes for a project that stays
  on 1.14.0; the server now logs a failing hook once instead of once per extension

## 1.14.0 - 2026-12-24

### Added

- A field with `->collaborative()` tells the page around it where it stands and who else is in
  the document: an `arte-collaboration` event with `document`, `status` and `people` bubbles
  from the editor to the window, for Alpine's `.window` and for Livewire's `#[On]` alike. It is
  sent when one of them changes, not for every caret that moves, and a page without a listener
  sends nothing to the server
- `examples/collaboration-server` comes with a `Dockerfile` and a `compose.yaml`, and
  `COLLABORATION_STORAGE` names a directory that carries the open documents through a restart
  of the server. A document leaves it with the last person, so what nobody saved never comes
  back over a record that was saved since. Its Hocuspocus is 4.10.0, the version the editor's
  bundle has

### Fixed

- **A picture or file uploaded into a shared field is stored whoever saves, and stays stored.**
  Since 1.12.0 a save by anybody but the uploader wrote the preview address of the upload into
  the record, which stops working after about half an hour, and stored no file. The uploader's
  own second save did the same, because the document kept the id from before the first one; on
  a media library that belongs to the record, that save then removed the file it had just
  stored. What an upload is and what it became is now known to every page that has the document
  open, and the browser that saved writes the stored id and address into the document. Records
  saved this way before keep what they were given: a picture whose `src` contains
  `/preview-file/` has to be uploaded again
- A picture in a shared field whose address has run out is loaded again under a fresh one,
  instead of staying broken for whoever opened the page after that
- The bar over a shared field names the others again as soon as a lost connection is back.
  Whoever was only reading was missing for up to 15 seconds after every reconnect, on this
  screen and on theirs: y-protocols takes people off the list when the connection closes but
  remembers the version of their state it had, and ignores the same version when it comes back

## 1.13.3 - 2026-12-20

### Changed

- The collaboration bundle (`resources/dist/js/collaboration.js`) is built with
  `@tiptap/y-tiptap` 3.3.2 and `@hocuspocus/provider` 4.10.0. y-tiptap now also imports
  `Mapping` from ProseMirror's transform, and the bundle answers it with the class Filament's
  editor already runs, as it does for the other two names. Tried against the Hocuspocus 4.9.0
  server in `examples/collaboration-server`

## 1.13.2 - 2026-12-13

### Fixed

- Anchors reach the page again on Filament 5.12.5 and later. Filament's sanitiser now drops
  every `id`, so a rendered page lost the ids of anchored headings, footnotes and their
  markers, and the anchor a link can carry - and every table of contents, footnote and
  in-page link stopped jumping anywhere. PDFs and Word files lost their internal links the
  same way. The renderer now lets `id` back in its own sanitiser pass only: on `h1`-`h6`,
  `a`, `sup` and `li`, with a value that is a usable fragment, starting from the
  application's own sanitiser config. Everything else the application sanitises keeps
  dropping ids, and a sanitiser the application wrote itself is used as it is. The new
  `anchors.sanitizer` key turns this off. Pages kept by `cached()` while ids were being
  dropped keep that markup until the store is cleared

## 1.13.1 - 2026-12-07

### Fixed

- The stylesheet no longer reads inline styles inside a `:has()`. The three rules that float or
  centre a picture inside the editor asked
  `:has(> [data-resize-wrapper] img[style*='float: left'])`, and since the stylesheet loads on
  every page of the panel, every inline style written anywhere on one - a dragged Kanban card,
  a dropdown placing itself, a tooltip - went through Chrome's `:has()` invalidation. One
  application measured a recalculation of the whole document per write, and dragging that
  stalled for over a second. The editor now marks the picture's box `data-float="left"`,
  `"right"` or `"center"` as a decoration, and the rules match that. The attribute lives in the
  editor only: stored and rendered markup is unchanged
- The documentation and the media library provider no longer say that
  `spatie/laravel-medialibrary`'s cleanup commands tidy a shared library. `media-library:clean`
  removes files without a media row and stale conversions and reads no content; the
  documentation now shows how an application sweeps a shared library itself

## 1.13.0 - 2026-12-04

### Added

- Document cards can open the file instead of saving it. `->openFileCards()` on the renderer
  and on `AdvancedRichEntry`, `open-file-cards` on `<x-arte-content>`, or `file_cards.open` in
  the config makes a card whose file the browser can show (`file_cards.types`, pdf by default,
  read off the address rather than the name) open it in a new tab, with a button beside it that
  still saves it under the card's name. Resting the pointer on such a card shows the file over
  the page after a moment - only for this application's own files, never on a touch screen,
  and without taking the focus; `<x-arte-file-preview />` brings the script to a page that
  renders by itself. Only the page changes: stored documents, the Markdown and both exports
  stay as they were, and an opened card pasted back into an editor is the one card it was.
  Off by default
- **Open** on the bar over a selected card, between Replace and Download, shows the file in a
  new tab

### Fixed

- A field stored inside a JSON column rather than in a column of its own - one translation of
  a translated attribute, `content.en`, the way `TranslatableTabs` of
  janczakb/filament-flex-fields builds one editor per locale - took its name for the model
  attribute. With `->spatieMediaLibrary()` a create page then failed writing to a column `en`;
  the sweep never deleted a picture taken out of the text; and the attachments the record held
  before the edit were never found, which a model refusing missing attributes turned into an
  exception. The field now reads its attribute off its state path, as Filament does: a new
  record gets its translation written through `content->en`, and a picture is deleted once no
  translation shows it any more. An editor in a repeater item is swept against the whole
  repeater the same way. A field with a column of its own is unchanged

## 1.12.0 - 2026-12-02

### Added

- `->collaborative()` lets several people edit one field at the same time: each sees the
  others type and where their caret is, undo takes back only their own changes, and a
  disabled field watches without writing. The browser shares the document through Yjs and a
  Hocuspocus server the project runs - `examples/collaboration-server` is a small one - and
  the field signs a token (`CollaborationToken`) that tells the server which document this
  is and whether this person may write in it. Off until `collaboration.url` and
  `collaboration.secret` are set; saving is unchanged.

## 1.11.0 - 2026-12-02

### Added

- `RichEditorPdf` prints stored content as a PDF without an editor, a form or a panel -
  `RichEditorPdf::forRecord($article, 'content')->save('article.pdf', 's3')` from a job,
  `->download()` from a Filament action, `->toString()` for the bytes. `forRecord()` takes
  everything the model registered for the attribute, and the markup is the renderer's own,
  out of its cache where it keeps one. A3, A4, A5, Letter, Legal or any size in millimetres,
  upright or turned, margins read like the CSS shorthand, a title, a language and a project's
  own stylesheet on top of the package's

- Three engines behind one `PdfDriver` contract: DomPDF by default, which is plain PHP and
  runs on any host, and Gotenberg or Browsershot where the paper has to match the screen. None
  of them is a dependency - `composer require dompdf/dompdf` for the default, 3.1.6 or later,
  since every release before it has known security advisories - and a missing one says what to
  install. The package prints with a stylesheet of its own in CSS 2.1, the
  only CSS DomPDF reads, and reduces the inline styles the renderer writes the same way, so
  all three engines print one document

- A cover, a header, a footer and page numbers for the PDF: `->cover()` prints the title and
  the date on a page of their own, `->header()` and `->footer()` take a string, a view or
  anything `Htmlable` with `{page}`, `{pages}`, `{title}` and `{date}` in it, and
  `->pageNumbers('Page {page} of {pages}')` is the footer in one call. Neither is printed on
  the cover. DomPDF prints them as part of the document and counts the pages in a second pass
  where `{pages}` is asked for; Gotenberg and Browsershot hand them to Chromium as its own
  header and footer templates

- Several documents as one PDF: `RichEditorPdf::combine($parts)` prints each part on a page of
  its own under its title, with page numbers that run on across all of them, and
  `->tableOfContents()` lists the parts after the cover with the page each one starts on and a
  link to it. Put together as HTML and printed once rather than merged afterwards, so there is
  no PDF library on top. Each part keeps its own renderer, language, pictures and stylesheets,
  and its ids are prefixed so two parts with the same heading or footnote do not share an
  anchor

- A page break, `->pageBreak()`, off by default: beside the horizontal rule in "More" and in
  the slash menu, drawn in the editor as a labelled dashed line, stored as an empty block
  that asks for the break in its own style - so a browser printing the page, DomPDF and
  Chromium all break there without the package's stylesheet. A break another editor wrote is
  read as one, Markdown leaves it out, and a PDF drops one with nothing after it

- Footnotes, `->footnotes()`, off by default: after the page break in "More" and in the
  slash menu. A raised number in the text and its note in a numbered list at the end, stored
  the way a page writes a footnote, so the markup reads as one without the package. The
  editor keeps markers and notes in step as the text changes - numbered in order, a deleted
  marker takes its note along, a copy gets a copy, a cut and pasted one gets its text back,
  undo restores both - and a click on a marker goes to its note and back. Markdown writes and
  reads `[^1]`, a PDF prints the notes at the end of each part, and a Word file has Word's own
  footnotes at the foot of the page. A published config needs `'footnote'` added beside
  `'pageBreak'` in `more` and in the slash menu's `insert` group

- A Word export, `RichEditorDocx`, configured exactly as the PDF is - both now extend
  `Export\RichEditorExport` - with the sheet, the cover, the header and the footer with
  Word's own page fields, page breaks, and a combined document with Word's own table of
  contents. Written from the markup the PDF is printed from, element by element, not through
  PHPWord's HTML reader: headings, lists, tables with merged cells and column widths,
  callouts, code, pictures and links come through. PHPWord is a suggestion, not a
  dependency - `composer require phpoffice/phpword` where Word files are wanted

- A page view, `->page()`, off by default: the editor drawn as sheets the way Word lays a
  document out - the PDF export's configured sheet unless the field names a format,
  `->pageLandscape()`, `->pageMargins()`. A block that would run past the end of a page moves
  to the next sheet, a heading goes with the block after it, a page break fills the rest of
  its page, and the bar over the sheets says which page the caret is on and holds a zoom
  that starts at the width that fits. Blocks are moved whole rather than split. Dragging a
  picture's corner on a zoomed sheet still moves it with the cursor

- Exports on the queue: a project defines an export once as a `DocumentExport` that carries
  data and builds the PDF or the Word file from it, and runs it now with `->download()` or
  `->save()`, or on a worker with `->queue('exports/articles.pdf', 's3', notify: $user)`. The job runs on the
  queue the application is configured with - `QUEUE_CONNECTION`, unless
  `pdf.queue.connection` and `pdf.queue.queue` name others - in the locale of the request it
  came from, and sends a Filament database notification with a download link when the file
  is written, or one saying it failed, in the file's own terms. `DocumentExported` is
  dispatched for anything else

- What means nothing on paper becomes the nearest thing that does: an embed is a link to the
  page the service shares, a video a link to its file under its still, a checkbox ☑ or ☐, a
  collapsible section opens, a grid becomes a table, the `#` a heading links itself with goes
  and relative links become absolute

- Every picture is embedded before the engine sees it, and the engine fetches nothing: by
  attachment id from the disk or provider that owns it - private files included, without a
  signed URL that could expire before a queued export runs - then by address from a public
  disk, then over the network from hosts the project named, without following redirects. A
  picture that cannot be read leaves its description in brackets. A provider of a project's
  own joins in through `ProvidesFileContents`, which the Spatie provider implements

### Changed

- `fromMarkdown()` reads a Markdown footnote as one of the editor's footnotes. It used to keep
  the note as a raised number, a rule and a loose numbered list, with CommonMark's anchors
  taken off

### Fixed

- `toMarkdown()` wrote a table as its cells, each a paragraph of its own. It writes the pipe
  table GitHub-flavoured Markdown reads now: an empty header row where the table has none,
  merged cells taken apart so every cell stays in its column, each cell on one line with its
  `|` escaped. `fromMarkdown()` drops an empty header row again, so a table makes the trip
  without gaining one

- A field with a feature switched off opened a stored document that used it as an empty
  editor, and the first keystroke made the empty document what a save would store - a
  glossary in a field without definition lists, say, which `fromMarkdown()` writes whenever
  the Markdown has one. The field now loads the script for what its document holds, without
  the button, for callouts, embeds, video and audio, file cards, link cards, locked parts,
  task lists, definition lists, page breaks, footnotes and the font size, typeface,
  highlight, language and named-style marks

- A file card opened its file instead of saving it, and a link lost the referrer policy set
  in the dialog, once `symfony/html-sanitizer` 8.1.12 stopped counting `download` and
  `referrerpolicy` as safe. Both are allowed back on links (`link.sanitizer`), the policy
  only where it withholds the address of the page - `unsafe-url` and
  `no-referrer-when-downgrade` are dropped, and the dialog no longer offers them

- Text coloured with Filament's text colour printed black in a PDF: the colour rides in a
  custom property no PDF engine reads, and is now read out of it

- The PHPDoc of `headingLevels()`, `backgroundColors()` and the colour pickers' `text()`,
  `background()` and `colors()` says what they take: numeric strings and gaps for the levels,
  a plain list for the colours, a colour without a label or a swatch of its own. A project
  running PHPStan was told off for input the field was built to accept

## 1.10.0 - 2026-11-24

### Added

- `AdvancedRichEntry::afterTaskToggled()` runs once a tick on the view page has been written,
  with the record, the item's position and the state it now has - for an activity feed or a
  counter beside the document. The page's Livewire component also dispatches
  `arte-task-toggled` with the attribute, the record key, the index and the state, for a
  component that listens rather than being called. A click that changed nothing calls neither

- A document uploaded the plain way becomes a download card. Filament's upload dialog and its
  drop and paste handler insert a picture for whatever arrives, so a field without a media
  browser that accepted a pdf stored `<img src="….pdf">` - or, on a local disk, nothing at all,
  since Livewire hands out no preview address for one. Both ways in now ask the field which node
  an upload becomes: a picture stays Filament's picture, a film or a recording becomes a player
  where the field has them, and anything else becomes a card. The upload, the accepted types, the
  size limit and the save are Filament's as before

### Fixed

- On Filament 5.12 the editor waits behind Filament's loading placeholder until its script is
  ready, the way every other field there does. The view this package draws is a copy of
  Filament's, and 5.12 added the wrapper to Filament's alone, so the editor showed half-built
  while its script loaded. The wrapper is Filament's own and is drawn only where the installed
  release has it

- The checkbox on a view page with `->tickableTasks()` sits on the first line of its item again.
  The button that replaces the label there was missed by the rule that centres the label, and
  the box dropped to the text's baseline

- A double click on a view page's checkbox no longer ticks and unticks it. The button's loading
  target named the method behind the request, which never matched the request Livewire sends, so
  it was never disabled. It now targets its own call, arguments included, and asks for the state
  it wants rather than for a turn, so a second click that arrives anyway writes nothing

- A view page's checkbox has a name a screen reader can say: the first line of its item, rather
  than nothing but "toggle button" for every item in the list

- Ticking a box on the view page keeps the class the editor stores beside `data-checked` in step
  with it. The attribute was turned over and the class left behind, which nothing that renders
  the document again notices and anything reading the column as it lies - a search index, an
  export - got wrong. Markup without the class gets none. An item stored without `data-checked`
  is read as unticked, as the parser reads it, where the first click used to write "unticked"
  over it

## 1.9.0 - 2026-11-10

### Added

- `AdvancedRichEntry` and `AdvancedRichColumn` take `->spatieMediaLibrary()`, with the field's
  arguments and defaults, and find a picture by the Spatie UUID it was saved under - one the
  field took from a shared library included. Until now only a provider declared on the model,
  or one built by hand for `->fileAttachmentProvider()`, reached them

### Fixed

- Mentions work on Filament 5.11.2, which renamed the mention character from `char` to
  `triggerCharacter` in what it sends its script and in what the browser sends back. This
  package's menu read the old key and offered no trigger at all; a search through Filament's own
  menu, where this one is switched off, was an error, because the browser passes the name it was
  given; and the names looked up for mentions saved without one were read from a shape 5.11.2
  no longer answers with. Both names are read now, and a name is looked up by its character as
  well as its id, so an `@` and a `#` that share an id each get their own. What is stored is
  untouched: a mention node still carries `char`

- `spatieMediaLibrary(visibility: 'private')` makes the field private too. The visibility only
  reached the provider, and Filament asks the visibility of a field of the model's rich content
  attribute alone, so the field stayed `public`: a save kept the signed address `MediaUrl` had
  handed out in the stored markup, where it ran out within the hour, and the renderer was told
  the pictures were public. A provider on the field or on one of its plugins now answers for
  the field, and `->fileAttachmentsVisibility()` still wins over it. A private field saves its
  pictures by their id alone from now on, so a view page needs the provider as well - see the
  entry's `->spatieMediaLibrary()`

- A cached render of private media library pictures is kept no longer than their signed
  addresses last. A render with an attachment provider was exempt from the cap, on the grounds
  that Spatie's URLs are ordinary ones - which this package's own provider stopped being true
  of on a private disk

- `->minHeight()` reaches the page. The view writes Filament's `--min-height` onto the field the
  way Filament does; it had left it out along with `--max-height`, whose rule caps the box the
  floating toolbars are positioned in, though a minimum clips nothing

- The closure given to `mediaLibraryQuery()` is evaluated like any closure Filament takes, so it
  can ask for `$record`, `$livewire`, `$get` and the rest beside the query, which it still gets
  as `$query` or by its type. It used to be handed the query and nothing else

- The grip and the plus no longer sit over the toolbar in a field that scrolls inside itself. A
  block whose first line had scrolled up out of the text still counted as in view, because the
  box measured was the one around the text rather than the text that scrolls, and its handle
  followed that line up across the bar. It now stays at the top of the text while the rest of
  the block shows, and goes once too little of it is left

## 1.8.0 - 2026-11-03

### Added

- A picture already in the document can be cropped, turned and flipped, in Filament's own image
  editor - the one `FileUpload::imageEditor()` opens, with its crop box, its ratios and its
  buttons. The edit button on the image bar opens it straight on the picture as the document
  shows it, and Save puts the result into the document - no upload dialog in between.
  What an edit saves is a new file, held like any upload until the form is saved, and only this
  picture points at it: the old file stays for every other document using it, and undo brings
  the picture back. A picture with a size keeps its scale, the way a word processor crops,
  rather than having what is left stretched over the old box. Off by default, because every
  edit writes a file of its own: switch it on with `->imageEditor()` or the `images.editor` key

- A picture from a media collection is rendered with the responsive images Spatie made of it,
  as `srcset`, and a `sizes` worked out from the width the picture is drawn at. Spatie makes
  them only where the project asks for them - `->withResponsiveImages()` on the collection, or
  on the conversion the field embeds - so nothing changes for a project that does not, and
  there is nothing to switch on in the field. The list is read from the media row each time
  and never from the document, whose `srcset` nothing would check; Spatie's inline
  placeholder is left out, and a private disk gets none, since Spatie addresses them as public
  files

- An upload the media library already holds becomes the file that is there instead of a second
  copy. The bytes decide, not the name: by size first, then by a SHA-256 of the few of the same
  size. The browser selects the file it found and says so; a picture dropped or pasted into the
  text, or saved from the image editor, points at it once the form is saved. Only the pool the
  browser lists is searched, so finding a copy is what picking it would have been. A media
  collection keeps the hash on the row (`arte_hash`), a disk is read from the listing the
  browser already makes. On by default; `->mediaLibraryDeduplicates(false)` or the
  `media_library.deduplicate` key turns it off

- Pictures on a rendered page can open large: `->lightbox()` on the renderer, or `lightbox` on
  `<x-arte-content>`, links every picture to its own address, and a small script opens the link
  in the browser's own `<dialog>` over the page, with the caption under it. Without the script
  the link simply opens the picture. What opens large is the picture as published, `srcset`
  and all; a picture with a link of its own keeps it, and a decorative one gets none. Off by
  default: `<x-arte-content lightbox>` brings the script and stylesheet along, and
  `<x-arte-lightbox />` puts them on a page that renders by itself

- Embeds from more services than YouTube and Vimeo: Spotify, Loom, CodePen, TikTok and Google
  Maps, read from the links their share buttons write - and for a map, from the embed code its
  share dialog hands out, pasted whole. Each service is a class extending `EmbedProvider`,
  listed in `embed.providers`: a project takes one off or adds its own, and the dialog, pasting,
  the media library and the sanitiser follow. A service is described rather than programmed,
  and the editor in the browser reads the same description PHP does, so a link cannot mean one
  thing to the paste and another to the save. A player keeps its service's shape - a TikTok
  upright and no wider than a phone, a Spotify player its own height - and the dialog picks it
  as the link goes in. X and Instagram are not among them: both embed through a script of their
  own, which no document should be able to put on a page. `embed.allowed_hosts` now only lists
  hosts beyond the services' own; a published config still listing YouTube and Vimeo there
  keeps working. The button and its dialog say "Embed" rather than "Video" now, in all twelve
  languages

- `php artisan arte:diagnose` reads every stored document and lists what is wrong in it, with
  the entry and column it is in: files it points at that are gone, links that no longer lead
  anywhere, and what the accessibility check would say about it. It fails where something is
  broken for every reader - a file that is gone, a page that is gone, a host that does not
  exist - and only there, so it can be scheduled with the output mailed on failure; a link
  answering with an error, or not at all, and an accessibility finding are listed without
  failing. `--only` runs one check at a time; the links are the one that leaves the machine.
  The documents are found the way `model:prune` finds its models - every model in `app/Models`
  that registered rich content, plus the `documents` key - or named with `--model`. A file is
  looked for where the model's `registerRichContent()` says its files are, which is what every
  page rendering it is told too. Every address is asked once, `HEAD` first and `GET` where that
  was refused, and no body is downloaded. The accessibility rules are the editor's, every one
  but contrast, and follow `accessibility.rules`. `->linkCheck()` adds a warning to the link
  dialog for a typed address that does not answer; off by default, because it is the server
  that asks, and switched on it asks only the public internet

- Link cards: a link drawn as the page's title, a line about it and the site it is on, with the
  site's icon. The dialog reads the page as its address is left - Open Graph first, then the
  Twitter tags, then `<title>` - and fills in fields that can still be corrected. What the card
  says is written into the document when it is made, so a page view asks nobody else's server
  for anything; the icon travels inside the card as a small `data:` picture for the same reason.
  The page is read from the public internet only, every redirect checked again. Off by default
  (`->linkPreviews()`, `link.previews`) and off the shipped bar; the slash menu finds it

- A focus mode in the tools menu: every block but the one being written in is dimmed, and the
  line being written stays in the middle of the view - at once while typing, smoothly when the
  caret was moved, and not at all for a reader who asked for less motion. Nothing about it is
  stored. Off by default (`->focusMode()`, `focus_mode`)

- Keyboard shortcuts can be moved: `->shortcuts(['link' => 'Mod-K', 'highlight' => null])`, or
  `shortcuts` in the config for every field. Any tool can be given a key, which runs what its
  button runs; a shipped key can be moved to another or taken away, and a key given to one tool
  is taken from the tool that had it. The help dialog lists the keys as they are. A field that
  changes nothing loads nothing for it

- The toolbar on a touch screen: the flowing part of the bar is one row that scrolls sideways
  instead of wrapping into five on a phone, with the pinned buttons beside it; buttons and menu
  rows are 44 pixels; and while the field is written in, the bar sits on the keyboard and a tap
  on a button no longer folds the keyboard away. Menus in the scrolling row are placed against
  the bar, so they are not cut off by it, and every menu of the package now measures against
  the part of the page the keyboard leaves visible. Asked of the pointer, not of the width

- Locked regions: parts of a document the people writing in it cannot change, for templates
  and contracts. Whoever `->lockedRegionsEditable()` allows locks and unlocks blocks with the
  padlock in the more menu; everybody else writes around them, and every save is checked on the
  server against the record's stored value or the field's default, so a part changed, removed
  or added in the browser is refused. Off by default (`->lockedRegions()`, `locked_regions`)

- Snippets: ready-made content to insert where the caret is - a signature, a disclaimer, a
  report's skeleton - from `->snippets([...])` or `snippets` in the config, a closure for a list
  kept in a table. Offered in a `'snippets'` dropdown in the shipped toolbar and in the slash
  menu, and as one tool per snippet; the content is fetched when one is picked. A field with
  none shows nothing

### Fixed

- A field with a maximum height drew its scrollbar flush against the text: a card, a picture
  or a table running the full width ran into the bar, and the outline of a selected block was
  cut off on both sides. The document keeps a rem of room before the bar now, the text stays
  where it was, and the bar is a thin one in the grey of the field's border, without the dark
  trough - in fullscreen too

- The language picker on a code block sat on top of a long first line. In the editor the
  block keeps a narrow strip above the code for it; the rendered page is unchanged

- The card an embed is drawn as in the editor had its title a line below the middle, under
  the level of the service's badge beside it: the panel's typography put a top margin on it.
  Badge and title are centred on one line now, and the card is that much lower

- The grip and the plus beside a block showed through the bar of a selection when it opened
  over them. They are drawn under every bar now - the floating ones, a pinned toolbar and the
  sticky header of a custom block - and over the text as before

- A pinned toolbar in dark mode is the colour of its own field again wherever the field sits.
  Its background was written down for a field inside a section, so on a field straight on the
  page it was a lighter stripe across the top. It is now measured from what is behind the bar,
  and measured again when the page turns light or dark, once Filament's fade has finished

- **Two editors on one record no longer delete each other's pictures.** Each picture remembers
  the field that uploaded it, and saving a field deleted the pictures it had uploaded and no
  longer showed. On one record the other field can show them too - with
  `->mediaLibraryScope('record')` the browser lists the record's whole collection, and a picture
  copied from one editor into the other resolves there, browser or not. So when `content` took
  out a picture that `summary` had picked from it, saving `content` deleted the file, and the
  picture in `summary` was gone without a word. The sweep now looks for a picture everywhere
  else on the record before deleting it: in the record's other columns, and in what the page is
  about to save, because Filament sweeps before it writes the record. A picture goes once
  nothing there mentions it any more

- Replacing a picture in the media library lost its responsive images for good: they were
  deleted with the old file, and Spatie's own regeneration skips a row whose list is empty.
  The new file gets them again, and gets them too where its collection asks for them

- A picture replaced by another one from the media browser takes the new file's shape. It kept
  the old height, and Filament draws the width and the height as an inline style, so a tall
  picture put in place of a wide one was pressed into the old box. The width stays as the
  picture was drawn; the same file picked again, or one whose shape is not known, keeps its
  size, as replacing a file in the library already did in the open editor

- A page of editors on Filament 5.10 is drawn in half the time again. Filament's new dropdown
  looks for the visible one among its triggers when it starts and whenever its panel changes,
  asking the browser for styles each time - and under Filament's own `:has()` rules each of
  those asks costs the whole page. Seven dropdowns per editor made that 4.3 seconds on a page
  of twenty editors. A toolbar dropdown has a single trigger, which is the trigger whether it
  is visible or not, so it is now taken without measuring; a dropdown with several keeps
  Filament's way. Twenty editors in a repeater went from 8.4 to 4.1 seconds to the first frame
  with all of them in it

- A page with many pictures is drawn sooner. TipTap hides every resizable picture until its
  file arrives and shows it again from the picture's load handler, and every such write into
  the editor makes ProseMirror read the selection back - which made the browser work out the
  page's styles once per picture. The pictures already in a document are shown at once as the
  editor starts, in one pass. Five editors with thirty pictures each went from 3.5 to 1.0
  seconds to the first frame. The editor also no longer marks every picture that loaded; only a
  broken one is marked, which is the only mark the stylesheet draws

- Content this editor did not write no longer breaks it. Filament parses stored markup on the
  server without the editor's schema, and the browser takes the result unchecked, so markup
  from an import or an older editor arrived in shapes the schema forbids: a picture or the text
  of a `<div>` directly under the document, a table cell or a quotation holding text without a
  paragraph, an empty cell, a nested list straight after its item's words. A click on such a
  picture or a keystroke in such a cell threw "Called contentMatchAt on a node with invalid
  content", and the picture's toolbar never came. The field now fits the document to the
  schema as it loads it, the way the browser's own parser fits markup: each run of inline
  content where only blocks belong becomes a paragraph, and a container that has to hold one
  gets an empty one. Filament's own repair of list items, which put a nested list inside the
  item's paragraph, is replaced by it. Filament's stock editor has the same problem

- A picture keeps its loading hint. Filament's image node in the browser declares an id, a
  width and a height and nothing else, and the editor drops what nothing declares - so the
  `loading` that `->imageLoading()` writes was gone before the picture reached the document,
  and a hint already stored was gone the first time somebody changed anything and saved. The
  PHP half always kept it, which is why a record nobody typed into still had one. The new
  `image-loading.js` declares it on every field, whatever that field writes itself, and keeps
  `lazy` and `eager` only. Run `php artisan filament:assets` after updating - the script is new

### Changed

- Where documents are kept is the top-level `documents` key now rather than
  `media_library.documents`, because the media library is no longer the only thing reading it.
  A published config with the old key keeps working: both are read, and a model named in both
  is read for every column either names

- `filament/infolists` is no longer listed under `suggest`. It never needed installing for
  `AdvancedRichEntry`: `filament/forms` brings it, through `filament/actions`

- `guzzlehttp/promises` below 2.0.3 is refused. Laravel 13.0's HTTP client is written for 2.x
  but lets 1.5 be installed, and with 1.5 every `Http::pool()` stops with a fatal error - the
  link check among them. Later Laravel 13 releases ask for 2.0.3 themselves

- A page of editors is a third smaller. Much of what every editor carries is the same for every
  field set up the same way, and gzip could not shrink the repeats because its window ends long
  before the next editor starts. The slash menu, the find bar and the strings of both pickers -
  45 KB of JSON per editor - are written in full on the first editor of a page and named by a
  hash on the others, and a small script, `shared-settings.js`, puts them back before any
  extension reads them. The bars that float over a selection, a picture, a table or a list -
  82 KB per editor - go into a `<template>` that only the first editor carries, and every editor
  stamps out a copy as Alpine starts it. Only a page is shared this way: a Livewire update writes
  everything on every editor, since an editor already on the page is never drawn again and
  cannot be relied on to carry anything. The colour pickers draw their swatches from the palette
  their component already holds instead of writing each one out. Twenty editors went from 6.0
  to 3.2 MB of markup, 615 to 352 KB gzipped. On Filament before 5.10.2 the floating bars and
  the slash menu still travel with every editor: Filament writes each editor's own key into
  the buttons that open a dialog there, so no two editors' bars are the same. Run
  `php artisan filament:assets` after updating

- A page of editors renders faster on the server. The field keeps its answers while its state
  is hydrated, not only while it renders - filling a form asked for the whole toolbar four times
  per editor - and the counter under the field measures the document instead of writing it out
  as HTML first. Twenty editors went from 720 to about 460 ms to the first byte

## 1.7.1 - 2026-10-26

### Fixed

- Rendered content keeps everything this package adds to it on Filament 5.11. Filament 5.11
  stopped building `toHtml()` on `toUnsafeHtml()`, which is where captions, linked and
  decorative pictures, column widths, code colours and plugins' passes are applied - so on
  5.11 none of them reached the page, and a record nobody had typed into threw instead of
  rendering as nothing. `AdvancedRichContentRenderer::toHtml()` now builds the page itself.
  What a registered custom block renders stays out of the sanitiser exactly where Filament
  keeps it out - from 5.11 on, and never for a rendered block the stored document carries

## 1.7.0 - 2026-10-14

### Changed

- A page with many editors is drawn sooner. The font size field measured the size at the caret
  on every editor transaction, and the sticky toolbar looked up its offset as its editor
  started - both asking the browser for styles there and then, which on a page of editors made
  it work out every other field's changes again each time. Both wait for the next frame now,
  when the browser has the styles anyway. Twenty editors in a repeater went from 5.1 to 3.6
  seconds to the first frame with all of them in it, ten from 1.8 to 1.4. Filament's own
  editor start pays most of what is left, and the stock editor pays it too

- The stylesheet is split in two, and a page without an editor loads a third less of it. What
  can be on screen before anybody acts - a stored document wherever it is drawn, and the field
  around the editor - stays in `filament-advanced-rich-editor.css` on every page of the panel,
  so a callout or a task list in a plain Filament text entry looks the way it did. What only an
  action opens - the pickers, the menus, the media browser, find and replace, the reports and
  the dialogs - moved to `filament-advanced-rich-editor-overlays.css`, which the editor loads
  with `x-load-css` as it starts. Every page went from 128 KB (31 KB gzipped) to 80 KB (20 KB).
  The second sheet is placed straight after the first, ahead of the panel's theme, so a theme
  that overrides one of its rules keeps winning. Run `php artisan filament:assets` after
  updating, as after every update - without it the new file is not published and the pickers
  and menus are drawn without their rules

- A page of editors renders faster. The toolbar is worked out once per render instead of once
  per question about it - every tool, plugin and helper asks the bar something, and each
  question resolved all of it again, sixty-seven times for one field - and the counter under
  the field measures the document when it is drawn rather than each time Filament walks the
  form, which in a repeater was five times per field. Five editors in a repeater went from
  430 to 172 ms on the server. The measuring that turns a dropdown upwards is one script now,
  `menu-position.js`, instead of a copy in every menu's `x-data`, which takes about fifty
  kilobytes off every editor's markup. `CharacterCount::measuredBy()` is new: the closure it is
  handed runs the first time the numbers are read

- A page of editors starts without long tasks. Two things in the stylesheet made the browser
  work out styles for far more than it shows. The rules that float and centre a picture inside
  the editor were written with a bare `:has()`, which a browser tries against every element on
  the page on every style recalculation; they name the resize container now, which matches the
  same pictures and leaves the rest of the page alone. And the bars that float over a picture,
  a table or a selection - up to eight per field, rendered up front and hidden with `visibility`
  - were laid out on every recalculation while nobody could see them; until TipTap first shows
  one, it is `display: none` now, and it is shown and placed exactly where it was before. Five
  editors in a repeater went from 355 ms of long tasks to none, and the first frame with all of
  them in it came about 160 ms sooner

- The emoji and special character pickers write their strings and tab icons once per editor, as
  `data-arte-emoji` and `data-arte-characters` on the element the editor is mounted on, instead
  of inside their buttons' click handlers - which the slash menu copies, so every editor carried
  them twice. That is about 20 KB less markup per editor. A button of a project's own can still
  hand them to `openEmojiPicker()` and `openCharacterPicker()` as the second argument

- The image toolbar's two panels - alt text and caption, width and height - are an Alpine
  component now, `image-panel.js`, loaded with `x-load-src` the way the media browser is,
  instead of five kilobytes of script inside every panel's `x-data`. They work exactly as
  before; their behaviour is tested as JavaScript rather than as strings in PHP, and five
  editors carry 49 KB less markup. Run `php artisan filament:assets` after updating

- The text colour and background pickers are an Alpine component too, `color-picker.js`.
  Which mark, which command and which argument each one writes - the three things the two
  differ in, and the three ways to write nothing at all - are tested as JavaScript now rather
  than found as strings in PHP. Four copies of the script per editor are gone; the palette
  still travels with each picker

- The font size field is an Alpine component too, `font-size-picker.js`; the markup carries its
  bounds and nothing else

- The headings, alignment, list and callout dropdowns no longer carry a copy of every option's
  icon for their trigger. Filament writes each icon into the trigger's `x-effect` as a string,
  so the trigger can show the one the caret is in - the same icons the menu right below it
  already draws. The trigger works out which option is active and copies that option's icon
  out of the menu now, which takes about 10 KB off every editor's markup. It looks and follows
  the caret as before; an active option without an icon shows the trigger's resting icon
  rather than an empty button

### Added

- Definition lists: `<dl>`, `<dt>` and `<dd>`, for a glossary that would otherwise be a
  bulleted list with bold words at the front. The fourth entry of the lists dropdown, and `/dl`
  or `/glossary` in the slash menu. Enter after a term starts its description, Enter after a
  description starts the next term, Enter in an empty part leaves the list; Tab and Shift+Tab
  turn a term into a description and back, Shift+Tab takes a term out of the list, and neither
  key ever moves the focus out of the editor from inside one. Switching it on over a run of paragraphs makes
  every other one a term. The term is set in bold and the description indented, wherever the
  content is drawn, and a stored list renders whether or not the field has the feature on.
  Markdown writes it as `Term` / `: Description` and reads that back. Off by default, since most
  fields never hold a glossary: `->descriptionList()` or `description_list` in the config switches
  it on. A project that published the config gets the new key and the fourth entry in `lists` by
  publishing it again

- Ten more languages: Czech, Danish, Dutch, French, Italian, Norwegian Bokmål, Polish,
  Brazilian Portuguese, Spanish and Swedish, beside English and German. They were translated
  with an AI model and follow the words and the register Filament's own translations use for
  each, and the parity test holds every one of them against English - but no native speaker has
  read them yet, only English and German have been. Corrections are welcome as pull requests

- The slash menu ignores accents as well as case: `/enum` finds `énumération`, `/uber` finds
  `Überschrift`. `ø`, `æ`, `ł` and `ß` stay letters of their own

- Two views of what a document holds and does not draw, in the tools menu. Show invisible
  characters is Word's ¶ button: a `°` over every space that may not break, `¬` on a soft
  hyphen, a hairline on a character with no width, `↵` before a line break and `¶` at the end
  of every paragraph. Show blocks outlines every block and names the element it is written as -
  `P`, `H2`, `LI`. Nothing of either is stored: the saved HTML, the clipboard and the undo
  history are the same with them on as off, and both start off on every page load. On
  everywhere; `->invisibles(false)` or `invisibles` in the config takes them away. A project
  that published the config gets the two entries in `tools_menu` and the new `invisibles` key
  by publishing it again. Run `php artisan filament:assets` after updating - the script is new

### Fixed

- **On Filament 5.10 the toolbar's own pickers stood in the bar instead of opening over the
  text, and every dropdown logged an Alpine error.** Filament 5.10 rebuilt its toolbar dropdowns
  as a component that floats and flips a panel of its own, and moved the menu's box and position
  onto that panel. The colour pickers, the font size, the styles and the image and list panels
  have no such panel, so their menus fell into the toolbar's flow and pushed it apart; this
  package now draws their box and position itself, as Filament did before. And the attributes
  that turn a menu upwards were threaded into Filament's markup by anchors of which 5.10 keeps
  only one, so its menus got a binding to state nothing declared. The threading is all or
  nothing now and leaves 5.10's dropdowns alone - Filament turns them over itself. The trigger
  icons, which follow the caret, find their menu inside 5.10's panel too. Filament 5.7 to 5.9
  behave as before

- **`Default` in the font size menu left the text marked with the theme's own size.** The field
  applies what was typed into it when it is left, and writing from the menu focuses the
  editor, which leaves it - so the number on show went straight back onto the text, as a mark
  that no longer followed the theme. Clicking into the field and out again without typing did
  the same. Leaving applies only what was typed now, and Escape throws that away; an editor
  update while somebody types no longer replaces the number they are typing

- **In a narrow column the toolbar hung over both edges of the field**, cutting the undo and
  the bold button in half on the left where nobody could reach them. Filament never lets a
  group of buttons wrap, so the narrowest a bar could get was its widest group, and a centred
  bar split the overflow between both sides. A group in the toolbar may wrap now - one that
  fits its row is drawn exactly as before - centring and end alignment fall back to the start
  edge when a row does not fit, and a bar narrower than 24rem puts the pinned buttons on a
  row of their own instead of squeezing the rest into what they leave. Wider bars are laid
  out exactly as they were

- **A sticky toolbar kept its round top corners while it was pinned under the page header**,
  cutting two notches out of the bar with the text sliding past behind them. The bar is
  square while it is stuck now, Filament's own sticky toolbar too; a small script,
  `sticky-toolbar.js`, watches for it and sets `fi-arte-stuck`. Run
  `php artisan filament:assets` after updating, as after every update

- **Picking the emoji or the special character picker in the slash menu did nothing.** The menu
  runs the tool's own handler through Alpine and stands the editor in for the clicked element,
  but it handed `$event` over in a shape Alpine does not read, so every handler that anchors to
  `$event.currentTarget` stopped with "$event is not defined" in the console

## 1.6.0 - 2026-09-29

### Added

- The media browser can replace a file. Replace, in the panel beside Copy link and Download,
  puts a new file in the selected one's place and keeps its id, so every document using it shows
  the new one from its next render - a price list is replaced once, not once per page that links
  to it. The picker only offers what may take the place, and the server checks it again: the same
  family always, and the same ending on a plain disk, whose path is the id, and for a document,
  whose card downloads under its name. With Spatie the row stays - uuid, key, owner, order,
  description - and it takes the new file's name, which the library, the panel and every card
  found then say; the conversions are made again from the new file; a picture, a film and a
  sound may change format. The open editor follows at once, and a sized picture keeps its width
  and takes the new picture's shape. On everywhere, and `->mediaLibraryReplaceable()` or
  `media_library.replaceable` narrows it. A pool of a project's own offers it by implementing
  the new `ReplacesMedia` beside `MediaSource`, which is unchanged

- A shared library can be opened for deleting: `->mediaLibraryDeletable()`, with a closure that
  says who, or `media_library.deletable`. Left alone it is what it was - only a record's own
  attachments may be thrown away

- Deleting and replacing reach every entry using the file. The dialog before either names the
  entries - how many, and a few of them by title - and afterwards a deleted file is taken out of
  each of them, and a replaced one is pointed at in each: the address, a card's name and size,
  and the shape of a sized picture. The change is made in the stored HTML or document tree where
  it lives, and saved through the model. The field's own column is found without being told;
  other models and columns are named with `->mediaLibraryDocuments()` or
  `media_library.documents`

- Deleting and replacing ask in Filament's own confirmation dialog rather than the browser's:
  it follows the panel's theme, dark mode and language, names the file in its heading, and
  Escape, Cancel and a click beside it all leave everything as it was. A delete is red, a
  replacement a warning, and Delete shows that it is working while the entries are rewritten

- The bars over what came out of the library all end in the same actions. A picture can be
  replaced from its own bar, a card can be downloaded - under the card's own name - and a video,
  a sound and an embed have a bar at all: Replace, Download and Remove for a player, Replace and
  Remove for an embed, whose Replace is the embed dialog filled in with it

- A test that holds every language in `resources/lang` against English - the same lines, the same
  placeholders, no blank line and no slash alias without a word to type - and a Translations
  section in `CONTRIBUTING.md`, so a third language is a folder and a pull request rather than a
  risk. Laravel answers a missing line from the fallback locale, which is why nothing else ever
  noticed one

### Changed

- The panel's actions are a grid of equal cells, two over two and as wide as the panel, instead of
  a row of buttons as wide as their labels. One that does not apply is left out and the last odd
  one widens, so there is never a hole beside a button. Replace is drawn as soon as a file is
  selected and pressable once the server has said what may take its place, so the grid no longer
  changes shape when the details arrive

## 1.5.0 - 2026-09-28

### Added

- The media browser takes documents. A pdf, a spreadsheet, an archive - anything that is taken
  away rather than drawn - has a tab of its own, a tile in the colour of the card it becomes,
  and is inserted as the download card, which until now had no way in at all. Selecting a card
  puts a bar over it: Replace opens the browser on the documents with that file already picked,
  and the choice takes the card's place; Remove takes it out. `file` opens the browser on the
  documents and is in the slash menu. It works the same with a media collection and on a plain
  disk, and a link to somebody else's document becomes a card too

- Which files the browser takes is one list per family: `media_library.types`, and
  `->mediaLibraryTypes()` per field, merged one family at a time so a field says only what it
  changes. Documents are named by their ending and ship as exactly the endings the card has a
  colour for; `['*']` takes every ending. A document is taken only where its content agrees with
  its ending, and it is stored under that ending - so what arrives as `.pdf` is served as a pdf -
  while a short list of endings a server or a browser would run as the site (php and its
  relatives, html, svg, xml, js) is refused whatever the list says. An upload the browser refuses
  is named in the dialog rather than simply never turning up

- On a plain disk, what the browser uploads is stored under the name it came with, made safe
  for an address and followed by six random characters - `quartalsbericht-q3--7kq2xm.pdf` - and
  shown without them. Filament's forty-character hash is fine for a picture, which is recognised
  by looking at it, and useless for a document, which has no thumbnail and is found by its name;
  the random part is what keeps the address from being guessed. Files already on the disk keep
  the names they have

- The media browser stopped being about pictures, and now shows what is in a file before you
  open it. A film gets its first frame through the `ffmpeg` binary; a sound gets whatever
  cover art its ID3 tag carries, read here rather than through a dependency. Neither is asked
  for twice - a file that cannot produce a cover is marked and skipped - and one listing makes
  at most three, so a library of forty films fills itself in over a few openings instead of
  stalling the first. `php artisan arte:media-covers --retry` forgets every mark, which is
  what a project runs the day it installs ffmpeg; `--prune` clears the companions of files
  that are gone

- An alt text now belongs to the file rather than to the insert. The panel beside the preview
  carries one field - alt for a picture, title for anything else - saved as you leave it and
  used as the default everywhere that file is used afterwards, so one photograph stops being
  described three different ways in three articles. The image toolbar still edits a single
  insert, which is the point: global is a default, never a lock. On a disk it lives in a JSON
  document beside the file; with a media collection it is two custom properties. A description
  typed against an upload that is not saved yet is held and written the moment the file
  becomes real

- A YouTube or Vimeo embed can live in the library like any other entry, with the service's
  own still on its tile and a tab of its own. Picking one and pressing Submit runs exactly
  what the embed dialog runs, so nothing about what a document stores has changed

- **From a link**, beside Upload: one field that takes any address and works out what it is.
  A YouTube or Vimeo link becomes a library entry; anything else is a file somebody else
  hosts, inserted as a link and stored nowhere. It began as two buttons under the grid -
  "Embed" and "From an address" - which asked people to know which dialog their link belonged
  in before they had the answer, and sat below the tallest column so a short list left a field
  of nothing above them

- Download beside Copy link in the panel, and Delete where the library is this record's own
  attachments. Not in a shared library: the file may be in another record's content that
  nobody standing there can see. An embed has neither - it has no bytes to download and no
  file to delete - and its Copy link hands over the watch address rather than the frame one.
  Its still is shown with a play mark, and only pressing it loads a player

- Five named toolbar presets, `->preset('minimal' | 'comment' | 'blog' | 'default' | 'full')`,
  each answering for the main bar, the overflow, the tools menu, the bar over a selection and
  whether uploads are taken - four decisions a comment box needs made together, which until
  now meant copying the shipped arrays and shrinking them by hand. `default` is the shipped bar
  under a name; `full` also places `fontFamily`, `textCase`, `language` and `strike`. Add your
  own, or replace a shipped one, under `toolbar_presets`. A field's own `->toolbarButtons()`,
  `->moreTools()`, `->toolsMenu()`, `->textToolbarButtons()` and `->fileAttachments()` still
  win, one bar at a time

- `->notion()`, the mode with no toolbar: the slash menu, the block grip and the bar over a
  selection carry the field. It takes uploads, because the slash menu is its only way to a
  picture, and a preset named beside it puts a bar back

- A statistics dialog in the tools menu: words, characters, characters without spaces, blocks
  and a reading time (`statistics.words_per_minute`, 200 by default). Counted the way the
  counter under the field counts, so its characters are the number `maxLength()` refuses a
  save over

- A preview in the tools menu that draws the document the way the page will: through the same
  renderer and sanitiser `AdvancedRichEntry`, `AdvancedRichColumn` and `<x-arte-content>` use,
  in a sandboxed `<iframe srcdoc>` that loads your stylesheet - `->previewStylesheets([...])`
  and `->previewWrapperClass()`. A field given no stylesheet gets no button: the package has
  no front-end CSS to lend it. `->configureRenderer()` and `getRichContentRenderer()` on the
  field build that renderer once, for the preview and for what a save parses

- `->enforceMaxLength()`: the editor refuses a keystroke that would take the document past
  `maxLength()` instead of letting the save be refused later. Off by default - a comment box
  blocks, an article warns. A document already over the limit still opens and can be
  shortened, and an undo is never refused

- Rules about what a document holds: `->minWords()`, `->maxWords()` and
  `->mustContain(['heading', 'image', 'link'])`, by TipTap's own node and mark names. They
  stand down on an empty field, which is `required()`'s business, and a word rule turns words
  on in the counter. `DocumentContent::contains()` asks the same of a column without a field

- `RichContentSaved`, dispatched once per rich content column that changed on a model using
  `FiresRichContentEvents` - the hook for optimising pictures, checking links or clearing a
  render cache. It carries the record, the attribute, the content before and after, and
  whether the save created the record. A save that changed another column says nothing

- A link can point at a record instead of a typed address:
  `->linkSources([LinkSource::make('articles')->using(fn (string $search): array => ...)])`
  puts a search above the URL field of the link dialog, and picking a result fills in the URL,
  which stays what the link stores

- `AdvancedRichContentRenderer::make()->fromMarkdown($markdown)`, the mirror of
  `toMarkdown()`. GitHub-flavoured, with footnotes kept as text, loose content put back into a
  paragraph, task lists kept apart from plain bullets and `allow_unsafe_links` off. Nothing to
  install: `league/commonmark` comes with Laravel

- A format brush: pick the formatting up at one passage and put it down on another, once, or
  kept armed with a second click. It carries the marks this field's schema declares and never
  a code run, a link or a language. Ships off: `->formatBrush()`, then put `formatBrush` on a
  bar, over a selection or in `more`

- Changing the case of a selection - Sentence case, lower case and UPPER CASE - and Shift+F3 to
  cycle through them the way Word does. Nothing is stored but the letters. Registered without
  a button: `textCaseSentence`, `textCaseLower` and `textCaseUpper` for `more`, or the
  `textCase` token on a bar or over a selection

- Today's date, the time, or both written into the document, in the formats the schema already
  uses for dates unless `date_time.formats` or `->dateTimeFormats()` name others. Ships off:
  `->dateTime()`. The way in is the slash menu (`/date`, `/heute`), or `insertDate`,
  `insertTime` and `insertDateTime` in `more`, or the `dateTime` token on a bar

- A block steps in and out with Mod+] and Mod+[, written as `margin-inline-start` so it holds
  on the page. Ships off: `->indent()`, with `->indentStep()` and `->indentMax()`, and
  `indent` and `outdent` to give it buttons

- Typography while typing: straight quotes become the ones the language uses, `...` becomes
  `…` and `--` becomes the language's dash - straight after a word (`9--17`), or between two
  spaces once the second is typed (`Wort -- Wort`). English and German ship, others go
  under `typography.languages`. Ships off, because it rewrites what somebody types into what
  is stored: `->typography()`, and `->typographyLanguage()` where the app's locale is not the
  document's

- Video and audio from your own server: `video` and `audio` place a `<video>` or an `<audio>`
  with an address, a poster, a title, a preload hint and a loop. Registered without a button -
  the media browser and the slash menu (`/video`, `/audio`) are the way in - and
  `->media(false)` takes the node and the buttons away. Players already stored keep rendering
  either way

- `->fileAttachmentProvider()` on `AdvancedRichEntry` and `AdvancedRichColumn`, beside the disk
  and visibility they already took, so a view page resolves an upload the way the field does

### Fixed

- **A mention searched on the server answered "No results match your search." from Filament
  5.8.3 on.** Filament 5.8.3 sends mention items to its script as `{id, label}` pairs and typed
  the conversion for labels only, so the rows this package's `MentionProvider` answers with - a
  picture and a second line beside the label - were a `TypeError`, and every search a 500.
  The field answers the search itself now, with rows in the order the provider gave them, on
  every Filament release from 5.7 on; Filament's own menu, wherever this one is switched off,
  still gets the shape its version expects. v1.4.0 has the same failure on Filament 5.8.3 and
  later

- The editor view carries what Filament 5.9 added to its own: the `hasStickyToolbar`,
  `hasMinimalCustomBlockControls` and custom block label options its script now reads,
  `->searchableCustomBlocks()` and `->customBlocksGrid()` with block icons, `->stickyPanels()`,
  and a label on the panels' close buttons. Each is asked for only where the installed
  Filament has it, so the view still renders on 5.7 and 5.8. Its `--max-height` is left out on
  purpose: Filament turns it into a cap on the box the floating toolbars are positioned in,
  which clips them, and this package caps the document one element in

- Opening a document with a file card in it changed the document with nobody touching it.
  `tiptap-php` parsed the card's drawn kind, name and size as text inside a node the editor
  holds as an atom, and the editor dropped that text the first time it read the paragraph
  again - which the broken-image check made happen on every load, by writing its mark onto the
  paragraph around ProseMirror's own placeholder image. So a draft was saved for every such
  document, the next visit offered to restore it, "leave site?" asked about work that did not
  exist, and the counter, the statistics dialog and the word rules disagreed about the same
  document - the dialog counting a card's `PDF` and `88 KB` as words. The editor is handed the
  card as it holds it, every count reads what was written, and the broken-image mark is only
  ever set on a picture's own wrapper. `toText()` still puts a card's name in plain text

- Changing the case from the toolbar threw `RangeError: Applying a mismatched transaction` and
  left the dropdown open. The command dispatched a transaction of its own inside the chain the
  toolbar runs, and `editor.can().setTextCase()`, which only asks, changed the text. It writes
  into the transaction it is handed now

- `->embeds(false)` with `embed` on the bar threw a `LogicException`, and the field did not
  render at all: the name stayed on the bar after its tool was gone. `embed` is a token that
  disappears with its feature now, the way `characters`, `find` and `help` always were

- A picture uploaded through a media library was rendered as an `<img>` with its measurements
  and no source wherever the renderer had no attachment provider: Filament's pass assigns the
  resolved address unconditionally, so "nothing resolved" erased a good one. The stored
  source is kept where the id resolves to nothing

- A caption under a resized picture was centred on the column rather than under the picture,
  and centring a picture did nothing at all - a `<figure>` is a block as wide as the column.
  The figure is boxed to its picture along the axis the text runs now, written inline so it
  holds on the page too

- The character counter read `1,234` before the first keystroke and `1.234` after it; both
  halves format in the app's locale now. And a `maxLength()` of `0` - no limit - no longer
  reads `0 / 0 characters` in red

- A film or a sound already in a media collection keeps resolving when the browser stops
  offering its format. The pool was both the list and the authoriser, so the day video became
  the formats a browser plays, an `.mkv` embedded in a published article lost its address with
  nothing raised. The scope - the collection, the model, the record, or a shared library's own
  closure - is what a stored id is measured against now; what the browser offers narrows the
  listing alone

- A document stored on a disk is found by the name the grid shows it under. The search ran
  against the stored name, so typing `quartalsbericht-q3.pdf` - which is what the tile, the
  panel and the card all read - matched nothing

- A file already on the disk keeps the name it has. Any name holding two dashes and six
  characters before its ending was read as one this package had written and shown shortened, so
  `team--photo1.png` was listed, and inserted, as `team.png`. What this package stores now
  always opens its random part with a digit

- A card is labelled with its file's ending where the media row's name carries a dot of its
  own: `Quartalsbericht Q3.2024` was read as a name ending in `2024`, and the card lost its
  `.pdf` - on the label, on the download, and on the badge

- An upload is filed under the family its ending names where `finfo` names another. An `.m4a`
  is an MP4 container and is often read as `video/mp4`, which refused a sound the audio list
  names outright while an identical file already on the disk played

- A family whose whole list is refused - `['image' => ['svg']]` - narrows to nothing rather
  than to everything. The conditions behind its tab were empty, and a database reads an empty
  group of conditions as every row

- A conversion is handed to a picture rather than to anything whose type starts with `image/`.
  A CAD drawing is `image/vnd.dwg` to `finfo`, so its card pointed at a picture nothing had
  made, and a picture whose type was never recorded lost the conversion it should have had

- An address typed into **From a link** becomes a card only where its ending is one the field
  takes. A dot in the last part of a path is not an ending, and `twitter.com/john.doe` was
  inserted as a download called `doe`

- The media browser leaves the uploads of other mounted actions alone. Any open action holding
  a `file` field had its uploads measured against this field's list, named as refused in a
  dialog about something else, and taken out of the form they were attached to

- The Livewire preview list is put back after a pending document has been drawn. It governs
  every temporary upload in the request, and widening it for one tile left it wide

- `['*']` does not take an ending that runs on the reader's machine - `exe`, `bat`, `hta`,
  `vbs`, `ps1`, `jar` and their relatives - and an `.svg` is refused by the listing as well as
  by the upload, the way the deny list says. Naming one outright is still a project's own call

- A field with no pool to browse offers no `file` button. It fell back to Filament's own
  dialog, which takes four picture formats and inserts them as pictures

- A film or a sound picked from a media collection pointed at the field's conversion rather than
  at the file, wherever `spatie.conversion` was set - a still where the reader asked for the
  film. A conversion is a picture made from a file, so it is now only ever used for a picture;
  the same rule keeps a document card from pointing at a JPEG of page one

- A field built on this package was a fatal error on `filament/forms` v5.8, before it drew
  anything. v5.8 gives `RichEditor` a `$maxHeight` of its own, declared `string|Closure|null`,
  and the property here has carried `int` since it was written against a version that had
  nothing to override - PHP refuses a redeclaration that widens a property's type. It failed
  at class load, so a panel holding one field went down whole rather than losing a height.
  The property matches the parent now, and the bare number `maxHeight()` has always accepted
  is turned into a string as it arrives, so `maxHeight(400)` still means `400px`. A project
  held on v5.7 never saw this

- `e` and `p` in a date format are read as the zone tokens `date()` calls them. Both were
  left out of the list that decides whether a format carries a time, because Carbon emitted
  them as bare letters and a letter says nothing about an instant - Carbon 3.14 resolves them
  the way `date()` always did, which left `Y-m-d e` naming the application's timezone beside a
  date that had never been read in the displayed one. A format that names a zone is about an
  instant, which is the reason `I`, `O`, `P`, `T` and `Z` were already counted, so these two
  are counted beside them whatever version of Carbon is installed rather than letting the
  installed version decide which day a value lands on. Worth knowing: a date-only format
  carrying `e` or `p` now follows the display timezone and can move a day, exactly as one
  carrying `T` always did. `x` and `X` stay out, because what they expand is a year

### Changed

- **A field refuses to render where Livewire's nesting limit would break it.** Text inside a
  list item is eleven levels deep in the document the editor entangles, and Livewire answers
  anything deeper than `payload.max_nesting_depth` - ten unless a project raised it - with a
  500 the first time somebody types in a list. The field reads the effective limit when it
  renders and throws, naming both numbers and the fix, instead. An installation that never
  raised the limit and never used a list worked until now and will not render after this
  update: raise it to 32 (see Installation), take the check off with `->nestingCheck(false)`
  or `nesting_check`, or ask for less with `->nestingCheck(16)`. A limit of `null` - Livewire's
  "no limit" - passes

- The shipped bar has one `mediaBrowser` button where `image` and `embed` stood. The embed stays
  registered: the slash menu has it, and `embed` named on a bar still draws it. A published
  config keeps the bar it has

- The library browser answers to `image` and `mediaBrowser`, and no longer to `attachFiles`,
  which is Filament's own upload dialog again - taking that name had left a project no way to
  get the plain dialog back. A bar naming `attachFiles` to reach the library should name
  `mediaBrowser`

- `ext-intl` is required. The counter formats its number through `Number::format()`, which needs
  it, and did so without saying; `filament/support` requires it as well, so few installations
  will notice. `symfony/mime` is required too: the media browser reads its table of endings and
  types

- The bar over a selection appears wherever a mark means something - in a heading, a list item,
  a quote and a table cell - rather than in a paragraph only, and no longer over a selected
  picture. On a field without a toolbar it is the only way to a link or a colour

- The tools menu ships as `['find', 'accessibility', 'statistics', 'preview', 'sourceCode',
  'help']`. A published config keeps the list it has

- The help dialog, and the statistics dialog beside it, close with the cross, Escape or a click
  beside them; the Close button in their footer is gone

- `media_library.accepted_file_types` and `->mediaLibraryAcceptedFileTypes()` are replaced by
  `media_library.types` and `->mediaLibraryTypes()`; neither had shipped in a release. Pictures
  still follow Filament's `fileAttachmentsAcceptedFileTypes()` unless they are named. Video and
  audio are the formats a browser can play rather than anything `video/*` or `audio/*`, so a
  `.mkv` - which no browser plays - is no longer taken

- The two inputs under the grid are gone. The alt text moved into the panel beside the file it
  describes, and the address moved into `+ Add` - which is what the grid looked like it was
  for all along

## 1.4.0 - 2026-08-27

### Fixed

- Clicking from the alt text into the caption closed the whole panel. Both fields wrote to
  the document on every blur, and writing is what closes the panel: the transaction makes the
  floating toolbar re-evaluate, the toolbar is rebuilt, and the panel inside it comes back
  closed. Fine when somebody is finished, wrong the moment they move from one field to the
  next. A blur now only writes when focus is actually leaving the panel - `relatedTarget`
  answers that - so moving between fields writes nothing and clicking away writes once. The
  size panel beside it never had the problem because it writes on its own button; this is the
  same rule stated for a panel that has no button, and it lives in the shell both are built
  on so the next panel with two fields inherits it.
  Found alongside it and fixed too: the write asked the editor where the picture was at the
  moment it ran, and by then the answer could be wrong - focusing a field collapses the node
  selection to a caret. The panel now remembers which picture it was opened on, which is what
  the method beside it already did for reading

- The bar over selected text was drawn on top of the bar over a selected picture. Filament
  decides per toolbar whether to show, and the two answers disagree about a picture selected
  inside a paragraph: the text bubble asks only whether the selection is non-empty and sits
  in a paragraph, and a selected picture answers yes to both. The bubble now stays out of the
  way while a node is selected - which is the general rule rather than a rule about pictures,
  since a node selection is not a text selection and bold, italic and a link have nothing to
  say about one

- A floating toolbar was cut off at the bottom of a field that had `maxHeight()` set. The cap
  was on the box Filament puts those toolbars in, which made it a scrolling ancestor of them,
  and a scrolling ancestor clips what its children position outside it. The cap sits on the
  document one element in now: the text still scrolls inside the field, and the bar over a
  picture near the foot of it can reach past the border. Raising `z-index` does not help with
  this and never did - clipping by a scrolling ancestor is geometry, not paint order

- A picture that was both marked decorative and given a link produced a link with no
  accessible name: the mark tells a screen reader to skip the picture, the picture is the
  whole of the link, and what is announced is "link" and nothing else. Each half is right on
  its own, which is why nothing caught the pair - least of all the accessibility check, whose
  alt text rule had just been taught to stay quiet about marked pictures. It is now the
  seventh rule, `decorative_link`

- A plugin that was both registered with `extendWith()` and handed to a render ran its
  `TransformsRenderedHtml` pass twice, wrapping whatever it wraps inside a second copy of
  itself. The plugin list is deduplicated by class now, the render's own copy winning, which
  is what the method always claimed to do

- The image link dialog could close having written nothing. The editor selection can arrive
  described as text rather than as a node, and `updateAttributes` then finds no picture; the
  media dialog has carried the correction for this at the same call site for some time, and
  the link dialog now does too

- `getImageLoading()` handed back whatever string the config held rather than one of the two
  hints it documents, leaving the whitelist to whichever caller remembered it

### Added

- The size a picture was measured at, written onto it as it is inserted, so a browser knows
  the shape before it has the file and the article below stops jumping when it arrives. The
  measuring already happened for the media browser's own listing; what was missing was the
  one step between. One thing to know: Filament renders `width` as an inline `style` as well
  as an attribute - the pair this package's resizing drags - so the measured size is also the
  displayed size. Pages carrying the usual `img { max-width: 100%; height: auto }` gain the
  aspect ratio for nothing, and inside a Filament panel that rule is already part of the
  preflight; a page that caps the width and lets the height stand should turn this off. Both
  numbers are written or neither, since half a pair says nothing about the shape and a lone
  width is a picture squashed to a strip. A file the measuring could not read is inserted
  without them. Per field: `->imageDimensions(false)`; project-wide: `images.dimensions`

- `loading` on an inserted picture, off unless asked for: `->imageLoading('lazy')` or the
  `images.loading` key. Off is the considered answer rather than the timid one - a field
  cannot know where on a page its pictures land, and `lazy` on the one above the fold delays
  the largest contentful paint rather than helping it, which is usually the number somebody
  switching it on wants to improve. `->imageLoading(false)` keeps one field eager where a
  project turned it on everywhere, the same pair of answers `->cached(false)` gives

- A picture that carries nothing worth describing: a divider, a texture, a flourish beside a
  heading the words already say. The button writes an empty `alt` together with
  `role="presentation"`, and the pair is the whole point - an empty `alt` on its own is
  indistinguishable from a description somebody forgot, which is exactly what the
  accessibility check has to report as a fault. The check knows about the mark and stops
  reporting it, because reporting a decision is how a check teaches people to switch it off.
  Turning it on clears the alt text, since a description and "there is nothing to describe"
  cannot both be true; turning it off leaves the empty alt rather than inventing one. The
  empty `alt` is written by a pass over the rendered markup rather than by the schema:
  `tiptap-php` drops any attribute whose value is blank, which is right for every other
  attribute and exactly wrong for this one - an `alt` of nothing is not the absence of an
  `alt`.
  Off unless asked for, and that is the considered answer rather than caution: the whole
  of what the mark buys is a check that stops reporting a deliberate empty `alt`, and
  that check ships off as well - so on an ordinary field it would be a fourteenth button
  on the image bar whose effect nobody ever sees. Switch it on beside `->accessibility()`,
  which is the only place it pays. Per field: `->imageDecorative()`; project-wide:
  `images.decorative`

- Where a picture points: an address and whether it opens in a new tab, rendered as an `<a>`
  around it. With a caption the anchor goes around the picture inside the `<figure>` rather
  than around the pair - a caption is text about the picture rather than part of what is
  being linked, and an anchor wrapping the `<figcaption>` makes those words a click target
  nobody aimed at. `rel="noopener noreferrer"` is written with a new tab whether or not
  anybody asked, the same reasoning the text link dialog applies. What may be written is
  `http`, `https`, `mailto`, `tel` and any address with no scheme at all, since `/articles/7`
  is the commonest thing anybody types here; the colon is looked for after the first slash,
  so `/a:b` stays a path. Anything else is dropped rather than escaped, and the check runs in
  the browser and again in PHP because a document can be edited in the source view without
  ever passing the dialog. A picture already inside a link is left alone. Per field:
  `->imageLink(false)`; project-wide: `images.link`

- A seam for packages that add a node of their own:
  `AdvancedRichContentRenderer::extendWith(MyPlugin::make())`, once from a service provider,
  and every render declares it. The editor half was already open and is Filament's - a
  `RichContentPlugin` handed to a field gets its extensions and its tools - but the call this
  package is built around is `make($content)->toHtml()` with nothing else said, and a node
  that only survives when somebody remembers to name its plugin is a node that disappears
  from the page the day somebody forgets. That is the bug this package found seven times in
  itself. Registering the same plugin twice registers it once, because service providers run
  in an order nobody controls, and a render handed its own copy keeps that one

- `TransformsRenderedHtml`, for the half a schema cannot do. An attribute comes out the other
  side as an attribute; what it cannot become is a `<figure>` around a picture or an `<a>`
  around it. This package needs that four times over and did it privately; a plugin
  implementing the interface now gets the same pass, after this package's own and after the
  code highlighting, and still before the sanitiser. Registered plugins are part of the
  render cache key as well - one that only transforms markup declares no extension, and the
  extension list the fingerprint was built from could not see it

## 1.3.1 - 2026-08-27

### Fixed

- This package's own test suite passes again on the oldest dependencies it supports. Two
  assertions in the image float tests pinned `width: 200px`, and Filament writes that width
  with its unit on current releases and without one on `filament/forms` v5.7.0 - so two
  tests about where a picture sits failed over a spelling that says nothing about it. They
  read the number now rather than the way it is written, which is the decision the helper
  beside them already made when it sorts declarations instead of matching a string. Nothing
  that ships changed: `1.3.0` renders exactly what this does, and only a
  `composer update --prefer-lowest` against these tests ever saw the difference

## 1.3.0 - 2026-08-27

### Added

- Checkboxes that can be ticked on a view page, with the tick written straight away:
  `AdvancedRichEntry::make('content')->tickableTasks(...)`. Off unless asked for, and asked
  for with a question rather than a switch - a view page is shown to people who may only
  look, and this package does not know your policies. The callback is handed the record and
  is asked again when the click comes back, because the button was drawn for somebody who
  may write and a request is not a button. Only the one attribute is assigned, so the update
  Eloquent sends is the one column, and the document is edited where it lies rather than
  rebuilt through the editor - a round trip through the schema would rewrite every node on
  the way past. The item is addressed by its position in document order, which is the order
  it was drawn in; an index naming no item writes nothing rather than a guess. The buttons
  are added after the sanitiser, which is the opposite of every other pass here and is the
  point: a `wire:click` is not on its allow list. The control becomes a `<button>` with
  `aria-pressed` rather than the label the renderer draws, because on a page where the box
  does something the thing that does it has to be reachable with a keyboard. The items are
  found by the attribute the parser itself keys on rather than by a class, and the count is
  checked against the stored document before a single button is drawn - a merge tag or a
  custom block renders markup of its own, past the sanitiser, and an `li` in it shaped like
  a task item would shift every index after it. A shifted index does not fail loudly, it
  ticks the neighbour, so disagreement leaves the boxes as they were

- Where a picture sits: three buttons on the image toolbar - left, centre, right. Left and
  right let the text run past it, which is the oldest thing anybody has ever asked an editor
  for and the last piece of laying a picture out that was missing; the size, the rotation and
  the caption were all already there. Centre is not a float and cannot be one - CSS has no
  way to run text down both sides of a block - so it is what every editor means by centre:
  the picture on its own line, in the middle, with the text above and below. Pressing the
  placement a picture already has takes it off, so three buttons cover four states; the
  callouts already work that way. The button of the current placement is drawn active, and
  that had to be spelled out: Filament decides active by asking `editor.isActive(<the tool's
  name>)`, which only ever recognises a node or a mark, and a placement is a global attribute
  on the image node. The placement rides in the inline `style` like the rotation does,
  because that is what survives the sanitiser, and it is whitelisted to three words before it
  is written - nothing in the stack validates CSS. The gap beside a floated picture is
  written with it, since the page a document lands on has not loaded this package's
  stylesheet and a bare float has the words against the frame; `images.float_gap` sets it,
  and null writes the bare `float` for a project that would rather draw the gap itself. A
  captioned picture moves its placement out to the `<figure>`, because placing a picture
  inside a block places it within the block rather than placing the block. Inside the editor
  the node view's outer box is placed instead of the picture, which is the element a
  paragraph actually lays out. Per field: `->imageFloat()`; project-wide: `images.float`

- An excerpt: `AdvancedRichContentRenderer::toExcerpt()`, the first few lines of a document
  for a meta description, a teaser or a card. The length is the length of the text and the
  marker is added on top, the way `Str::limit()` counts, because a second convention for the
  same thing is one to look up every time. The cut falls on a word boundary, and nothing is
  appended where the text already ends in a full stop - `Der erste Satz.…` is two marks
  doing one job, and the cut lands there more often than it looks, since it backs up to the
  last space and the word before a space is regularly the last of a sentence. The cutting
  itself is `Excerpt::from()`, a plain function on a string, usable on text this package did
  not produce. Defaults under the `excerpt` config key; per call: `->toExcerpt(200, ' …')`

- `<x-arte-content :content="$article->content" class="prose" />`: the document on a page as
  one tag, instead of three lines of renderer assembly in every template - and instead of
  the mistake those three lines invite, which is reaching for `toUnsafeHtml()` because the
  name of the safe one is longer. It draws a `<div>` around the document and hands it your
  attributes; `:tag` draws something else or nothing at all. The props follow the renderer,
  and `:renderer` takes one you built yourself for anything they do not cover

- `AdvancedRichEntry` and `AdvancedRichColumn`, for the view page and the table. The
  alternative is `TextEntry::make('body')->html()`, which prints the markup as it lies in
  the column - so a picture whose `src` is an attachment id renders broken, a mention
  renders as an empty span and a custom block renders as nothing. Those are resolved by the
  renderer and by nothing else. Both read what the record already declares about the
  attribute where it implements Filament's `HasRichContent` - its plugins, its merge tags,
  its mention providers, the disk its pictures are on - and anything set on the entry or the
  column wins over that. The column's default is the excerpt rather than the markup, because
  a row is one line high: plain text, so everything `TextColumn` does with plain text still
  works, with `->excerptLength()` to change it and Filament's own `->html()` to render the
  document instead. Both need `filament/infolists` or `filament/tables`, which are `suggest`
  rather than dependencies

- A render cache: `->cached()`, off unless asked for. The key is the content *and* the
  configuration - the same article rendered with anchors, with a different code theme or
  with another set of named styles is another page, and a key built from the content alone
  would hand one of them the other's markup. The fingerprint covers the extension list as
  the objects themselves, so a node a project's own plugin contributes is part of it too.
  Markup, plain text and Markdown are kept apart, and Markdown per set of converter options.
  Two things it cannot see, both named in the documentation: what a closure closes over, and
  what a mention provider will answer - `->cacheKey()` is the way to say so. Where the
  markup can hold a temporary URL, the lifetime is capped at the life of those URLs, since a
  page cached for a day would spend the rest of it showing broken pictures. Defaults under
  the `render_cache` config key

### Fixed

- A highlighted code block no longer loses half its syntax inside prose styles. The colour
  was written once, on the `<pre>`, and everything inside took it by inheritance - which
  loses to any rule naming `code` directly. Filament's own prose styles do exactly that
  (`.fi-prose code { color: var(--prose-code-color) }`), and so does Tailwind's typography
  plugin. In a dark panel that drew white text over the light theme's white background, so
  every token the theme gives no colour of its own - the brackets, the commas, the spaces -
  disappeared while the coloured ones stayed. It reads as a highlighter that swallowed the
  punctuation. The `<code>` now carries `color: inherit`, which beats a stylesheet and still
  follows the `<pre>` when a project swaps a pair of themes over

- Inside a Filament panel, a code block given a pair of themes now swaps to the dark one on
  its own. The swap was documented and left to the project, which is right for a front end
  and wrong for the one place where "dark mode" has a single meaning: the package stylesheet
  is registered with Filament and loads nowhere else, so it ships the rule

- Seven things stopped disappearing from a plain render of a stored document, and it was one
  bug found seven times: an extension arrived only with the plugin that puts its button on
  the toolbar, so `AdvancedRichContentRenderer::make($article->content)->toHtml()` - the call
  every front end makes - dropped it without a word. A task list came back as an ordinary
  bullet list with every tick gone; a font size, a typeface, a line height, a highlight, a
  writing direction and an image rotation were simply not there. The page just looked plainer
  than the editor did, and nothing said why. All seven are declared unconditionally now, on
  the reasoning this renderer already states four times over for the anchors, the embeds, the
  callouts and the captions. A field's own plugins still win where they are handed over -
  they carry that field's configuration. `RenderCompletenessTest` is the guard: a feature
  added without a line in the renderer fails it

- A font size can no longer carry a second CSS declaration out of the document and onto the
  page. The size was interpolated into a `style` attribute with no check at all, and it does
  not only arrive through the parser - the document the browser submits carries it verbatim
  into the PHP editor. A size of `1px; position: fixed; inset: 0` rendered as exactly that,
  and Filament's sanitiser passes `style` through untouched, so it became an overlay over
  the page. It is whitelisted now to a number and an optional CSS length unit, which is the
  pattern Filament's own `ImageExtension` uses on a width and a height - and the guard every
  sibling that writes into `style` already had: the typeface, the highlight, the spacing and
  the rotation

- A named style stays on a block the picker was narrowed away from. The browser half
  declares the style attribute over all five block types; this half declared it only over
  the ones the configured styles happened to name, so a project that narrowed a style to
  paragraphs lost it the moment somebody styled a paragraph and then turned it into a
  heading - the editor kept it on screen and the save threw it away. Narrowing says where
  the picker may offer a style, not that the same words stop being a lead once they are a
  heading. Which classes count is unchanged: a class the project never declared is still
  dropped

- A turned picture stays turned on a plain render of a stored document. The rotation
  attribute was only declared where `ImageResizePlugin` was handed to the renderer, so
  rendering an article without naming the plugin quietly straightened every turned picture
  in it. `AdvancedRichContentRenderer` declares it unconditionally now, on the same
  reasoning as the anchors, the embeds and the callouts: a renderer that has to be told is
  one that drops it the day somebody forgets to say so

- `toText()` no longer breaks a sentence apart at a link, a bold word or a mention. TipTap's
  text serialiser puts its block separator between *any* two children rather than between
  blocks, so `<p>Hallo <strong>Welt</strong>!</p>` came back as three lines, two of them one
  word long - the shape a search index and an excerpt both fall over. Adjacent pieces of
  text are joined into one before serialising, which is what the mention pass already did
  for the sentences it touched

- `toText()` spells entities out instead of handing back the escaped text the serialiser
  produces. Escaping is right on the way into markup and wrong in the one method that
  promises there is none: an index holding `Tom &amp; Jerry` does not answer a search for
  Tom & Jerry, and a meta description built on it says the entity out loud. Whoever prints
  the result is printing text, and escaping text for a page is `{{ }}`'s job

## 1.2.0 - 2026-08-27

### Added

- Callouts: the note, tip, warning and danger boxes every documentation site has. One node
  with the kind as an attribute rather than four nodes, so turning a note into a warning is
  a change of colour rather than a delete and a rewrite, and pressing the entry for the kind
  you are already in takes the box off. They hold blocks rather than text, so a callout can
  carry a list or a second paragraph - which is the difference between an infobox and a
  coloured sentence. The `'callouts'` token puts one dropdown on the shipped toolbar next to
  the quote, the same kinds are in the slash menu under *Style*, and typing `:::warning ` at
  the start of a line makes one as well. `data-type="callout"` says it is one and a class
  says which kind, because those are the two attributes Filament's sanitiser keeps - so the
  colour survives the trip to a page rather than sitting unused in the database. A project
  can name kinds of its own: the tool, the menu entry and the class are all built from the
  name, and three custom properties on one CSS rule are the whole colour. Per field:
  `->callouts()` and `->calloutVariants([...])`; project-wide: the `callouts` config key

- The language of a passage, as `<span lang="fr">`. A mark rather than an attribute on the
  block, and that is the whole feature: WCAG 3.1.2 is about a *passage*, usually a phrase
  inside a sentence, and a `lang` on the paragraph cannot say "these three words are
  French" - which is exactly the case a screen reader gets wrong without it. `lang` is on
  the sanitiser's safe list, like `dir`, so nothing has to be allowed. The dropdown sits in
  the bar over a selection rather than on the toolbar, because marking a passage starts with
  selecting one - but it is registered rather than shipped there, the same bargain the
  typeface picker and striking out make: most documents never quote a foreign phrase, and a
  bar should not carry a control for something most of its readers will never do. Name
  `'language'` in `text_toolbar_buttons` and it appears. The mark is declared either way, so
  a passage marked elsewhere survives a save on a field with no button for it. Its first
  entry is the way back to the language of the page, and codes are lowercased throughout
  since `lang` is case-insensitive by specification. Per field: `->languages()` and
  `->languageOptions([...])`

- What a list is told about itself: the marker it draws, the number it starts counting at
  and whether it counts backwards - TinyMCE's `advlist`. All three ride in the attributes
  HTML already has (`type`, `start`, `reversed`), which are on the sanitiser's safe list. The
  marker is written twice and both are load-bearing: the attribute is what both halves parse
  and what a bare browser honours, and an inline `list-style-type` is what survives a
  stylesheet that sets one - Filament's own prose styles do, so the attribute alone is drawn
  with numbers. It is read back out of that CSS as well, which is what makes a list pasted
  from Word or Google Docs arrive numbered the way it looked. The panel offers Default and
  then the markers that differ from it - the ones a browser already draws unasked, `1` and
  `disc`, would be a second button drawing exactly what Default draws. Both are still
  accepted, so a document already carrying one keeps it. The controls are a panel in the
  bubble that appears while the caret is in a list, not a button on the bar: they mean
  nothing anywhere else in a document. That bubble is shown by a wider rule than Filament's,
  the way the image one already is: a toolbar that only exists while the *editor* has the
  focus takes itself off the moment a marker is clicked - the click focuses the button, and
  the bubble removes its element, and the panel and the state saying it was open go with it.
  So it counts as wanted while the focus, or the press on its way to it, is inside the panel
  as well; it still goes away when either lands anywhere else. Per field:
  `->listProperties()`

- A special characters picker: dashes, typographic quotation marks, currencies, mathematics,
  arrows, marks, and the accented and Greek letters a keyboard cannot reach. The emoji
  picker's twin, sharing its popup - the two do the same thing to the same kind of thing, so
  the popup moved into a file of its own and both are now adapters over it. Only one of them
  is ever open. Nothing touches the schema: a dash is a character, inserted as text, so
  switching the picker off later leaves every one already written where it is. Per field:
  `->characters()`


- A `'tools'` toolbar token: a second overflow for what a field does rather than what it
  writes - searching, the accessibility check, the source view, the shortcut list - so a
  corner that has grown past a few buttons can be `['tools', 'fullscreen']` instead. Named
  rather than a second set of three dots, because two menus both called "More" on one bar
  are two doors with the same sign and different rooms behind them. Not in the shipped
  toolbar as `['tools', 'fullscreen']`, so the corner keeps its shape: the check and the
  source view drop out of the menu while they are off and land in it when they are switched
  on, rather than becoming a third and fourth icon beside it. The cost is that finding is one
  click deeper on a field that switched nothing on - `Ctrl+F` is unaffected. A project that
  would rather have the buttons names them individually. `'tools_menu'` in the config, or
  `->toolsMenu()` per field

- An accessibility check, shipped off and switched on with `->accessibility()` or in the
  config, which then puts it on the toolbar between finding and the source view. It asks six
  questions - an image with no alt text, a link with nothing in it, a link whose whole text
  is "click here", a heading level jumped over, a table whose first row is ordinary cells,
  and a set text colour that cannot be read on the page it is going to - and every row in
  the panel selects the thing it is about, which is the whole reason it runs in the editor
  rather than as a report after saving. Heading levels are checked for jumps and never for
  where a document starts, since an article whose page already carries the `<h1>` starts at
  two. A weak link text has to be the whole text: "click here for the report" says what it
  is and is left alone, and the phrases follow the locale, because "click here" is a fact
  about English rather than about the web. Contrast is the one rule with an assumption in
  it and it is stated rather than hidden: a colour is measured against
  `accessibility.background`, white unless a project says otherwise, or against the
  background set on the same words, and headings and text of 24px and up are held to WCAG's
  easier level for large text. The finding says the ratio it got and the ratio it needed.
  That last rule is why it is off by default rather than on: it is measured against a page
  this package has to be told the colour of, so shipped on, every project whose pages are
  not white would be handed findings that are wrong. Nothing about any of it is stored

- A draft of what is being written, kept in the browser's own storage, so a reply that comes
  back as an expired session or as a 500 is not an afternoon's work. It is not a save:
  nothing about it reaches the application, and a draft that is never restored is never
  anything. Three parts, because they fail at three different moments - the document is
  written to storage once typing stops, a bar above the document offers a draft that says
  something the page does not, and closing the tab with changes the server has not been told
  about raises the browser's own question. The draft is found again by a key built from the
  Livewire component, the model, the record and the field, hashed, plus the path of the page,
  which PHP cannot reliably know because to Livewire every request looks like the same
  endpoint - and nothing in it is in the clear, since it is a key anything on the origin can
  read. Restoring is a ProseMirror transaction rather than a call into TipTap, which is what
  makes the restored document reach the state the form submits and what makes restoring one
  step in the undo chain. A draft is dropped as soon as the document on screen says the same
  thing, when the form is submitted, when it is discarded and when it is older than
  `autosave.ttl` - a day by default, because this is content sitting in a browser's storage
  on whatever machine somebody was working on. `->autosave(false)` for a field that should
  not keep one, `->autosaveWarnOnLeave(false)` for the question alone

- A grip in the margin of the block under the mouse, and a plus beside it. Dragging the grip
  moves the block; clicking it selects the block, which is what puts the floating toolbar on
  it. Almost none of the moving is this package's: ProseMirror already knows where a slice
  may land, draws the line saying so and makes the move one step in the undo chain, so what
  is added here is the part that had no home anywhere else, which is something to take hold
  of. The plus starts a new block under the one being hovered and opens the slash menu on
  top of it, so what it offers is everything that could go there rather than a paragraph -
  done by typing the slash character into the new block, which is the same event as somebody
  pressing the key, down to backspacing out of it closing the menu again. Only the top level
  of the document gets a handle, so the grip on a list takes the list rather than the item
  under the mouse: a list item may only live inside a list, and the honest version of that
  feature is a drag that refuses more often than it works. A field that has a handle is
  given a wider left margin to keep it in, because Filament leaves twenty pixels there and
  two controls need fifty - fields without the handle are laid out exactly as Filament lays
  them out. It carries `fi-not-prose`, Filament's own way out of the typography and the same
  one its floating toolbars take: the handle is drawn inside `.fi-prose`, whose rule for two
  adjacent elements puts a top margin on the second of them, which is the grip - so without
  it the two controls sat eight pixels apart on the vertical. Nothing about it is stored, so
  `->dragHandle(false)` changes nothing already written

- The help dialog lists `Ctrl+Shift+V`, which takes the text on the clipboard and none of
  its markup. Nothing in this package binds it and nothing needs to - a browser reads it as
  paste-and-match-style and hands over the plain half on its own, and where one keeps that
  key for itself ProseMirror sees the shift and takes the text half anyway - so it works
  whether or not a field cleans its pastes. It is listed because it is the way out of a
  paste that arrived wearing more than it should, and until now the only people who knew it
  was there were the ones who guessed

- A paste from Word and Google Docs arrives as a document rather than as somebody else's
  document. Word does not put a paragraph on the clipboard: it puts a paragraph, the
  stylesheet it was drawn with, a handful of tags no browser has heard of, and a list that
  is not a list. What survives now is the structure - headings, paragraphs, lists, tables,
  links, images, bold, italic, underline, struck-out text, superscript and subscript, and
  the alignment - and what stays behind is the typography, because this package parses
  `font-family`, `font-size`, `color` and `line-height` into marks of its own: a declaration
  left standing is not cosmetic noise the next save drops, it is Calibri 11pt in black, in
  the document, for good. Two properties are kept because they are structure wearing a style
  attribute rather than typography - `text-align` and the `aspect-ratio` an embed is drawn
  at - and an element that *is* its `src`, a frame or a player, keeps that for the same
  reason; `->pasteKeepStyles()` names anything else a project does want to survive. A bulleted list in a Word paste is a run of paragraphs each carrying `mso-list`
  in its style and drawing its own bullet as text, which is the one thing that cannot be
  repaired later - by the time it reaches the document it is twelve paragraphs starting with
  a dot - so the run is put back together, nested by the level in the style, with bulleted
  or numbered read off the marker: a number always brings its `.` or `)` along, which is
  what keeps Word's second-level bullet, the letter `o` in Courier, from turning into a
  lettered list. The order of the two halves is the whole trick, because bold in Google Docs
  is `font-weight:700` in a style attribute and nowhere else: the styles become `<strong>`,
  `<em>`, `<u>`, `<s>`, `<sup>` and `<sub>` before anything is dropped, since stripping
  first gives a paste that is right in structure and flat in meaning, which is the one
  failure nobody notices until it is published. A `<style>` block that came along is removed
  rather than kept, because ProseMirror walks into an element it has no rule for and keeps
  the text it finds - three hundred words of CSS in the article. Ids are kept where somebody
  chose them and dropped where a generator made them up, `data-*` is never dropped, and a
  copy from another editor is left exactly as it is: it carries `data-pm-slice`, it is
  already the shape the document wants, and a field that quietly took the colours off
  content on its way to the field beside it would be worse than one that kept Word's fonts.
  The cleaning happens before ProseMirror parses the markup, so a drag and drop of the same
  content is cleaned the same way. Nothing about it is stored, so `->pasteCleanup(false)`
  changes the next paste and no document already written

- Finding and replacing inside a field. `'find'` sits at the end of the toolbar and `Ctrl+F`
  opens the same small window while the caret is in the editor, which was the most conspicuous thing
  every commercial editor could do and this one could not. Every hit is marked in the text
  and the one being looked at is marked differently, because a search that highlighted all
  twelve the same way answers "is it in here" but never "where am I". Two keys open it and each stands
  for one of its two states rather than for a change to whichever it is in: `Ctrl+F` with
  the replacing row put away, `Ctrl+Alt+F` with it out - and `Ctrl+H` alongside that second
  one for the muscle memory Word and Google Docs built, which never arrives on a Mac because
  `Cmd+H` hides the application before the page sees it, the same pair and the same reason
  as VS Code. Pressed again they repeat themselves rather than toggling: the usual reason for
  pressing `Ctrl+F` a second time is that something else is selected now, and the second
  press picks it up the way the first one did. Only the button in the bar shows and hides
  the replacing row. The search runs on the document's text laid end to end rather than on
  its tree: `he<strong>ll</strong>o` is three text nodes and one word, and a search walking
  the tree would find neither. Between two blocks, and either side of an image or a line
  break, sits a character nobody can type, which is what keeps a hit from running from the
  end of one paragraph into the start of the next without a special case anywhere. Whole
  words are counted in letters rather than in ASCII, so `Mü` does not match inside `Müller`,
  and the query is text rather than a pattern. Replacing every hit is one transaction and
  therefore one step in the undo chain, worked back to front so that replacing one does not
  move the ones still to come, and picking up after the replacement rather than at it - so
  replacing `cat` with `cats` moves on instead of replacing forever. The caret is never
  moved while the bar is open: a hit is scrolled to, not selected, so the bar keeps what is
  being typed into it. The bar is a window hanging off the body, one row tall and draggable
  by the grip on its left, rather than a row inside the field - Filament lays the editor's
  body out as a two-column row from `2xl` up, so a bar living in there is a column and takes
  half the editor on a wide screen. Staying on the screen, being dragged, closing on Escape
  and closing on a click that is not in the editor are in `floating-panel.js`, on its own
  because the emoji picker wants the same four things and the half that drifts silently
  between two copies is the geometry - a window placed past the edge cannot be dragged back,
  and nothing says so until somebody opens it on a narrow screen. The picker has not moved
  onto it yet. Nothing is stored, so `->find(false)` takes the button and the keys away and
  leaves every document written with it alone

- `->stylePreview()` marks the text a style sits on, for the projects that have not written
  their own rules yet. Off by default, and that is the same reasoning the empty styles list
  follows rather than an oversight: a style is a set of the project's classes, none of which
  resolve in an admin panel that has never loaded the front end's stylesheet, so the package
  can show that a style is set and never what it looks like. Inventing an appearance for
  content it knows nothing about is how an editor ends up lying about the page. Turned on,
  a styled block gets a rule down its side and a styled run of text a dotted underline - a
  stopgap that a project's own `[data-style]` rules override, so leaving it on while those
  are written costs nothing. The manual now spells out those rules, which are the real answer

- Every dropdown in the package turns upwards when there is no room for it below - the
  colour pickers, the font and size pickers, the image panel and the styles picker. They all
  hang off their trigger with `position: absolute`, which is right in the middle of a page
  and wrong at the foot of one, and the bar over a selection turned that from an edge case
  into the normal one: it hangs below the text it belongs to, so its menus start lower than
  any menu on the toolbar ever does

  Two edges cut a menu off and only one of them is the window. `.fi-fo-rich-editor-content`
  scrolls its own overflow, so a menu opening low in the editor is clipped by the editor -
  and raising `z-index` does nothing about either, because a menu reaching past the bottom of
  a scrolling ancestor is cut off by geometry and paint order has no say in it. The room is
  measured against whichever edge comes first, and measured once the menu exists rather than
  guessed from a maximum height, since these lists are as long as a project's configuration
  makes them. `OpensAwayFromTheEdge` holds it once for all five

- A toolbar over selected text: the project's styles, bold, italic, underline, strike, link
  and colour, right at the selection. Filament ships one of these bars for a selected image
  and one for a table cell, and this is the third - the one people reach for most, and the
  reason the styles picker is worth having at the selection rather than only at the top of
  the field. It takes the same tokens the main toolbar does, so a feature switched off on the
  field takes its button out of the bar too. `->textToolbar(false)`,
  `->textToolbarButtons([...])`, and the `text_toolbar` config keys

  Keyed `'paragraph'` rather than `'text'`, which is not a naming choice: Filament's
  JavaScript treats that one key as a special case and shows its toolbar on a non-empty
  selection inside a paragraph, where every other key waits for a node to be active. A key
  called anything else would be drawn and never shown

- Named styles from the project's own design system, as a dropdown behind the `styles`
  token. This is the thing a Filament editor can do that a generic one cannot: an editor
  reaches the front end's classes without ever opening the source dialog. An entry is a
  label, a set of classes and a scope - `block` puts them on the paragraph or heading the
  caret sits in, `inline` on the selected text - and a block entry may name the types it
  applies to. One style at a time per scope, the way a heading level works; a style wanting
  two of the project's classes together is one entry holding both. Shipped empty, because an
  editor offering styles nobody designed is worse than one offering none. Per field with
  `->styles([...])`, and `->styles([])` takes the button away

  Stored as `data-style="<key>"` beside the classes, and both are needed: the classes are
  what the page uses, the key is what the next parse reads. Editing a style's class list in
  the configuration therefore updates the documents that already exist, where a document
  carrying only classes would keep the old ones until a save quietly dropped them. The
  sanitiser passes the classes through and drops the key, so it reaches the database and not
  the reader. Content pasted out of a rendered page is recognised by its classes alone

  The editor's own markup carries the key rather than the classes. Writing the classes there
  would produce text that looks styled in a panel that has never loaded the front end's
  stylesheet - markup that renders plain the moment it leaves. A project that wants the
  preview styles `[data-style="…"]` in its panel theme

- `->nullWhenEmpty()` stores an empty document as nothing rather than as the `<p></p>` TipTap
  always keeps, so a field that shows nothing on the page is also nothing in the record -
  which is what `@if($post->content)` and a `whereNull` both already assume. Off by default,
  and that is a decision about somebody else's database rather than a preference: a column
  that is `NOT NULL` without a default takes `<p></p>` and refuses a null, so flipping it for
  everyone would break a save that works today. `null_when_empty` in the config file turns it
  on for a project that knows its columns, and a field still wins over it in both directions

- The mention menu is this package's own, and its rows have room for a picture and a line of
  context under the name. Filament draws a suggestion as one line of text, which makes five
  people called the same thing five identical rows; `MentionRow` carries an avatar and a
  hint, `MentionProvider` extends Filament's and hands the rows over with `rows()` or from
  `getSearchResultsUsing()`, and a row without a picture is drawn with the initials of the
  name rather than a gap. On by default, `->mentionMenu(false)` or the `mentions.menu` config
  key gives Filament's own menu back, and nothing about what is stored differs either way -
  the same node, the same `data-id`, the same markup on the page
- The media browser's behaviour is tested. Fifty tests over paging, folders, filtering, the
  details panel, uploads, drag and drop and the numbers under a picture, run by Vitest in
  jsdom and wired into CI beside the PHP suite. This was the largest untested thing in the
  package: roughly six hundred lines that decide which page is asked for and what is
  selected after an upload


### Changed

- The README opens with what the field does that Filament's own does not, as a table rather
  than a list of claims. Every row names the stock behaviour beside this package's, each
  checked against `filament/forms` v5.7 rather than remembered, and links to the section
  that covers it. Five of the claims the list made were wrong: stock registers all six
  heading levels and a paragraph tool, ships a free colour picker behind
  `customTextColors()`, already offers alt text that reopens for correction, and registers
  four alignments rather than three

- The documentation is grouped rather than flat. Forty-five sections hung under one `##
  Usage`, which is why the plugin directory's own index listed eight entries for a file with
  eighty headings. They now sit under The toolbar, Blocks, Characters, Media and links,
  Typing instead of aiming and Getting it right, with a contents list above them and the
  comparison table above that - so the page a reader lands on opens with what the package is
  for rather than with its PHP version. No section moved out of the file and no anchor
  changed

- One table says which features ship on and which ship off, with the config key and the
  per-field method for each. Thirty sections never stated their default, and three - the
  drag handle, the drafts and the callouts - read as though they were off when they ship on


- The shipped toolbar is shorter by three. The typeface picker is registered but no longer
  on it: choosing a font in an article is the front end's business, and this package strips
  `font-family` out of a paste on exactly that reasoning - a bar offering the picker invites
  somebody to do by hand what the paste cleanup exists to undo. Name the `fontFamily` token
  to put it back. Striking out is out of the shipped layout altogether - not on the bar, not
  in the overflow menu, not in the bubble - and is still registered, so naming `'strike'` in
  any of those three lists brings it back; the language dropdown ships the same way. And the
  quote moved into the `more`
  menu: a quote is a thing you reach for occasionally rather than while writing, and the
  callout dropdown took the place it had - a note, a warning and a tip come up far more often
  than a pull quote does

- The shipped tools menu has an `'accessibility'` token in it, between `'find'` and
  `'sourceCode'`. It resolves to nothing while the check is off, which is how it ships, so
  no toolbar changes for anybody until the check is switched on - and switching it on is
  then the whole of what a project has to do. A project that published the config file
  already has it in `tools_menu` and needs to change nothing; naming `'accessibility'` in
  `toolbar` instead gives it a button of its own on the bar


- The source dialog is off by default. It hands an editor a way past every control the
  toolbar stands for - whoever types into that box writes whatever the schema will accept,
  and the toolbar stops being the answer to what a document may contain. Worth having where
  the people using it know HTML, not worth giving to everybody who installs the package. The
  `sourceCode` token stays in the shipped toolbar and resolves to nothing, so `->sourceCode()`
  or `source_code => true` is all it takes to get the button back

  **Upgrading:** a project that wants the button as before sets `source_code => true` in its
  config. Nothing about stored content changes either way

- The code block moved into the overflow menu, next to the inline code button it belongs
  with. The bar had grown to seven groups; this is the tool in the insert group that the
  fewest documents ever use

- The link moved out of the insert group and in with the marks, so the shipped toolbar now
  reads `bold, italic, underline, strike, link, textColor, textBackground` and the insert
  group is `lists, image, embed, table, blockquote, codeBlock`. A link is an annotation on
  selected text, the same as bold, and it sat between the image and the table only by
  habit - which meant the bar over a selection and the bar at the top offered the same
  buttons in a different order, two things to learn where there should be one

  **Upgrading:** nothing breaks, and nothing moves for anyone who configured their own
  `toolbar`. A project that took the shipped layout and wants the link back where it was
  puts `'link'` back into the insert group in its published config

- The bar over a selection carries the highlighter as well. It was the one thing the top bar
  offered on selected text and this one did not

- The shipped toolbar has a `styles` slot beside the heading levels. It removes itself while
  a project has named no styles, exactly as the font picker does when there are no fonts, so
  nothing changes for anyone until they configure one - and nobody who has not read the
  manual is left unable to find the feature

- The media browser is an Alpine component in `resources/js/media-picker.js` rather than an
  `x-data` attribute in the Blade view, and is loaded the way Filament loads its own fields.
  Nothing it does has changed - the move is what makes it testable at all, because an
  attribute cannot be imported. The view still owns what only PHP knows: the labels, the two
  settings, the entangled selection and the two calls that reach the editor. A published copy
  of the view keeps working, since the version somebody published carries its own behaviour

  **Upgrading:** run `php artisan filament:assets`. The browser is a registered asset now, and
  an asset that was never published is a 404 the field cannot report - the dialog opens empty
  and silent rather than showing an error. This is the step the installation instructions
  already ask for after every install and deploy; it is repeated here because this release is
  the first where skipping it is visible

- The README and the manual both end with what is planned and an invitation to report bugs
  and suggest changes. Both files carry it rather than one linking to the other, because the
  plugin directory renders only the manual and its readers are exactly the people worth
  hearing from
- Workflow actions are pinned to a commit SHA rather than a moving tag, and Dependabot keeps
  those pins and the Composer dependencies current on a weekly schedule with a seven day
  cooldown. A tag can be repointed at any commit by whoever owns the action; a SHA cannot
- The README is a README again. At 1909 lines it was a manual, nearly ten times the length of
  the other plugins in this account, so the whole of it now lives in `docs/documentation.md`
  and what is left is what a reader wants first: what the package is, how to install it, the
  Livewire step it cannot work without, and a short example. Split into one file rather than
  many on purpose - the Filament plugin directory renders a single Markdown file and builds
  its own navigation from the headings in it, so a README of links would leave that listing
  empty and send every reader away from it. `docs/documentation.md` repeats the requirements
  and the installation steps rather than linking back to them, so that a reader arriving
  from the plugin directory is not left without the Livewire setting the package needs


### Fixed

- Three statements in the documentation described a toolbar that no longer ships. The
  pinned corner was said to hold the source view, the fullscreen switch and the help
  dialog; it holds `['tools', 'fullscreen']`, with the other three one click inside the
  menu. `'help'` was said to sit at the end of the toolbar; it ships inside `tools_menu`.
  And the accessibility check named `toolbar` as the place a published config adds its
  token, where the shipped place is `tools_menu`. All three date from the release that made
  the tools menu the shipped corner, and all three would have sent a reader looking for a
  button that is not where they were told to look

- Three features could not be reached from the documentation alone. The `fontFamily` token
  is in none of the shipped lists, and the Fonts section walked a reader through configuring
  a font directory without ever saying the dropdown would not appear; the Colours snippet
  used `TextColor::make()` with no import, so it did not compile; and `->floatingToolbars()`
  and the four panel classes behind it - the only way to change what the image bar, the
  selection bar or the list bubbles hold - appeared nowhere in the file at all. Each now has
  the call that makes it work

- Seven public methods and classes were documented nowhere: `toUnsafeHtml()`,
  `normaliseSourceHtml()`, `measureCharacterCount()`, `DocumentContent::isBlank()`,
  `TableColumnWidths::apply()`, `ImageCaptions::apply()` and
  `CodeHighlighter::isAvailable()`. They are the escape hatches for importers, seeders,
  observers and anyone rendering outside `AdvancedRichContentRenderer`, and each now has the
  signature and the case it exists for

- The Livewire snippet in both the README and the documentation showed
  `'max_nesting_depth' => 32` without the `payload` array it belongs inside or the file it
  belongs in, so pasting it where a reader would paste it did nothing


- The slash menu and the mention menu keep their rounded corners once there is enough in
  them to scroll. A scrollbar is painted inside the border box and a `border-radius` does
  not clip it, so a panel that scrolled itself drew a straight bar across its own top and
  bottom right corners - the two corners the rounding was for. The shell and the scrolling
  are now two elements: the outer one keeps the border, the radius and the shadow and
  clips, the inner one scrolls inside its padding, and the bar sits clear of the curve
  whatever a platform decides a scrollbar looks like. `role="listbox"` moved with the
  scrolling, so the options are still held by the element that claims them

- `Ctrl+Shift+L` and `Ctrl+Shift+R` align a paragraph left and right, which is what the help
  dialog has been saying they do. TipTap's `TextAlign` binds those two keys to the alignments
  `left` and `right`, Filament configures the extension with `start` and `end` so that
  right-to-left content behaves, and `setTextAlign` answers an alignment it was not
  configured with by doing nothing at all. The dead half was the smaller problem: a shortcut
  handler that does nothing also returns false, which leaves the key to the browser - so the
  advertised way to align a paragraph right was a hard reload in Chrome and Firefox, with
  the unsaved draft still in the field. Centring and justifying were never affected, since
  `center` and `justify` are spelled the same on both lists

- The character and emoji pickers draw their rows at the top of a tab instead of spreading
  them over its height. The grid is a flex child filling the popup and a grid stretches its
  rows by default, so a tab holding two rows drew two rows a hundred pixels tall with the
  characters floating in the middle of each. It never showed on the emoji tabs, which always
  have more rows than fit

- A tab in either picker is now a square around its icon rather than a slab across the row.
  Stretched, the highlight on the active tab ran up against the icons either side of it,
  which reads as three tabs selected rather than one

- The options in a textual toolbar dropdown all have the same height again. The menu is a
  column flex box and Filament leaves its options shrinkable, so a list that ran past the
  height cap - this package's cap, since Filament sets none - did not scroll, it squashed,
  every row losing a few pixels. The
  overflow menu was doing exactly that and its rows were shorter than the ones in the menu
  beside it, which is the failure mode here nobody would think to look for. Options no
  longer shrink, and the cap moved past the longest list this package ships so that none of
  them scrolls out of the box

- A textual toolbar dropdown scrolls one way only. Filament sets no height and no overflow
  on that menu - the cap and the scrolling are this package's - and asking for `overflow-y`
  alone is asking for both, because the specification computes the other axis from `visible`
  to `auto` as soon as one of them is anything else. So the menu had a sideways scrollbar
  nobody wanted and nothing worth reaching sideways for. Not `scrollbar-gutter: stable`
  either: the browser already accounts for the scrollbar when it works out how wide a menu
  wants to be, so the gutter fixes nothing and charges every menu that does not scroll
  fifteen pixels of dead space on the right, with the highlight under the pointer stopping
  short of it

- An extension declared by both a plugin and the renderer is no longer applied twice. The
  field's TipTap editor is an `AdvancedRichContentRenderer` carrying the field's own plugins,
  and the renderer also declares several of this package's extensions unconditionally so that
  a stored document keeps its videos and its markings whatever a render was told. Those two
  lists overlapped, and `tiptap-php` applies both copies rather than letting one win - so a
  field with videos switched on wrote a stray `</div>` after every embed on every save,
  which a browser drops silently and a diff does not show. The renderer now keeps the first
  of any repeat, which is the plugin's: that is the instance carrying the field's
  configuration

- `required()` now rejects an empty document in every shape it comes in. An empty editor is
  not an empty value: TipTap keeps at least one paragraph in the document at all times, so a
  field nobody typed into reaches the validator as an array with three keys, and Laravel's
  `required` is happy with it. Filament rejects that exact shape and nothing else — press
  return once and the document has two empty paragraphs, which it lets through, and so are a
  stray space, a non-breaking space from a Word paste, a line break, the same document in
  its markup form, and a field holding nothing at all. `DocumentContent` states the rule the
  other way round and only once: a document is empty when it holds nothing but paragraphs,
  line breaks and whitespace, and every other node — a list, a heading, a rule, an image, a
  table, a custom block, one a project added — is content. An unknown node therefore counts
  as content, so the mistake this can make is letting an empty-looking document through
  rather than throwing away a document that had something in it. The same question is on the
  field as `hasContent()`

- A column somebody dragged wider stays wider on the page. Filament configures TipTap's
  table with `resizable: true`, so dragging worked and the width was kept in the document -
  it just never reached the reader. `ueberdosis/tiptap-php` writes it as `data-colwidth` on
  the cell, which is neither on the sanitiser's allow list nor anything a browser does
  something with, because CSS cannot read an attribute value as a width. The editor looked
  right, the page did not, and nothing said so. `TableColumnWidths` turns the widths into the
  `<colgroup>` ProseMirror itself draws while resizing, read off the first row the way
  ProseMirror reads them, with `table-layout: fixed` alongside so that a width is not a
  suggestion the browser drops as soon as the text is wider. A table nobody resized is left
  exactly as it was. Nothing about what is stored changes

- A record whose column holds an empty string opens instead of throwing. `text NOT NULL
  DEFAULT ''` is an ordinary column and a record nobody has edited yet holds exactly that,
  but Filament's state cast only guards against null: the empty string went to TipTap's DOM
  parser, which reached for a `<body>` that was never built and died with
  `DOMParser::getDocumentBody(): Return value must be of type DOMElement, null returned` - a
  TypeError out of a form that was only being rendered, naming a class the application has
  never heard of, and unrecoverable because hydration is what failed. The cast this package
  registers treats a blank string the way the one it extends treats null


## 1.1.1 - 2026-08-22

The test matrix never actually ran: there was no phpunit configuration in the repository, so
every leg died before reaching a test. With one added, it immediately found two bugs that a
green local suite could not see.

### Fixed

- Filament is required as `^5.7` rather than `^5.0`. `RichEditorTool::toggle()`, which the
  toolbar has always called, only exists from v5.7.0, so any install resolving an earlier 5.x
  fataled with a `BadMethodCallException` on the first form render
- The embed host sanitiser empties an `iframe src` it rejects instead of returning `null`.
  `null` is what the attribute sanitiser contract asks for, but only `symfony/html-sanitizer`
  v8 stops the chain there; on v7, which is what Laravel 11 and 12 ship, the `null` reached the
  next sanitiser for the same attribute, whose signature will not take it, so rendering stored
  content that carried a foreign iframe died with a `TypeError` rather than dropping one
  source. Nothing loads from an empty source, so what a page shows is unchanged
- The README header was duplicated, title and badges twice, with a dead image link between them

### Changed

- `phpunit.xml.dist` ships, and CI turns off Composer's advisory block for its own run so the
  Laravel 11 legs can resolve at all: `PKSA-mdq4-51ck-6kdq` covers `>=11.0.0,<12.0.0` with no
  fixed 11.x release, so the whole major is otherwise refused

## 1.1.0 - 2026-08-22

### Added

- `->mediaLibraryListView()` chooses which layout the browser opens on, per field. The README
  documented it as a field method from the start; it only ever existed on the internal picker,
  so the documented call threw
- The slash menu answers to `/youtube`, `/vimeo`, `/iframe` and `/einbetten` for video embeds.
  `embed` was the one command in the shipped list with no aliases at all
- **Mentions carry through to the rendered page.** The editor half is Filament's own and is
  untouched, but a rendered mention used to be a `data-type` and a `data-id` and nothing else -
  indistinguishable from any other span, and impossible to style, because Filament's sanitiser
  strips every other attribute a mention carries. It now renders `fi-arte-mention` plus a class
  naming the trigger it was written with (`fi-arte-mention-at`, `-hash`, and eight more), which
  is the only place that survives the sanitiser. Hand the renderer the same providers the field
  was given and `url()` links it and the label is the one the provider knows now, rather than
  the copy stored when it was typed
- `Mentions::in($content)` answers who a document mentioned: `->ids('@')` for the ids one
  trigger named, each of them once, `->grouped()` for all of them by trigger, `->all()` for
  every occurrence with the label as stored. It takes no providers, so a `saved()` hook that
  notifies the people named needs no configuration and cannot drift out of step with the field
- **A media browser behind the image button.** It opens the pictures that are already on the
  server, with uploading as the second tab, so the same image is not uploaded once per article
  that shows it. Picking one stores what an upload would have stored - the media UUID, or the
  storage path on a field without a media collection - so nothing is copied, one file backs
  any number of references, and content saved before the dialog existed is the same content as
  content saved through it. Size and rotation stay on the image node, never on the file.
  Works both for `->spatieMediaLibrary()` fields and for plain `fileAttachmentsDisk()` ones,
  where it browses real folders. `->mediaLibrary(false)` restores Filament's own dialog, and
  the browser replaces that one action rather than adding a second button, so the toolbar, the
  slash menu and re-opening an existing image all keep working untouched
- The pool is the collection the field uploads to, not the record in front of you - which is
  what the browser exists for: a picture uploaded for one article is the picture the next one
  wants, and uploading it again costs a second copy on disk for nothing. An article and a post
  sharing a collection share a library; separate collections stay separate. The pool is also
  what decides what a stored `data-id` may resolve to. `->mediaLibraryScope('model'|'record')`
  narrows it
- `->mediaLibraryUploadsTo()` gives new uploads a model of their own instead of hanging them off
  whichever record was open. A media row belongs to a model and its file path is built from the
  row's id, so an article that owns a picture takes it with it when deleted - which is fine
  until a second article reuses it. Uploads directed at a library model are owned by nothing an
  editor deletes, are never touched by the per-field sweep, and need no saved record, so create
  pages stop deferring them
- `->mediaLibraryQuery()` and `->mediaLibraryDirectory()` define the pool outright. Whatever the pool lists
  is also what a stored `data-id` may resolve to: the grid and the lookup are one object, so
  widening the browser and widening the lookup cannot drift apart. On a media collection the
  file attachment provider enforces that; on a plain disk the field switches on Filament's own
  `preventFileAttachmentPathTampering()` and answers it from the same pool, while a path
  already in the saved content and a file uploaded a moment ago stay valid either way
- Uploads show up in the browser straight away. Filament holds an upload as a pending
  attachment and only writes it to the collection when the form is saved, so a browser that
  listed only what was stored answered "no such picture" about the file somebody had just
  chosen. Pending uploads now sit at the front of the first page, drawn as not yet saved, and
  work on create pages too - where there is no record for a media row to belong to yet
- The whole library is the dropzone: a picture dragged onto the grid or the list uploads, and
  the Upload button in the header opens the same file dialog. Both go through Filament's own
  file upload, kept in the dialog but off screen, so Livewire's protocol, the validation, the
  progress events and the pending attachment are untouched rather than re-implemented
- Which layout was last browsed in is remembered in the browser
- The image dialog inserts what is selected rather than whichever candidate exists. With a file
  uploaded and a library picture then chosen, the file used to win - so choosing did nothing,
  and the passed-over upload reappeared the next time the dialog was opened. Picking from the
  library also no longer throws the upload away: it stays in the browser, unselected, and an
  upload that is never inserted never becomes an attachment at all
- The browser is a two-column dialog rather than a bare grid: a search box, a filter over the
  kinds of picture the pool actually holds, a sort, a switch between tiles and a list, a count
  and page numbers, all built from Filament's own input, select, dropdown and button
  components - and a details panel beside it showing the selected picture's name, size,
  dimensions, type and modification date, with a button that copies its URL. `->mediaLibraryListView()`
  chooses which layout it opens on
- Dimensions are read off the picture itself, which is the only place they can come from for a
  field that stores plain files rather than media - no row to stamp, no custom properties. The
  local path is used where the disk has one, so only the header is read. A measurement is
  remembered per file, keyed by its size and modification time, so a listing pays for a picture
  once and a file replaced under the same name is measured again
- - `->mediaLibraryThumbnail()` draws the grid from a small conversion instead of from full-size
  files, and falls back to the original for anything the model has not generated - a conversion
  that was never declared, or one whose queue job has not run. Separate from the conversion an
  inserted picture uses, because a tile is 120 pixels wide and the image in the document is not
- `->mediaLibraryPageSize()` and a `media_library` section in the config file

### Fixed

- Media browser search is case-insensitive on PostgreSQL. Its `LIKE` is case-sensitive, unlike
  MySQL's default collation and unlike SQLite, so searching a library for "hafen" answered that
  there is no "Hamburger Hafen". The query uses `ilike` there
- A malformed image id no longer takes the page down on PostgreSQL. Media ids are UUIDs and the
  column is a real `uuid` type there, so looking one up with a stray value raised a query
  exception instead of answering "not in the pool" - and the value comes out of stored content
- The media browser no longer opens over a whole filesystem disk. Filament leaves
  `fileAttachmentsDirectory()` null by default, and the pool fell back to the disk root - so the
  grid listed every image on it, other features' uploads included, and a stored path could
  resolve to any of them. A directory is what turns a disk into a pool; without one the field
  has nothing browsable and Filament's own image dialog takes the button back
- A file attachment provider other than this package's own is no longer mistaken for a plain
  disk field. It was given a disk pool it has nothing to do with, and Filament's path-tamper
  guard was switched on with that pool as the authoriser - so ids the provider itself issued
  were refused and its images stopped resolving. Such a field now gets no browser at all, which
  is the only honest answer: where an attachment lives and what its id means are the provider's
  to define
- Media library search finds file names containing `_` or `%` again. The term was escaped for
  `LIKE` without the `ESCAPE` clause that escaping needs, and that clause cannot be written
  portably - so on SQLite a search for `IMG_2043` matched nothing at all. The term is used as a
  pattern now, which is what Filament's own table search does; it over-matches at worst
- `fileAttachmentsAcceptedFileTypes(['image/*'])` no longer empties the browser. The wildcard is
  a value Filament accepts and Laravel validates against, but the pool matched the list exactly,
  so a correctly configured field got a permanently empty library and nothing to pick
- `mediaLibraryQuery()` now throws when its closure returns something other than the query it was
  handed, instead of falling back to an unfiltered pool. The pool is also what a stored `data-id`
  may resolve to, so a forgotten `return` quietly widened the browser to every image in the media
  table
- The media browser's pager no longer invents pages. It guessed the page size from how many tiles
  came back, so a short last page - almost every library has one - was read as a tiny page size
  and the whole library divided by it: a two-page library showed "2 / 41" and a Next button
  leading to an empty grid. The server sends the page size it actually used
- An upload made while a folder is open, or while a search or type filter is active, appears
  again. A picture that is not saved yet can only be shown on the first page of the root, so the
  grid answered without it: no tile, no selection, and - the upload field being deliberately
  invisible - no sign that anything had happened. Uploading now returns the grid to where the
  new picture can be seen. If a selection is still somehow missing, Apply falls back to the
  upload that just arrived rather than inserting the previously selected picture
- The browser's pager arrows have an accessible name. They passed `label` as an Alpine binding,
  which is not the Blade prop, so no `aria-label` or `title` was rendered and a screen reader
  announced them as "button"
- A JPEG carrying a large colour profile or EXIF block is measured rather than reported as
  unmeasurable. Only the first 64 KB were read, which some cameras and photo editors push the
  frame header past - and the failure was then cached for a day
- A create page no longer resolves any media uuid in the application. A field without a record
  fell through to an unscoped lookup, which is right for a renderer reading a saved document and
  wrong on a create form, where the content is being typed at that moment - pasting a foreign
  uuid into a new article resolved it to a URL. A field with no record is now scoped to the pool
  the browser offers, exactly as it is once the record exists; only a renderer handed the
  provider directly stays unscoped
- **A shared media library no longer eats other records' pictures.** The browser's pool is the
  collection by default, so a picture uploaded for one article is offered to - and referenced by
  - the next; the per-field sweep, however, still deleted anything this field had uploaded to
  this record and no longer referenced. Removing a picture from one article therefore deleted
  the file out from under every other article using it, silently and permanently. The sweep now
  runs only when nothing else can be holding the id - `->mediaLibraryScope('record')`, or no
  browser at all. With a shared pool the file stays and is tidied deliberately, because a file
  kept too long costs disk space while a file deleted too early costs somebody's content
- `->linkAttributes(false)` no longer throws away every video embed and every image caption
  in the document. The renderer returned early for that switch, past the point where the
  embed and caption nodes are declared, so asking for Filament's plain links silently
  dropped content that has nothing to do with links - at render time, with the stored
  markup untouched and nothing to say it had happened. Only the link mark hangs off the
  switch now
- Mentions no longer vanish from `toText()`. TipTap's PHP text serialiser walks `content` and
  `text` and calls `renderText()` on nothing, so a mention - an atom node with neither - came
  out as an empty string with a block separator on each side: a hole in the middle of the
  sentence, in exactly the copy a search index, an excerpt or a notification body is made from.
  They are rewritten into the text they read as before serialising, the way Filament already
  does it for merge tags. `toText()` also returns `''` for an empty record rather than throwing,
  which `toHtml()` already did
- Rendering a rich content column that is still null returns an empty string instead of
  throwing. Filament's own renderer walks the document without checking that there is one
- The `@font-face` rules are written once per request instead of once per process. Under a
  persistent worker (Octane, Swoole, RoadRunner) a static flag meant every request after the
  first rendered a font picker offering typefaces the page was never told how to load
- Font family names and paths that could end the `@font-face` rule, or the `<style>` element
  around it, are skipped rather than written. Both halves come off the disk, and Filament's
  sanitiser does not look inside CSS
- The temporary copy a media library upload goes through is removed when the upload fails,
  instead of being left in the system temp directory
- Media library attachments are cleaned up per field instead of per collection. A media
  collection hangs off the record, so two rich editors on one model deleted each other's
  images on every save - as did anything else the project kept in that collection. Uploads
  now carry the name of the field that made them, and a save only removes its own

### Changed

- The Livewire nesting note is one short step in Installation, and says to change one line
  rather than paste a `payload` block: a published `payload` replaces the vendor one outright,
  and its other keys differ between releases - `max_components` is `20` on Livewire 4.1 and
  `200` on 4.4 - so a copied block quietly applies another version's limits. Upgrading Livewire
  is not an alternative; every release from 4.1 to 4.4.1 ships the same default of `10`
- The suite runs against any driver. `DB_CONNECTION` and friends point it at MySQL or
  PostgreSQL; SQLite in memory stays the default. Both PostgreSQL bugs above were found the
  first time it ran anywhere else
- `spatie/laravel-medialibrary` is declared as `^11.0`. `^12.0` was also advertised, but there
  is no stable v12 - only `v12.x-dev` - so the claim could never resolve and was never tested
- The `media_library` config comment said the browser was record-scoped out of the box; the
  shipped default is and remains the whole collection. The comment now describes what ships,
  and says what sharing costs before you ship it
- The font directory is read once per process rather than once per toolbar resolution -
  Filament resolves a toolbar several times while rendering one editor. `Fonts::forget()`
  drops the memo
- The CI matrix covers Laravel 13, which `composer.json` already allowed, and code style is
  checked in CI rather than only locally
- Static analysis runs at PHPStan level 6
- The published config file is shorter. Every key still says what it controls, which values
  are valid and how to override it per field; the reasoning behind each one lives in the
  README, which is where it is read
- `task_list` is a boolean rather than an array with a single `enabled` key, so the file
  follows one rule: a feature that is only on or off is a boolean, one that carries options
  is an array with `enabled` in front of them

### Added

- Image captions. The image toolbar's text panel now asks for a caption beside the alt text,
  and a captioned image is rendered as `<figure>` with a `<figcaption>` - the paragraph it
  was alone in replaced rather than kept around it, since a figure inside a paragraph is
  markup browsers disagree about. An image sitting between words is left where it is. What
  is stored is `data-caption` on the image: a figure is a structure, and building one in the
  schema would mean replacing Filament's image node and taking on its resizing, its uploads
  and its node view for one line of text
- A language picker on the code block, drawn on the block rather than in the toolbar - the
  language is a property of that block, and a document may hold several in different ones.
  It writes the `language-…` class TipTap already stores, so nothing new goes into the
  schema, and an empty list of languages takes the picker away
- `highlightCode()` colours code blocks when rendering, through phiki/phiki as an optional
  dependency. In PHP rather than in the browser: the only highlighter worth having there is
  measured in megabytes and would colour text only its author sees. A block with no language
  is left alone, the code itself is never touched, and a light/dark pair rides in one piece
  of markup instead of rendering the page twice
- Video embeds. A pasted YouTube or Vimeo link is taken apart and the embed URL is built
  from it, so every shape a share button produces works - watch, youtu.be, shorts, embed,
  the Vimeo equivalents - and the timestamp in a link shared "from 1:30" survives. Pasting
  such a link on an empty line turns it into a video; the same link mid-sentence stays a
  link. The editor draws a card rather than a player, so a document with ten videos in it
  does not load ten players in the panel. YouTube goes through `youtube-nocookie.com` by
  default. Filament's sanitiser drops `<iframe>`, so `embed.sanitizer` allows it back with
  `src` narrowed to a host allowlist - and the node refuses to build the element for a host
  that is not on it, which makes the sanitiser the second line rather than the only one.
  The shape of the frame is written inline, so a rendered embed keeps it on a page this
  package's stylesheet never reaches
- A slash menu: typing `/` opens a searchable list of the commands the field offers, with
  arrow keys, Enter or Tab to pick. The list is derived from the tools the field registered
  and each entry runs that tool's own handler, so a command and its button cannot come
  apart - a feature switched off leaves the menu with it. Two groups, split by the question
  each command answers: `style` changes what the block already there is, `insert` is what
  arrives. Blocks and things you insert only: the menu opens where nothing is selected, and
  an inline format there would mark nothing. Groups, their contents and the character that
  opens the menu are set project-wide and overruled per field with `->slashGroups()` and
  `->slashChar()`, like every other list in this package
- The link dialog asks for `rel`, `referrerpolicy`, `hreflang` and an anchor on top of the
  URL and the target, with `rel` as checkboxes and `referrerpolicy` as a select - both are
  closed vocabularies, and a typo in a free text field produces an attribute that is
  silently inert. A link opening in a new window is given `rel="noopener noreferrer"`
  whether or not anyone ticked them: `target="_blank"` on its own hands the opened page a
  handle on the window that opened it. `->linkAttributes(false)` falls back to Filament's
  dialog and mark
- An `id` typed into a heading through the source code view is kept. TipTap's heading
  declares `level` and nothing else, so the anchor used to be dropped the moment the
  document was parsed - and the link pointing at it stopped working on the next save
- `AdvancedRichContentRenderer`, Filament's renderer with this package's additions. A
  subclass rather than macros on Filament's own class, so installing this package does not
  change what every other package's content renders as; `::bind()` takes it over
  project-wide where that is wanted, including for model rich content attributes
- `anchorHeadings()` gives headings an `id` to link to, optionally with a link drawn into
  the heading (`before`, `after`, or wrapping the text). A repeated heading is numbered
  rather than given the same anchor twice, an id already in the markup is kept, and the
  transliteration language is configurable - `Über uns` is `uber-uns` or `ueber-uns`
  depending on who reads it
- `TableOfContents`, as a nested array or as nested ordered lists. Its links and the
  anchors on the page come from the same pass, so they cannot drift apart, and a document
  that skips a heading level nests one step rather than two
- `toMarkdown()`, with `league/html-to-markdown` as an optional dependency. Task lists keep
  their checkboxes as `- [x]` / `- [ ]` instead of losing the only state they carry
- `maxHeight()` caps a field and lets it scroll inside itself. A capped field turns its own
  sticky toolbar off, since the bar is not in the box that scrolls
- `composer build-assets`, and a test that fails when `resources/dist` drifts from its
  sources or when a `fi-arte-` class is written into markup the stylesheet has no rule for
- `CONTRIBUTING.md` and `SECURITY.md`

## 1.0.0 - 2026-08-18

Initial release.

- `AdvancedRichEditor` field — a drop-in replacement for Filament's `RichEditor`
- Fully configurable toolbar with nested groups, dropdowns and dividers, grouped by what
  a button does
- `headings`, `lists`, `alignment` and `lineHeight` dropdown tokens, plus custom tokens from config
- `more` overflow dropdown at the end of the toolbar for the tools that do not earn a button
  of their own (`subscript`, `superscript`, `code`, `clearFormatting`, `horizontalRule`,
  `details` by default), configurable through `more` / `->moreTools()`
- Emoji picker (`emoji` tool): the full Unicode list, grouped and searchable, opening under
  the line being written and staying open across picks (draggable, with a close button),
  inserted as plain characters and so free of any server side extension; `emoji` /
  `->emoji()`
- Left-to-right and right-to-left blocks (`ltr` and `rtl` tools) writing a `dir` attribute
  on paragraphs, headings, quotes, list items and code blocks, mirrored on the PHP side.
  Registered but deliberately not in the default toolbar - `dir` only shows itself in a
  document that mixes scripts; `text_direction` / `->textDirection()`
- Line spacing (`lineHeight` token) writing a unitless `line-height` on paragraphs, headings,
  quotes and list items, mirrored on the PHP side and whitelisted to a bare number so a
  value cannot carry further CSS in behind a semicolon; picking the active spacing takes it
  back off. `line_height` / `->lineHeights()` / `->lineHeight()`
- `pin` toolbar marker: everything after it is pinned to the far end of the bar instead of
  travelling with the aligned groups, so the source view, fullscreen switch and help dialog
  keep a corner to themselves. A centred toolbar stays centred on the whole bar; the pinned
  half moves to the start only when the bar itself is aligned to the end
- The alignment dropdown's trigger follows the caret's current alignment
- Configurable heading levels (h1–h6), with the paragraph listed alongside them
- Sticky toolbar with a configurable offset and matching top corner radius
- Fullscreen button that expands the editor over the window, Escape to leave
- Toolbar alignment (`center` by default) via `->toolbarAlignment()` / `toolbar_alignment`
- Task lists (checkbox lists) as an opt-out TipTap plugin, with the checkbox centred
  on the first line whatever font size the text carries
- `image` toolbar tool with alt text support, and the stock `table` button next to it
- Font picker (`fontFamily` token) offering the typefaces a project actually has: font files
  are discovered in a configured directory and given `@font-face` rules, generic stacks come
  free, and declared families are checked in the browser before they are shown; nothing is
  loaded from a CDN. `fonts` / `->fonts()` / `->fontPicker()`
- Font size menu (`fontSize` token) with the usual sizes, a field for anything else and a
  way back to the theme's own size, on an inline font size mark on both sides
- Text colour and text background swatch dropdowns (`textColor`, `textBackground` tokens),
  with a twelve-colour default palette, a clear option and a free colour picker
- Optional Spatie Media Library storage for image attachments
- Resizable images on by default, configurable through `images.resizable`, with a live
  pixel readout while dragging, an aspect ratio lock in the image floating toolbar, and a
  placeholder for images that fail to load
- Download and delete buttons in the image floating toolbar
- Alt text and width/height panels, and quarter-turn rotation, in the image floating toolbar
- The size panel applies on demand and carries the aspect ratio lock between its fields
- Help dialog (`help` tool) listing the keyboard shortcuts the field answers to, built from
  that field's own configuration, with an optional second tab for a project's own note;
  `help` / `help_more` / `->help()` / `->helpMore()`
- Source code view (`sourceCode` tool) opening the document as HTML in Filament's code
  editor, laid out block by block for reading, and normalised through the field's own schema
  in both directions so the markup shown is the markup stored; `source_code` /
  `->sourceCode()`
- Character count under the editor, measured the way Filament's own `maxLength` validation
  measures it, counting towards `maxLength()` or a display-only `->characterCountLimit()`,
  with words on request; `character_count` / `->characterCount()`
- English and German translations
- Every package icon configurable through one `icons` registry, spelled out key by key in
  the published config file, with bundled Lucide icons
  where Heroicons has no equivalent (rotations, blockquote, and the letter, highlighter and
  palette the colour tools use)
- Heading tools relabelled to "Heading 1" … "Heading 6" via `tools.heading_level`
- Task list markup that survives Filament's HTML sanitiser (state carried by a class
  instead of `<input>` / `data-checked`)
- `saveFileAttachmentsToRecord()` override so uploads on a create page work for models
  that do not implement `HasRichContent`
