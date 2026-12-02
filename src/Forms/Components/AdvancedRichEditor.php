<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\Forms\Components;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Js;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Actions\AttachFilesAction;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Actions\EditImageAction;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Actions\LinkAction;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Actions\MediaLibraryAction;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\CharacterCount;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\AttachesFiles;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\BuildsTheToolbar;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\CastsItsContent;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\ChecksItsContent;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\ChoosesTypefaces;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\ColoursText;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\CountsCharacters;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\EditsTogether;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\FloatsToolbars;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\FormatsBlocks;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\FormatsText;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\HoldsAMediaLibrary;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\InsertsSnippets;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\KeepsADraft;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\KeepsContentClean;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\LocksRegions;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\OffersWritingAids;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\OpensMenus;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\PlacesImages;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\PreviewsContent;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\RemembersWithinARender;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\ServesTheMediaBrowser;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\ShowsPages;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\UploadsDocuments;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\WritesWithoutAToolbar;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Icons;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\LivewireNesting;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\DiskMediaSource;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\MediaDownload;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes\Media;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\AccessibilityPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\AlignmentPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\AutosavePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CalloutPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CharacterCountPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CharactersPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CodeBlockPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CollaborationPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\DateTimePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\DescriptionListPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\DragHandlePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\EmbedPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\EmojiPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FileCardPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FindReplacePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FocusModePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FontFamilyPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FontSizePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FootnotePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\FormatBrushPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\HelpPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ImageCaptionPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ImageDecorativePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ImageFloatPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ImageLinkPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ImageLoadingPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ImageResizePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\IndentPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\InvisiblesPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\LanguagePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\LineHeightPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\LinkPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\LinkPreviewPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ListPropertiesPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\LockedPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\MediaPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\MediaReplacePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\MentionMenuPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\PageBreakPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\PageViewPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\PasteCleanupPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\PreviewPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\ShortcutsPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\SlashMenuPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\SnippetsPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\SourceCodePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\StatisticsPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\StickyToolbarPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\StylesPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TaskListPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TextBackgroundPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TextCasePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TextDirectionPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TextToolbarPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TouchToolbarPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\TypographyPlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Styles;
use ReflectionClass;
use Tiptap\Editor;

/**
 * Filament's rich editor with the things a long document needs.
 *
 * What the field itself holds is what nothing else could: the registration of every tool
 * and plugin, in one list and in one order, because that order is the order the extensions
 * reach the browser in. Everything a project switches on or off lives in the concern it
 * belongs to, next to the accessors that read it - which is what keeps the next switch a
 * file nobody has to scroll through.
 */
class AdvancedRichEditor extends RichEditor
{
    use AttachesFiles;
    use BuildsTheToolbar;
    use CastsItsContent;
    use ChecksItsContent;
    use ChoosesTypefaces;
    use ColoursText;
    use CountsCharacters;
    use EditsTogether;
    use FloatsToolbars;
    use FormatsBlocks;
    use FormatsText;
    use HoldsAMediaLibrary;
    use InsertsSnippets;
    use KeepsADraft;
    use KeepsContentClean;
    use LocksRegions;
    use OffersWritingAids;
    use OpensMenus;
    use PlacesImages;
    use PreviewsContent;
    use RemembersWithinARender;
    use ServesTheMediaBrowser;
    use ShowsPages;
    use UploadsDocuments;
    use WritesWithoutAToolbar;

    /**
     * The nodes and marks the server reads whatever a field offers, by the scripts the browser
     * needs to hold them - see `getStoredContentScripts()`.
     *
     * @var array<string, array<int, string>>
     */
    public const CONTENT_SCRIPTS = [
        'callout' => ['callout'],
        'embed' => ['embed'],
        'media' => ['media'],
        'file' => ['file-card'],
        'linkPreview' => ['link-preview'],
        'locked' => ['locked'],
        'taskList' => ['task-list', 'task-item'],
        'taskItem' => ['task-list', 'task-item'],
        'descriptionList' => ['description-list'],
        'descriptionTerm' => ['description-list'],
        'descriptionDetails' => ['description-list'],
        'pageBreak' => ['page-break'],
        'footnoteReference' => ['footnote'],
        'footnotes' => ['footnote'],
        'footnote' => ['footnote'],
        'fontSize' => ['font-size'],
        'fontFamily' => ['font-family'],
        'textBackground' => ['text-background'],
        'language' => ['language'],
        'styleClass' => ['style-class'],
    ];

    protected string $view = 'filament-advanced-rich-editor::rich-editor';

    protected string|Closure|null $maxHeight = null;

    /**
     * Whether the field answered the height question itself, however it answered it.
     */
    protected bool $hasMaxHeight = false;

    protected bool|int|Closure|null $nestingCheck = null;

    /**
     * @var array<int, Closure(AdvancedRichContentRenderer): mixed>
     */
    protected array $rendererConfiguration = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tools([
            // One dialog, two names. `mediaBrowser` is what the shipped bar carries and what
            // this package means by "put something in from the library"; `image` is the name
            // it had before there was anything but pictures in there, kept registered so that
            // a bar somebody already wrote keeps working. Both mount the browser where there
            // is a pool and Filament's own dialog where there is not - see
            // `MediaLibraryAction::nameFor()`.
            RichEditorTool::make('mediaBrowser')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.media_browser'))
                ->icon(Icons::get('media_browser'))
                ->action(static fn (RichEditorTool $tool): string => MediaLibraryAction::nameFor($tool), arguments: MediaLibraryAction::PICTURE_ARGUMENTS)
                ->activeKey('image'),

            RichEditorTool::make('image')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image'))
                ->icon(Icons::get('image'))
                ->action(static fn (RichEditorTool $tool): string => MediaLibraryAction::nameFor($tool), arguments: MediaLibraryAction::PICTURE_ARGUMENTS)
                ->activeKey('image'),

            // Filament's alignment labels read "Align start" and so on, which is noise in a
            // dropdown where every option is an alignment. The logical names are kept as
            // the tool names, so right-to-left content still behaves correctly; only the
            // wording is ours, and it is translatable like everything else.
            ...array_map(
                static fn (string $alignment): RichEditorTool => RichEditorTool::make("align{$alignment}")
                    ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.align.'.strtolower($alignment)))
                    ->jsHandler("\$getEditor()?.chain().focus().setTextAlign('".strtolower($alignment)."').run()")
                    ->activeJsExpression("\$getEditor()?.isActive({ textAlign: '".strtolower($alignment)."' })")
                    ->icon('fi-o-align-'.strtolower($alignment))
                    ->iconAlias('forms:components.rich-editor.toolbar.align-'.strtolower($alignment)),
                ['Start', 'Center', 'End', 'Justify'],
            ),

            // Both act on the image the caret has selected, which is the only state the
            // floating toolbar they live in is shown in. Active styling is off because
            // there is nothing to be active about - they do something and are done.
            // Filament draws the blockquote as a speech bubble, which reads as a comment
            // rather than a quotation - and collides with the alt text panel's icon.
            RichEditorTool::make('blockquote')
                ->label(__('filament-forms::components.rich_editor.tools.blockquote'))
                ->jsHandler('$getEditor()?.chain().focus().toggleBlockquote().run()')
                ->icon(Icons::get('blockquote')),

            // Filament's link tool hands the dialog the URL and whether the target is
            // `_blank`, which is everything its own dialog asks for. Reopening a link that
            // carries more than that would show those fields empty and write the emptiness
            // back on save, so the tool passes the whole set. `url` is passed alongside
            // `href` so that a field with `->linkAttributes(false)`, which falls back to
            // Filament's dialog, still fills in.
            RichEditorTool::make('link')
                ->label(__('filament-forms::components.rich_editor.tools.link'))
                ->action(arguments: '{ url: $getEditor().getAttributes(\'link\')?.href, href: $getEditor().getAttributes(\'link\')?.href, shouldOpenInNewTab: $getEditor().getAttributes(\'link\')?.target === \'_blank\', target: $getEditor().getAttributes(\'link\')?.target, rel: $getEditor().getAttributes(\'link\')?.rel, hreflang: $getEditor().getAttributes(\'link\')?.hreflang, referrerpolicy: $getEditor().getAttributes(\'link\')?.referrerpolicy, id: $getEditor().getAttributes(\'link\')?.id }')
                ->toggle()
                // Filament's own drawing and alias, because nothing about the button
                // changed - only what the dialog behind it asks for.
                ->icon(Heroicon::Link)
                ->iconAlias('forms:components.rich-editor.toolbar.link'),

            // Where a picture sits. Pressing the placement it already has takes it off, so
            // three buttons cover four states - the idiom the callouts already use.
            //
            // The active state is spelled out rather than left to Filament, which asks
            // `editor.isActive(<the tool's name>)` and therefore only ever recognises a
            // node or a mark. A placement is neither: it is a global attribute on the
            // image node. So the expression reads the node under the selection, the same
            // way the command that writes it does - `getAttributes()` answers for the
            // selection, and the selection is a plain caret again the moment anything
            // focuses away from the picture.
            ...array_map(
                static fn (string $placement): RichEditorTool => RichEditorTool::make('imageFloat'.ucfirst($placement))
                    ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_float_'.$placement))
                    ->jsHandler('$getEditor()?.commands.setImageFloat('.Js::from($placement)->toHtml().')')
                    ->activeJsExpression(
                        'editorUpdatedAt && $getEditor()?.state?.doc?.nodeAt($getEditor()?.state?.selection?.from)?.attrs?.float === '
                        .Js::from($placement)->toHtml(),
                    )
                    ->icon(Icons::get('image_float_'.$placement)),
                ['left', 'center', 'right'],
            ),

            // Active state spelled out for the same reason the placements need it:
            // Filament asks `editor.isActive(<tool name>)`, which only ever recognises a
            // node or a mark, and this is a global attribute on the image node.
            RichEditorTool::make('imageDecorative')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_decorative'))
                ->jsHandler('$getEditor()?.commands.toggleImageDecorative()')
                ->activeJsExpression(
                    'editorUpdatedAt && $getEditor()?.state?.doc?.nodeAt($getEditor()?.state?.selection?.from)?.attrs?.decorative === true',
                )
                ->icon(Icons::get('image_decorative')),

            RichEditorTool::make('imageRotateLeft')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_rotate_left'))
                ->jsHandler('$getEditor()?.commands.rotateImage(-90)')
                ->activeStyling(false)
                ->icon(Icons::get('image_rotate_left')),

            RichEditorTool::make('imageRotateRight')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_rotate_right'))
                ->jsHandler('$getEditor()?.commands.rotateImage(90)')
                ->activeStyling(false)
                ->icon(Icons::get('image_rotate_right')),

            // The browser again, with this picture already picked - the same door the image
            // button is, which falls back to Filament's own dialog where there is no library.
            // Both replace the selected picture when they are handed its address.
            RichEditorTool::make('imageReplace')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_replace'))
                ->action(static fn (RichEditorTool $tool): string => MediaLibraryAction::nameFor($tool), arguments: "{ kind: 'image', ...".MediaLibraryAction::PICTURE_ARGUMENTS.' }')
                ->activeStyling(false)
                ->icon(Icons::get('image_replace')),

            RichEditorTool::make('imageEdit')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_edit.label'))
                ->action(EditImageAction::NAME, arguments: EditImageAction::ARGUMENTS)
                ->activeStyling(false)
                ->icon(Icons::get('image_edit')),

            RichEditorTool::make('imageDownload')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_download'))
                ->jsHandler(MediaDownload::handler('image'))
                ->activeStyling(false)
                ->icon(Icons::get('image_download')),

            RichEditorTool::make('imageDelete')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.image_delete'))
                ->jsHandler('$getEditor()?.chain().focus().deleteSelection().run()')
                ->activeStyling(false)
                ->extraAttributes(['class' => 'fi-arte-image-delete'])
                ->icon(Icons::get('image_delete')),

            RichEditorTool::make('paragraph')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.paragraph'))
                ->jsHandler('$getEditor()?.chain().focus().setParagraph().run()')
                ->icon('fi-o-paragraph')
                ->iconAlias('forms:components.rich-editor.toolbar.paragraph'),

            // Filament labels `h1` "Title", which reads wrong in a dropdown listing
            // every level next to each other. Re-registering the six heading tools
            // under their own names replaces the parent's copies (`getTools()` keys
            // tools by name, and tools registered later win) and leaves everything
            // else about them untouched.
            ...array_map(
                static fn (int $level): RichEditorTool => RichEditorTool::make("h{$level}")
                    ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.heading_level', ['level' => $level]))
                    ->jsHandler("\$getEditor()?.chain().focus().toggleHeading({ level: {$level} }).run()")
                    ->activeKey('heading')
                    ->activeOptions(['level' => $level])
                    ->icon("fi-o-h{$level}")
                    ->iconAlias("forms:components.rich-editor.toolbar.h{$level}"),
                range(1, 6),
            ),
        ]);

        // Registered as a closure instead of an instance: `hasTaskList()` may
        // be configured with a closure that is only resolvable once the field
        // is bound to its schema, which is long after `setUp()` has run.
        // `getPlugins()` evaluates the closure on every call, so the plugin
        // simply disappears when the task list is turned off.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasTaskList()
                ? [TaskListPlugin::make()]
                : [],
        );

        // Here, beside the task list and ahead of the slash menu, and the place is not
        // tidiness: of two extensions at TipTap's default priority the one registered later
        // asks first for a key. The slash menu has to see Enter before a term does, or
        // picking an entry in a term would split it instead.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasDescriptionList()
                ? [DescriptionListPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasPageBreak()
                ? [PageBreakPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasFootnotes()
                ? [FootnotePlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasPageView()
                ? [PageViewPlugin::make()]
                : [],
        );

        // Carries its variants rather than reading the config itself: the tools it
        // registers are one per kind, and which kinds there are is a per-field answer.
        // Nothing is registered for a field with none, so the node is not declared either
        // and the editor's JSON stays free of callouts.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasCallouts()
                && ($variants = $component->getCalloutVariants()) !== []
                    ? [CalloutPlugin::make()->variants($variants)]
                    : [],
        );

        // Carries its languages for the reason the callout plugin carries its kinds: the
        // tools it registers are one per language, and which languages there are is a
        // per-field answer.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasLanguages()
                && ($languages = $component->getLanguageOptions()) !== []
                    ? [LanguagePlugin::make()->languages($languages)]
                    : [],
        );

        // No tools of its own: what it registers is the schema both halves need for a list
        // to keep its marker and its numbering. The controls live in the bubble that
        // appears while the caret is in a list.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasListProperties()
                ? [ListPropertiesPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasCharacters()
                ? [CharactersPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasTextCase()
                ? [TextCasePlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasFormatBrush()
                ? [FormatBrushPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasTypography()
                ? [TypographyPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasFontSize()
                ? [FontSizePlugin::make()]
                : [],
        );

        // Only useful where images can be dragged at all, and it is the same condition
        // the floating toolbar below is built from.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasResizableImages()
                ? [ImageResizePlugin::make()]
                : [],
        );

        // Registered on its own switch rather than on the resizing one: a field may let a
        // picture be floated without letting it be dragged to a new size.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasImageFloat()
                ? [ImageFloatPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasImageDecorative()
                ? [ImageDecorativePlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasImageLink()
                ? [ImageLinkPlugin::make()]
                : [],
        );

        // The text colour needs no plugin - Filament ships that mark on both sides - but
        // the background one is this package's own.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasTextBackground()
                ? [TextBackgroundPlugin::make()]
                : [],
        );

        // Both of these carry a toolbar tool, so switching one off is also what takes its
        // entry out of the dropdown it sits in: an unregistered name is dropped there.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasEmoji()
                ? [EmojiPlugin::make()]
                : [],
        );

        // Watches a pinned bar so it can square its corners while it is stuck. A bar that
        // is not pinned has nothing to watch, so the script is not loaded for it.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->isStickyToolbar()
                ? [StickyToolbarPlugin::make()]
                : [],
        );

        // Always: whether the field is worked with a finger is the browser's to know, and on a
        // mouse the script stops before it does anything.
        $this->plugins([TouchToolbarPlugin::make()]);

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasTextDirection()
                ? [TextDirectionPlugin::make()]
                : [],
        );

        // Off means the extension is not loaded at all, which is what takes the keyboard
        // shortcut away with the button: a bar reachable by `Ctrl+F` on a field that hides
        // the tool is a feature, and one on a field that switched searching off is a bug.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasFind()
                ? [FindReplacePlugin::make()]
                : [],
        );

        // Off means the tool is gone and the extension is not loaded. Nothing is stored
        // either way: a check marks no document, and a picture that was given alt text is an
        // ordinary picture by the time it is saved.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasAccessibility()
                ? [AccessibilityPlugin::make()]
                : [],
        );

        // A draft never reaches the application, so switching it off takes the drafts of
        // the next session away and leaves every record exactly as it is.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasAutosave()
                ? [AutosavePlugin::make()]
                : [],
        );

        // Off - which it is unless a project runs a collaboration server and says so - means
        // the bundle is never loaded, and the field is the one it always was. Nothing about
        // it is stored: what is shared is the document on screen, and what is saved is what
        // the form submits.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->isCollaborative()
                ? [CollaborationPlugin::make()]
                : [],
        );

        // Nothing is stored either way, so a field that switches the grip off keeps every
        // document that was ever rearranged with it.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasDragHandle()
                ? [DragHandlePlugin::make()]
                : [],
        );

        // Off means the extension is not loaded, and a paste then arrives the way Filament
        // takes it: this cleans the markup on its way in and stores nothing of its own, so
        // switching it off changes the next paste and no document already written.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasPasteCleanup()
                ? [PasteCleanupPlugin::make()]
                : [],
        );

        // Resolved on every call, because the list may be a closure and two fields on one
        // page may offer different styles. Nothing is registered where a project named
        // none, which is the shipped state.
        $this->plugins(
            static function (AdvancedRichEditor $component): array {
                $styles = Styles::for($component);

                return $styles === [] ? [] : [StylesPlugin::make($styles)];
            },
        );

        // Always: a caption is worth having where nothing may be dragged, and it lives in
        // the schema - a field that stopped declaring it would drop every caption already
        // written on the next save.
        $this->plugins([ImageCaptionPlugin::make()]);

        // Always, for the caption's reason: `imageLoading()` decides what an insert writes,
        // and a field that writes nothing still opens documents that carry a hint.
        $this->plugins([ImageLoadingPlugin::make()]);

        // Always, for a different reason: it repairs two keyboard shortcuts Filament's own
        // build binds and then declines to answer, on every field, whether or not this one
        // shows the alignment dropdown.
        $this->plugins([AlignmentPlugin::make()]);

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasEmbeds()
                ? [EmbedPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasLinkPreviews()
                ? [LinkPreviewPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->getCodeBlockLanguages() === []
                ? []
                : [CodeBlockPlugin::make()],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasSlashMenu()
                ? [SlashMenuPlugin::make()]
                : [],
        );

        // Only where the field mentions something. The extension carries Filament's own
        // name and therefore takes its place, and taking the place of a node on a field
        // that was never given a provider would be a swap nobody asked for.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->getMentionMenuForJs() === null
                ? []
                : [MentionMenuPlugin::make()],
        );

        // The editor half of the widened link and of the heading anchor. Both are
        // attributes on nodes Filament owns, and both are dropped by the parser unless
        // something declares them.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasLinkAttributes()
                ? [LinkPlugin::make()]
                : [],
        );

        // Built with the field's own list, because the tools are one per format, and the
        // formats a field offers are its own: one may inherit what the schema answers while
        // the next names its own. A format that resolves to nothing registers no tool.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasDateTime()
                ? [DateTimePlugin::make($component->getDateTimeFormats())]
                : [],
        );

        // One tool per snippet; a field with none registers nothing.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasSnippets()
                ? [SnippetsPlugin::make(array_map(static fn (array $snippet): string => $snippet['label'], $component->getSnippets()))]
                : [],
        );

        // Built with the field's own list, because the tools are one per spacing: two fields
        // on one page may offer different numbers, and a spacing without a tool is dropped
        // from the dropdown rather than breaking it.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasLineHeight()
                ? [LineHeightPlugin::make($component->getLineHeights())]
                : [],
        );

        // The editor half only. The node itself is declared by the renderer whatever this
        // field says, so a document keeps its players even where the buttons are gone.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasMedia()
                ? [MediaPlugin::make()]
                : [],
        );

        // Unconditional, unlike every toggle around it, and the difference is what the
        // plugin does. Those add buttons, and a field is entitled to offer fewer. This one
        // adds no button at all - it only teaches the editor to draw an attached document
        // as a card instead of as an address. Behind a switch, turning it off would not
        // remove a feature but un-draw documents that are already in the document.
        $this->plugins(
            static fn (): array => [FileCardPlugin::make()],
        );

        // Unconditional too, and for a reason of its own: asking whether this field has a
        // library would ask its toolbar, which asks its plugins - this very list. The script
        // is a listener that does nothing until the browser replaces a file.
        $this->plugins(
            static fn (): array => [MediaReplacePlugin::make()],
        );

        // Built with the field's own step and depth, because the extension writes lengths
        // with them and reads lengths against them: a field that steps differently reads the
        // same document onto a different grid, and the two halves have to be given the same
        // two numbers or a document is parsed at one and rendered at the other.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasIndent()
                ? [IndentPlugin::make($component->getIndentStep(), $component->getIndentMax())]
                : [],
        );

        // The tamper check Filament does not do, for the nodes Filament does not know about.
        //
        // Its own rule collects ids with `$node->type !== 'image'` and refuses a save naming
        // an attachment the record did not already hold. A `data-id` on a player is invisible
        // to that walk, so a crafted one would never be measured against anything - and the
        // pool's own `has()` is not a substitute, because a shared library authorises every
        // id in it and the tamper check is precisely what narrows that to this document.
        //
        // Added beside Filament's rather than replacing it: theirs answers for pictures,
        // this one for players, and neither has to know about the other.
        $this->rule(static function (AdvancedRichEditor $component): Closure {
            return static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                if (blank($value)) {
                    return;
                }

                $originalPaths = $component->getOriginalFileAttachmentPaths();
                $ids = [];

                $component->getTipTapEditor()
                    ->setContent($value)
                    ->descendants(static function (object $node) use (&$ids): void {
                        if (($node->type ?? null) !== Media::$name) {
                            return;
                        }

                        if (blank($node->attrs->id ?? null)) {
                            return;
                        }

                        $ids[] = $node->attrs->id;
                    });

                foreach ($ids as $id) {
                    if ($component->getUploadedFileAttachment($id) !== null) {
                        continue;
                    }

                    if ($component->isFileAttachmentPathAuthorized($id, $originalPaths)) {
                        continue;
                    }

                    $fail(__($component->getValidationMessages()['tampered'] ?? 'filament-forms::validation.tampered_file_path', ['attribute' => $component->getValidationAttribute()]));

                    return;
                }
            };
        }, static fn (AdvancedRichEditor $component): bool => $component->shouldPreventFileAttachmentPathTampering());

        // Only where the bar is actually drawn: what this registers is the rule that governs
        // it, and a rule for a bar that is not there is a message addressed to nobody.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasTextToolbarBubble()
                ? [TextToolbarPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasSourceCode()
                ? [SourceCodePlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasInvisibles()
                ? [InvisiblesPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasFocusMode()
                ? [FocusModePlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasLockedRegions()
                ? [LockedPlugin::make()->editable($component->areLockedRegionsEditable())]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasHelp()
                ? [HelpPlugin::make()]
                : [],
        );

        // Asked of what was written rather than of what it binds: working that out needs the
        // field's tools, and the tools are what this list of plugins is building.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->getShortcuts() !== []
                ? [ShortcutsPlugin::make()]
                : [],
        );

        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasStatistics()
                ? [StatisticsPlugin::make()]
                : [],
        );

        // Asked for the front end rather than for the setting, the same way the media browser
        // is asked for the pool: a field with no stylesheet named has nothing to draw the
        // document with, and a dialog showing unstyled HTML under the word "preview" is a
        // worse answer than no button.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasPreviewFrontEnd()
                ? [PreviewPlugin::make()]
                : [],
        );

        // Registered whenever the picker is, and also wherever a document might already
        // carry a typeface: the mark is what keeps it through the next save.
        $this->plugins(
            static fn (AdvancedRichEditor $component): array => $component->hasFontPicker()
                ? [FontFamilyPlugin::make()]
                : [],
        );

        $this->plugins(
            // Also for a field that shows no counter but holds the limit: the rule and the
            // announcement are the same extension.
            static fn (AdvancedRichEditor $component): array => $component->hasCharacterCount()
                || $component->enforcesMaxLength()
                    ? [CharacterCountPlugin::make()]
                    : [],
        );

        // Filament's own slot under the field, so the counter needs nothing from inside the
        // editor's view - and a closure, so the first number is measured against the state
        // this render actually has.
        $this->belowContent(static function (AdvancedRichEditor $component): ?CharacterCount {
            if (! $component->hasCharacterCount()) {
                return null;
            }

            // Measured when the line is drawn: Filament builds this slot each time it walks the
            // form - hydrating, filling, taking a snapshot - and draws it once.
            return CharacterCount::make()
                ->enforced($component->enforcesMaxLength())
                ->measuredBy(static function () use ($component): array {
                    // The raw state, not `getState()`: once the field is filled that is the
                    // document itself, and the state cast would write it out as HTML - twice
                    // - only for the measuring to parse it back. A state set as markup still
                    // works, `toDocument()` reads either.
                    $counted = $component->measureCharacterCount($component->getRawState());

                    return [
                        'characters' => $counted['characters'],
                        'words' => $component->hasCharacterCountWords() ? $counted['words'] : null,
                    ];
                })
                ->limit($component->getCharacterCountLimit());
        });

        // The disk half of the browser's one rule: what the grid lists is what a stored id may
        // point at. On the media library side the provider enforces it, because every lookup
        // goes through the provider. A plain disk field has no provider to enforce anything,
        // so Filament's own tamper guard is switched on and answered from the same pool.
        //
        // Two things stay valid regardless, and both have to: a path that is already in the
        // saved content - Filament checks that itself, so nothing anyone has published breaks -
        // and a file uploaded a moment ago, which is a pending attachment rather than a path
        // and would otherwise blank out while it was still being written.
        //
        // Set in `setUp()`, so a field that calls `preventFileAttachmentPathTampering()` itself
        // overwrites this rather than fighting it.
        $this->preventFileAttachmentPathTampering(
            // Only where a disk pool is what answers. A media collection is authorised by the
            // provider instead, and a field with no pool at all has nothing to answer with -
            // switching the guard on there would refuse ids this package never issued.
            condition: static fn (AdvancedRichEditor $component): bool => $component->getMediaSource() instanceof DiskMediaSource,
            allowFilePathUsing: static fn (AdvancedRichEditor $component, string $file): bool => $component->getUploadedFileAttachment($file) !== null
                || ($component->getMediaSource()?->has($file) ?? false),
        );
    }

    /**
     * Filament's hydration, with this field's answers remembered while it runs.
     *
     * Filling a form hydrates every field outside the windows Filament opens, and the state
     * cast asks the field, more than once each, whether it takes uploads, which pool answers
     * for them and which tools it has - every one of those built the whole toolbar, and the
     * toolbar asked them again from inside. Nothing about the field's configuration moves
     * while its own state is being hydrated, so the answers hold for the length of it. See
     * `rememberingThroughout()`.
     *
     * @param  array<string, mixed>|null  $hydratedDefaultState
     * @param  array<string, true>  $appliedStateCastPaths
     */
    public function hydrateState(?array &$hydratedDefaultState, bool $shouldCallHydrationHooks = true, bool $shouldApplyStateCasts = true, array &$appliedStateCastPaths = []): void
    {
        $this->rememberingThroughout(function () use (&$hydratedDefaultState, $shouldCallHydrationHooks, $shouldApplyStateCasts, &$appliedStateCastPaths): void {
            parent::hydrateState($hydratedDefaultState, $shouldCallHydrationHooks, $shouldApplyStateCasts, $appliedStateCastPaths);
        });
    }

    /**
     * @return array<Action>
     */
    public function getDefaultActions(): array
    {
        $replacements = [];

        if ($this->hasLinkAttributes()) {
            $replacements['link'] = LinkAction::make();
        }

        // Filament's upload dialog, with one branch more: a document becomes a card rather
        // than a picture of nothing. Pictures still go the way Filament sends them.
        $replacements['attachFiles'] = AttachFilesAction::make();

        $additions = [];

        // Asked for the pool rather than for the setting: the browser is switched on by
        // default, but a field may have nothing browsable behind it - a foreign attachment
        // provider, or a disk with no directory to tell this field's pictures apart. An
        // empty grid would be a worse answer than Filament's own dialog, so a field without
        // a pool simply does not register the browser and both buttons fall back to it.
        if ($this->getMediaSource() !== null) {
            // Added beside Filament's action and no longer instead of it. The browser used
            // to be registered as `attachFiles`, which left a project that wanted the plain
            // upload dialog with no way to ask for it: the name it answers to was taken.
            // Both are registered now, and the buttons name the one they mean.
            $additions[] = MediaLibraryAction::make();

            // Adding something that is not an upload. Registered on the field rather than
            // inside the browser's modal, because that is how an action becomes mountable
            // at all - the browser only renders its trigger, up beside Upload.
            $additions[] = MediaLibraryAction::fromUrl();
        }

        if ($this->hasImageEditor()) {
            $additions[] = EditImageAction::make();
        }

        // Replaced by name rather than appended: two actions called `link` would leave
        // which dialog opens to the order of the array.
        return [
            ...array_filter(
                parent::getDefaultActions(),
                static fn (Action $action): bool => ! array_key_exists($action->getName(), $replacements),
            ),
            ...array_values($replacements),
            ...$additions,
        ];
    }

    /**
     * The editor a save is parsed through.
     *
     * Filament builds Filament's renderer here, so without this the widened link mark and
     * the heading anchor would reach a rendered page but not the schema that a save and a
     * hydration go through - and an attribute that survives being shown but not being
     * saved is worse than one that was never offered.
     */
    public function getTipTapEditor(): Editor
    {
        return $this->getRichContentRenderer()->getEditor();
    }

    /**
     * The plugins' scripts, the one that hands every editor the settings the page's editors
     * share wherever this field has any of them to share, and the scripts for what the stored
     * document holds that the field does not offer.
     *
     * `SharedSettings` writes the slash menu, the pickers' strings and the find bar's in full
     * on the first editor of a render only; this is what puts them back on the rest, before
     * any of the four reads them. A field with all four switched off has nothing to share and
     * loads nothing for it.
     *
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        $extensions = parent::getTipTapJsExtensions();

        if ($this->hasSlashMenu() || $this->hasEmoji() || $this->hasCharacters() || $this->hasFind()) {
            $extensions[] = FilamentAsset::getScriptSrc('advanced-rich-editor/shared-settings', 'kisame76/filament-advanced-rich-editor');
        }

        return [...$extensions, ...$this->getStoredContentScripts($extensions)];
    }

    /**
     * The scripts the browser needs to hold the stored document, where the field's own
     * plugins do not bring them.
     *
     * The server reads every node and mark this package has, whether or not the field offers
     * it - a renderer that has to be told is one that drops it. The browser knows only what
     * the field loaded. So a field with definition lists switched off, opening a document
     * that has one, was handed a node its schema did not have - and the editor does not drop
     * the one node it cannot read, it drops the document: it opened empty, and the first
     * keystroke made that the state a save would store.
     *
     * Each script here is loaded for what the document holds, without its button: the text
     * can be read and edited, nothing new of the kind can be added. A field whose document
     * holds none of them loads nothing more. A document that arrives after the editor was
     * built - an action that sets the state - still needs the feature switched on.
     *
     * @param  array<string>  $loaded
     * @return array<string>
     */
    public function getStoredContentScripts(array $loaded): array
    {
        $types = static::typesIn($this->toDocument($this->getState()) ?? []);
        $scripts = [];

        foreach (array_keys($types) as $type) {
            foreach (static::CONTENT_SCRIPTS[$type] ?? [] as $asset) {
                $source = FilamentAsset::getScriptSrc("advanced-rich-editor/{$asset}", 'kisame76/filament-advanced-rich-editor');

                if (! in_array($source, $loaded, strict: true) && ! in_array($source, $scripts, strict: true)) {
                    $scripts[] = $source;
                }
            }
        }

        return $scripts;
    }

    /**
     * Every node and mark type in a document, as keys.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, true>
     */
    protected static function typesIn(array $node): array
    {
        $types = [];

        if (is_string($node['type'] ?? null)) {
            $types[$node['type']] = true;
        }

        foreach ((array) ($node['marks'] ?? []) as $mark) {
            if (is_array($mark) && is_string($mark['type'] ?? null)) {
                $types[$mark['type']] = true;
            }
        }

        foreach ((array) ($node['content'] ?? []) as $child) {
            if (is_array($child)) {
                $types += static::typesIn($child);
            }
        }

        return $types;
    }

    /**
     * How this field's content renders, said once.
     *
     * Until this existed the field could not build a complete renderer at all. `AdvancedRichEntry`
     * and `AdvancedRichColumn` assemble one out of eight setters through `RendersRichContent`,
     * reading what the *model* declared about the attribute; the field is the other half of
     * that pair and used none of it - it built four setters inline and threw the renderer away
     * on `getEditor()`, because parsing a save is all it ever needed.
     *
     * Which was true until something wanted the field's content as a finished page. Anything
     * built on the four would render an uploaded picture as a broken image and a mention as an
     * empty span, and it would do it quietly: both are valid markup that simply points nowhere,
     * so nothing raises and nobody finds out until a reader does.
     *
     * The state is a parameter rather than always the field's own, because the two callers want
     * different things from it: parsing wants an empty editor to `setContent()` into, and the
     * preview wants the document that is in the browser this moment, which arrived as an
     * argument and is not the state on the server.
     */
    /**
     * Anything about rendering that the field cannot work out for itself.
     *
     * The same hook `AdvancedRichEntry` and `AdvancedRichColumn` carry, and it is here for a
     * reason a preview makes obvious: a field knows its own plugins, mentions and disk, and
     * knows nothing at all about the decisions a page makes on top of them. Heading anchors,
     * a table of contents, syntax colours - all of those are named where the document is
     * rendered, which is somewhere this field has never seen.
     *
     * Without it the preview is truthful about the field and wrong about the page, which is
     * the one thing a preview may not be. Point this at the same description the page renders
     * with rather than a copy of it.
     *
     * @param  Closure(AdvancedRichContentRenderer): mixed  $callback
     */
    public function configureRenderer(Closure $callback): static
    {
        $this->rendererConfiguration[] = $callback;

        return $this;
    }

    public function getRichContentRenderer(mixed $content = null): AdvancedRichContentRenderer
    {
        $renderer = AdvancedRichContentRenderer::make($content)
            ->plugins($this->getPlugins())
            ->customBlocks($this->getCustomBlocks())
            ->mergeTags($this->getMergeTags())
            ->mentions($this->getMentionProviders())
            ->fileAttachmentsDisk($this->getFileAttachmentsDiskName())
            ->fileAttachmentsVisibility($this->getFileAttachmentsVisibility())
            ->fileAttachmentProvider($this->getFileAttachmentProvider())
            ->textColors($this->getTextColors())
            ->linkProtocols($this->getLinkProtocols())
            ->linkAttributes($this->hasLinkAttributes())
            ->styles(Styles::for($this));

        // Last, the same way the entry applies it: what the field was told about rendering
        // wins over what the field worked out about itself. Applied here rather than only in
        // the preview, so that a closure reaching for a plugin is a plugin the schema knows
        // about too - a node the renderer draws and the parser strips is a node that
        // disappears on the next save.
        foreach ($this->rendererConfiguration as $configure) {
            $configure($renderer);
        }

        return $renderer;
    }

    /**
     * Caps the editor's height and lets it scroll inside the field.
     *
     * Any CSS length; a bare number is read as pixels, because `max-height: 400` is not
     * one and would leave the field growing with nothing to show for the call.
     *
     * Passing null undoes a height set project-wide, which is why this is remembered
     * separately from the value: null is an answer here, not the absence of one.
     */
    public function maxHeight(string|int|Closure|null $height): static
    {
        $this->maxHeight = is_int($height) ? (string) $height : $height;
        $this->hasMaxHeight = true;

        return $this;
    }

    public function getMaxHeight(): ?string
    {
        $height = $this->hasMaxHeight
            ? $this->evaluate($this->maxHeight)
            : config('filament-advanced-rich-editor.max_height');

        if (blank($height)) {
            return null;
        }

        return is_numeric($height) ? $height.'px' : (string) $height;
    }

    /**
     * The check that Livewire will let a document through at all.
     *
     * `false` switches it off; a number asks for that depth instead of the default. Both are
     * a project's call to make: the guard knows what breaks, it does not know whether this
     * particular field will ever hold a list.
     */
    public function nestingCheck(bool|int|Closure $condition = true): static
    {
        $this->nestingCheck = $condition;

        return $this;
    }

    /**
     * The depth this field insists on, or `false` where the check is off.
     */
    public function getRequiredNestingDepth(): int|false
    {
        $value = $this->evaluate($this->nestingCheck) ?? config('filament-advanced-rich-editor.nesting_check') ?? true;

        if ($value === false) {
            return false;
        }

        return $value === true ? LivewireNesting::REQUIRED : max(1, (int) $value);
    }

    /**
     * Filament's loading placeholder for the editor, as the markup before it and the markup
     * after it - or null on a Filament that has none.
     *
     * Filament 5.12 draws a placeholder over a field until the field's script reports it is
     * ready, and keeps the field inert and hidden from assistive technology until then. This
     * field's view is a copy of Filament's, so it draws the same wrapper. It asks Filament for
     * the wrapper itself, with a marker where the editor goes, so the markup, the placeholder
     * a panel configured and the translations stay Filament's rather than a second copy of
     * them.
     *
     * Through reflection because the method is protected and exists only from 5.12 on. That
     * is also the release whose script ends the loading state, which is why its presence is
     * the whole test: a wrapper drawn around a script that never says it is ready would keep
     * the editor inert for good.
     *
     * @return array{0: string, 1: string}|null
     */
    public function getAsyncComponentWrapper(): ?array
    {
        $class = new ReflectionClass($this);

        if (! $class->hasMethod('wrapAsyncComponentHtml')) {
            return null;
        }

        $marker = '<!--arte-async-component-content-->';

        $html = $class->getMethod('wrapAsyncComponentHtml')->invoke(
            $this,
            $marker,
            // The key Filament gives it, so the wrapper is replaced when the field is
            // disabled or enabled again rather than morphed into the other state.
            $this->getLivewireKey().'.'.md5(serialize([$this->isDisabled()])),
        );

        $parts = explode($marker, is_string($html) ? $html : '', 2);

        return count($parts) === 2 ? [$parts[0], $parts[1]] : null;
    }

    /**
     * Rendering is the last moment at which the answer is still useful: a 500 out of Livewire
     * arrives after somebody typed, name a config key and not this field. `setUp()` would be
     * earlier but also runs where no editor is ever drawn.
     */
    public function render(): View
    {
        $required = $this->getRequiredNestingDepth();

        if ($required !== false) {
            LivewireNesting::guard($required);
        }

        return parent::render();
    }
}
