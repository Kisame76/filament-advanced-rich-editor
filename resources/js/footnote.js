/**
 * Footnotes: a raised number in the text, and the note it stands for in a numbered list at
 * the end of the document.
 *
 * Filament loads this verbatim through a dynamic `import()`, so there are no `import`
 * statements here and TipTap is read from the global the editor publishes. See
 * `task-list.js` for the whole reasoning.
 *
 * Three nodes, because a footnote is three things: the marker (`footnoteReference`, an
 * atom), the list at the end (`footnotes`) and an item in it (`footnote`, holding
 * paragraphs). Stored the way a page reads them - `<sup><a href="#fn-…">1</a></sup>` and an
 * `<ol>` after the text - so the markup is footnotes without this package.
 *
 * What makes it work is one rule, kept after every change that could break it: every marker
 * has exactly one note, by id, and the notes stand in the order of the markers, in one list
 * that is the last thing in the document. A new marker brings an empty note, a deleted one
 * takes its note along, a copied one gets a copy of its note, and the numbers follow the
 * text. A note that went with a cut marker is kept for a while, so pasting the marker back
 * brings its text back too.
 *
 * The rule is checked only when a change touched a marker, a note or the list - typing in a
 * paragraph never walks the document. See `touchesFootnotes()`.
 */

export const REFERENCE = 'footnoteReference'
export const LIST = 'footnotes'
export const NOTE = 'footnote'

/**
 * Where a marker's link lands, and where a note's link back does - as `Footnotes.php` writes
 * them.
 */
export const NOTE_PREFIX = 'fn-'
export const REFERENCE_PREFIX = 'fnref-'

/**
 * How many notes of deleted markers are kept for a paste to find. A cut and a paste are
 * seconds apart; this only has to outlast that.
 */
export const REMEMBERED = 100

const ID = /^[A-Za-z0-9_-]{1,64}$/

/**
 * Whether a transaction is a shared document's - another person's change arriving, or the
 * document being bound - see `collaboration/index.js`.
 */
export function fromSharedDocument(tr) {
    return tr.getMeta('y-sync$') !== undefined
}

/**
 * What the field handed over: the heading over the notes, the name of the way back to the
 * text, and how a marker introduces itself to a screen reader. Anything unreadable leaves
 * them empty rather than breaking the editor.
 */
export function settingsOf(element) {
    try {
        const settings = JSON.parse(element?.dataset?.arteFootnotes ?? 'null')

        return {
            label: String(settings?.label ?? ''),
            back: String(settings?.back ?? ''),
            reference: String(settings?.reference ?? ''),
        }
    } catch {
        return { label: '', back: '', reference: '' }
    }
}

/**
 * An id as it may stand in an attribute and after `#`, or none. Mirrors `Footnotes::id()`.
 */
export function idOf(value) {
    const id = typeof value === 'string' ? value.trim() : ''

    return ID.test(id) ? id : null
}

/**
 * The number a marker shows, out of whatever it was read from: a positive whole number, or
 * none. Mirrors `Footnotes::number()`.
 */
export function numberOf(value) {
    if (Number.isInteger(value)) {
        return value > 0 ? value : null
    }

    const text = typeof value === 'string' ? value.trim() : ''

    return /^[0-9]+$/.test(text) && Number(text) > 0 ? Number(text) : null
}

/**
 * Eight letters and digits that no marker or note in the document has yet.
 */
export function createId(taken = new Set(), random = Math.random) {
    for (;;) {
        let id = ''

        while (id.length < 8) {
            id += random().toString(36).slice(2)
        }

        id = id.slice(0, 8)

        if (!taken.has(id)) {
            return id
        }
    }
}

/**
 * The id every marker ends up with, in order: its own, unless it has none or a marker before
 * it already has it - which is what a copy and a paste make. Such a marker gets a new id and
 * remembers whose note it is a copy of.
 */
export function assignIds(ids, makeId = createId) {
    const taken = new Set(ids.map(idOf).filter(Boolean))
    const seen = new Set()

    return ids.map((value) => {
        const id = idOf(value)

        if (id && !seen.has(id)) {
            seen.add(id)

            return { id, copyOf: null }
        }

        const fresh = makeId(taken)

        taken.add(fresh)
        seen.add(fresh)

        return { id: fresh, copyOf: id }
    })
}

/**
 * How the notes that are there become the ones there should be, without writing the list
 * anew: the indexes that go, and the new notes with the index each takes. Null where the
 * notes that stay are in the wrong order - a marker moved past another - or one stands
 * twice, which is the one case the list is rebuilt.
 */
export function noteChanges(existing, wanted) {
    const wantedIds = new Set(wanted)
    const existingIds = new Set(existing)
    const kept = existing.filter((id) => wantedIds.has(id))
    const order = wanted.filter((id) => existingIds.has(id))

    if (kept.length !== order.length || kept.some((id, index) => id !== order[index])) {
        return null
    }

    return {
        remove: existing.flatMap((id, index) => (wantedIds.has(id) ? [] : [index])),
        insert: wanted.flatMap((id, index) => (existingIds.has(id) ? [] : [{ index, id }])),
    }
}

const isFootnoteNode = (node) => [REFERENCE, LIST, NOTE].includes(node?.type?.name)

const contains = (fragment, test) => {
    let found = false

    fragment.descendants((node) => {
        if (found) {
            return false
        }

        found = test(node)

        return !found
    })

    return found
}

/**
 * Whether a change could have broken the rule: a step that took out or put in a marker, a
 * note or the list, or one marked by this file. Read from the steps themselves - the range a
 * step replaced in the document before it, and what it put there - so typing, which does
 * neither, costs nothing.
 */
export function touchesFootnotes(transactions) {
    for (const tr of transactions) {
        if (!tr.docChanged) {
            continue
        }

        for (let index = 0; index < tr.steps.length; index++) {
            const step = tr.steps[index]
            const before = tr.docs[index]

            // A mark or an attribute changes no node into another; only a replacement can.
            if (!step.slice) {
                continue
            }

            if (step.slice.content && contains(step.slice.content, isFootnoteNode)) {
                return true
            }

            if (step.to > step.from && before) {
                let found = false

                before.nodesBetween(step.from, step.to, (node) => {
                    if (found) {
                        return false
                    }

                    found = isFootnoteNode(node)

                    return !found
                })

                if (found) {
                    return true
                }
            }
        }
    }

    return false
}

/**
 * The markers outside the notes, every list, and the markers inside a note - which are a
 * footnote to a footnote, and go.
 */
function collect(doc) {
    const references = []
    const lists = []
    const strays = []

    doc.descendants((node, pos) => {
        if (node.type.name === LIST) {
            lists.push({ node, pos })

            node.descendants((child, offset) => {
                if (child.type.name === REFERENCE) {
                    strays.push(pos + 1 + offset)
                }
            })

            return false
        }

        if (node.type.name === REFERENCE) {
            references.push({ node, pos })
        }

        return true
    })

    return { references, lists, strays }
}

/**
 * Every note in the document by its id, the first of any repeat.
 */
export function notesIn(doc) {
    const notes = new Map()

    doc.descendants((node) => {
        if (node.type.name === NOTE) {
            const id = idOf(node.attrs.id)

            if (id && !notes.has(id)) {
                notes.set(id, node)
            }

            return false
        }

        return true
    })

    return notes
}

/**
 * The note with an id and where it starts, or null.
 */
export function findNote(doc, id) {
    let found = null

    doc.descendants((node, pos) => {
        if (found) {
            return false
        }

        if (node.type.name === NOTE && node.attrs.id === id) {
            found = { node, pos }
        }

        return node.type.name === LIST || node.type.name === 'doc' || !node.isTextblock
    })

    return found
}

/**
 * The marker with an id and where it stands, or null.
 */
export function findReference(doc, id) {
    let found = null

    doc.descendants((node, pos) => {
        if (found || node.type.name === LIST) {
            return false
        }

        if (node.type.name === REFERENCE && node.attrs.id === id) {
            found = { node, pos }
        }

        return true
    })

    return found
}

const childStart = (doc, listPos, index) => {
    const list = doc.nodeAt(listPos)
    let pos = listPos + 1

    for (let child = 0; child < index; child++) {
        pos += list.child(child).nodeSize
    }

    return pos
}

/**
 * Puts the rule back on a transaction: markers numbered in order with an id each, one note
 * per marker in the same order, in one list at the end - or no list where there are no
 * markers. Changes as little as it can, so a note somebody is typing in is never redrawn.
 * Returns whether it changed anything.
 */
export function syncFootnotes(tr, remembered = new Map(), makeId = createId) {
    const { schema } = tr.doc.type
    const listType = schema.nodes[LIST]
    const noteType = schema.nodes[NOTE]
    const paragraph = schema.nodes.paragraph

    if (!listType || !noteType) {
        return false
    }

    let changed = false
    let { references, lists, strays } = collect(tr.doc)

    if (strays.length > 0) {
        for (const pos of [...strays].reverse()) {
            tr.delete(pos, pos + 1)
        }

        changed = true
        ;({ references, lists } = collect(tr.doc))
    }

    const notes = new Map()

    for (const { node } of lists) {
        node.forEach((note) => {
            const id = idOf(note.attrs.id)

            if (id && !notes.has(id)) {
                notes.set(id, note)
            }
        })
    }

    const assigned = assignIds(
        references.map(({ node }) => node.attrs.id),
        makeId,
    )

    // An attribute changes no size, so every position read above still holds.
    references.forEach(({ node, pos }, index) => {
        const { id } = assigned[index]
        const number = index + 1

        if (node.attrs.id !== id || node.attrs.number !== number) {
            tr.setNodeMarkup(pos, undefined, { ...node.attrs, id, number })
            changed = true
        }
    })

    if (references.length === 0) {
        for (const { node, pos } of [...lists].reverse()) {
            tr.delete(pos, pos + node.nodeSize)
            changed = true
        }

        return changed
    }

    const wanted = assigned.map(({ id, copyOf }) => {
        const existing = notes.get(id)

        if (existing) {
            return existing
        }

        const source = (copyOf && notes.get(copyOf)) || remembered.get(id) || (copyOf && remembered.get(copyOf))

        return noteType.create({ id }, source ? source.content : paragraph?.create())
    })

    const last = tr.doc.lastChild

    if (lists.length === 1 && lists[0].node === last && lists[0].pos === tr.doc.content.size - last.nodeSize) {
        const existing = []

        last.forEach((note) => {
            existing.push(idOf(note.attrs.id))
        })

        const plan = noteChanges(
            existing,
            wanted.map((note) => note.attrs.id),
        )

        if (plan) {
            const listPos = lists[0].pos

            for (const index of [...plan.remove].reverse()) {
                const from = childStart(tr.doc, listPos, index)

                tr.delete(from, from + tr.doc.nodeAt(from).nodeSize)
            }

            for (const { index } of plan.insert) {
                tr.insert(childStart(tr.doc, listPos, index), wanted[index])
            }

            return changed || plan.remove.length > 0 || plan.insert.length > 0
        }
    }

    for (const { node, pos } of [...lists].reverse()) {
        tr.delete(pos, pos + node.nodeSize)
    }

    tr.insert(tr.doc.content.size, listType.create(null, wanted))

    return true
}

/**
 * Keeps the notes that were in the document before a change and are gone after it, newest
 * last, so a paste of their marker can bring them back.
 */
export function remember(before, after, remembered, limit = REMEMBERED) {
    for (const [id, note] of before) {
        if (!after.has(id)) {
            remembered.delete(id)
            remembered.set(id, note)
        }
    }

    while (remembered.size > limit) {
        remembered.delete(remembered.keys().next().value)
    }
}

/**
 * Whether the caret stands at the very start or the very end of a note, where Backspace and
 * Delete would merge it into the next or the previous one - which only its marker may do.
 */
export function atEdgeOfNote(selection, edge) {
    if (!selection?.empty) {
        return false
    }

    const { $from } = selection

    for (let depth = $from.depth; depth > 0; depth--) {
        const node = $from.node(depth)

        if (node.type.name !== NOTE) {
            continue
        }

        if ($from.depth !== depth + 1) {
            return false
        }

        return edge === 'start'
            ? $from.parentOffset === 0 && $from.index(depth) === 0
            : $from.parentOffset === $from.parent.content.size && $from.index(depth) === node.childCount - 1
    }

    return false
}

const insideNote = ($pos) => {
    for (let depth = $pos.depth; depth > 0; depth--) {
        if ($pos.node(depth).type.name === NOTE || $pos.node(depth).type.name === LIST) {
            return true
        }
    }

    return false
}

const idsIn = (doc) => {
    const ids = new Set()

    doc.descendants((node) => {
        if (node.type.name === REFERENCE || node.type.name === NOTE) {
            const id = idOf(node.attrs.id)

            if (id) {
                ids.add(id)
            }
        }

        return true
    })

    return ids
}

/**
 * Takes the caret to the end of a note's text, or back to just after its marker.
 */
function jumpTo(editor, find, id, offset) {
    const found = find(editor.state.doc, id)

    if (!found) {
        return false
    }

    return editor.chain().focus().setTextSelection(offset(found)).scrollIntoView().run()
}

const toNote = (editor, id) => jumpTo(editor, findNote, id, ({ node, pos }) => pos + node.nodeSize - 2)

const toReference = (editor, id) => jumpTo(editor, findReference, id, ({ pos }) => pos + 1)

export default () => {
    const tiptap = window.FilamentRichEditor?.tiptap?.core
    const pmState = window.FilamentRichEditor?.tiptap?.pmState

    if (!tiptap || !pmState) {
        console.error(
            'The advanced rich editor footnote extension needs window.FilamentRichEditor.tiptap, which Filament did not expose.',
        )

        return null
    }

    const { Node, mergeAttributes } = tiptap
    const { Plugin, PluginKey, TextSelection } = pmState

    const list = Node.create({
        name: LIST,

        group: 'block',

        content: `${NOTE}+`,

        isolating: true,

        selectable: false,

        draggable: false,

        addOptions() {
            return { HTMLAttributes: {} }
        },

        parseHTML() {
            // Above the ordered list, which reads every `<ol>` otherwise.
            return [{ tag: `ol[data-type="${LIST}"]`, priority: 51 }]
        },

        renderHTML({ HTMLAttributes }) {
            return ['ol', mergeAttributes(this.options.HTMLAttributes, HTMLAttributes, { class: 'fi-arte-footnotes', 'data-type': LIST }), 0]
        },

        addNodeView() {
            return ({ node, editor }) => {
                const dom = document.createElement('ol')

                dom.className = 'fi-arte-footnotes'
                dom.dataset.type = LIST
                dom.dataset.label = settingsOf(editor.options.element).label

                return {
                    dom,
                    contentDOM: dom,
                    update: (updated) => updated.type === node.type,
                }
            }
        },
    })

    const note = Node.create({
        name: NOTE,

        content: 'paragraph+',

        defining: true,

        isolating: true,

        addOptions() {
            return { HTMLAttributes: {} }
        },

        addAttributes() {
            return {
                id: {
                    default: null,
                    parseHTML: (element) => idOf(element.getAttribute('data-id')),
                    renderHTML: (attributes) => {
                        const id = idOf(attributes.id)

                        return id ? { 'data-id': id, id: `${NOTE_PREFIX}${id}` } : {}
                    },
                },
            }
        },

        parseHTML() {
            return [
                // Above the list item, which reads every `<li>` otherwise.
                { tag: `li[data-type="${NOTE}"]`, priority: 51 },
                // The way back a rendered page draws after a note: pasted from a page, it is
                // drawn again by the editor and must not arrive as a link in the text.
                { tag: 'a.fi-arte-footnote-back', ignore: true, priority: 60 },
            ]
        },

        renderHTML({ HTMLAttributes }) {
            return ['li', mergeAttributes(this.options.HTMLAttributes, HTMLAttributes, { class: 'fi-arte-footnote', 'data-type': NOTE }), 0]
        },

        addNodeView() {
            return ({ node, editor }) => {
                let current = node

                const dom = document.createElement('li')
                const content = document.createElement('div')
                const back = document.createElement('button')
                const { back: label } = settingsOf(editor.options.element)

                dom.className = 'fi-arte-footnote'
                dom.dataset.type = NOTE
                content.className = 'fi-arte-footnote-content'

                back.type = 'button'
                back.className = 'fi-arte-footnote-back'
                back.contentEditable = 'false'
                back.tabIndex = -1
                // With the text selector after it: Apple's fonts draw the bare arrow as a blue
                // emoji tile.
                back.textContent = '↩\uFE0E'

                if (label) {
                    back.title = label
                    back.setAttribute('aria-label', label)
                }

                // On the press rather than the click, so the caret never leaves for the button
                // first and the editor keeps its focus.
                back.addEventListener('mousedown', (event) => {
                    event.preventDefault()
                    toReference(editor, current.attrs.id)
                })

                dom.append(content, back)

                return {
                    dom,
                    contentDOM: content,
                    update: (updated) => {
                        if (updated.type !== current.type) {
                            return false
                        }

                        current = updated

                        return true
                    },
                    stopEvent: (event) => back.contains(event.target),
                    ignoreMutation: (mutation) => back.contains(mutation.target),
                }
            }
        },

        addKeyboardShortcuts() {
            return {
                // A note ends where its marker says; neither key may merge it into another.
                Backspace: ({ editor }) => atEdgeOfNote(editor.state.selection, 'start'),
                Delete: ({ editor }) => atEdgeOfNote(editor.state.selection, 'end'),
            }
        },
    })

    return Node.create({
        name: REFERENCE,

        group: 'inline',

        inline: true,

        atom: true,

        selectable: true,

        draggable: true,

        addOptions() {
            return { HTMLAttributes: {} }
        },

        addStorage() {
            return { remembered: new Map() }
        },

        addExtensions() {
            return [list, note]
        },

        addAttributes() {
            return {
                id: {
                    default: null,
                    parseHTML: (element) => idOf(element.getAttribute('data-id')),
                    renderHTML: () => ({}),
                },
                number: {
                    default: null,
                    parseHTML: (element) => numberOf(element.textContent),
                    renderHTML: () => ({}),
                },
            }
        },

        parseHTML() {
            // Above the superscript mark, which would otherwise keep the number as text.
            return [{ tag: `sup[data-type="${REFERENCE}"]`, priority: 51 }]
        },

        renderHTML({ node, HTMLAttributes }) {
            const id = idOf(node.attrs.id)

            return [
                'sup',
                mergeAttributes(this.options.HTMLAttributes, HTMLAttributes, {
                    class: 'fi-arte-footnote-ref',
                    'data-type': REFERENCE,
                    'data-id': id ?? undefined,
                    id: id ? `${REFERENCE_PREFIX}${id}` : undefined,
                }),
                ['a', { href: id ? `#${NOTE_PREFIX}${id}` : undefined, role: 'doc-noteref' }, String(node.attrs.number ?? '*')],
            ]
        },

        // As text a marker is nothing: a digit glued to the word before it is not what the
        // sentence says. `toText()` on the server agrees.
        renderText() {
            return ''
        },

        addNodeView() {
            return ({ node, editor }) => {
                let current = node

                const dom = document.createElement('sup')
                const { reference } = settingsOf(editor.options.element)

                dom.className = 'fi-arte-footnote-ref'
                dom.dataset.type = REFERENCE
                dom.contentEditable = 'false'

                const draw = () => {
                    const number = String(current.attrs.number ?? '*')

                    dom.textContent = number

                    if (reference) {
                        dom.setAttribute('aria-label', reference.replace(':number', number))
                    }
                }

                draw()

                // The note's text on hover, read when it is wanted rather than kept in step.
                dom.addEventListener('mouseenter', () => {
                    dom.title = findNote(editor.state.doc, current.attrs.id)?.node.textContent ?? ''
                })

                return {
                    dom,
                    update: (updated) => {
                        if (updated.type !== current.type) {
                            return false
                        }

                        current = updated
                        draw()

                        return true
                    },
                }
            }
        },

        addCommands() {
            const remembered = this.storage.remembered

            return {
                /**
                 * A marker after the selection, its note at the end, and the caret in the
                 * note - the way Word does it. Refused inside a note, and where the block the
                 * caret stands in cannot hold one, as a code block cannot.
                 */
                insertFootnote:
                    () =>
                    ({ tr, dispatch }) => {
                        const { $to } = tr.selection
                        const type = tr.doc.type.schema.nodes[REFERENCE]

                        if (!$to.parent.inlineContent || insideNote($to) || !$to.parent.canReplaceWith($to.index(), $to.index(), type)) {
                            return false
                        }

                        if (!dispatch) {
                            return true
                        }

                        const id = createId(idsIn(tr.doc))

                        tr.insert($to.pos, type.create({ id }))
                        syncFootnotes(tr, remembered)

                        const found = findNote(tr.doc, id)

                        if (found) {
                            tr.setSelection(TextSelection.create(tr.doc, found.pos + found.node.nodeSize - 2))
                        }

                        tr.scrollIntoView()

                        return true
                    },
            }
        },

        addProseMirrorPlugins() {
            const remembered = this.storage.remembered
            const editor = this.editor

            return [
                new Plugin({
                    key: new PluginKey('arteFootnotes'),

                    appendTransaction: (transactions, oldState, newState) => {
                        // Another person's change arrives with their editor's own fix in it:
                        // the notes it added or took away are part of what was shared. Fixing
                        // it again here would be the same note added twice, by two people.
                        if (transactions.some(fromSharedDocument)) {
                            return null
                        }

                        // Something written after the list - in the gap below it - moves it
                        // off the end without touching a marker or a note.
                        const moved = oldState.doc.lastChild?.type.name === LIST && newState.doc.lastChild?.type.name !== LIST

                        if (!moved && !touchesFootnotes(transactions)) {
                            return null
                        }

                        // Twice: what the change itself took out - a list somebody selected and
                        // deleted, whose markers then want their notes back - and what putting
                        // the rule back took out, the notes of deleted markers.
                        const changedNotes = notesIn(newState.doc)

                        remember(notesIn(oldState.doc), changedNotes, remembered)

                        const tr = newState.tr
                        const changed = syncFootnotes(tr, remembered)

                        remember(changedNotes, notesIn(tr.doc), remembered)

                        return changed ? tr : null
                    },

                    props: {
                        handleClickOn: (_view, _pos, node, _nodePos, _event, direct) => {
                            if (!direct || node.type.name !== REFERENCE) {
                                return false
                            }

                            toNote(editor, node.attrs.id)

                            return true
                        },
                    },
                }),
            ]
        },

        onCreate() {
            // A document written somewhere else - by hand, or by an older version of this -
            // is put right once, quietly: the fix is not something to undo.
            const tr = this.editor.state.tr

            if (syncFootnotes(tr, this.storage.remembered)) {
                this.editor.view.dispatch(tr.setMeta('addToHistory', false))
            }
        },
    })
}
