<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Facades\FilamentAsset;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Icons;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes\Footnote;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes\FootnoteList;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Nodes\FootnoteReference;
use Tiptap\Core\Extension;

/**
 * Footnotes: the three nodes and the tool that puts a marker in. Where the tool is offered -
 * the "More" dropdown and the slash menu - is the configuration's, as for every other tool.
 */
class FootnotePlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [
            app(FootnoteReference::class),
            app(FootnoteList::class),
            app(Footnote::class),
        ];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        // The second argument is required: `AssetManager::getScriptSrc()` falls back to the
        // `app` package and would throw for assets this package registered under its own
        // name.
        return [
            FilamentAsset::getScriptSrc('advanced-rich-editor/footnote', 'kisame76/filament-advanced-rich-editor'),
        ];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('footnote')
                ->label(__('filament-advanced-rich-editor::advanced-rich-editor.tools.footnote'))
                ->jsHandler('$getEditor()?.chain().focus().insertFootnote().run()')
                ->activeStyling(false)
                ->icon(Icons::get('footnote')),
        ];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [];
    }
}
