import { afterEach, describe, expect, it } from 'vitest'
import footnoteExtension, {
    LIST,
    NOTE,
    REFERENCE,
    assignIds,
    atEdgeOfNote,
    createId,
    idOf,
    noteChanges,
    numberOf,
    remember,
    settingsOf,
    touchesFootnotes,
} from '../../resources/js/footnote.js'

/**
 * Footnotes on the editor's side: what the nodes say about themselves, and the decisions the
 * script makes about markers and notes, as functions over plain values. How the rule is put
 * back on a real document - `syncFootnotes()` - is ProseMirror's work under a caret and was
 * checked in a running editor; a stand-in for ProseMirror would test the stand-in. Where a
 * stored footnote goes from there is asserted from PHP - see `FootnoteTest`.
 */

const build = () => {
    window.FilamentRichEditor = {
        tiptap: {
            core: {
                Node: { create: (definition) => definition },
                mergeAttributes: (...sets) => Object.assign({}, ...sets),
            },
            pmState: {
                Plugin: class {
                    constructor(spec) {
                        this.spec = spec
                    }
                },
                PluginKey: class {},
                TextSelection: { create: (doc, pos) => ({ doc, pos }) },
            },
        },
    }

    const reference = footnoteExtension()
    const [list, note] = reference.addExtensions.call({})

    return { reference, list, note }
}

afterEach(() => {
    delete window.FilamentRichEditor
})

describe('the settings the field hands over', () => {
    it('are the heading over the notes, the way back, and how a marker introduces itself', () => {
        const editor = document.createElement('div')
        editor.dataset.arteFootnotes = JSON.stringify({ label: 'Fußnoten', back: 'Zurück zum Text', reference: 'Fußnote :number' })

        expect(settingsOf(editor)).toEqual({ label: 'Fußnoten', back: 'Zurück zum Text', reference: 'Fußnote :number' })
    })

    it('are empty rather than breaking, when they are missing or unreadable', () => {
        const editor = document.createElement('div')
        const empty = { label: '', back: '', reference: '' }

        expect(settingsOf(editor)).toEqual(empty)

        editor.dataset.arteFootnotes = '{not json'
        expect(settingsOf(editor)).toEqual(empty)
        expect(settingsOf(null)).toEqual(empty)
    })
})

describe('what the nodes are', () => {
    it('is an atom in the text for the marker, which can be dragged and selected', () => {
        const { reference } = build()

        expect(reference.name).toBe(REFERENCE)
        expect(reference.group).toBe('inline')
        expect(reference.inline).toBe(true)
        expect(reference.atom).toBe(true)
        expect(reference.draggable).toBe(true)
    })

    it('is a block of notes, each holding paragraphs, that nothing else is merged into', () => {
        const { list, note } = build()

        expect(list.name).toBe(LIST)
        expect(list.group).toBe('block')
        expect(list.content).toBe(`${NOTE}+`)
        expect(list.isolating).toBe(true)
        expect(note.name).toBe(NOTE)
        expect(note.group).toBeUndefined()
        expect(note.content).toBe('paragraph+')
        expect(note.isolating).toBe(true)
    })

    it('brings the list and its notes along, so one file is the whole feature', () => {
        const { reference } = build()

        expect(reference.addExtensions.call({}).map((part) => part.name)).toEqual([LIST, NOTE])
    })
})

describe('how they are read and written', () => {
    it('reads its own markup ahead of the superscript, the ordered list and the list item', () => {
        const { reference, list, note } = build()

        expect(reference.parseHTML()).toEqual([{ tag: 'sup[data-type="footnoteReference"]', priority: 51 }])
        expect(list.parseHTML()).toEqual([{ tag: 'ol[data-type="footnotes"]', priority: 51 }])
        expect(note.parseHTML()[0]).toEqual({ tag: 'li[data-type="footnote"]', priority: 51 })
    })

    it('drops the way back a rendered page draws, rather than pasting it as a link', () => {
        const { note } = build()

        expect(note.parseHTML()[1]).toEqual({ tag: 'a.fi-arte-footnote-back', ignore: true, priority: 60 })
    })

    it('writes a marker as a raised number linked to its note, the way the server does', () => {
        const { reference } = build()
        const context = { options: { HTMLAttributes: {} } }

        expect(reference.renderHTML.call(context, { node: { attrs: { id: 'abc', number: 2 } }, HTMLAttributes: {} })).toEqual([
            'sup',
            { class: 'fi-arte-footnote-ref', 'data-type': REFERENCE, 'data-id': 'abc', id: 'fnref-abc' },
            ['a', { href: '#fn-abc', role: 'doc-noteref' }, '2'],
        ])
    })

    it('writes a marker without an id as one that links nowhere, rather than to a made-up note', () => {
        const { reference } = build()
        const context = { options: { HTMLAttributes: {} } }
        const [, attributes, [, link, text]] = reference.renderHTML.call(context, { node: { attrs: { id: '"><x', number: null } }, HTMLAttributes: {} })

        expect(attributes['data-id']).toBeUndefined()
        expect(attributes.id).toBeUndefined()
        expect(link.href).toBeUndefined()
        expect(text).toBe('*')
    })

    it('writes the note\'s id where the marker\'s link lands', () => {
        const { note } = build()
        const { id } = note.addAttributes()

        expect(id.renderHTML({ id: 'abc' })).toEqual({ 'data-id': 'abc', id: 'fn-abc' })
        expect(id.renderHTML({ id: null })).toEqual({})
    })

    it('reads a marker\'s number from the text it shows, and nothing as text', () => {
        const { reference } = build()
        const sup = document.createElement('sup')
        sup.innerHTML = '<a href="#fn-abc">3</a>'
        sup.dataset.id = 'abc'

        expect(reference.addAttributes().number.parseHTML(sup)).toBe(3)
        expect(reference.addAttributes().id.parseHTML(sup)).toBe('abc')
        expect(reference.renderText()).toBe('')
    })
})

describe('ids and numbers', () => {
    it('take letters, digits, a dash and an underscore, up to 64, and nothing else', () => {
        expect(idOf('a-1_B')).toBe('a-1_B')
        expect(idOf(' x ')).toBe('x')
        expect(idOf('a b')).toBeNull()
        expect(idOf('"><script>')).toBeNull()
        expect(idOf('a'.repeat(65))).toBeNull()
        expect(idOf(null)).toBeNull()
        expect(numberOf('3')).toBe(3)
        expect(numberOf(4)).toBe(4)
        expect(numberOf('0')).toBeNull()
        expect(numberOf('1a')).toBeNull()
    })

    it('make an id of eight that nothing in the document has yet', () => {
        const values = [0.123456789, 0.123456789, 0.987654321]
        const random = () => values.shift() ?? 0.5
        const first = createId(new Set(), () => 0.123456789)

        expect(first).toMatch(/^[a-z0-9]{8}$/)
        expect(createId(new Set([first]), random)).not.toBe(first)
    })
})

describe('which id every marker ends up with', () => {
    let counter = 0
    const makeId = () => `new${++counter}`

    it('is its own, where it has one nobody before it has', () => {
        counter = 0

        expect(assignIds(['a', 'b'], makeId)).toEqual([
            { id: 'a', copyOf: null },
            { id: 'b', copyOf: null },
        ])
    })

    it('is a new one for a copy, which remembers whose note it copies', () => {
        counter = 0

        expect(assignIds(['a', 'b', 'a'], makeId)).toEqual([
            { id: 'a', copyOf: null },
            { id: 'b', copyOf: null },
            { id: 'new1', copyOf: 'a' },
        ])
    })

    it('is a new one for a marker that has none, or one that is no id', () => {
        counter = 0

        expect(assignIds([null, 'a b'], makeId)).toEqual([
            { id: 'new1', copyOf: null },
            { id: 'new2', copyOf: null },
        ])
    })

    it('never hands out an id another marker already has', () => {
        const ids = assignIds(['x', 'x', 'y'], (taken) => createId(taken, Math.random))

        expect(new Set(ids.map(({ id }) => id)).size).toBe(3)
    })
})

describe('how the notes become the ones there should be', () => {
    it('changes nothing where they already are', () => {
        expect(noteChanges(['a', 'b'], ['a', 'b'])).toEqual({ remove: [], insert: [] })
    })

    it('puts a new marker\'s note where its marker stands', () => {
        expect(noteChanges(['a', 'c'], ['a', 'b', 'c'])).toEqual({ remove: [], insert: [{ index: 1, id: 'b' }] })
    })

    it('takes a deleted marker\'s note away, and one that has no marker or no id', () => {
        expect(noteChanges(['a', 'b', null, 'c'], ['a', 'c'])).toEqual({ remove: [1, 2], insert: [] })
    })

    it('does both at once', () => {
        expect(noteChanges(['a', 'b'], ['b', 'c'])).toEqual({ remove: [0], insert: [{ index: 1, id: 'c' }] })
    })

    it('says to rebuild the list where a marker moved past another, or a note stands twice', () => {
        expect(noteChanges(['a', 'b'], ['b', 'a'])).toBeNull()
        expect(noteChanges(['a', 'a'], ['a'])).toBeNull()
    })
})

/**
 * Just enough of a document and a fragment for `touchesFootnotes()`: nodes with a type name,
 * walked in order.
 */
const node = (name, children = []) => ({ type: { name }, children })

const walk = (nodes, callback) => {
    for (const child of nodes) {
        if (callback(child) !== false) {
            walk(child.children, callback)
        }
    }
}

const fragment = (...nodes) => ({ descendants: (callback) => walk(nodes, callback) })

const documentOf = (...nodes) => ({ nodesBetween: (_from, _to, callback) => walk(nodes, callback) })

const transaction = (steps, docs, docChanged = true) => ({ docChanged, steps, docs })

describe('whether a change could have broken the rule', () => {
    const paragraph = (...children) => node('paragraph', children)

    it('is no for typing, which replaces nothing and puts in text', () => {
        const step = { from: 5, to: 5, slice: { content: fragment(node('text')) } }

        expect(touchesFootnotes([transaction([step], [documentOf(paragraph(node('text')))])])).toBe(false)
    })

    it('is no for deleting text, and for a mark, which has no slice at all', () => {
        const deleting = { from: 2, to: 4, slice: { content: fragment() } }
        const marking = { from: 2, to: 4 }

        expect(touchesFootnotes([transaction([deleting, marking], [documentOf(paragraph(node('text'))), documentOf(paragraph(node('text')))])])).toBe(false)
    })

    it('is yes for putting a marker in, and for a paste that brings a list of notes', () => {
        const inserting = { from: 3, to: 3, slice: { content: fragment(node(REFERENCE)) } }
        const pasting = { from: 3, to: 3, slice: { content: fragment(node(LIST, [node(NOTE, [paragraph()])])) } }

        expect(touchesFootnotes([transaction([inserting], [documentOf()])])).toBe(true)
        expect(touchesFootnotes([transaction([pasting], [documentOf()])])).toBe(true)
    })

    it('is yes for deleting a range a marker or a note stood in', () => {
        const deleting = { from: 1, to: 9, slice: { content: fragment() } }

        expect(touchesFootnotes([transaction([deleting], [documentOf(paragraph(node('text'), node(REFERENCE)))])])).toBe(true)
        expect(touchesFootnotes([transaction([deleting], [documentOf(node(LIST, [node(NOTE)]))])])).toBe(true)
    })

    it('is no for a transaction that changed nothing', () => {
        const inserting = { from: 3, to: 3, slice: { content: fragment(node(REFERENCE)) } }

        expect(touchesFootnotes([transaction([inserting], [documentOf()], false)])).toBe(false)
    })
})

describe('the notes kept for a paste', () => {
    it('are the ones a change took away, newest last', () => {
        const remembered = new Map([['old', 'old note']])

        remember(
            new Map([
                ['a', 'note a'],
                ['b', 'note b'],
            ]),
            new Map([['b', 'note b']]),
            remembered,
        )

        expect([...remembered]).toEqual([
            ['old', 'old note'],
            ['a', 'note a'],
        ])
    })

    it('are only so many, the oldest going first', () => {
        const remembered = new Map()

        remember(
            new Map([
                ['a', 1],
                ['b', 2],
                ['c', 3],
            ]),
            new Map(),
            remembered,
            2,
        )

        expect([...remembered.keys()]).toEqual(['b', 'c'])
    })
})

/**
 * A caret as `atEdgeOfNote()` reads one: a stack of nodes from the document down, the index
 * at each depth, and the offset in the paragraph.
 */
const caret = ({ stack, indexes, offset, size }) => ({
    empty: true,
    $from: {
        depth: stack.length - 1,
        node: (depth) => stack[depth],
        index: (depth) => indexes[depth],
        parentOffset: offset,
        parent: { content: { size } },
    },
})

describe('where Backspace and Delete stop in a note', () => {
    const note = { type: { name: NOTE }, childCount: 2 }
    const stack = [{ type: { name: 'doc' } }, { type: { name: LIST } }, note, { type: { name: 'paragraph' } }]

    it('is the very start of its first paragraph, and the very end of its last', () => {
        expect(atEdgeOfNote(caret({ stack, indexes: [1, 0, 0], offset: 0, size: 5 }), 'start')).toBe(true)
        expect(atEdgeOfNote(caret({ stack, indexes: [1, 0, 1], offset: 5, size: 5 }), 'end')).toBe(true)
    })

    it('is nowhere else: inside the text, or between two of its paragraphs', () => {
        expect(atEdgeOfNote(caret({ stack, indexes: [1, 0, 0], offset: 2, size: 5 }), 'start')).toBe(false)
        expect(atEdgeOfNote(caret({ stack, indexes: [1, 0, 1], offset: 0, size: 5 }), 'start')).toBe(false)
        expect(atEdgeOfNote(caret({ stack, indexes: [1, 0, 0], offset: 5, size: 5 }), 'end')).toBe(false)
    })

    it('is nowhere outside a note, and nowhere with text selected', () => {
        const outside = [{ type: { name: 'doc' } }, { type: { name: 'paragraph' } }]

        expect(atEdgeOfNote(caret({ stack: outside, indexes: [0], offset: 0, size: 5 }), 'start')).toBe(false)
        expect(atEdgeOfNote({ ...caret({ stack, indexes: [1, 0, 0], offset: 0, size: 5 }), empty: false }, 'start')).toBe(false)
    })
})
