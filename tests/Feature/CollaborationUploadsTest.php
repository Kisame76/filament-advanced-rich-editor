<?php

declare(strict_types=1);

use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Actions\AttachFilesAction;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\SharedUploads;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire\RecordingSchemaComponent;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models\MediaPost;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models\Post;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * A picture one person uploads into a document several people have open.
 *
 * The upload is held by the page it was uploaded on, under an id only that page can resolve,
 * and becomes a file when the form is saved. In a shared document everybody has the id and
 * anybody may be the one who saves - and what the save turned the id into never reaches the
 * document, because a shared document does not take its content from the form's state.
 */
beforeEach(function (): void {
    Storage::fake('public');
    Storage::fake('tmp-for-tests');

    config()->set('cache.default', 'array');
    config()->set('filament-advanced-rich-editor.collaboration.url', 'wss://collab.example.test');
    config()->set('filament-advanced-rich-editor.collaboration.secret', str_repeat('0123456789abcdef', 2));

    $this->post = Post::create(['title' => 'Post']);

    // One person's page: a component of its own on the same record.
    $this->page = fn (mixed $record = null, bool $shared = true): AdvancedRichEditor => AdvancedRichEditor::make('content')
        ->json()
        ->collaborative($shared)
        ->fileAttachmentsDisk('public')
        ->fileAttachmentsDirectory('article-attachments')
        ->container(Schema::make(new RecordingSchemaComponent)->operation('edit')->record($record ?? $this->post));

    // What Filament's upload handler leaves behind: the file on the component, and the
    // question for its address, which is the last thing asked before the picture goes in.
    $this->upload = function (AdvancedRichEditor $editor, string $name = 'harbour.png'): string {
        $fake = UploadedFile::fake()->image($name, random_int(8, 200), 8);
        $stored = TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded($fake);
        $id = (string) Str::orderedUuid();
        $livewire = $editor->getLivewire();

        Storage::disk('tmp-for-tests')->put('livewire-tmp/'.$stored, $fake->get());
        data_set($livewire, "componentFileAttachments.{$editor->getStatePath()}.{$id}", TemporaryUploadedFile::createFromLivewire($stored));

        expect($editor->getUploadedFileAttachmentTemporaryUrl($id))->not->toBeNull();

        return $id;
    };

    // Saving, as Filament does it for a record that exists: the ids are resolved while the
    // state is dehydrated, and what the page still holds is let go.
    $this->save = function (AdvancedRichEditor $editor, string ...$ids): array {
        $editor->rawState(['type' => 'doc', 'content' => array_map(
            static fn (string $id): array => ['type' => 'image', 'attrs' => ['id' => $id, 'src' => 'https://app.test/preview?expires=1']],
            $ids,
        )]);

        $editor->saveFileAttachments();

        return array_map(
            static fn (array $node): array => [$node['attrs']['id'], $node['attrs']['src']],
            json_decode((string) json_encode($editor->getRawState()), true)['content'],
        );
    };

    $this->files = fn (): array => Storage::disk('public')->allFiles('article-attachments');
});

it('is stored by whoever saves, not only by who uploaded it', function (): void {
    $ada = ($this->page)();
    $grace = ($this->page)();

    [[$id, $src]] = ($this->save)($grace, ($this->upload)($ada));

    expect(($this->files)())->toBe([$id])
        ->and($src)->toBe(Storage::disk('public')->url($id));
});

it('is one file, whoever saves next and however often', function (): void {
    $ada = ($this->page)();
    $grace = ($this->page)();
    $upload = ($this->upload)($ada);

    // The document still says what it said when the picture went in, every time.
    $first = ($this->save)($ada, $upload);

    expect(($this->save)($ada, $upload))->toBe($first)
        ->and(($this->save)($grace, $upload))->toBe($first)
        ->and(($this->save)(($this->page)(), $upload))->toBe($first)
        ->and(($this->files)())->toBe([$first[0][0]]);
});

it('stays stored while the page it was uploaded on still holds it', function (): void {
    requires('spatie/laravel-medialibrary');

    // A media library that takes the same file twice. A disk names it after the upload and
    // the usual library recognises the bytes, so on both a second copy would go unnoticed.
    $post = MediaPost::create(['title' => 'Post', 'content' => '']);
    $page = fn (): AdvancedRichEditor => ($this->page)($post->fresh())->spatieMediaLibrary()->mediaLibraryDeduplicates(false);
    $ada = $page();
    $upload = ($this->upload)($ada);

    [[$id]] = ($this->save)($page(), $upload);

    // Ada's page has not saved, so it has the upload and goes on asking for it.
    expect($ada->getUploadedFileAttachment($upload))->not->toBeNull()
        ->and(($this->save)($ada, $upload)[0][0])->toBe($id)
        ->and($post->fresh()->media()->pluck('uuid')->all())->toBe([$id]);
});

it('is spared by the sweep of a save that only knows it by its first id', function (): void {
    requires('spatie/laravel-medialibrary');

    $post = MediaPost::create(['title' => 'Post', 'content' => '']);
    $page = fn (): AdvancedRichEditor => ($this->page)($post->fresh())->spatieMediaLibrary();
    $ada = $page();

    $upload = ($this->upload)($ada);
    [[$id]] = ($this->save)($ada, $upload);

    expect($post->fresh()->media()->pluck('uuid')->all())->toBe([$id]);

    [[$again]] = ($this->save)($page(), $upload);

    expect($again)->toBe($id)
        ->and($post->fresh()->media()->pluck('uuid')->all())->toBe([$id]);
});

it('tells the browser what the id became, once', function (): void {
    $ada = ($this->page)();
    $upload = ($this->upload)($ada);
    $told = function (AdvancedRichEditor $editor): array {
        $livewire = $editor->getLivewire();

        if (! $livewire instanceof RecordingSchemaComponent) {
            throw new LogicException('The page has to be one that records what is dispatched.');
        }

        return array_values(array_filter(
            $livewire->dispatched,
            static fn (array $entry): bool => $entry['event'] === 'arte-uploads-stored',
        ));
    };

    [[$id, $src]] = ($this->save)($ada, $upload);

    expect($told($ada))->toBe([[
        'event' => 'arte-uploads-stored',
        'params' => ['document' => $ada->getCollaborationDocument(), 'uploads' => [$upload => ['id' => $id, 'src' => $src]]],
    ]]);

    // Nothing to tell about a document that already has the stored one.
    $grace = ($this->page)();
    ($this->save)($grace, $id);

    expect($told($grace))->toBe([]);
});

it('is still there after a save without it, for somebody to bring back', function (): void {
    $ada = ($this->page)();
    $upload = ($this->upload)($ada);

    // Somebody else took it out, Ada saved, and they undo that.
    ($this->save)($ada);
    [[$id]] = ($this->save)(($this->page)(), $upload);

    expect(($this->files)())->toBe([$id]);

    // Nobody else can bring it back into a field that is not shared, and the temporary file
    // is not left lying about.
    $alone = ($this->page)(shared: false);
    ($this->upload)($alone);
    $before = count(Storage::disk('tmp-for-tests')->allFiles());
    ($this->save)($alone);

    expect(Storage::disk('tmp-for-tests')->allFiles())->toHaveCount($before - 1);
});

it('is everybody\'s when it came through the dialog, too', function (string $name, string $bytes, string $type): void {
    $ada = ($this->page)()->mediaLibrary(false)->fileAttachmentsAcceptedFileTypes(['image/png', 'application/pdf']);
    $fake = new UploadedFile(tempnam(sys_get_temp_dir(), 'arte'), $name, null, null, true);
    file_put_contents($fake->getPathname(), $bytes);
    $stored = TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded($fake);
    Storage::disk('tmp-for-tests')->put('livewire-tmp/'.$stored, $bytes);

    AttachFilesAction::make()->schemaComponent($ada)->call([
        'arguments' => ['editorSelection' => ['type' => 'text', 'anchor' => 1, 'head' => 1]],
        'data' => ['file' => TemporaryUploadedFile::createFromLivewire($stored), 'alt' => null],
    ]);

    $node = $ada->getLivewire()->commands()[0]['arguments'][0];

    expect($node['type'])->toBe($type)
        ->and((new SharedUploads((string) $ada->getCollaborationDocument()))->find($node['attrs']['id'])?->getClientOriginalName())->toBe($name);
})->with([
    'a picture' => ['dot.png', fn (): string => (string) file_get_contents(__DIR__.'/../Fixtures/media/harbour.png'), 'image'],
    'a document' => ['prices.pdf', "%PDF-1.4\n%%EOF", 'file'],
]);

it('is everybody\'s when it came through the media browser or the image editor, too', function (): void {
    $ada = ($this->page)();
    $fake = UploadedFile::fake()->image('harbour.png', 20, 8);
    $stored = TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded($fake);
    Storage::disk('tmp-for-tests')->put('livewire-tmp/'.$stored, $fake->get());

    $upload = $ada->registerPendingUpload(TemporaryUploadedFile::createFromLivewire($stored));

    [[$id]] = ($this->save)(($this->page)(), $upload);

    expect(($this->files)())->toBe([$id]);
});

it('stays with the page it was uploaded on where the field is not shared', function (): void {
    $ada = ($this->page)(shared: false);
    $grace = ($this->page)(shared: false);
    $upload = ($this->upload)($ada);

    expect($grace->getUploadedFileAttachment($upload))->toBeNull()
        ->and(($this->save)($grace, $upload)[0][0])->toBe($upload)
        ->and(($this->files)())->toBe([]);

    ($this->save)($ada, $upload);

    expect(($this->files)())->toHaveCount(1)
        ->and($ada->getLivewire()->dispatched)->toBe([]);
});

it('stays in the document it was uploaded into', function (): void {
    $upload = ($this->upload)(($this->page)());
    $elsewhere = ($this->page)(Post::create(['title' => 'Another']));

    expect($elsewhere->getUploadedFileAttachment($upload))->toBeNull();
});

it('is measured against what the field of whoever saves accepts', function (): void {
    $upload = ($this->upload)(($this->page)());

    expect(($this->page)()->fileAttachmentsAcceptedFileTypes(['image/gif'])->getUploadedFileAttachment($upload))->toBeNull();
});

it('passes the check for ids that were not in the record, before and after it is stored', function (): void {
    $ada = ($this->page)();
    $upload = ($this->upload)($ada);

    // An upload is one because there is a file behind it.
    expect(($this->page)()->getUploadedFileAttachment($upload))->not->toBeNull()
        ->and(($this->page)()->isFileAttachmentPathAuthorized($upload))->toBeTrue()
        ->and(($this->page)()->isFileAttachmentPathAuthorized('never-uploaded'))->toBeFalse();

    ($this->save)($ada, $upload);

    // Stored, and gone from every page: the id is still in the document until the browser
    // has written the new one, and refusing it would refuse everybody's save until then.
    expect(($this->page)()->getUploadedFileAttachment($upload))->toBeNull()
        ->and(($this->page)()->isFileAttachmentPathAuthorized($upload))->toBeTrue()
        ->and(($this->page)()->isFileAttachmentPathAuthorized('article-attachments/of-somebody-else.png'))->toBeFalse();
});

it('is stored once by two people who save in the same moment', function (): void {
    $uploads = new SharedUploads('document');
    $calls = 0;

    $first = $uploads->settle('id', function () use (&$calls, $uploads): string {
        $calls++;

        // The other save, arriving while this one is still writing the file.
        expect(Cache::lock($uploads->lockName('id'), 1)->get())->toBeFalse();

        return 'stored-1';
    });

    $second = $uploads->settle('id', function () use (&$calls): string {
        $calls++;

        return 'stored-2';
    });

    expect([$first, $second, $calls])->toBe(['stored-1', 'stored-1', 1]);
});

it('gives a browser a fresh address for a picture whose own ran out', function (): void {
    $ada = ($this->page)();
    $upload = ($this->upload)($ada);

    // Not stored yet: the preview of the upload, from a page that never held it.
    expect(($this->page)()->getSharedAttachmentForJs($upload))
        ->toMatchArray(['id' => $upload])
        ->and(($this->page)()->getSharedAttachmentForJs($upload)['src'])->toContain('preview-file');

    [[$id, $src]] = ($this->save)($ada, $upload);

    // Stored since: the file, under the id the document should have.
    expect(($this->page)()->getSharedAttachmentForJs($upload))->toBe(['id' => $id, 'src' => $src]);
});

it('gives nobody an address they could not have had', function (): void {
    Storage::disk('public')->put('invoices/7.pdf', 'secret');

    $this->post->update(['content' => json_encode(['type' => 'doc', 'content' => [
        ['type' => 'image', 'attrs' => ['id' => 'article-attachments/in-the-record.png', 'src' => 'x']],
    ]])]);

    Storage::disk('public')->put('article-attachments/in-the-record.png', 'picture');

    $upload = ($this->upload)(($this->page)());

    expect(($this->page)($this->post->fresh())->getSharedAttachmentForJs('article-attachments/in-the-record.png'))->not->toBeNull()
        ->and(($this->page)()->getSharedAttachmentForJs('invoices/7.pdf'))->toBeNull()
        ->and(($this->page)()->hidden()->getSharedAttachmentForJs($upload))->toBeNull()
        ->and(($this->page)(shared: false)->getSharedAttachmentForJs($upload))->toBeNull();

    $method = new ReflectionMethod(AdvancedRichEditor::class, 'getSharedAttachmentForJs');

    expect($method->getAttributes(ExposedLivewireMethod::class))->toHaveCount(1);
});
