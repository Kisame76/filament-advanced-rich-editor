// What the page around the field is told about the shared document: where the field stands,
// and who else is in it.
//
// One event that carries all of it rather than one per thing that can happen, so whoever
// listens needs a single handler and never has to put the state together from what came
// before. It bubbles from the editor to the window, which is where Alpine's `.window` and
// Livewire's `#[On]` both listen.

export const EVENT = 'arte-collaboration'

/**
 * Where a field stands, in one word. The bar above the document says the same thing in a
 * sentence - see `describe()` in `presence.js`.
 */
export function statusOf({ bound, late, trouble }) {
    if (late) {
        return 'late'
    }

    if (trouble) {
        return bound ? 'offline' : 'unavailable'
    }

    return bound ? 'shared' : 'connecting'
}

/**
 * What there is to say right now, or null for not knowing: a connection that was just lost
 * takes everybody else off the list at once, and until it is back or has been gone long
 * enough to be trouble, "nobody else is here" would be a guess.
 */
export function snapshot({ bound, late, trouble, synced, people }) {
    const status = statusOf({ bound, late, trouble })

    if (status === 'shared' && !synced) {
        return null
    }

    return { status, people: status === 'shared' ? people : [] }
}

export function dispatch(element, detail) {
    element.dispatchEvent(new CustomEvent(EVENT, { bubbles: true, detail }))
}

/** Long enough for joining to be one event rather than three, too short to look late. */
const DELAY = 250

/**
 * Says what `read` answers through `send`, but only when it is something new.
 *
 * Every caret that moves counts as a change of who is there, and a listener on the server
 * answers each event with a request. So changes are gathered for a moment, and what comes out
 * the same as last time is not said again. A field that is still connecting is what every
 * field starts as, and no news either.
 */
export function announcer(read, send) {
    let last = JSON.stringify({ status: 'connecting', people: [] })
    let timer = null
    let stopped = false

    return {
        soon() {
            if (stopped) {
                return
            }

            timer ??= setTimeout(() => {
                timer = null

                const state = read()
                const text = JSON.stringify(state)

                if (state === null || text === last) {
                    return
                }

                last = text
                send(state)
            }, DELAY)
        },

        /** For good: a field that is going away still hears its own connection close. */
        stop() {
            stopped = true
            clearTimeout(timer)
        },
    }
}
