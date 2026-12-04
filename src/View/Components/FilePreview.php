<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\View\Components;

use Filament\Support\Facades\FilamentAsset;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The script that shows a document card's file while the pointer rests on it, once a page.
 *
 *     <x-arte-file-preview />
 *
 * For a page that prints rendered content itself and told its renderer to open cards;
 * `<x-arte-content open-file-cards>` and `AdvancedRichEntry::openFileCards()` bring it along on
 * their own. Anywhere on the page, as often as there are documents on it - the second and every
 * later one print nothing. The file is a Filament asset, so it is where
 * `php artisan filament:assets` put it.
 *
 * Nothing to hand it: what the preview is called is on the card that opens it, written by the
 * renderer after the sanitiser, in the language of the request.
 */
class FilePreview extends Component
{
    public const PACKAGE = 'kisame76/filament-advanced-rich-editor';

    public function render(): View
    {
        return view('filament-advanced-rich-editor::components.file-preview', [
            'script' => FilamentAsset::getScriptSrc('advanced-rich-editor/file-preview', static::PACKAGE),
        ]);
    }
}
