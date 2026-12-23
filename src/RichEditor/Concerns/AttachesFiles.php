<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns;

use Filament\Forms\Components\RichEditor\FileAttachmentProviders\Contracts\FileAttachmentProvider;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\HasFileAttachmentProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Kisame76\FilamentAdvancedRichEditor\FileAttachmentProviders\SpatieMediaLibraryFileAttachmentProvider;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\FileAttachments;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\FileNames;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\SpatieMediaLibraryPlugin;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Where an uploaded file goes, and what happens to it when the form is saved.
 *
 * Filament resolves an attachment through a provider; this package either hands it the
 * Spatie one, wraps the one a project brought so the media source stays reachable, or leaves
 * it alone. The two save methods are the halves of one act: a record has to exist before a
 * file can belong to it.
 */
trait AttachesFiles
{
    protected ?SpatieMediaLibraryPlugin $spatieMediaLibraryPlugin = null;

    public function spatieMediaLibrary(?string $collection = null, ?string $conversion = null, ?string $disk = null, ?string $visibility = null): static
    {
        $isFirstCall = $this->spatieMediaLibraryPlugin === null;

        $this->spatieMediaLibraryPlugin = SpatieMediaLibraryPlugin::make(
            $collection ?? config('filament-advanced-rich-editor.spatie.collection'),
            $conversion ?? config('filament-advanced-rich-editor.spatie.conversion'),
            $disk ?? config('filament-advanced-rich-editor.spatie.disk'),
            $visibility ?? config('filament-advanced-rich-editor.spatie.visibility'),
        );

        // The plugin is registered through a closure so the record resolver is
        // always bound to the component the plugins are resolved for. Fields are
        // cloned (repeaters, custom block modals), and a resolver captured here
        // would keep answering with the record of the original instance.
        // `plugins()` appends, so the closure is registered once and simply reads
        // whatever the latest call to this method configured.
        if ($isFirstCall) {
            $this->plugins(static function (AdvancedRichEditor $component): array {
                $plugin = $component->getSpatieMediaLibraryPlugin();

                return $plugin ? [$plugin] : [];
            });
        }

        return $this;
    }

    public function getFileAttachmentProvider(): ?FileAttachmentProvider
    {
        return $this->withMediaSource($this->getConfiguredFileAttachmentProvider() ?? parent::getFileAttachmentProvider());
    }

    /**
     * Private where the provider stores privately, which Filament only asks of the model.
     *
     * Filament reads the visibility off the rich content attribute, and the attribute asks
     * its provider - so a provider declared on the model is heard and one named on the
     * field is not. `spatieMediaLibrary(visibility: 'private')` then left the field on
     * `public`: the save kept the signed address `MediaUrl` handed out in the stored markup,
     * where it ran out within the hour, and the renderer was told the pictures were public.
     * `fileAttachmentsVisibility()` on the field still wins over this.
     */
    public function getDefaultFileAttachmentsVisibility(): ?string
    {
        return $this->getConfiguredFileAttachmentProvider()?->getDefaultFileAttachmentVisibility()
            ?? parent::getDefaultFileAttachmentsVisibility();
    }

    /**
     * The provider named on the field or carried by one of its plugins, without the model's.
     *
     * Field level configuration wins over plugins, which in turn win over the provider
     * declared on the model's rich content attribute - which is Filament's to find. Bare,
     * without the media source: attaching one reads the visibility, and the visibility
     * reads this.
     */
    protected function getConfiguredFileAttachmentProvider(): ?FileAttachmentProvider
    {
        if ($provider = $this->getSpatieMediaLibraryPlugin()?->getFileAttachmentProvider()) {
            return $provider;
        }

        foreach ($this->getPlugins() as $plugin) {
            if (! ($plugin instanceof HasFileAttachmentProvider)) {
                continue;
            }

            if ($provider = $plugin->getFileAttachmentProvider()) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * Hands the provider the pool the media browser lists from.
     *
     * Every lookup Filament performs - hydrating a document, saving one, rendering one back -
     * goes through the provider, so this is the single place where "what the browser offers"
     * becomes "what a stored id may resolve to". Attaching it anywhere else would leave some
     * of those paths reading against the record scope alone, and a picture picked from the
     * library would resolve in the editor and vanish on the page.
     *
     * The page's unsaved state goes along for the same reason it has to be here: whichever
     * path found the provider, its sweep runs before the record is written, and at that moment
     * what the other editors are about to save exists nowhere but on the page.
     */
    protected function withMediaSource(?FileAttachmentProvider $provider): ?FileAttachmentProvider
    {
        if ($provider instanceof SpatieMediaLibraryFileAttachmentProvider) {
            $provider->source(
                $this->hasMediaLibrary() ? $this->buildSpatieMediaSource($provider) : null,
            );

            $provider->unsavedStateUsing(fn (): array => $this->getLivewire()->all());
        }

        return $provider;
    }

    /**
     * Returns the field level Spatie plugin with a record resolver bound to
     * this very instance. Creating the closure here - and not in
     * `spatieMediaLibrary()` - is what keeps it pointing at the live component.
     */
    protected function getSpatieMediaLibraryPlugin(): ?SpatieMediaLibraryPlugin
    {
        return $this->spatieMediaLibraryPlugin
            ?->recordUsing(fn (): mixed => $this->getRecord())
            ->ownerUsing(fn (): string => $this->getStoredAttributePath()[0])
            ->uploadsToUsing(fn (): mixed => $this->getMediaLibraryUploadTarget());
    }

    /**
     * One held upload, checked against the list that governs where it came from.
     *
     * Filament measures every upload against `fileAttachmentsAcceptedFileTypes()`, which is
     * four image mime types and has to stay that way: the same list governs the compiled
     * drop-and-paste handler, and that handler inserts an `image` node for anything it
     * accepts - so widening it would turn a dropped film into an `<img>` pointing at an mp4.
     *
     * A file that came through the media browser is a different question with a different
     * answer, and it is answerable because the browser stamps its own ids. Those are
     * measured against what the browser accepts; everything else is handed to Filament
     * untouched.
     *
     * This is the one gate both halves of the browser pass: the grid asks it before drawing
     * a pending tile, and `resolveFileAttachmentIds()` asks it again before writing the file.
     *
     * It is also where an upload into a shared document becomes everybody's. Every way in asks
     * for the file here before its id reaches the document, and every page that meets the id
     * in the document asks here what it stands for - and is measured by its own field.
     */
    public function getUploadedFileAttachment(TemporaryUploadedFile|string|null $attachment = null): ?TemporaryUploadedFile
    {
        $file = is_string($attachment) ? $this->findUploadedFileAttachment($attachment) : $attachment;

        if (! FileAttachments::pending($attachment)) {
            return parent::getUploadedFileAttachment($file ?? $attachment);
        }

        if (! ($file instanceof TemporaryUploadedFile)) {
            return null;
        }

        return $this->acceptsMediaLibraryUpload($file) ? $file : null;
    }

    /**
     * The upload this page holds under an id, or in a shared document the one another page does.
     */
    protected function findUploadedFileAttachment(string $id): ?TemporaryUploadedFile
    {
        $file = data_get($this->getLivewire(), "componentFileAttachments.{$this->getStatePath()}.{$id}");
        $shared = $this->getSharedUploads();

        if (! ($file instanceof TemporaryUploadedFile)) {
            return $shared?->find($id);
        }

        $shared?->offer($id, $file);

        return $file;
    }

    /**
     * Whether an id may be in the document although the record does not have it yet.
     *
     * The id an upload had is one of those until a browser has put the stored one in its place:
     * by then the file is no upload any more, and the record has it under the other id.
     *
     * @param  array<string>|null  $originalPaths
     */
    public function isFileAttachmentPathAuthorized(string $file, ?array $originalPaths = null): bool
    {
        return parent::isFileAttachmentPathAuthorized($file, $originalPaths)
            || ($this->getSharedUploads()?->stored($file) !== null);
    }

    /**
     * Whether the browser takes an upload: small enough, and something the field offers.
     *
     * The type half is `LibraryTypes::accepts()`, which reads a document by the ending it was
     * sent under and then asks whether its content agrees - a list of mime types could not
     * say "a pdf" without also saying "anything else `application/*` holds".
     */
    public function acceptsMediaLibraryUpload(TemporaryUploadedFile $file): bool
    {
        $maxSize = $this->getFileAttachmentsMaxSize();

        $size = Validator::make(
            ['file' => $file],
            ['file' => ['file', ...($maxSize ? ["max:{$maxSize}"] : [])]],
        );

        return $size->passes() && $this->getMediaLibraryTypes()->accepts($file);
    }

    /**
     * Stores an upload on a disk under a name somebody can find again.
     *
     * Only where there is no provider - a provider decides its own names, and the Spatie one
     * keeps the name the file came with anyway - and only where a browser lists this disk. A
     * field without one never shows a file by its name, and keeps Filament's hash.
     *
     * The ending is the one the file was checked against rather than a guess at its content:
     * `finfo` calls a spreadsheet written as text what it is, and guessing from that would
     * store `prices.csv` as a `.txt` - which is also what a web server would then serve it as.
     */
    public function defaultSaveUploadedFileAttachment(TemporaryUploadedFile $file): mixed
    {
        if (($this->getFileAttachmentProvider() !== null) || ($this->getMediaSource() === null)) {
            return parent::defaultSaveUploadedFileAttachment($file);
        }

        $directory = trim((string) $this->getFileAttachmentsDirectory(), '/');
        $extension = $this->getMediaLibraryTypes()->extensionFor($file);
        $disk = $this->getFileAttachmentsDisk();

        // Six random characters make a collision rare rather than impossible, and a file that
        // quietly replaced another one would take that one out of every document using it.
        do {
            $name = FileNames::stored($file->getClientOriginalName(), $extension);
            $path = ltrim($directory.'/'.$name, '/');
        } while ($disk->exists($path));

        $stored = $file->storeAs($directory, $name, $this->getFileAttachmentsDiskName());

        if (! is_string($stored)) {
            return null;
        }

        if ($this->getFileAttachmentsVisibility() === 'public') {
            rescue(fn () => $disk->setVisibility($stored, 'public'), report: false);
        }

        return $stored;
    }

    /**
     * Every attachment this document still uses, and the uploads among them written to disk.
     *
     * Copied from Filament for one line. The parent walks the document asking
     * `$node->type !== 'image'`, which was the whole truth while a picture was the only
     * thing an editor could upload. A video carries an id in exactly the same way and would
     * be invisible to that question - and the list this method returns is the list
     * `cleanUpFileAttachments()` spares, so an invisible attachment is a deleted file. The
     * document would keep pointing at it, and nothing would raise.
     *
     * `FileAttachments::carriedBy()` is that one line, so the next kind of file joins the
     * lifecycle by being named there.
     *
     * In a shared document an id may stand for an upload somebody else made, or for one that
     * was stored by an earlier save - see `SharedUploads`. What the ids became is told to the
     * browser, because the document takes nothing from the state this writes.
     *
     * @return array<mixed>
     */
    public function resolveFileAttachmentIds(): array
    {
        $fileAttachmentIds = [];
        $storedUploads = [];
        $shared = $this->getSharedUploads();

        $this->rawState(
            $this->getTipTapEditor()
                ->setContent($this->getRawState() ?? [
                    'type' => 'doc',
                    'content' => [],
                ])
                ->descendants(function (object &$node) use (&$fileAttachmentIds, &$storedUploads, $shared): void {
                    if (! FileAttachments::carriedBy($node->type ?? null)) {
                        return;
                    }

                    if (blank($node->attrs->id ?? null)) {
                        return;
                    }

                    $stored = $shared?->stored((string) $node->attrs->id);
                    $attachment = ($stored === null) ? $this->getUploadedFileAttachment($node->attrs->id) : null;

                    if ($attachment || ($stored !== null)) {
                        // Kept before it is overwritten: this is the only moment both ids
                        // exist, and the description typed in the dialog is filed under the
                        // pending one.
                        $pendingId = $node->attrs->id;

                        if ($attachment) {
                            $store = fn (): mixed => $this->storeUploadedFileAttachment($pendingId, $attachment);
                            $stored = $shared ? $shared->settle((string) $pendingId, $store) : $store();
                        }

                        $node->attrs->id = $stored;
                        $node->attrs->src = $this->getFileAttachmentUrl($node->attrs->id);

                        if ($shared && filled($node->attrs->id)) {
                            $storedUploads[(string) $pendingId] = ['id' => $node->attrs->id, 'src' => $node->attrs->src];
                        }

                        $fileAttachmentIds[] = $node->attrs->id;

                        return;
                    }

                    if (filled($this->getFileAttachmentUrl($node->attrs->id))) {
                        $fileAttachmentIds[] = $node->attrs->id;
                    }
                })
                ->{$this->isJson() ? 'getDocument' : 'getHtml'}(),
        );

        if ($storedUploads !== []) {
            $this->getLivewire()->dispatch(
                'arte-uploads-stored',
                document: $this->getCollaborationDocument(),
                uploads: $storedUploads,
            );
        }

        return $fileAttachmentIds;
    }

    /**
     * Writes one upload to where this field keeps its files, and answers with its id there.
     */
    protected function storeUploadedFileAttachment(string $pendingId, TemporaryUploadedFile $file): mixed
    {
        // A file the library already holds is the file it becomes, and nothing is written -
        // see `mediaLibraryDeduplicates()`.
        $copy = $this->findMediaLibraryCopy($file);

        if ($copy !== null) {
            // A description typed against the upload belongs to it. The file it turned out to
            // be already has its own, perhaps written for every other document using it.
            return $copy;
        }

        $id = $this->saveUploadedFileAttachment($file);

        $this->applyPendingMediaMetadata($pendingId, $id);

        return $id;
    }

    /**
     * The attachment ids the record already held, which is what the tamper check measures a
     * save against.
     *
     * Copied from Filament for the same one line `resolveFileAttachmentIds()` is: a media id
     * that was legitimately in the document before this edit has to be recognised as such, or
     * the first save of an untouched record would be refused as tampering.
     *
     * A field stored inside a column - one translation of `content`, say - reads its own part
     * of that column, as Filament's does; the column is never asked for an attribute named
     * after the field, which a strict model refuses outright.
     *
     * @return array<string>
     */
    public function getOriginalFileAttachmentPaths(): array
    {
        $record = $this->getRecord();

        if (! $record instanceof Model) {
            return [];
        }

        [$attribute, $path] = $this->getStoredAttributePath();

        $originalContent = ($path === null)
            ? $record->getOriginal($attribute, $record->getAttribute($attribute))
            : data_get($record->getOriginal($attribute), $path);

        if (blank($originalContent)) {
            return [];
        }

        $ids = [];

        $this->getTipTapEditor()
            ->setContent($originalContent)
            ->descendants(function (object $node) use (&$ids): void {
                if (! FileAttachments::carriedBy($node->type ?? null)) {
                    return;
                }

                if (blank($node->attrs->id ?? null)) {
                    return;
                }

                $ids[] = $node->attrs->id;
            });

        return $ids;
    }

    public function saveFileAttachments(): void
    {
        parent::saveFileAttachments();

        // Not on a create page, where the parent bails out and leaves the work to
        // `saveFileAttachmentsToRecord()`: discarding here would throw the uploads away before
        // a single one of them had been written.
        if ($this->getFileAttachmentProvider()?->isExistingRecordRequiredToSaveNewFileAttachments() && (! $this->getRecord())) {
            return;
        }

        $this->discardPendingUploads();
    }

    /**
     * Writes the editor's state to a record that has just been created.
     *
     * Copied from the parent so one dereference can be made safe: Filament resolves the
     * attribute name with `$this->getContentAttribute()->getName()`, and
     * `getContentAttribute()` is null unless the *model* registers rich content through
     * `HasRichContent`. Any file attachment provider that needs a persisted record - the
     * Spatie one does, because media is attached to a saved model - reaches this method
     * on every create page, so a plain model would fatal with "Call to a member function
     * getName() on null" the first time an image is uploaded. The attribute the field is
     * stored in is the correct fallback; see `getStoredAttributeKey()`.
     *
     * `$record` is guarded as well: the parent assumes `saveRelationships()` never runs
     * without one.
     */
    public function saveFileAttachmentsToRecord(): void
    {
        $fileAttachmentProvider = $this->getFileAttachmentProvider();

        if (! $fileAttachmentProvider?->isExistingRecordRequiredToSaveNewFileAttachments()) {
            return;
        }

        $record = $this->getRecord();

        if (! $record?->wasRecentlyCreated) {
            return;
        }

        $fileAttachmentIds = $this->resolveFileAttachmentIds();

        $record->setAttribute($this->getStoredAttributeKey(), $this->getState());
        $record->save();

        $fileAttachmentProvider->cleanUpFileAttachments(exceptIds: $fileAttachmentIds);

        $this->discardPendingUploads();
    }

    /**
     * The model attribute this field is stored in, and where inside it - null for a field that
     * has the column to itself.
     *
     * A field is usually named after its column, but not always. `TranslatableTabs` of
     * janczakb/filament-flex-fields clones one editor per locale and names each `content.en`,
     * `content.de`, while the attribute is `content`, a JSON column with every locale in it; an
     * editor in a repeater item is named `body` and stored in the repeater's column. Taking the
     * name for the attribute wrote a new record to a column `content.en`, and kept the sweep from
     * ever finding the column it has to leave out.
     *
     * So the attribute is read off the state path below the model's own schema, which is how
     * Filament resolves it for its own tamper check: the form's `data` is not part of it, the
     * column is the first segment, and a repeater with a relationship of its own starts a new
     * model.
     *
     * @return array{0: string, 1: string|null}
     */
    protected function getStoredAttributePath(): array
    {
        $statePath = (string) $this->getStatePath();
        $modelStatePath = $this->getModelRootContainer()->getStatePath();

        if (filled($modelStatePath)) {
            $statePath = (string) str($statePath)->after("{$modelStatePath}.");
        }

        $segments = explode('.', $statePath, 2);

        return [$segments[0], $segments[1] ?? null];
    }

    /**
     * The key `saveFileAttachmentsToRecord()` writes the state to.
     *
     * The column itself where the field has it to itself. A part of one is written through
     * Laravel's JSON path, `content->en`, so the other locales in the column stay as they are.
     *
     * Not inside a repeater, though: an item lives under a key of its own on the page and under
     * its position in the column, so the path on the page is not a path in the column. Such a
     * field keeps writing to its name, as it always has.
     */
    protected function getStoredAttributeKey(): string
    {
        [$attribute, $path] = $this->getStoredAttributePath();

        if ($path === null) {
            return $this->getContentAttribute()?->getName() ?? $attribute;
        }

        if ($this->getParentRepeater() !== null) {
            return $this->getName();
        }

        return $attribute.'->'.str_replace('.', '->', $path);
    }
}
