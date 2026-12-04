<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire;

use Filament\Forms\Components\Repeater;
use Filament\Schemas\Schema;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models\JsonMediaPost;

/**
 * An edit page whose editors write into JSON columns, saving the way `EditRecord` does: the
 * form's state first, which is where each editor sweeps its removed pictures, and the record
 * after it.
 *
 * `translations` builds one editor per locale the way `TranslatableTabs` of
 * janczakb/filament-flex-fields does - a clone named and addressed `content.en` - and
 * `repeater` puts an editor into each item of a repeater stored in `summary`.
 */
class JsonColumnMediaFormComponent extends EditorFormComponent
{
    public JsonMediaPost $record;

    public string $layout = 'translations';

    public function mount(JsonMediaPost $record, string $layout = 'translations'): void
    {
        $this->record = $record;
        $this->layout = $layout;

        $this->form->fill($record->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(($this->layout === 'repeater')
                ? [Repeater::make('summary')->schema([static::editor('body')])]
                : [static::editor('content', 'en'), static::editor('content', 'de')])
            ->record($this->record)
            ->operation('edit')
            ->statePath('data');
    }

    public function save(): void
    {
        $this->record->update($this->form->getState());
    }

    public static function editor(string $name, ?string $locale = null): AdvancedRichEditor
    {
        $editor = AdvancedRichEditor::make($name)
            ->nestingCheck(false)
            ->spatieMediaLibrary('rich-editor')
            ->mediaLibraryScope('record');

        return ($locale === null)
            ? $editor
            : $editor->getClone()->name("{$name}.{$locale}")->statePath("{$name}.{$locale}");
    }
}
