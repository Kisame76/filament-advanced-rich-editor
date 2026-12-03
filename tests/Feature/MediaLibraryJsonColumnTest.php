<?php

declare(strict_types=1);

use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire\JsonColumnMediaFormComponent;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire\TestSchemaComponent;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models\JsonMediaPost;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Editors that are not named after the column they are stored in.
 *
 * `TranslatableTabs` of janczakb/filament-flex-fields clones one editor per locale and names
 * each clone after its translation - `content.en`, `content.de` - while the model attribute is
 * `content`, a JSON column holding every locale. A repeater does the same to the editors in its
 * items. Each place that took the field's name for the model attribute went wrong there: a new
 * record was written to a column `content.en` that does not exist, the sweep never found the
 * column it had to leave out and so never deleted a removed picture, and the document a save
 * replaces was never found at all.
 */
beforeEach(function (): void {
    requires('spatie/laravel-medialibrary');

    Storage::fake('public');
    Storage::fake('tmp-for-tests');

    config()->set('media-library.disk_name', 'public');

    $this->post = JsonMediaPost::create(['title' => 'Article']);

    $this->upload = function (AdvancedRichEditor $field, string $name): Media {
        $fake = UploadedFile::fake()->image($name, 10, 6);
        $stored = TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded($fake);

        Storage::disk('tmp-for-tests')->put('livewire-tmp/'.$stored, $fake->get());

        $uuid = $field->getFileAttachmentProvider()->saveUploadedFileAttachment(TemporaryUploadedFile::createFromLivewire($stored));

        return Media::where('uuid', $uuid)->firstOrFail();
    };

    $this->translation = fn (string $locale, string $operation = 'edit'): AdvancedRichEditor => JsonColumnMediaFormComponent::editor('content', $locale)
        ->container(Schema::make(new TestSchemaComponent)->operation($operation)->record($this->post));

    $this->image = fn (Media $media): string => '<img src="'.$media->getUrl().'" data-id="'.$media->uuid.'">';
});

afterEach(function (): void {
    Model::preventAccessingMissingAttributes(false);
});

it('writes one translation of a record that has just been created', function (): void {
    $this->post->update(['content' => ['de' => '<p>Der Hafen.</p>']]);
    $this->post->wasRecentlyCreated = true;

    $field = ($this->translation)('en', 'create');
    $field->state('<p>The harbour.</p>');

    $field->saveFileAttachmentsToRecord();

    $content = $this->post->refresh()->content;

    expect($content['de'])->toBe('<p>Der Hafen.</p>')
        ->and($content['en'])->toContain('The harbour.');
});

it('deletes the picture taken out of one translation and keeps the other translation\'s', function (): void {
    $english = ($this->upload)(($this->translation)('en'), 'harbour.png');
    $german = ($this->upload)(($this->translation)('de'), 'hafen.png');

    $this->post->update(['content' => [
        'en' => '<p>The harbour.</p><p>'.($this->image)($english).'</p>',
        'de' => '<p>Der Hafen.</p><p>'.($this->image)($german).'</p>',
    ]]);

    Livewire::test(JsonColumnMediaFormComponent::class, ['record' => $this->post])
        ->set('data.content.en', '<p>The harbour, without a picture.</p>')
        ->call('save')
        ->assertHasNoErrors();

    expect(Media::find($english->getKey()))->toBeNull()
        ->and(Media::find($german->getKey()))->not->toBeNull()
        ->and($this->post->refresh()->content['de'])->toContain($german->uuid);
});

it('keeps a picture another translation still shows', function (): void {
    // Uploaded in English and copied into the German text: taking it out of the English one is
    // no reason to take it out of the German one.
    $picture = ($this->upload)(($this->translation)('en'), 'harbour.png');

    $this->post->update(['content' => [
        'en' => '<p>The harbour.</p><p>'.($this->image)($picture).'</p>',
        'de' => '<p>Der Hafen.</p><p>'.($this->image)($picture).'</p>',
    ]]);

    Livewire::test(JsonColumnMediaFormComponent::class, ['record' => $this->post])
        ->set('data.content.en', '<p>The harbour, without a picture.</p>')
        ->call('save')
        ->assertHasNoErrors();

    expect(Media::find($picture->getKey()))->not->toBeNull();
});

it('reads the attachments a translation held before this edit', function (): void {
    $this->post->update(['content' => [
        'en' => '<p><img src="/harbour.png" data-id="harbour-id"></p>',
        'de' => '<p><img src="/hafen.png" data-id="hafen-id"></p>',
    ]]);

    expect(($this->translation)('en')->getOriginalFileAttachmentPaths())->toBe(['harbour-id']);
});

it('reads them on a model that refuses missing attributes', function (): void {
    // There is no attribute `content.en`, and a strict model says so instead of answering null.
    $this->post->update(['content' => ['en' => '<p><img src="/harbour.png" data-id="harbour-id"></p>']]);
    $this->post = JsonMediaPost::findOrFail($this->post->getKey());

    Model::preventAccessingMissingAttributes();

    expect(($this->translation)('en')->getOriginalFileAttachmentPaths())->toBe(['harbour-id']);
});

it('sweeps the pictures of a repeater item against the whole repeater', function (): void {
    $this->post->update(['summary' => [['body' => ''], ['body' => '']]]);

    $page = Livewire::test(JsonColumnMediaFormComponent::class, ['record' => $this->post, 'layout' => 'repeater']);
    $component = $page->instance();

    if (! $component instanceof JsonColumnMediaFormComponent) {
        throw new LogicException('The page mounted another component.');
    }

    // Through the fields of the page, because the owner an upload is stamped with is what the
    // field inside the repeater says it is.
    [$first, $second] = array_values(array_filter(
        $component->form->getFlatFields(withHidden: true),
        fn (mixed $field): bool => $field instanceof AdvancedRichEditor,
    ));

    $gone = ($this->upload)($first, 'harbour.png');
    $kept = ($this->upload)($second, 'hafen.png');

    $keys = array_keys($page->get('data.summary'));

    $page
        ->set("data.summary.{$keys[0]}.body", '<p>Without a picture.</p>')
        ->set("data.summary.{$keys[1]}.body", '<p>Der Hafen.</p><p>'.($this->image)($kept).'</p>');

    $this->post->update(['summary' => [
        ['body' => '<p>The harbour.</p><p>'.($this->image)($gone).'</p>'],
        ['body' => '<p>Der Hafen.</p><p>'.($this->image)($kept).'</p>'],
    ]]);

    $page->call('save')->assertHasNoErrors();

    expect(Media::find($gone->getKey()))->toBeNull()
        ->and(Media::find($kept->getKey()))->not->toBeNull();
});
