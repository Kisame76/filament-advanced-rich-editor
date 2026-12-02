// The check `CollaborationToken::verify()` makes in PHP, in Node: a token is
// `payload.signature`, both base64url, the signature an HMAC-SHA256 of the encoded payload
// with the secret the application and this server share.

import { createHmac, timingSafeEqual } from 'node:crypto'

/** 256 bits written as hex, which is what `bin2hex(random_bytes(32))` gives. */
export const MIN_SECRET_LENGTH = 32

/**
 * The claims of a token for this document that is signed with this secret and has not run
 * out, or null: `doc` the document name, `ro` read-only, `sub` the user's identifier or null,
 * `exp` seconds since the epoch.
 */
export function verify(token, documentName, secret, now = Math.floor(Date.now() / 1000)) {
    if (typeof secret !== 'string' || secret.length < MIN_SECRET_LENGTH) {
        throw new Error(`The collaboration secret has to be at least ${MIN_SECRET_LENGTH} characters long.`)
    }

    const text = typeof token === 'string' ? token : ''
    const dot = text.indexOf('.')

    if (dot <= 0) {
        return null
    }

    const payload = text.slice(0, dot)
    const signature = Buffer.from(text.slice(dot + 1))
    const expected = Buffer.from(createHmac('sha256', secret).update(payload).digest('base64url'))

    if (signature.length !== expected.length || !timingSafeEqual(signature, expected)) {
        return null
    }

    let claims

    try {
        claims = JSON.parse(Buffer.from(payload, 'base64url').toString('utf8'))
    } catch {
        return null
    }

    if (
        claims?.doc !== documentName ||
        typeof claims.ro !== 'boolean' ||
        !Number.isInteger(claims.exp) ||
        claims.exp <= now
    ) {
        return null
    }

    return { doc: claims.doc, ro: claims.ro, sub: typeof claims.sub === 'string' ? claims.sub : null, exp: claims.exp }
}
