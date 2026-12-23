<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns;

use Closure;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\CollaborationToken;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Media\SharedUploads;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CollaborationPlugin;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Several people in one field at the same time, each seeing the others type.
 *
 * The browser does the sharing, through Yjs and a Hocuspocus server the project runs; what
 * the field adds is the decision the server cannot make - which document this is, and whether
 * this person may write in it - written into a token the server can check. Saving is what it
 * always was: whoever submits the form stores the document everybody is looking at.
 */
trait EditsTogether
{
    protected bool|Closure|null $isCollaborative = null;

    protected string|Closure|null $collaborationDocument = null;

    protected string|Closure|null $collaborationServer = null;

    /**
     * @var array{name?: string, color?: string}|Closure|null
     */
    protected array|Closure|null $collaborationUser = null;

    /**
     * Sharing this field with everybody who has the same record open.
     *
     * It needs a collaboration server and the secret it shares with the application -
     * `collaboration.url` and `collaboration.secret` in the config - and a record: on a page
     * that creates one there is nothing yet that two people could have open. Without any of
     * the three the field is an ordinary field.
     */
    public function collaborative(bool|Closure $condition = true): static
    {
        $this->isCollaborative = $condition;

        return $this;
    }

    /**
     * The name of the shared document, where the record and the field are not what tells
     * two of them apart - a field inside a repeater, whose path changes with every page
     * load, or one document shared by two forms.
     */
    public function collaborationDocument(string|Closure|null $name): static
    {
        $this->collaborationDocument = $name;

        return $this;
    }

    /**
     * The server to connect to, where this field does not use the one in the config.
     */
    public function collaborationServer(string|Closure|null $url): static
    {
        $this->collaborationServer = $url;

        return $this;
    }

    /**
     * How this person appears to the others: `['name' => ..., 'color' => '#rrggbb']`. Either
     * key may be left out; the name defaults to the signed-in user's and the colour is worked
     * out from who they are, so it stays the same from one page to the next.
     *
     * @param  array{name?: string, color?: string}|Closure|null  $user
     */
    public function collaborationUser(array|Closure|null $user): static
    {
        $this->collaborationUser = $user;

        return $this;
    }

    public function isCollaborative(): bool
    {
        if (! ($this->evaluate($this->isCollaborative) ?? config('filament-advanced-rich-editor.collaboration.enabled') ?? false)) {
            return false;
        }

        return filled($this->getCollaborationServer())
            && filled($this->getCollaborationSecret())
            && $this->getCollaborationDocument() !== null;
    }

    public function getCollaborationServer(): ?string
    {
        $url = $this->evaluate($this->collaborationServer) ?? config('filament-advanced-rich-editor.collaboration.url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * The record, the model it belongs to and the field: what two people with the same field
     * of the same record open share, and nobody else.
     */
    public function getCollaborationDocument(): ?string
    {
        $name = $this->evaluate($this->collaborationDocument);

        if (is_string($name) && $name !== '') {
            return $name;
        }

        $record = $this->getRecord();

        if (! $record instanceof Model || ! $record->exists) {
            return null;
        }

        return implode('.', [$record->getMorphClass(), (string) $record->getKey(), $this->getStatePath()]);
    }

    /**
     * @return array{name: string, color: string}
     */
    public function getCollaborationUser(): array
    {
        $configured = $this->evaluate($this->collaborationUser) ?? [];
        $user = auth()->user();

        $name = $configured['name'] ?? $this->getCollaborationUserName($user);

        $color = $configured['color'] ?? null;

        if (! is_string($color) || preg_match('/^#[0-9a-f]{6}$/i', $color) !== 1) {
            $palette = (array) (config('filament-advanced-rich-editor.collaboration.colors') ?: ['#1d4ed8']);
            $seed = $user instanceof Authenticatable ? (string) $user->getAuthIdentifier() : (string) $name;

            $color = (string) array_values($palette)[crc32($seed) % count($palette)];
        }

        return ['name' => (string) $name, 'color' => $color];
    }

    /**
     * The pass into this field's shared document, or null where the field is not shared.
     *
     * Read-only for a field that is disabled: whoever may look but not write watches the
     * others type, and the server refuses anything their browser sends.
     *
     * @return array{token: string, expiresAt: int}|null
     */
    public function getCollaborationToken(): ?array
    {
        if (! $this->isCollaborative()) {
            return null;
        }

        $user = auth()->user();

        return CollaborationToken::issue(
            document: (string) $this->getCollaborationDocument(),
            readOnly: $this->isDisabled(),
            user: $user instanceof Authenticatable ? (string) $user->getAuthIdentifier() : null,
            ttl: (int) (config('filament-advanced-rich-editor.collaboration.token_ttl') ?? 300),
            secret: (string) $this->getCollaborationSecret(),
        );
    }

    /**
     * A fresh token for a page that stayed open longer than the one it was rendered with.
     * Asked by the browser on every reconnect, so it answers exactly what a render would.
     *
     * @return array{token: string, expiresAt: int}|null
     */
    #[ExposedLivewireMethod]
    #[Renderless]
    public function getCollaborationTokenForJs(): ?array
    {
        if ($this->isHidden()) {
            return null;
        }

        return $this->getCollaborationToken();
    }

    /**
     * What the extension reads off the editor element. Null while the field is not shared,
     * which is also when the extension that would read it was never registered.
     *
     * @return array<string, mixed>|null
     */
    public function getCollaborationSettingsForJs(): ?array
    {
        $token = $this->getCollaborationToken();

        if ($token === null) {
            return null;
        }

        return CollaborationPlugin::getSettings([
            'key' => $this->getKey(),
            'url' => $this->getCollaborationServer(),
            'document' => $this->getCollaborationDocument(),
            ...$token,
            'user' => $this->getCollaborationUser(),
            'patience' => (int) (config('filament-advanced-rich-editor.collaboration.patience') ?? 4000),
        ]);
    }

    /**
     * What everybody in this field's document knows about the uploads in it, or null where the
     * field is not shared and an upload is nobody else's business.
     */
    public function getSharedUploads(): ?SharedUploads
    {
        return $this->isCollaborative() ? new SharedUploads((string) $this->getCollaborationDocument()) : null;
    }

    /**
     * Makes every upload this page holds one that everybody in the document can store.
     *
     * For the dialog, which files an upload under its id without asking for it by that id. The
     * other ways in do ask, and `getUploadedFileAttachment()` offers it there.
     */
    public function offerUploads(): void
    {
        $shared = $this->getSharedUploads();

        if ($shared === null) {
            return;
        }

        foreach ((array) data_get($this->getLivewire(), "componentFileAttachments.{$this->getStatePath()}") as $id => $file) {
            if ($file instanceof TemporaryUploadedFile) {
                $shared->offer((string) $id, $file);
            }
        }
    }

    /**
     * Where a picture in the shared document is now, asked by a browser that could not load it.
     *
     * The address in the document is the one the first browser was given, and it may be good
     * for an hour: the preview of an upload is, and so is the address of a private file.
     * Answered for what this field would show anyway - an upload in this document, a file of
     * the record, one the media browser lists - and for nothing else, since an id is only a
     * string and on a disk it is a path.
     *
     * @return array{id: string, src: string}|null
     */
    #[ExposedLivewireMethod]
    #[Renderless]
    public function getSharedAttachmentForJs(string $id): ?array
    {
        $shared = $this->getSharedUploads();

        if (($shared === null) || $this->isHidden()) {
            return null;
        }

        $stored = $shared->stored($id);

        if (($stored === null) && ($upload = $this->getUploadedFileAttachment($id))) {
            $src = static::temporaryUrlOf($upload);
        } elseif (($stored !== null) || $this->showsFileAttachment($id)) {
            $id = (string) ($stored ?? $id);
            $src = $this->getFileAttachmentUrl($id);
        }

        return filled($src ?? null) ? ['id' => $id, 'src' => $src] : null;
    }

    protected function showsFileAttachment(string $id): bool
    {
        return in_array($id, $this->getOriginalFileAttachmentPaths(), strict: true)
            || ($this->hasMediaLibrary() && ($this->getMediaSource()?->details($id) !== null));
    }

    protected function getCollaborationSecret(): ?string
    {
        $secret = config('filament-advanced-rich-editor.collaboration.secret');

        return is_string($secret) && $secret !== '' ? $secret : null;
    }

    protected function getCollaborationUserName(mixed $user): string
    {
        if (is_object($user) && method_exists($user, 'getFilamentName')) {
            return (string) $user->getFilamentName();
        }

        if ($user instanceof Model && filled($user->getAttribute('name'))) {
            return (string) $user->getAttribute('name');
        }

        return __('filament-advanced-rich-editor::advanced-rich-editor.collaboration.anonymous');
    }
}
