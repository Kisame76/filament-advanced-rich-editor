<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\Infolists\Components;

use Closure;
use Filament\Infolists\Components\Entry;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Filament\Support\Components\Contracts\HasEmbeddedView;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Js;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns\RendersRichContent;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\DocumentTasks;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\TickableTasks;
use Kisame76\FilamentAdvancedRichEditor\View\Components\FilePreview;

/**
 * A stored document on a view page, rendered rather than escaped.
 *
 * The alternative is `TextEntry::make('body')->html()`, and it is wrong in the way that
 * costs an afternoon: it prints the markup as it lies in the column, which means a picture
 * whose `src` is a file attachment id renders as a broken image, a mention renders as an
 * empty span, and a custom block renders as nothing at all. Those are resolved by the
 * renderer and by nothing else. This entry is that renderer, on an entry.
 *
 * `fi-prose` is Filament's own class for rich content, the same one the editor draws the
 * document in - so what the view page shows is what the form showed.
 */
class AdvancedRichEntry extends Entry implements HasEmbeddedView
{
    use RendersRichContent;

    protected bool|Closure $isTickable = false;

    protected ?Closure $afterTaskToggled = null;

    protected bool|Closure|null $opensFileCards = null;

    protected bool|Closure|null $previewsFileCards = null;

    public function toEmbeddedHtml(): string
    {
        $state = $this->getState();

        $renderer = blank($state) ? null : $this->configureFileCards($this->getRichContentRenderer($state));

        $html = $renderer?->toHtml() ?? '';

        // After the sanitiser, deliberately: what this writes is a `wire:click`, and the
        // sanitiser's allow list would take it straight off again.
        if (filled($html) && $this->canTickTasks()) {
            // The count is handed over so the pass can refuse to draw anything where this
            // markup and the stored document disagree about how many task items there are.
            $html = (new TickableTasks)->apply(
                $html,
                $this->getKey(),
                expected: DocumentTasks::count($this->resolveRichContent($state)),
            );
        }

        $attributes = $this->getExtraAttributeBag()
            ->class(['fi-arte-entry', 'fi-prose']);

        // The preview's script, loaded by Filament as the entry reaches the page, and only for
        // an entry that has a card to preview. Once a page, however many entries ask.
        if (($renderer?->previewsFileCards() ?? false) && str_contains($html, 'data-arte-file-preview')) {
            $attributes = $attributes->merge([
                'x-load-js' => '['.Js::from(FilamentAsset::getScriptSrc('advanced-rich-editor/file-preview', FilePreview::PACKAGE))->toHtml().']',
                'data-js-as-module' => 'true',
            ]);
        }

        if (blank($html)) {
            $placeholder = $this->getPlaceholder();

            ob_start(); ?>

            <div <?= $attributes->toHtml() ?>>
                <?php if (filled($placeholder)) { ?>
                    <p class="fi-in-placeholder"><?= e($placeholder) ?></p>
                <?php } ?>
            </div>

            <?php return $this->wrapEmbeddedHtml(ob_get_clean());
        }

        ob_start(); ?>

        <div <?= $attributes->toHtml() ?>>
            <?php // Sanitised by `toHtml()` before it got here, which is the whole reason
                  // that method is the one being called.?>
            <?= $html ?>
        </div>

        <?php return $this->wrapEmbeddedHtml(ob_get_clean());
    }

    /**
     * Opens a document card in a new tab instead of saving it, where the browser can show the
     * file, with a download button beside it - and shows the file while the pointer rests on
     * the card unless `$preview` says not to. Unset, both follow `file_cards` in the config.
     * See `AdvancedRichContentRenderer::openFileCards()`.
     */
    public function openFileCards(bool|Closure $condition = true, bool|Closure|null $preview = null): static
    {
        $this->opensFileCards = $condition;
        $this->previewsFileCards = $preview;

        return $this;
    }

    protected function configureFileCards(AdvancedRichContentRenderer $renderer): AdvancedRichContentRenderer
    {
        if ($this->opensFileCards === null) {
            return $renderer;
        }

        $preview = $this->evaluate($this->previewsFileCards);

        return $renderer->openFileCards(
            (bool) $this->evaluate($this->opensFileCards),
            $preview === null ? null : (bool) $preview,
        );
    }

    /**
     * Lets somebody tick a checkbox here, on a page that is otherwise only for reading.
     *
     * Off unless asked for, and asked for with a question rather than a switch: a view page
     * is shown to people who may only look, and this package does not know your policies.
     * The callback is handed the record.
     *
     *     AdvancedRichEntry::make('content')
     *         ->tickableTasks(fn (Article $record): bool => auth()->user()->can('update', $record))
     */
    public function tickableTasks(bool|Closure $condition = true): static
    {
        $this->isTickable = $condition;

        return $this;
    }

    /**
     * Runs once a tick has been written, with the record, the item's position in the
     * document and the state it now has.
     *
     * For whatever else on the page should know: an activity feed that lists the change, a
     * counter of open tasks. A click that changed nothing - the second half of a double
     * click - does not call it.
     *
     *     AdvancedRichEntry::make('content')
     *         ->tickableTasks()
     *         ->afterTaskToggled(fn (Ticket $record, int $index, bool $checked) => $record->touch())
     *
     * The page's Livewire component also dispatches `arte-task-toggled` either way, for a
     * component elsewhere on the page that listens rather than being called.
     */
    public function afterTaskToggled(?Closure $callback): static
    {
        $this->afterTaskToggled = $callback;

        return $this;
    }

    public function canTickTasks(): bool
    {
        $record = $this->getRecord();

        // Nothing to write to, so nothing to offer. A repeatable entry over an array has no
        // record of its own, and neither has an entry on a page that never loaded one.
        if (! $record instanceof Model) {
            return false;
        }

        return (bool) $this->evaluate($this->isTickable);
    }

    /**
     * Turns one tick over and writes it back.
     *
     * `ExposedLivewireMethod` is what makes this reachable from the browser at all -
     * Filament dispatches `callSchemaComponentMethod` only to methods carrying it - and the
     * permission is asked again here rather than trusted from the markup: the button was
     * drawn for somebody who may write, and a request is not a button.
     *
     * Only the one attribute is assigned, so the update Eloquent writes is the one column.
     * The document is edited where it lies rather than rebuilt through the editor: a round
     * trip through the schema would rewrite every node on the way past, and a click on a
     * checkbox has no business touching the paragraph beside it.
     */
    #[ExposedLivewireMethod]
    public function toggleTask(int $index, ?bool $checked = null): void
    {
        if (! $this->canTickTasks()) {
            return;
        }

        $record = $this->getRecord();

        if (! $record instanceof Model) {
            return;
        }

        $attribute = $this->getName();
        $content = $this->resolveRichContent($record->getAttribute($attribute));

        if ($content === null) {
            return;
        }

        // Null is an index that names no task item, which is a document that changed
        // between being drawn and being clicked. Writing anything then would be writing a
        // guess.
        $current = DocumentTasks::isChecked($content, $index);

        if ($current === null) {
            return;
        }

        // The button asks for a state rather than for a turn, so a click arriving twice
        // writes once. Without one - a caller from before the button said - it is a turn.
        $checked ??= ! $current;

        if ($checked === $current) {
            return;
        }

        $updated = DocumentTasks::set($content, $index, $checked);

        if ($updated === null) {
            return;
        }

        $record->setAttribute($attribute, $updated);
        $record->save();

        $this->evaluate($this->afterTaskToggled, [
            'index' => $index,
            'checked' => $checked,
        ]);

        $this->getLivewire()->dispatch(
            'arte-task-toggled',
            attribute: $attribute,
            recordKey: $record->getKey(),
            index: $index,
            checked: $checked,
        );
    }
}
