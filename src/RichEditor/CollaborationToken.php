<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\RichEditor;

use InvalidArgumentException;

/**
 * The pass a browser shows the collaboration server to be let into one shared document.
 *
 * The application decides who may open a record; the server holding the shared document
 * knows nothing about the application. So the field writes down what it decided - this
 * document, read-only or not, for whom, until when - and signs it with a secret only the two
 * of them know. The server checks the signature and the document name and does what the
 * token says: nothing about it needs a database, a session or a call back.
 *
 * `payload.signature`, both base64url, the signature an HMAC-SHA256 of the encoded payload.
 * The claims: `doc` the document name, `ro` read-only, `sub` the user's identifier or null,
 * `exp` seconds since the epoch. The example server in `examples/collaboration-server`
 * checks exactly this, and `verify()` is the same check in PHP.
 */
final class CollaborationToken
{
    /** 256 bits written as hex, which is what `bin2hex(random_bytes(32))` gives. */
    public const MIN_SECRET_LENGTH = 32;

    /**
     * @return array{token: string, expiresAt: int} `expiresAt` in milliseconds, because the
     *                                              browser compares it to `Date.now()`
     */
    public static function issue(string $document, bool $readOnly, ?string $user, int $ttl, string $secret, ?int $now = null): array
    {
        self::assertSecret($secret);

        $expiresAt = ($now ?? time()) + max(1, $ttl);

        $payload = self::encode(json_encode([
            'doc' => $document,
            'ro' => $readOnly,
            'sub' => $user,
            'exp' => $expiresAt,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return [
            'token' => $payload.'.'.self::sign($payload, $secret),
            'expiresAt' => $expiresAt * 1000,
        ];
    }

    /**
     * The claims of a token for this document that is signed with this secret and has not
     * run out, or null.
     *
     * @return array{doc: string, ro: bool, sub: string|null, exp: int}|null
     */
    public static function verify(string $token, string $document, string $secret, ?int $now = null): ?array
    {
        self::assertSecret($secret);

        [$payload, $signature] = array_pad(explode('.', $token, 2), 2, '');

        if ($payload === '' || ! hash_equals(self::sign($payload, $secret), $signature)) {
            return null;
        }

        $decoded = base64_decode(strtr($payload, '-_', '+/'), true);
        $claims = $decoded === false ? null : json_decode($decoded, true);

        if (
            ! is_array($claims)
            || ($claims['doc'] ?? null) !== $document
            || ! is_bool($claims['ro'] ?? null)
            || ! is_int($claims['exp'] ?? null)
            || $claims['exp'] <= ($now ?? time())
        ) {
            return null;
        }

        return [
            'doc' => $claims['doc'],
            'ro' => $claims['ro'],
            'sub' => is_string($claims['sub'] ?? null) ? $claims['sub'] : null,
            'exp' => $claims['exp'],
        ];
    }

    /**
     * A secret short enough to guess makes every token one anybody can write, which is worse
     * than no sharing at all - so a short one is refused out loud rather than used.
     */
    protected static function assertSecret(string $secret): void
    {
        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'The collaboration secret has to be at least %d characters long; `php -r "echo bin2hex(random_bytes(32));"` writes one.',
                self::MIN_SECRET_LENGTH,
            ));
        }
    }

    protected static function sign(string $payload, string $secret): string
    {
        return self::encode(hash_hmac('sha256', $payload, $secret, true));
    }

    protected static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
