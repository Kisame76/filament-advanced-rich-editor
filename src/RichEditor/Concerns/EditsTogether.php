<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Concerns;

use Closure;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\CollaborationToken;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\Plugins\CollaborationPlugin;
use Livewire\Attributes\Renderless;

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
