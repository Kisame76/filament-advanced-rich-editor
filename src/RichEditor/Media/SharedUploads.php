<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor\Media;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The uploads in a document several people have open, for all of them.
 *
 * Until a form is saved an upload belongs to the page it was uploaded on: Livewire holds the
 * file there, and the id in the document means something to that page alone. In a shared
 * document everybody has the id. So the application's cache remembers, for each document,
 * which file an id stands for - any of them can store it - and what it became once one of
 * them did, because the id is still in the document until a browser has replaced it.
 *
 * It holds the name of the temporary file and never the file. That one stays where Livewire put
 * it, which is a place every page of the application reads already.
 */
final class SharedUploads
{
    /** Longer than anybody leaves a page open; an upload nobody saved is gone after a day. */
    private const DAYS = 7;

    public function __construct(private readonly string $document) {}

    /**
     * Makes an upload one that everybody in the document can store.
     */
    public function offer(string $id, TemporaryUploadedFile $file): void
    {
        // Added rather than put: what is known about an id that was stored must not go back
        // to being an upload.
        Cache::add($this->key($id), ['file' => $file->getFilename()], now()->addDays(self::DAYS));
    }

    /**
     * The upload behind an id, or null where there is none or its file is gone.
     */
    public function find(string $id): ?TemporaryUploadedFile
    {
        $file = $this->entry($id)['file'] ?? null;

        if (! is_string($file)) {
            return null;
        }

        $upload = TemporaryUploadedFile::createFromLivewire($file);

        return $upload->exists() ? $upload : null;
    }

    /**
     * What an upload became, or null while nobody has stored it.
     */
    public function stored(string $id): mixed
    {
        return $this->entry($id)['stored'] ?? null;
    }

    /**
     * Stores an upload unless somebody has, and answers with what it became either way.
     *
     * One at a time: two people saving in the same moment would otherwise each store a file,
     * and the document can only point at one of them - the other one is what the next save
     * sweeps, or worse, the one it does not.
     */
    public function settle(string $id, Closure $store): mixed
    {
        $settle = function () use ($id, $store): mixed {
            if (($stored = $this->stored($id)) !== null) {
                return $stored;
            }

            $stored = $store();

            if (filled($stored)) {
                Cache::put($this->key($id), ['stored' => $stored], now()->addDays(self::DAYS));
            }

            return $stored;
        };

        if (! Cache::getStore() instanceof LockProvider) {
            return $settle();
        }

        try {
            return Cache::lock($this->lockName($id), 60)->block(20, $settle);
        } catch (LockTimeoutException) {
            // Somebody has been writing this file for twenty seconds. A second copy is a
            // smaller loss than a save that fails.
            return $settle();
        }
    }

    public function lockName(string $id): string
    {
        return $this->key($id).':lock';
    }

    /**
     * @return array{file?: string, stored?: mixed}
     */
    private function entry(string $id): array
    {
        $entry = Cache::get($this->key($id));

        return is_array($entry) ? $entry : [];
    }

    /** Hashed, because both halves are text a cache may not take as a key. */
    private function key(string $id): string
    {
        return 'filament-advanced-rich-editor:upload:'.hash('sha256', $this->document."\0".$id);
    }
}
