{{--
    Forked from Filament v5.6.7:
    vendor/filament/forms/resources/views/components/rich-editor.blade.php

    That file is gone. Since v5.7 Filament renders the editor out of PHP, from
    \Filament\Forms\Components\RichEditor::toEmbeddedHtml(), and the Blade view it was
    forked from was deleted along the way - so there is nothing left on disk to diff
    this file against. `ForkParityTest` is the replacement for that diff: it reads the
    options out of toEmbeddedHtml() and holds them against the ones below, so the next
    upstream release cannot add a key here without saying so.

    This is not a deprecated path. ViewComponent::toHtml() renders $view whenever
    hasView() is true, before it looks at publishedViewOverrideCheckPath or falls
    through to toEmbeddedHtml(), and AdvancedRichEditor sets $view - so the fork keeps
    its Blade file for as long as ViewComponent has one.

    Kept byte-for-byte identical to upstream apart from the changes listed below,
    so that a future Filament release can be diffed against the original file and
    the fork re-applied mechanically. The list is the whole of it: a change that
    reaches this file without reaching the list is one the next re-fork drops.

    Everything changed relative to that file, in document order:
      - this comment block
      - top-of-file PHP block: resolved $isStickyToolbar / $stickyToolbarOffset next to
        the other accessors, following upstream's own "call it once at the top" style
      - top-of-file PHP block: the settings each of this package's TipTap extensions reads
        off the element it is mounted on ($slashMenu, $mentionMenu, $embedSettings,
        $codeBlockSettings, $findSettings, $emojiSettings, $characterSettings,
        $pasteSettings, $dragHandleSettings, $autosaveSettings, $accessibilitySettings,
        $typographySettings, $characterCountSettings, $indentSettings, $shortcutSettings,
        $lockedSettings, $documentUploadSettings, $pageBreakSettings, $footnoteSettings,
        $pageViewSettings, $collaborationSettings),
        resolved alongside them
      - x-filament::input.wrapper ->class([...]): added 'fi-arte' so every rule this
        package ships can be scoped to our editor and never leaks into a plain
        Filament RichEditor rendered on the same page; and 'fi-arte-paged', with the
        sheet's --fi-arte-page-* properties in ->style([...]), where the field shows
        its content on a page (`ShowsPages`), so the first paint is already a sheet
      - x-filament::input.wrapper ->merge([...]): x-load-css and data-css-after, which
        load the package's overlay stylesheet - what only an action opens - as Alpine
        reaches the field and place it straight after the page stylesheet, ahead of the
        panel's theme; its URL is resolved as $overlayStylesheet in the top-of-file PHP
        block. On the wrapper rather than on the x-load element below, which Alpine only
        initialises once the editor's script has arrived - here the two load side by side
      - x-filament::input.wrapper ->merge([...]): x-load-js and data-js-as-module, which load
        the module every menu of the package hands itself to when it opens, so the first menu
        opened does not wait for it; its URL is resolved as $menuPositionScript
      - .fi-fo-rich-editor-toolbar div: conditional 'fi-arte-sticky' class plus the
        --fi-arte-sticky-offset custom property that the sticky rule reads, and the
        'fi-arte-toolbar-align-*' class that positions the groups on the bar
      - .fi-fo-rich-editor-toolbar div: the group loop is wrapped in two containers when
        the toolbar carries a 'pin' marker, so the buttons behind it can keep an edge of
        the bar while the rest stays aligned; without a marker the groups are emitted
        exactly as upstream emits them
      - .fi-fo-rich-editor-content div: the floating toolbars are captured and handed to
        SharedMarkup, which writes them inside a <template> that stamps them out as Alpine
        reaches it - in full on the first editor of a page, named only on the rest. The bars
        themselves are drawn exactly as upstream draws them
      - .fi-fo-rich-editor-content div: one data-arte-* attribute per resolved settings
        object above. A TipTap extension has no other channel to anything the field knows,
        so dropping this block on a re-fork leaves every one of those features mounted and
        silent rather than broken. The four every editor of a page reads the same - slash,
        find, emoji, characters - come from $sharedSettings, which writes them in full on
        the first editor of a render and names them on the rest (see SharedSettings)

    Carried over from Filament v5.9, which added them to toEmbeddedHtml(): the
    deleteCustomBlockButtonLabel, editCustomBlockButtonLabel, hasMinimalCustomBlockControls
    and hasStickyToolbar options, x-ref="toolbar" and the sticky toolbar and sticky panel
    classes, the custom block search, grid, icons and no-results message, data-block-id,
    and the close buttons' aria-label. The accessors behind them only exist from v5.9 on
    and this view renders on v5.7 and v5.8 as well, so each one is asked for through
    isset() on the closure Filament hands the view, and answered the way an older release
    behaves where it is not there. The close buttons' label is the same question asked of
    the translation.

    Carried over from Filament v5.12, which wraps the field in a loading placeholder until
    its script reports it is ready: the wrapper around the .fi-fo-rich-editor root and the
    inert / aria-hidden / fi-async-component-content attributes on it. The wrapper is
    Filament's own, asked for through getAsyncComponentWrapper(), and both are drawn only
    where the installed release has it - an older script never reports ready, and an editor
    waiting for it would stay inert for good.

    Deliberately NOT changed: x-load-src still points at Filament's own compiled
    'rich-editor' Alpine component, because this package extends the upstream editor
    rather than shipping a second TipTap bundle. Nor is v5.9's --max-height written onto
    the wrapper: Filament's stylesheet turns it into a cap on .fi-fo-rich-editor-content,
    which is the box the floating toolbars are positioned in and clips them at its edge -
    this package caps the document one element in, through --fi-arte-max-height, for
    exactly that reason. --min-height is written, as upstream writes it: a minimum on that
    box clips nothing, and without it minHeight() reached no page at all.
--}}

@php
    $customBlocks = $getCustomBlocks();
    $groupedCustomBlocks = $getGroupedCustomBlocks();
    $extraAttributeBag = $getExtraAttributeBag();
    $fieldWrapperView = $getFieldWrapperView();
    $id = $getId();
    $isDisabled = $isDisabled();
    $label = $getLabel();
    $livewireKey = $getLivewireKey();
    $asyncWrapper = $getAsyncComponentWrapper();
    $key = $getKey();
    $mergeTags = $getMergeTags();
    $statePath = $getStatePath();
    $mentions = $getMentionsForJs();
    $splitToolbarButtons = $getSplitToolbarButtons();
    $flowToolbarButtons = $splitToolbarButtons['flow'];
    $pinnedToolbarButtons = $splitToolbarButtons['pinned'];
    $toolbarButtons = [...$flowToolbarButtons, ...$pinnedToolbarButtons];
    $tools = $getTools();
    $floatingToolbars = $getFloatingToolbars();
    $linkProtocols = $getLinkProtocols();
    $fileAttachmentsMaxSize = $getFileAttachmentsMaxSize();
    $fileAttachmentsAcceptedFileTypes = $getFileAttachmentsAcceptedFileTypes();
    $isStickyToolbar = $isStickyToolbar();
    $toolbarAlignment = $getToolbarAlignment();
    $toolbarPinSide = $getToolbarPinSide();
    $stickyToolbarOffset = $getStickyToolbarOffset();
    $maxHeight = $getMaxHeight();
    $minHeight = isset($getMinHeight) ? $getMinHeight() : null;
    // Read here so both halves write the same number: PHP puts the gap into the stored
    // markup, and the JS extension reads this property off the element it is inside.
    $imageFloatGap = $hasImageFloat() ? $getImageFloatGap() : null;
    $slashMenu = $getSlashMenuForJs();
    $mentionMenu = $getMentionMenuForJs();
    $embedSettings = $getEmbedSettingsForJs();
    $codeBlockSettings = $getCodeBlockSettingsForJs();
    $findSettings = $getFindSettingsForJs();
    $emojiSettings = $getEmojiSettingsForJs();
    $characterSettings = $getCharacterSettingsForJs();
    // The four the page's editors share, in full on the first editor of this render only.
    $sharedSettings = \Kisame76\FilamentAdvancedRichEditor\RichEditor\SharedSettings::attributes($this, [
        'arteSlash' => $slashMenu,
        'arteFind' => $findSettings,
        'arteEmoji' => $emojiSettings,
        'arteCharacters' => $characterSettings,
    ]);
    $pasteSettings = $getPasteSettingsForJs();
    $dragHandleSettings = $getDragHandleSettingsForJs();
    $autosaveSettings = $getAutosaveSettingsForJs();
    $collaborationSettings = $getCollaborationSettingsForJs();
    $accessibilitySettings = $getAccessibilitySettingsForJs();
    $characterCountSettings = $getCharacterCountSettingsForJs();
    $typographySettings = $getTypographySettingsForJs();
    $indentSettings = $getIndentSettingsForJs();
    $shortcutSettings = $getShortcutSettingsForJs();
    $lockedSettings = $getLockedRegionSettingsForJs();
    $documentUploadSettings = $getDocumentUploadSettingsForJs();
    $pageBreakSettings = $getPageBreakSettingsForJs();
    $footnoteSettings = $getFootnoteSettingsForJs();
    $pageViewSettings = $getPageViewSettingsForJs();
    $pageViewStyles = $getPageViewStyles();
    // Filament v5.9. Each closure exists only where the installed release has the method.
    $hasUpstreamStickyToolbar = isset($hasStickyToolbar) && $hasStickyToolbar();
    $hasUpstreamStickyPanels = isset($hasStickyPanels) && $hasStickyPanels();
    $upstreamStickyOffset = isset($getStickyOffset) ? $getStickyOffset() : null;
    $isCustomBlockSearchable = isset($hasSearchableCustomBlocks) && $hasSearchableCustomBlocks();
    $isCustomBlockGrid = isset($hasCustomBlocksGrid) && $hasCustomBlocksGrid();
    $customBlockSearchLabels = $isCustomBlockSearchable
        ? $groupedCustomBlocks->flatMap(static fn (\Illuminate\Support\Collection $groupBlocks, string $groupLabel): array => [
            $groupLabel,
            ...$groupBlocks->map(static fn (string $block): string => $block::getLabel())->all(),
        ])->all()
        : [];
    $closePanelLabel = \Illuminate\Support\Facades\Lang::has('filament-forms::components.rich_editor.actions.close_panel.label')
        ? __('filament-forms::components.rich_editor.actions.close_panel.label')
        : null;
    $overlayStylesheet = \Filament\Support\Facades\FilamentAsset::getStyleHref('filament-advanced-rich-editor-overlays', 'kisame76/filament-advanced-rich-editor');
    $menuPositionScript = \Filament\Support\Facades\FilamentAsset::getScriptSrc('advanced-rich-editor/menu-position', 'kisame76/filament-advanced-rich-editor');
@endphp

<x-dynamic-component :component="$fieldWrapperView" :field="$field">
    <x-filament::input.wrapper
        :disabled="$isDisabled"
        :valid="! $errors->has($statePath)"
        x-cloak
        :attributes="
            \Filament\Support\prepare_inherited_attributes($extraAttributeBag)
                ->merge([
                    'x-load-css' => '[' . \Illuminate\Support\Js::from($overlayStylesheet) . ']',
                    'data-css-after' => 'filament-advanced-rich-editor.css',
                    'x-load-js' => '[' . \Illuminate\Support\Js::from($menuPositionScript) . ']',
                    'data-js-as-module' => 'true',
                ])
                ->class(['fi-fo-rich-editor', 'fi-arte', 'fi-arte-max-height' => filled($maxHeight), 'fi-arte-paged' => filled($pageViewSettings)])
                ->style([
                    ...array_map(static fn (string $property, string $value): string => $property . ': ' . $value, array_keys($pageViewStyles), $pageViewStyles),
                    '--fi-arte-max-height: ' . $maxHeight => filled($maxHeight),
                    '--min-height: ' . $minHeight => filled($minHeight),
                    '--fi-arte-image-float-gap: ' . $imageFloatGap => filled($imageFloatGap),
                    '--fi-fo-rich-editor-sticky-offset: ' . $upstreamStickyOffset => filled($upstreamStickyOffset),
                ])
        "
    >
        @if ($asyncWrapper)
            {!! $asyncWrapper[0] !!}
        @endif

        <div
            @if ($asyncWrapper)
                x-bind:inert="isLoading"
                x-bind:aria-hidden="isLoading"
                inert
                aria-hidden="true"
                class="fi-async-component-content"
            @endif
            x-load
            x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('rich-editor', 'filament/forms') }}"
            x-data="richEditorFormComponent({
                        acceptedFileTypes: @js($fileAttachmentsAcceptedFileTypes),
                        acceptedFileTypesValidationMessage: @js($fileAttachmentsAcceptedFileTypes ? __('filament-forms::components.rich_editor.file_attachments_accepted_file_types_message', ['values' => implode(', ', $fileAttachmentsAcceptedFileTypes)]) : null),
                        activePanel: @js($getActivePanel()),
                        canAttachFiles: @js($hasFileAttachments()),
                        deleteCustomBlockButtonIconHtml: @js(\Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Trash, alias: \Filament\Forms\View\FormsIconAlias::COMPONENTS_RICH_EDITOR_PANELS_CUSTOM_BLOCK_DELETE_BUTTON)->toHtml()),
                        deleteCustomBlockButtonLabel: @js(__('filament-forms::components.rich_editor.custom_blocks.actions.delete.label')),
                        editCustomBlockButtonIconHtml: @js(\Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::PencilSquare, alias: \Filament\Forms\View\FormsIconAlias::COMPONENTS_RICH_EDITOR_PANELS_CUSTOM_BLOCK_EDIT_BUTTON)->toHtml()),
                        editCustomBlockButtonLabel: @js(__('filament-forms::components.rich_editor.custom_blocks.actions.edit.label')),
                        extensions: @js($getTipTapJsExtensions()),
                        floatingToolbars: @js($floatingToolbars),
                        getMentionLabelsUsing: async (mentions) => {
                            return await $wire.callSchemaComponentMethod(
                                @js($key),
                                'getMentionLabelsForJs',
                                { mentions },
                            )
                        },
                        getMentionSearchResultsUsing: async (query, char) => {
                            return await $wire.callSchemaComponentMethod(
                                @js($key),
                                'getMentionSearchResultsForJs',
                                { search: query, char },
                            )
                        },
                        hasResizableImages: @js($hasResizableImages()),
                        hasMinimalCustomBlockControls: @js(isset($hasMinimalCustomBlockControls) && $hasMinimalCustomBlockControls()),
                        hasStickyToolbar: @js(isset($hasStickyToolbar) && $hasStickyToolbar()),
                        isDisabled: @js($isDisabled),
                        label: @js($label),
                        isLiveDebounced: @js($isLiveDebounced()),
                        isLiveOnBlur: @js($isLiveOnBlur()),
                        key: @js($key),
                        linkProtocols: @js($linkProtocols),
                        liveDebounce: @js($getNormalizedLiveDebounce()),
                        livewireId: @js($this->getId()),
                        maxFileSize: @js($fileAttachmentsMaxSize),
                        maxFileSizeValidationMessage: @js($fileAttachmentsMaxSize ? trans_choice('filament-forms::components.rich_editor.file_attachments_max_size_message', $fileAttachmentsMaxSize, ['max' => $fileAttachmentsMaxSize]) : null),
                        mentions: @js($mentions),
                        mergeTags: @js($mergeTags),
                        noMergeTagSearchResultsMessage: @js($getNoMergeTagSearchResultsMessage()),
                        placeholder: @js($getPlaceholder()),
                        state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')", isOptimisticallyLive: false) }},
                        statePath: @js($statePath),
                        textColors: @js($getTextColorsForJs()),
                        uploadingFileMessage: @js($getUploadingFileMessage()),
                    })"
            x-bind:class="{
                'fi-fo-rich-editor-uploading-file': isUploadingFile,
            }"
            wire:ignore
            wire:key="{{ $livewireKey }}.{{
                substr(md5(serialize([
                    $isDisabled,
                ])), 0, 64)
            }}"
        >
            @if ((! $isDisabled) && filled($toolbarButtons))
                <div
                    x-ref="toolbar"
                    @class([
                        'fi-fo-rich-editor-toolbar',
                        'fi-fo-rich-editor-sticky-toolbar' => $hasUpstreamStickyToolbar,
                        'fi-arte-sticky' => $isStickyToolbar,
                        "fi-arte-toolbar-align-{$toolbarAlignment}",
                        'fi-arte-toolbar-split' => filled($pinnedToolbarButtons),
                        "fi-arte-toolbar-pin-{$toolbarPinSide}" => filled($pinnedToolbarButtons),
                    ])
                    @if ($isStickyToolbar)
                        style="--fi-arte-sticky-offset: {{ $stickyToolbarOffset }}"
                    @endif
                >
                    @if (filled($pinnedToolbarButtons))
                        <div class="fi-arte-toolbar-flow">
                            @foreach ($flowToolbarButtons as $buttonGroup)
                                <div class="fi-fo-rich-editor-toolbar-group">
                                    @foreach ($buttonGroup as $button)
                                        @if (is_string($button))
                                            {{ $tools[$button] ?? throw new LogicException("Toolbar button [{$button}] cannot be found.") }}
                                        @else
                                            {{ $button }}
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </div>

                        <div class="fi-arte-toolbar-pinned">
                            @foreach ($pinnedToolbarButtons as $buttonGroup)
                                <div class="fi-fo-rich-editor-toolbar-group">
                                    @foreach ($buttonGroup as $button)
                                        @if (is_string($button))
                                            {{ $tools[$button] ?? throw new LogicException("Toolbar button [{$button}] cannot be found.") }}
                                        @else
                                            {{ $button }}
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @else
                        @foreach ($toolbarButtons as $button => $buttonGroup)
                            <div class="fi-fo-rich-editor-toolbar-group">
                                @foreach ($buttonGroup as $button)
                                    @if (is_string($button))
                                        {{ $tools[$button] ?? throw new LogicException("Toolbar button [{$button}] cannot be found.") }}
                                    @else
                                        {{ $button }}
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    @endif
                </div>
            @endif

            <div
                x-show="isUploadingFile"
                x-cloak
                class="fi-fo-rich-editor-uploading-file-message"
            >
                {{ \Filament\Support\generate_loading_indicator_html() }}

                <span>
                    {{ $getUploadingFileMessage() }}
                </span>
            </div>

            <div
                x-show="! isUploadingFile && fileValidationMessage"
                x-cloak
                class="fi-fo-rich-editor-file-validation-message"
            >
                <span
                    x-text="fileValidationMessage"
                    x-show="! isUploadingFile && fileValidationMessage"
                ></span>
            </div>

            <div
                {{ $getExtraInputAttributeBag()->class(['fi-fo-rich-editor-main']) }}
            >
                {{--
                    The slash menu's own list, built from the tools this field registered.
                    It rides on the element the editor is mounted on because a TipTap
                    extension has no other channel to anything the field knows.
                --}}
                <div
                    class="fi-fo-rich-editor-content fi-prose"
                    x-ref="editor"
                    {!! $sharedSettings !!}
                    @if ($mentionMenu) data-arte-mentions="{{ json_encode($mentionMenu) }}" @endif
                    @if ($embedSettings) data-arte-embed="{{ json_encode($embedSettings) }}" @endif
                    @if ($codeBlockSettings) data-arte-code-block="{{ json_encode($codeBlockSettings) }}" @endif
                    @if ($pasteSettings) data-arte-paste="{{ json_encode($pasteSettings) }}" @endif
                    @if ($dragHandleSettings) data-arte-drag-handle="{{ json_encode($dragHandleSettings) }}" @endif
                    @if ($autosaveSettings) data-arte-autosave="{{ json_encode($autosaveSettings) }}" @endif
                    @if ($accessibilitySettings) data-arte-accessibility="{{ json_encode($accessibilitySettings) }}" @endif
                    @if ($characterCountSettings) data-arte-character-count="{{ json_encode($characterCountSettings) }}" @endif
                    @if ($typographySettings) data-arte-typography="{{ json_encode($typographySettings) }}" @endif
                    @if ($indentSettings) data-arte-indent="{{ json_encode($indentSettings) }}" @endif
                    @if ($shortcutSettings) data-arte-shortcuts="{{ json_encode($shortcutSettings) }}" @endif
                    @if ($lockedSettings) data-arte-locked="{{ json_encode($lockedSettings) }}" @endif
                    @if ($documentUploadSettings) data-arte-document-upload="{{ json_encode($documentUploadSettings) }}" @endif
                    @if ($pageBreakSettings) data-arte-page-break="{{ json_encode($pageBreakSettings) }}" @endif
                    @if ($footnoteSettings) data-arte-footnotes="{{ json_encode($footnoteSettings) }}" @endif
                    @if ($pageViewSettings) data-arte-page="{{ json_encode($pageViewSettings) }}" @endif
                    @if ($collaborationSettings) data-arte-collaboration="{{ json_encode($collaborationSettings) }}" @endif
                >
                    @php ob_start(); @endphp
                    @foreach ($floatingToolbars as $nodeName => $buttons)
                        <div
                            x-ref="floatingToolbar::{{ $nodeName }}"
                            class="fi-fo-rich-editor-floating-toolbar fi-not-prose"
                        >
                            @foreach ($buttons as $button)
                                @if (is_string($button))
                                    {{ $tools[$button] }}
                                @else
                                    {{ $button }}
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                    {!! \Kisame76\FilamentAdvancedRichEditor\RichEditor\SharedMarkup::template($this, ob_get_clean()) !!}
                </div>

                @if (! $isDisabled)
                    <div
                        x-show="isPanelActive()"
                        x-cloak
                        @class([
                            'fi-fo-rich-editor-panels',
                            'fi-fo-rich-editor-sticky-panels' => $hasUpstreamStickyPanels,
                        ])
                    >
                        <div
                            x-show="isPanelActive('customBlocks')"
                            x-cloak
                            class="fi-fo-rich-editor-panel"
                        >
                            <div class="fi-fo-rich-editor-panel-header">
                                <p class="fi-fo-rich-editor-panel-heading">
                                    {{ __('filament-forms::components.rich_editor.tools.custom_blocks') }}
                                </p>

                                <div
                                    class="fi-fo-rich-editor-panel-close-btn-ctn"
                                >
                                    <button
                                        type="button"
                                        x-on:click="togglePanel()"
                                        class="fi-icon-btn"
                                        @if (filled($closePanelLabel)) aria-label="{{ $closePanelLabel }}" @endif
                                    >
                                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::XMark, alias: \Filament\Forms\View\FormsIconAlias::COMPONENTS_RICH_EDITOR_PANELS_CUSTOM_BLOCKS_CLOSE_BUTTON) }}
                                    </button>
                                </div>
                            </div>

                            @if ($isCustomBlockSearchable)
                                <div class="fi-fo-rich-editor-custom-blocks-search">
                                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::MagnifyingGlass) }}

                                    <input
                                        type="search"
                                        x-model="customBlockSearch"
                                        x-on:keydown.enter.prevent
                                        aria-label="{{ __('filament-forms::components.rich_editor.custom_blocks.search_label') }}"
                                        placeholder="{{ __('filament-forms::components.rich_editor.custom_blocks.search_prompt') }}"
                                        class="fi-fo-rich-editor-custom-blocks-search-input"
                                    />
                                </div>
                            @endif

                            <div class="fi-fo-rich-editor-custom-blocks-ctn">
                                @foreach ($groupedCustomBlocks as $customBlockGroupLabel => $groupBlocks)
                                    @php
                                        $groupSearchLabels = $isCustomBlockSearchable
                                            ? [$customBlockGroupLabel, ...$groupBlocks->map(static fn (string $block): string => $block::getLabel())->all()]
                                            : [];
                                    @endphp

                                    @if (filled($customBlockGroupLabel))
                                        <h4
                                            @if ($isCustomBlockSearchable)
                                                x-show="matchesCustomBlockSearch(@js($groupSearchLabels))"
                                            @endif
                                            class="fi-fo-rich-editor-custom-blocks-group-header"
                                        >
                                            {{ $customBlockGroupLabel }}
                                        </h4>
                                    @endif

                                    <div
                                        @if ($isCustomBlockSearchable)
                                            x-show="matchesCustomBlockSearch(@js($groupSearchLabels))"
                                        @endif
                                        @class([
                                            'fi-fo-rich-editor-custom-blocks-list',
                                            'fi-fo-rich-editor-custom-blocks-grid' => $isCustomBlockGrid,
                                        ])
                                    >
                                        @foreach ($groupBlocks as $block)
                                            @php
                                                $blockId = $block::getId();
                                                $blockIcon = method_exists($block, 'getIcon') ? $block::getIcon() : null;
                                            @endphp

                                            <button
                                                draggable="true"
                                                type="button"
                                                data-block-id="{{ $blockId }}"
                                                x-data="{ isLoading: false }"
                                                @if ($isCustomBlockSearchable)
                                                    x-show="matchesCustomBlockSearch(@js([$customBlockGroupLabel, $block::getLabel()]))"
                                                @endif
                                                x-on:click="
                                                    isLoading = true

                                                    $wire.mountAction(
                                                        'customBlock',
                                                        { editorSelection, id: @js($blockId), mode: 'insert' },
                                                        { schemaComponent: @js($key) },
                                                    )
                                                "
                                                x-on:dragstart="$event.dataTransfer.setData('customBlock', @js($blockId))"
                                                x-on:open-modal.window="isLoading = false"
                                                x-on:run-rich-editor-commands.window="isLoading = false"
                                                class="fi-fo-rich-editor-custom-block-btn"
                                            >
                                                @if ($blockIcon)
                                                    <span x-show="! isLoading" class="fi-fo-rich-editor-custom-block-icon">
                                                        {{ \Filament\Support\generate_icon_html($blockIcon) }}
                                                    </span>
                                                @endif

                                                {{
                                                    \Filament\Support\generate_loading_indicator_html((new \Illuminate\View\ComponentAttributeBag([
                                                        'x-show' => 'isLoading',
                                                        'x-cloak' => true,
                                                    ])))
                                                }}

                                                <span>{{ $block::getLabel() }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endforeach

                                @if ($isCustomBlockSearchable)
                                    <p
                                        x-show="! matchesCustomBlockSearch(@js($customBlockSearchLabels))"
                                        x-cloak
                                        role="status"
                                        class="fi-fo-rich-editor-custom-blocks-no-results"
                                    >
                                        {{ __('filament-forms::components.rich_editor.custom_blocks.no_search_results_message') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div
                            x-show="isPanelActive('mergeTags')"
                            x-cloak
                            class="fi-fo-rich-editor-panel"
                        >
                            <div class="fi-fo-rich-editor-panel-header">
                                <p class="fi-fo-rich-editor-panel-heading">
                                    {{ __('filament-forms::components.rich_editor.tools.merge_tags') }}
                                </p>

                                <div
                                    class="fi-fo-rich-editor-panel-close-btn-ctn"
                                >
                                    <button
                                        type="button"
                                        x-on:click="togglePanel()"
                                        class="fi-icon-btn"
                                        @if (filled($closePanelLabel)) aria-label="{{ $closePanelLabel }}" @endif
                                    >
                                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::XMark, alias: \Filament\Forms\View\FormsIconAlias::COMPONENTS_RICH_EDITOR_PANELS_MERGE_TAGS_CLOSE_BUTTON) }}
                                    </button>
                                </div>
                            </div>

                            <div class="fi-fo-rich-editor-merge-tags-list">
                                @foreach ($mergeTags as $tagId => $tagLabel)
                                    <button
                                        draggable="true"
                                        type="button"
                                        x-on:click="insertMergeTag(@js($tagId))"
                                        x-on:dragstart="$event.dataTransfer.setData('mergeTag', @js($tagId))"
                                        class="fi-fo-rich-editor-merge-tag-btn"
                                    >
                                        <span
                                            data-type="mergeTag"
                                            data-id="{{ $tagId }}"
                                        >
                                            {{ $tagLabel }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($asyncWrapper)
            {!! $asyncWrapper[1] !!}
        @endif
    </x-filament::input.wrapper>
</x-dynamic-component>
