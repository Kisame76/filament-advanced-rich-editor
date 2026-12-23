// Who else is in the document, as the other browsers describe themselves.
//
// What arrives here was written by another person's browser and passed on by the server
// unread, so it is treated as text from a stranger: the name only ever becomes a text node,
// and a colour has to look like one before it gets anywhere near a `style` attribute - the
// default caret of y-tiptap writes whatever it is given into one.

import { statusOf } from './events.js'

const FALLBACK = '#71717a'

export function safeColor(value) {
    return typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value) ? value : FALLBACK
}

export function safeName(value) {
    return typeof value === 'string' ? value.trim().slice(0, 80) : ''
}

/**
 * Everybody else with the document open, once each: the same person in two tabs is one name.
 */
export function peopleIn(awareness) {
    const people = new Map()

    for (const [clientId, state] of awareness.getStates()) {
        if (clientId === awareness.clientID) {
            continue
        }

        const name = safeName(state?.user?.name)

        if (name === '') {
            continue
        }

        const color = safeColor(state.user.color)

        people.set(`${name}\u0000${color}`, { name, color })
    }

    return [...people.values()]
}

/**
 * Forgets which version of everybody else's state was seen last, once the connection is lost.
 *
 * Losing it takes the others off the list but keeps that version, and y-protocols ignores a
 * state that is no newer than the one it knows. Somebody who only sat there reading would be
 * missing after the reconnect until their browser renews its state, which it does every 15
 * seconds. What the server sends when the connection is back is the whole truth anyway.
 */
export function forgetOthers(awareness) {
    for (const clientId of [...awareness.meta.keys()]) {
        if (clientId !== awareness.clientID) {
            awareness.meta.delete(clientId)
        }
    }
}

/**
 * Sends this screen's own state again as a new version, once the connection is back: the
 * server and the others took this person off their lists and kept the version, too.
 */
export function renew(awareness) {
    const state = awareness.getLocalState()

    if (state !== null) {
        awareness.setLocalState(state)
    }
}

/**
 * Another person's caret: a line in their colour with their name above it.
 */
export function caretFor(user) {
    const color = safeColor(user?.color)
    const caret = document.createElement('span')

    caret.className = 'fi-arte-collaboration-caret'
    caret.style.setProperty('--fi-arte-collaboration-color', color)

    const label = document.createElement('span')

    label.className = 'fi-arte-collaboration-caret-label'
    label.textContent = safeName(user?.name)

    // Word joiners on both sides, as y-tiptap's own caret has, so the caret never becomes the
    // place a line breaks.
    caret.append(document.createTextNode('⁠'), label, document.createTextNode('⁠'))

    return caret
}

/**
 * Another person's selection, in their colour.
 */
export function selectionFor(user) {
    return {
        class: 'fi-arte-collaboration-selection',
        style: `--fi-arte-collaboration-color: ${safeColor(user?.color)}`,
    }
}

/**
 * What the bar above the document says, or null for nothing to say.
 *
 * Nothing is the usual answer: a field that is shared and connected, with nobody else in it,
 * looks like any other field.
 */
export function describe({ people, ...state }, labels) {
    const status = statusOf(state)

    if (status === 'connecting') {
        return null
    }

    if (status !== 'shared') {
        return { tone: 'warning', text: labels[status] ?? '' }
    }

    return people.length > 0 ? { tone: 'info', text: labels.with ?? '', people } : null
}
