<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Facades\FilamentAsset;
use Tiptap\Core\Extension;

/**
 * Several people in one field at the same time.
 *
 * No PHP extension and no tool: what is shared is the document the editor already holds, and
 * what is saved is what the form submits, as always. The whole feature is the browser talking
 * to a collaboration server - Yjs over Hocuspocus - with a token the field signed.
 */
class CollaborationPlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function getSettings(array $settings): array
    {
        $line = static fn (string $key): string => __("filament-advanced-rich-editor::advanced-rich-editor.collaboration.{$key}");

        return [
            ...$settings,
            'labels' => [
                'with' => $line('with'),
                'offline' => $line('offline'),
                'unavailable' => $line('unavailable'),
                'late' => $line('late'),
            ],
        ];
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        return [
            FilamentAsset::getScriptSrc('advanced-rich-editor/collaboration', 'kisame76/filament-advanced-rich-editor'),
        ];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [];
    }
}
