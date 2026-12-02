<?php

declare(strict_types=1);

use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Support\Facades\Blade;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\CollaborationToken;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\AutosavePlugin;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CollaborationPlugin;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Livewire\TestSchemaComponent;
use Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models\Post;

const COLLABORATION_SECRET = '0123456789abcdef0123456789abcdef';

/**
 * The token `tests/js/collaboration.test.js` checks with the example server's own code: the
 * same claims signed with the same secret, so the two sides cannot drift apart unnoticed.
 */
const COLLABORATION_FIXTURE_TOKEN = 'eyJkb2MiOiJwb3N0cy43LmRhdGEuY29udGVudCIsInJvIjpmYWxzZSwic3ViIjoiNDIiLCJleHAiOjE4MDAwMDAzMDB9.mAVGwBtbYI6dEPkDS4TTnxUTeosViyqayS-IDuPkOxw';

/**
 * A field on a form editing one record that exists, which is what a shared document is
 * the document of.
 */
function sharedEditor(?int $id = 7, string $name = 'content'): AdvancedRichEditor
{
    $schema = Schema::make(new TestSchemaComponent)->operation('edit');

    if ($id !== null) {
        $post = new Post(['id' => $id]);
        $post->exists = true;

        $schema->record($post);
    }

    return AdvancedRichEditor::make($name)->container($schema);
}

function withCollaborationServer(bool $enabled = true): void
{
    config()->set('filament-advanced-rich-editor.collaboration.enabled', $enabled);
    config()->set('filament-advanced-rich-editor.collaboration.url', 'wss://collab.example.test');
    config()->set('filament-advanced-rich-editor.collaboration.secret', COLLABORATION_SECRET);
}

it('is off unless a project switches it on', function (): void {
    $editor = sharedEditor();

    expect($editor->isCollaborative())->toBeFalse()
        ->and(pluginNames($editor))->not->toContain(CollaborationPlugin::class)
        ->and($editor->getCollaborationSettingsForJs())->toBeNull()
        ->and($editor->getCollaborationToken())->toBeNull();
});

it('is on for a field that asks, once there is a server and a secret', function (): void {
    withCollaborationServer(enabled: false);

    $editor = sharedEditor()->collaborative();

    expect($editor->isCollaborative())->toBeTrue()
        ->and(pluginNames($editor))->toContain(CollaborationPlugin::class);
});

it('keeps an ordinary field where the server or the secret is missing', function (string $missing): void {
    withCollaborationServer();
    config()->set("filament-advanced-rich-editor.collaboration.{$missing}", null);

    // An environment without a server - CI, a laptop - gets fields that work, not fields
    // that wait for something that is never coming.
    expect(sharedEditor()->isCollaborative())->toBeFalse()
        ->and(pluginNames(sharedEditor()))->not->toContain(CollaborationPlugin::class);
})->with(['url', 'secret']);

it('shares nothing on a page that creates a record', function (): void {
    withCollaborationServer();

    expect(sharedEditor(id: null)->isCollaborative())->toBeFalse();

    // A model that is not saved yet is a record nobody else can have open either.
    $schema = Schema::make(new TestSchemaComponent)->operation('create')->record(new Post(['id' => 3]));

    expect(AdvancedRichEditor::make('content')->container($schema)->isCollaborative())->toBeFalse();
});

it('refuses a secret short enough to guess, rather than signing with it', function (): void {
    withCollaborationServer();
    config()->set('filament-advanced-rich-editor.collaboration.secret', 'too-short');

    sharedEditor()->getCollaborationToken();
})->throws(InvalidArgumentException::class, 'at least 32 characters');

it('names the document after the record and the field', function (): void {
    withCollaborationServer();

    // The morph class, because that is how the application itself names a model it points
    // at - an alias from the morph map where there is one, and the class where not.
    $post = (new Post)->getMorphClass();

    expect(sharedEditor(7)->getCollaborationDocument())->toBe("{$post}.7.content")
        // Two fields on one record are two documents, and two records are two documents.
        ->and(sharedEditor(7, 'summary')->getCollaborationDocument())->toBe("{$post}.7.summary")
        ->and(sharedEditor(8)->getCollaborationDocument())->toBe("{$post}.8.content");
});

it('takes a document name from the project where the record is not enough', function (): void {
    withCollaborationServer();

    $editor = sharedEditor()->collaborationDocument(fn (Post $record): string => "handbook-{$record->getKey()}");

    expect($editor->getCollaborationDocument())->toBe('handbook-7');

    // And a field with a name of its own is shared even without a record behind it.
    expect(sharedEditor(id: null)->collaborationDocument('lobby')->isCollaborative())->toBeTrue();
});

it('hands the browser what it needs to connect, and nothing it could misuse', function (): void {
    withCollaborationServer();

    $settings = sharedEditor()->getCollaborationSettingsForJs();
    $document = (new Post)->getMorphClass().'.7.content';

    expect($settings)->toHaveKeys(['key', 'url', 'document', 'token', 'expiresAt', 'user', 'patience', 'labels'])
        ->and($settings['url'])->toBe('wss://collab.example.test')
        ->and($settings['document'])->toBe($document)
        ->and($settings['labels'])->toHaveKeys(['with', 'offline', 'unavailable', 'late'])
        ->and(json_encode($settings))->not->toContain(COLLABORATION_SECRET);

    // The token it carries is one the server accepts for exactly this document.
    expect(CollaborationToken::verify($settings['token'], $document, COLLABORATION_SECRET))
        ->toMatchArray(['doc' => $document, 'ro' => false])
        ->and(CollaborationToken::verify($settings['token'], "{$document}x", COLLABORATION_SECRET))->toBeNull();
});

it('carries them into the markup, which is the only way the extension has to them', function (): void {
    $compiled = Blade::compileString(file_get_contents(__DIR__.'/../../resources/views/rich-editor.blade.php'));

    expect($compiled)->toContain('data-arte-collaboration')
        ->and($compiled)->toContain('getCollaborationSettingsForJs');
});

it('lets somebody who may only look watch, and nothing more', function (): void {
    withCollaborationServer();

    $editor = sharedEditor()->disabled();
    $token = $editor->getCollaborationToken();

    expect(CollaborationToken::verify($token['token'], $editor->getCollaborationDocument(), COLLABORATION_SECRET)['ro'])->toBeTrue();
});

it('hands a fresh token to a page that stayed open, and none to a field it cannot see', function (): void {
    withCollaborationServer();

    expect(sharedEditor()->getCollaborationTokenForJs())->toHaveKeys(['token', 'expiresAt'])
        ->and(sharedEditor()->hidden()->getCollaborationTokenForJs())->toBeNull()
        ->and(sharedEditor()->getCollaborationTokenForJs())->not->toBeNull();

    $method = new ReflectionMethod(AdvancedRichEditor::class, 'getCollaborationTokenForJs');

    expect($method->getAttributes(ExposedLivewireMethod::class))->toHaveCount(1);
});

it('keeps no draft of a shared document', function (): void {
    withCollaborationServer();

    // Restoring a draft would put this screen's old copy back over what the others wrote.
    expect(pluginNames(sharedEditor()->collaborative()))->not->toContain(AutosavePlugin::class)
        ->and(sharedEditor()->collaborative()->getAutosaveSettingsForJs())->toBeNull()
        ->and(pluginNames(sharedEditor()->collaborative(false)))->toContain(AutosavePlugin::class);
});

it('draws a person in a colour that is theirs from one page to the next', function (): void {
    withCollaborationServer();

    $user = sharedEditor()->getCollaborationUser();

    expect($user['color'])->toMatch('/^#[0-9a-f]{6}$/i')
        ->and(sharedEditor()->getCollaborationUser())->toBe($user)
        ->and(config('filament-advanced-rich-editor.collaboration.colors'))->toContain($user['color']);
});

it('takes a name and a colour from the project, and refuses a colour that is not one', function (): void {
    withCollaborationServer();

    expect(sharedEditor()->collaborationUser(['name' => 'Ada', 'color' => '#123abc'])->getCollaborationUser())
        ->toBe(['name' => 'Ada', 'color' => '#123abc']);

    // It ends up in a style attribute in somebody else's browser.
    expect(sharedEditor()->collaborationUser(['color' => 'red; background: url(x)'])->getCollaborationUser()['color'])
        ->toBeIn(config('filament-advanced-rich-editor.collaboration.colors'));
});

it('signs a token the server checks, and rejects one that was changed', function (): void {
    $issued = CollaborationToken::issue('posts.7.data.content', false, '42', 300, COLLABORATION_SECRET, now: 1_800_000_000);

    expect($issued)->toBe(['token' => COLLABORATION_FIXTURE_TOKEN, 'expiresAt' => 1_800_000_300_000]);

    $verify = static fn (string $token, int $now = 1_800_000_100, string $document = 'posts.7.data.content', string $secret = COLLABORATION_SECRET): ?array => CollaborationToken::verify($token, $document, $secret, $now);

    [$payload, $signature] = explode('.', COLLABORATION_FIXTURE_TOKEN);

    $readOnlyFalse = base64_decode(strtr($payload, '-_', '+/'));
    $forged = rtrim(strtr(base64_encode(str_replace('"ro":false', '"ro":true', $readOnlyFalse)), '+/', '-_'), '=');

    expect($verify(COLLABORATION_FIXTURE_TOKEN))->toBe(['doc' => 'posts.7.data.content', 'ro' => false, 'sub' => '42', 'exp' => 1_800_000_300])
        ->and($verify(COLLABORATION_FIXTURE_TOKEN, now: 1_800_000_300))->toBeNull()
        ->and($verify(COLLABORATION_FIXTURE_TOKEN, document: 'posts.8.data.content'))->toBeNull()
        ->and($verify(COLLABORATION_FIXTURE_TOKEN, secret: strrev(COLLABORATION_SECRET)))->toBeNull()
        ->and($verify("{$forged}.{$signature}"))->toBeNull()
        ->and($verify($payload))->toBeNull()
        ->and($verify(''))->toBeNull();
});
