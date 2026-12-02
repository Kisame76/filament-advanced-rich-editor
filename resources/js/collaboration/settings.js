// What the field tells the browser about its shared document, and the token that lets the
// browser in.

/**
 * The settings PHP wrote onto the editor element, or null where the field is not shared.
 */
export function settingsOf(element) {
    let settings

    try {
        settings = JSON.parse(element?.dataset?.arteCollaboration ?? 'null')
    } catch {
        return null
    }

    for (const name of ['key', 'url', 'document', 'token']) {
        if (typeof settings?.[name] !== 'string' || settings[name] === '') {
            return null
        }
    }

    return {
        ...settings,
        expiresAt: Number(settings.expiresAt) || 0,
        patience: Number(settings.patience) || 4000,
        user: settings.user ?? {},
        labels: settings.labels ?? {},
    }
}

/** How long before it runs out a token counts as spent: it is checked when it arrives. */
const MARGIN = 10_000

/**
 * The provider's `token` option: asked again on every connection, so a page that stayed open
 * past the token it was rendered with fetches a new one from the field instead of being
 * turned away.
 *
 * `wire` is a function rather than the component, because the component is looked up through
 * Alpine and may not be there yet when the provider is made.
 */
export function tokenSource(settings, wire, now = () => Date.now()) {
    let current = { token: settings.token, expiresAt: settings.expiresAt }

    return async () => {
        if (current.expiresAt - now() > MARGIN) {
            return current.token
        }

        try {
            const fresh = await wire()?.callSchemaComponentMethod(settings.key, 'getCollaborationTokenForJs')

            if (typeof fresh?.token === 'string') {
                current = { token: fresh.token, expiresAt: Number(fresh.expiresAt) || 0 }
            }
        } catch {
            // The old token goes, and the server says no to it - which is the answer anyway.
        }

        return current.token
    }
}
