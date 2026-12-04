<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor;

use BladeUI\Icons\Factory as BladeIconsFactory;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Kisame76\FilamentAdvancedRichEditor\Console\DiagnoseCommand;
use Kisame76\FilamentAdvancedRichEditor\Console\MediaCoversCommand;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\EmbedHostSanitizer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\EmbedProviders\EmbedProviders;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Links\ReferrerPolicySanitizer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\MediaKinds;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\RenderLedger;
use Kisame76\FilamentAdvancedRichEditor\View\Components\Content;
use Kisame76\FilamentAdvancedRichEditor\View\Components\FilePreview;
use Kisame76\FilamentAdvancedRichEditor\View\Components\Lightbox;

use function Livewire\on;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class FilamentAdvancedRichEditorServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-advanced-rich-editor';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews()
            ->hasCommands([MediaCoversCommand::class, DiagnoseCommand::class])
            // `<x-arte-content :content="$post->body" />`. The prefix is the one the CSS
            // classes already use, so a project only ever learns the one abbreviation.
            ->hasViewComponents('arte', Content::class, Lightbox::class, FilePreview::class);
    }

    public function packageBooted(): void
    {
        FilamentAsset::register(
            [
                // What can be on screen before anybody acts: a stored document wherever it is
                // drawn, and the field around the editor. On every page, because a document
                // can turn up on any of them - a plain Filament text entry included.
                Css::make('filament-advanced-rich-editor', __DIR__.'/../resources/dist/filament-advanced-rich-editor.css'),

                // What only an action opens: the pickers, the menus, the media browser, find
                // and replace, the report, the dialogs. Kept off the page Filament draws; the
                // editor and the media browser ask for it with `x-load-css` as they start, so a
                // dashboard or a login page never downloads it.
                Css::make('filament-advanced-rich-editor-overlays', __DIR__.'/../resources/dist/filament-advanced-rich-editor-overlays.css')
                    ->loadedOnRequest(),

                // The box a picture opens in on the page a document is published on. Never in
                // the panel: `<x-arte-lightbox />` writes both tags, and only where a renderer
                // was told to link its pictures. A module, because it is a script of its own
                // with nothing of Filament's to wait for.
                Css::make('filament-advanced-rich-editor-lightbox', __DIR__.'/../resources/dist/filament-advanced-rich-editor-lightbox.css')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/lightbox', __DIR__.'/../resources/dist/js/lightbox.js')
                    ->module()
                    ->loadedOnRequest(),

                // The file over the page while the pointer rests on a card that opens. On a page
                // through `<x-arte-file-preview />`, in the panel through the entry's own
                // `x-load-js` - in both only where a card can be previewed.
                Js::make('advanced-rich-editor/file-preview', __DIR__.'/../resources/dist/js/file-preview.js')
                    ->module()
                    ->loadedOnRequest(),

                // The media browser, as an Alpine component rather than a script: it is one
                // `x-data` object and it is loaded the way Filament loads its own fields,
                // by `x-load-src` on the element that uses it. Keeping it out of the Blade
                // file is what lets it be tested at all.
                AlpineComponent::make('media-picker', __DIR__.'/../resources/dist/js/media-picker.js'),

                // The image toolbar's two panels, the colour pickers and the font size, for the
                // same reason: their behaviour used to be a string inside every one's `x-data`.
                AlpineComponent::make('image-panel', __DIR__.'/../resources/dist/js/image-panel.js'),
                AlpineComponent::make('color-picker', __DIR__.'/../resources/dist/js/color-picker.js'),
                AlpineComponent::make('font-size-picker', __DIR__.'/../resources/dist/js/font-size-picker.js'),

                // The TipTap extensions are only pulled in once an editor actually renders a
                // task list, so they stay out of the panel bundle for every other page.
                Js::make('advanced-rich-editor/task-list', __DIR__.'/../resources/dist/js/task-list.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/task-item', __DIR__.'/../resources/dist/js/task-item.js')
                    ->loadedOnRequest(),

                // Same deal for the font size mark: only fields that render the stepper
                // ask for it.
                // The brush that carries formatting. Loaded only where the button is,
                // since a field without it has no way to arm one.
                Js::make('advanced-rich-editor/format-brush', __DIR__.'/../resources/dist/js/format-brush.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/font-size', __DIR__.'/../resources/dist/js/font-size.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/font-family', __DIR__.'/../resources/dist/js/font-family.js')
                    ->loadedOnRequest(),

                // Loaded only by editors that allow images to be dragged.
                Js::make('advanced-rich-editor/image-resize', __DIR__.'/../resources/dist/js/image-resize.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/image-rotate', __DIR__.'/../resources/dist/js/image-rotate.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/image-caption', __DIR__.'/../resources/dist/js/image-caption.js')
                    ->loadedOnRequest(),

                // The loading hint, which Filament's image node in the browser does not
                // declare. Schema only, and asked for by every field, as the caption is.
                Js::make('advanced-rich-editor/image-loading', __DIR__.'/../resources/dist/js/image-loading.js')
                    ->loadedOnRequest(),

                // The side a picture sits on. Schema and one command, so a field that does
                // not offer it loads nothing.
                Js::make('advanced-rich-editor/image-float', __DIR__.'/../resources/dist/js/image-float.js')
                    ->loadedOnRequest(),

                // Whether a picture carries anything worth describing. Same shape as the
                // one above it, and loaded on the same terms.
                Js::make('advanced-rich-editor/image-decorative', __DIR__.'/../resources/dist/js/image-decorative.js')
                    ->loadedOnRequest(),

                // Where a picture points. Schema only - the anchor is built when the page
                // is rendered, so there is no command to ship with it.
                Js::make('advanced-rich-editor/image-link', __DIR__.'/../resources/dist/js/image-link.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/text-background', __DIR__.'/../resources/dist/js/text-background.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/text-direction', __DIR__.'/../resources/dist/js/text-direction.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/text-toolbar', __DIR__.'/../resources/dist/js/text-toolbar.js')
                    ->loadedOnRequest(),

                // Two keyboard shortcuts and nothing else. It is asked for by every field
                // rather than by a configured few, because the keys it repairs are bound by
                // Filament's own build on every field.
                Js::make('advanced-rich-editor/alignment', __DIR__.'/../resources/dist/js/alignment.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/sticky-toolbar', __DIR__.'/../resources/dist/js/sticky-toolbar.js')
                    ->loadedOnRequest(),
                // The bar on a phone's keyboard. On every field; it stops at once on a mouse.
                Js::make('advanced-rich-editor/touch-toolbar', __DIR__.'/../resources/dist/js/touch-toolbar.js')
                    ->loadedOnRequest(),

                // The language a passage is written in, and what a list is told about
                // itself. Both are schema only - a mark and a set of global attributes -
                // so a field that offers neither loads neither.
                Js::make('advanced-rich-editor/language', __DIR__.'/../resources/dist/js/language.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/list-properties', __DIR__.'/../resources/dist/js/list-properties.js')
                    ->loadedOnRequest(),

                // The project's own named styles. Both halves only ever carry the key: the
                // classes belong to the front end's design system and are added in PHP.
                Js::make('advanced-rich-editor/block-style', __DIR__.'/../resources/dist/js/block-style.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/style-class', __DIR__.'/../resources/dist/js/style-class.js')
                    ->loadedOnRequest(),

                // The attributes a link and a heading carry beyond what Filament declares.
                Js::make('advanced-rich-editor/link-attributes', __DIR__.'/../resources/dist/js/link-attributes.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/anchor', __DIR__.'/../resources/dist/js/anchor.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/slash-menu', __DIR__.'/../resources/dist/js/slash-menu.js')
                    ->loadedOnRequest(),

                // The grip reads the slash menu's own settings to find the character that
                // opens it, so the two are related at runtime and registered apart: a field
                // may well have one and not the other.
                Js::make('advanced-rich-editor/drag-handle', __DIR__.'/../resources/dist/js/drag-handle.js')
                    ->loadedOnRequest(),

                // Replaces Filament's own mention extension rather than joining it - the two
                // carry the same name, and Filament keeps the last one it is handed.
                Js::make('advanced-rich-editor/mention', __DIR__.'/../resources/dist/js/mention.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/embed', __DIR__.'/../resources/dist/js/embed.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/link-preview', __DIR__.'/../resources/dist/js/link-preview.js')
                    ->loadedOnRequest(),

                // The note, tip, warning and danger boxes. Loaded only by fields that offer
                // at least one of them.
                Js::make('advanced-rich-editor/callout', __DIR__.'/../resources/dist/js/callout.js')
                    ->loadedOnRequest(),

                // The zoom over a field drawn as a sheet of paper. Loaded only by those fields.
                Js::make('advanced-rich-editor/page-view', __DIR__.'/../resources/dist/js/page-view.js')
                    ->loadedOnRequest(),

                // Where a printed document starts a new page. Loaded only by fields that offer it.
                Js::make('advanced-rich-editor/page-break', __DIR__.'/../resources/dist/js/page-break.js')
                    ->loadedOnRequest(),

                // Footnotes: the marker, the list at the end, and what keeps them in step.
                // Loaded only by fields that offer them.
                Js::make('advanced-rich-editor/footnote', __DIR__.'/../resources/dist/js/footnote.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/code-block', __DIR__.'/../resources/dist/js/code-block.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/line-height', __DIR__.'/../resources/dist/js/line-height.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/indent', __DIR__.'/../resources/dist/js/indent.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/media', __DIR__.'/../resources/dist/js/media.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/file-card', __DIR__.'/../resources/dist/js/file-card.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/document-upload', __DIR__.'/../resources/dist/js/document-upload.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/media-replace', __DIR__.'/../resources/dist/js/media-replace.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/character-count', __DIR__.'/../resources/dist/js/character-count.js')
                    ->loadedOnRequest(),

                // Nothing it does reaches the application: the draft it keeps lives in the
                // browser's own storage and is offered back on the next opening.
                Js::make('advanced-rich-editor/autosave', __DIR__.'/../resources/dist/js/autosave.js')
                    ->loadedOnRequest(),

                // Yjs, y-tiptap and the Hocuspocus provider in one file, the only one in this
                // package that is built rather than written: see `scripts/build-collaboration.mjs`.
                // Loaded only by fields that are shared.
                Js::make('advanced-rich-editor/collaboration', __DIR__.'/../resources/dist/js/collaboration.js')
                    ->loadedOnRequest(),

                // The bar imports the panel itself, warmed as soon as the extension loads.
                // Registered so it is published and served next to the extension - the
                // import resolves against the extension's own URL, which is what keeps the
                // two together wherever the assets ended up.
                Js::make('advanced-rich-editor/find-replace', __DIR__.'/../resources/dist/js/find-replace.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/floating-panel', __DIR__.'/../resources/dist/js/floating-panel.js')
                    ->loadedOnRequest(),

                // The report is the third window built on that panel, and it imports it the
                // same way - warmed as soon as the extension loads, so the first press of
                // the button opens rather than waits.
                Js::make('advanced-rich-editor/accessibility', __DIR__.'/../resources/dist/js/accessibility.js')
                    ->loadedOnRequest(),

                // Nothing is drawn and nothing is stored: the file decides what a paste is
                // made of, before ProseMirror parses it.
                Js::make('advanced-rich-editor/paste-cleanup', __DIR__.'/../resources/dist/js/paste-cleanup.js')
                    ->loadedOnRequest(),

                // The picker imports the list itself, the first time it opens. The file is
                // registered so it is published and served next to the extension - the
                // import resolves against the extension's own URL, which is what keeps the
                // two together wherever the assets ended up.
                Js::make('advanced-rich-editor/emoji', __DIR__.'/../resources/dist/js/emoji.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/emoji-data', __DIR__.'/../resources/dist/js/emoji-data.js')
                    ->loadedOnRequest(),

                // The special characters picker, the same way, and its list too. The popup
                // both pickers are drawn in is a third file, imported by whichever of them
                // loads - registered here so it is published and served beside them.
                Js::make('advanced-rich-editor/characters', __DIR__.'/../resources/dist/js/characters.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/character-data', __DIR__.'/../resources/dist/js/character-data.js')
                    ->loadedOnRequest(),
                Js::make('advanced-rich-editor/glyph-picker', __DIR__.'/../resources/dist/js/glyph-picker.js')
                    ->loadedOnRequest(),

                // Typing straight quotes and getting the ones the language uses. Same deal:
                // characters, so no PHP half.
                Js::make('advanced-rich-editor/typography', __DIR__.'/../resources/dist/js/typography.js')
                    ->loadedOnRequest(),

                // Changing the case of a selection. Nothing of it is stored, so it has no
                // PHP half either.
                Js::make('advanced-rich-editor/text-case', __DIR__.'/../resources/dist/js/text-case.js')
                    ->loadedOnRequest(),

                // The definition list, which brings its terms and descriptions along.
                Js::make('advanced-rich-editor/description-list', __DIR__.'/../resources/dist/js/description-list.js')
                    ->loadedOnRequest(),

                // The invisible characters and the block outlines. Both are only ways of
                // looking, so there is no PHP half.
                Js::make('advanced-rich-editor/invisibles', __DIR__.'/../resources/dist/js/invisibles.js')
                    ->loadedOnRequest(),

                Js::make('advanced-rich-editor/focus-mode', __DIR__.'/../resources/dist/js/focus-mode.js')
                    ->loadedOnRequest(),

                // Locked parts: the node, the guard and the button that locks.
                Js::make('advanced-rich-editor/locked', __DIR__.'/../resources/dist/js/locked.js')
                    ->loadedOnRequest(),

                // The keys a project moved. Only a field that moved one loads it.
                Js::make('advanced-rich-editor/shortcuts', __DIR__.'/../resources/dist/js/shortcuts.js')
                    ->loadedOnRequest(),

                // Where a dropdown opens: every menu of the package hands itself to this when
                // it opens, instead of carrying the measuring in its own `x-data`. The editor
                // loads it as it starts, so the first menu opened does not wait for it.
                Js::make('advanced-rich-editor/menu-position', __DIR__.'/../resources/dist/js/menu-position.js')
                    ->loadedOnRequest(),

                // Puts the settings a page's editors share back on every editor but the one
                // carrying them, before any extension reads them. See `SharedSettings`.
                Js::make('advanced-rich-editor/shared-settings', __DIR__.'/../resources/dist/js/shared-settings.js')
                    ->loadedOnRequest(),
            ],
            'kisame76/filament-advanced-rich-editor',
        );

        $this->registerIconSet();
        $this->allowEmbedIframes();
        $this->allowLinkAttributes();
        $this->allowMediaPreviews();

        // Every render of a component starts the count of what its editors share again -
        // and an update shares nothing. See `RenderLedger`.
        on('render', static function (object $component): void {
            RenderLedger::rendering($component);
        });
    }

    /**
     * Lets Livewire show every kind of file the media browser accepts before it is saved.
     *
     * A held upload has no address of its own until the form is saved; what the grid shows in
     * the meantime is Livewire's temporary preview URL, and Livewire hands one out only for the
     * extensions in `temporary_file_upload.preview_mimes`. Its shipped list stops at `mp4`,
     * `mov`, `mp3`, `wav` and `m4a` - so a `webm`, an `ogg` or a `flac` uploaded through the
     * browser was accepted, held, and then invisible: no preview address, no tile, and a person
     * left wondering whether the upload happened at all.
     *
     * Widened rather than replaced, and only ever by adding: what a project put there stays.
     * Done here because the package is the thing that knows which files it draws, and asking
     * every project to copy that list into Livewire's config by hand is asking for the one
     * that forgets.
     */
    protected function allowMediaPreviews(): void
    {
        $key = 'livewire.temporary_file_upload.preview_mimes';

        $configured = config($key);

        $extensions = array_merge(
            ...array_map(static fn (array $family): array => array_keys($family), array_values(MediaKinds::TYPES)),
        );

        config()->set($key, array_values(array_unique([
            ...(is_array($configured) ? $configured : []),
            ...$extensions,
        ])));
    }

    /**
     * Widens Filament's sanitiser so a video embed survives being rendered.
     *
     * Symfony's safe element list has no `<iframe>` in it, which is the right default and
     * also removes every embed this package can insert. The element is allowed back only
     * where a project switched embeds on, and never on its own terms: `EmbedHostSanitizer`
     * narrows `src` to the hosts the embed services frame from, so what is allowed back is an
     * embed rather than an iframe.
     *
     * This changes a configuration the whole application shares, which is why it is a
     * config key rather than something installing the package does.
     */
    /**
     * Gives a link the two attributes this package writes and Symfony's sanitiser stopped
     * counting as safe in 8.1.12: `download`, which makes a file card save its file rather
     * than open it, and `referrerpolicy`, from the link dialog - narrowed to the policies that
     * withhold (`ReferrerPolicySanitizer`), so what is allowed back is privacy, not the leak
     * the change closed. On links only, and only where the project leaves it on.
     */
    protected function allowLinkAttributes(): void
    {
        if (! config('filament-advanced-rich-editor.link.sanitizer', true)) {
            return;
        }

        $this->app->extend(
            HtmlSanitizerConfig::class,
            static fn (HtmlSanitizerConfig $config): HtmlSanitizerConfig => $config
                ->allowAttribute('download', 'a')
                ->allowAttribute('referrerpolicy', 'a')
                ->withAttributeSanitizer(new ReferrerPolicySanitizer),
        );
    }

    protected function allowEmbedIframes(): void
    {
        if (! config('filament-advanced-rich-editor.embed.sanitizer', true)) {
            return;
        }

        $this->app->extend(
            HtmlSanitizerConfig::class,
            static fn (HtmlSanitizerConfig $config): HtmlSanitizerConfig => $config
                // `allowElement()` replaces the attribute list for this element, so the
                // application-wide `allowAttribute('style', '*')` no longer reaches it -
                // and without `style` the frame loses the shape it carries.
                ->allowElement('iframe', [
                    'src', 'title', 'loading', 'allow', 'allowfullscreen', 'referrerpolicy',
                    'style', 'width', 'height',
                ])
                ->withAttributeSanitizer(new EmbedHostSanitizer(EmbedProviders::frameHosts())),
        );
    }

    /**
     * Register the package's own Blade Icons set so toolbar buttons can reference icons
     * that Filament does not ship (the bundled Lucide drawings and `arte-task-list`). Blade
     * Icons is a hard dependency of filament/support, but the set is registered defensively:
     * a consumer may replace the icon factory, and a missing icon set must never break the
     * editor.
     */
    protected function registerIconSet(): void
    {
        if (! class_exists(BladeIconsFactory::class)) {
            return;
        }

        $this->callAfterResolving(BladeIconsFactory::class, function (BladeIconsFactory $factory): void {
            $factory->add('filament-advanced-rich-editor', [
                'path' => __DIR__.'/../resources/svg',
                'prefix' => 'arte',
            ]);
        });
    }
}
