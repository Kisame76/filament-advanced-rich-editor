// The pictures, players and files somebody uploaded into the shared document.
//
// Until a form is saved an upload has an id and an address of its own, and a save gives it
// others. On a field nobody shares the server writes those into the state and the state into
// the editor; a shared document takes nothing from the state, so they are written into the
// document here, by the browser that saved.

/**
 * The transaction that gives every upload in the document the id and the address it was
 * stored under, or null where the document has none of them.
 *
 * Attribute by attribute rather than node by node, so a selected picture stays selected. And
 * not something to undo: undoing would bring back an address that has stopped working.
 */
export function replaceUploads(state, uploads) {
    const { tr } = state

    state.doc.descendants((node, pos) => {
        const id = node.attrs.id

        if (typeof id !== 'string' || !Object.hasOwn(uploads ?? {}, id)) {
            return
        }

        const stored = uploads[id]

        tr.setNodeAttribute(pos, 'id', stored.id)

        if (typeof stored.src === 'string' && stored.src !== '') {
            tr.setNodeAttribute(pos, 'src', stored.src)
        }
    })

    return tr.docChanged ? tr.setMeta('addToHistory', false) : null
}

/** How long an answer is good for: well under the shortest an address is signed for. */
const GOOD_FOR = 60_000

/**
 * Asks the field where a file is now, once a minute at most for each one. What the document
 * says stays what it says, so everything that draws the picture again asks again.
 */
export function addressBook(ask, now = () => Date.now()) {
    const answers = new Map()

    const fetchAddress = async (id) => {
        try {
            const answer = await ask(id)

            return typeof answer?.id === 'string' && typeof answer.src === 'string' ? answer : null
        } catch {
            return null
        }
    }

    return (id) => {
        const known = answers.get(id)

        if (known && now() - known.at < GOOD_FOR) {
            return known.answer
        }

        const answer = fetchAddress(id)

        answers.set(id, { answer, at: now() })

        return answer
    }
}

/** What a save says to its own browser - see `resolveFileAttachmentIds()` in PHP. */
export const STORED = 'arte-uploads-stored'

/** The id of the file an element in the editor shows, or null where it shows none. */
function idShownBy(view, element) {
    let found = null

    view.state.doc.descendants((node, pos) => {
        if (typeof node.attrs.id === 'string' && node.attrs.id !== '' && view.nodeDOM(pos)?.contains(element)) {
            // The innermost one: what a picture sits in may have an id, too.
            found = node.attrs.id
        }
    })

    return found
}

/**
 * Keeps the uploads in a shared document pointing at something, and returns what ends that.
 *
 * Twice over, because the save that stored a file only tells the browser it came from, and
 * that one may be on its way to another page: a picture that does not load is asked about.
 * An address that merely ran out is replaced on this screen alone - everybody else's may
 * still be good, and the document is not where to keep one that lasts an hour.
 */
export function keepUploadsCurrent({ editor, document, isBound, ask, page = window }) {
    const root = editor.view.dom
    const addressOf = addressBook(ask)

    const replace = (uploads) => {
        const tr = replaceUploads(editor.view.state, uploads)

        if (tr !== null) {
            editor.view.dispatch(tr)
        }
    }

    const onStored = ({ detail }) => {
        if (isBound() && !editor.isDestroyed && detail?.document === document) {
            replace(detail.uploads)
        }
    }

    const onError = async ({ target }) => {
        if (!isBound() || editor.isDestroyed) {
            return
        }

        const id = idShownBy(editor.view, target)
        const answer = id === null ? null : await addressOf(id)

        if (answer === null || editor.isDestroyed) {
            return
        }

        if (answer.id !== id && editor.isEditable) {
            replace({ [id]: answer })
        } else if (target.getAttribute('src') !== answer.src) {
            target.setAttribute('src', answer.src)
        }
    }

    page.addEventListener(STORED, onStored)
    // Captured, because a picture that fails to load says so without bubbling.
    root.addEventListener('error', onError, true)

    return () => {
        page.removeEventListener(STORED, onStored)
        root.removeEventListener('error', onError, true)
    }
}
