import { Schema } from 'prosemirror-model'
import * as pmModel from 'prosemirror-model'
import * as pmState from 'prosemirror-state'
import { Mapping as RealMapping, ReplaceStep as RealReplaceStep, Transform } from 'prosemirror-transform'
import { describe, expect, it, vi } from 'vitest'
import * as Y from 'yjs'
import { yXmlFragmentToProsemirrorJSON } from '@tiptap/y-tiptap'
import { verify } from '../../examples/collaboration-server/token.mjs'
import { allowsTransaction, fromSharedDocument as countFromShared } from '../../resources/js/character-count.js'
import { fromSharedDocument as listFromShared } from '../../resources/js/description-list.js'
import { fromSharedDocument as footnoteFromShared } from '../../resources/js/footnote.js'
import { fromSharedDocument as lockedFromShared } from '../../resources/js/locked.js'
import { caretFor, describe as describeBar, peopleIn, safeColor, selectionFor } from '../../resources/js/collaboration/presence.js'
import { FIELD, clientIdFor, seed } from '../../resources/js/collaboration/seed.js'
import { settingsOf, tokenSource } from '../../resources/js/collaboration/settings.js'

/**
 * The parts of sharing a field that are decisions rather than plumbing: the first version of a
 * shared document, the token, who is shown as being there, and which transactions the
 * package's own hooks leave alone. Two browsers typing into one document is Yjs and y-tiptap's
 * work and was checked in two running editors; what is asserted here is what this package adds.
 */

const schema = new Schema({
    nodes: {
        doc: { content: 'block+' },
        paragraph: { group: 'block', content: 'text*', toDOM: () => ['p', 0] },
        text: {},
    },
})

const documentOf = (...paragraphs) => ({
    type: 'doc',
    content: paragraphs.map((text) => ({ type: 'paragraph', content: [{ type: 'text', text }] })),
})

const exchange = (a, b) => {
    Y.applyUpdate(a, Y.encodeStateAsUpdate(b))
    Y.applyUpdate(b, Y.encodeStateAsUpdate(a))
}

const textOf = (doc) =>
    yXmlFragmentToProsemirrorJSON(doc.getXmlFragment(FIELD)).content.map((block) => block.content?.[0]?.text ?? '')

describe('the first version of a shared document', () => {
    it('is written once when two people write it at the same moment', () => {
        const a = new Y.Doc()
        const b = new Y.Doc()

        seed(a, schema, documentOf('One', 'Two'))
        seed(b, schema, documentOf('One', 'Two'))
        exchange(a, b)

        // Without the shared client number this is four paragraphs: Yjs keeps both.
        expect(textOf(a)).toEqual(['One', 'Two'])
        expect(textOf(b)).toEqual(['One', 'Two'])
    })

    it('keeps both where the two started from different content, and both screens agree', () => {
        const a = new Y.Doc()
        const b = new Y.Doc()

        seed(a, schema, documentOf('Before the save'))
        seed(b, schema, documentOf('After the save'))
        exchange(a, b)

        // Visible and fixable by deleting one - not two screens quietly showing different text.
        expect(textOf(a)).toHaveLength(2)
        expect(textOf(a).sort()).toEqual(['After the save', 'Before the save'])
        expect(textOf(b)).toEqual(textOf(a))
    })

    it('leaves what this screen does next under its own client', () => {
        const doc = new Y.Doc()
        const own = doc.clientID

        seed(doc, schema, documentOf('Text'))

        expect(doc.clientID).toBe(own)
        expect(doc.store.clients.has(clientIdFor(documentOf('Text')))).toBe(true)
    })

    it('takes its client number from the content', () => {
        expect(clientIdFor(documentOf('a'))).toBe(clientIdFor(documentOf('a')))
        expect(clientIdFor(documentOf('a'))).not.toBe(clientIdFor(documentOf('b')))
        expect(Number.isInteger(clientIdFor(documentOf('a')))).toBe(true)
        expect(clientIdFor(documentOf('a'))).toBeGreaterThanOrEqual(0)
        expect(clientIdFor(documentOf('a'))).toBeLessThan(2 ** 32)
    })
})

describe('the settings on the editor element', () => {
    const element = (settings) => ({ dataset: { arteCollaboration: JSON.stringify(settings) } })
    const complete = { key: 'k', url: 'ws://x', document: 'd', token: 't', expiresAt: 5 }

    it('reads a field that is shared', () => {
        expect(settingsOf(element(complete))).toMatchObject({ ...complete, patience: 4000, user: {}, labels: {} })
    })

    it('reads nothing from a field that is not, or from markup it cannot use', () => {
        expect(settingsOf({ dataset: {} })).toBeNull()
        expect(settingsOf({ dataset: { arteCollaboration: '{' } })).toBeNull()
        expect(settingsOf(element({ ...complete, token: '' }))).toBeNull()
        expect(settingsOf(element({ ...complete, url: 1 }))).toBeNull()
    })
})

describe('the token the browser shows the server', () => {
    const settings = { key: 'field', token: 'rendered', expiresAt: 100_000 }

    it('is the one the page was rendered with while that one is good', async () => {
        const wire = vi.fn()

        expect(await tokenSource(settings, wire, () => 50_000)()).toBe('rendered')
        expect(wire).not.toHaveBeenCalled()
    })

    it('is asked of the field again once it is about to run out', async () => {
        const call = vi.fn(async () => ({ token: 'fresh', expiresAt: 400_000 }))
        let now = 95_000
        const source = tokenSource(settings, () => ({ callSchemaComponentMethod: call }), () => now)

        expect(await source()).toBe('fresh')
        expect(call).toHaveBeenCalledWith('field', 'getCollaborationTokenForJs')

        // And the fresh one is kept until it, too, runs out.
        now = 200_000
        expect(await source()).toBe('fresh')
        expect(call).toHaveBeenCalledTimes(1)
    })

    it('is the old one when the field cannot be asked, and the server says no', async () => {
        const failing = () => ({ callSchemaComponentMethod: async () => { throw new Error('offline') } })

        expect(await tokenSource(settings, failing, () => 99_000)()).toBe('rendered')
        expect(await tokenSource(settings, () => null, () => 99_000)()).toBe('rendered')
    })

    it('is checked by the example server exactly as PHP signs it', () => {
        // Signed by `CollaborationToken::issue()` - see `CollaborationTest`.
        const token = 'eyJkb2MiOiJwb3N0cy43LmRhdGEuY29udGVudCIsInJvIjpmYWxzZSwic3ViIjoiNDIiLCJleHAiOjE4MDAwMDAzMDB9.mAVGwBtbYI6dEPkDS4TTnxUTeosViyqayS-IDuPkOxw'
        const secret = '0123456789abcdef0123456789abcdef'
        const now = 1_800_000_100

        expect(verify(token, 'posts.7.data.content', secret, now)).toEqual({ doc: 'posts.7.data.content', ro: false, sub: '42', exp: 1_800_000_300 })
        expect(verify(token, 'posts.8.data.content', secret, now)).toBeNull()
        expect(verify(token, 'posts.7.data.content', secret, 1_800_000_300)).toBeNull()
        expect(verify(`${token}x`, 'posts.7.data.content', secret, now)).toBeNull()
        expect(verify(token.replace(/^eyJ/, 'eyK'), 'posts.7.data.content', secret, now)).toBeNull()
        expect(verify(undefined, 'posts.7.data.content', secret, now)).toBeNull()
        expect(() => verify(token, 'posts.7.data.content', 'short')).toThrow(/at least 32/)
    })
})

describe('who else is there', () => {
    const awareness = (own, states) => ({ clientID: own, getStates: () => new Map(states) })

    it('lists everybody but this screen, each person once', () => {
        const people = peopleIn(
            awareness(1, [
                [1, { user: { name: 'Me', color: '#000000' } }],
                [2, { user: { name: 'Ada', color: '#123abc' } }],
                [3, { user: { name: 'Ada', color: '#123abc' } }],
                [4, { user: { name: 'Grace', color: '#abcdef' } }],
                [5, {}],
            ]),
        )

        expect(people).toEqual([
            { name: 'Ada', color: '#123abc' },
            { name: 'Grace', color: '#abcdef' },
        ])
    })

    it('takes nothing from another browser into a style that is not a colour', () => {
        expect(safeColor('#a1b2c3')).toBe('#a1b2c3')
        expect(safeColor('red')).toBe('#71717a')
        expect(safeColor('#fff; background: url(https://example.test)')).toBe('#71717a')
        expect(selectionFor({ color: 'x;y' }).style).toBe('--fi-arte-collaboration-color: #71717a')
    })

    it('writes a name into a caret as text, never as markup', () => {
        const caret = caretFor({ name: '<img src=x onerror=alert(1)>', color: 'nope' })

        expect(caret.querySelector('img')).toBeNull()
        expect(caret.textContent).toContain('<img src=x onerror=alert(1)>')
        expect(caret.style.getPropertyValue('--fi-arte-collaboration-color')).toBe('#71717a')
    })

    it('says nothing while all is well and nobody else is there', () => {
        const labels = { with: 'Also here:', offline: 'Offline', unavailable: 'Unavailable', late: 'Late' }

        expect(describeBar({ bound: true, late: false, trouble: false, people: [] }, labels)).toBeNull()
        expect(describeBar({ bound: false, late: false, trouble: false, people: [] }, labels)).toBeNull()
        expect(describeBar({ bound: true, late: false, trouble: false, people: [{ name: 'Ada' }] }, labels)).toMatchObject({ tone: 'info', text: 'Also here:' })
        expect(describeBar({ bound: false, late: false, trouble: true, people: [] }, labels)).toMatchObject({ tone: 'warning', text: 'Unavailable' })
        expect(describeBar({ bound: true, late: false, trouble: true, people: [] }, labels)).toMatchObject({ tone: 'warning', text: 'Offline' })
        expect(describeBar({ bound: false, late: true, trouble: true, people: [] }, labels)).toMatchObject({ tone: 'warning', text: 'Late' })
    })
})

describe('the hooks that refuse or add to transactions', () => {
    const transaction = (meta) => ({ getMeta: (key) => meta[key] })
    const shared = transaction({ 'y-sync$': { isChangeOrigin: true } })
    const local = transaction({})

    it('all tell a change from the shared document from one made here', () => {
        for (const fromShared of [countFromShared, listFromShared, footnoteFromShared, lockedFromShared]) {
            expect(fromShared(shared)).toBe(true)
            expect(fromShared(local)).toBe(false)
        }
    })

    it('never refuse another person a change for the length it makes the document', () => {
        const decide = (fromSharedDocument) => allowsTransaction({
            limit: 10,
            changed: true,
            replacesWholeDocument: false,
            isHistory: () => false,
            before: () => 10,
            after: () => 50,
            fromSharedDocument: () => fromSharedDocument,
        })

        expect(decide(false)).toBe(false)
        expect(decide(true)).toBe(true)
    })
})

describe('the bundle', () => {
    const load = async () => {
        vi.resetModules()

        window.FilamentRichEditor = { tiptap: { core: {}, pmState, pmModel } }

        return {
            shim: await import('../../resources/js/collaboration/transform-shim.js'),
            index: await import('../../resources/js/collaboration/index.js'),
        }
    }

    it('answers y-tiptap with the transform Filament runs', async () => {
        const { shim } = await load()
        const doc = schema.node('doc', null, [schema.node('paragraph', null, [schema.text('Hi')])])
        const step = new Transform(doc).insert(3, schema.text('!')).steps[0]

        // Before it has seen a step it knows none, rather than guessing.
        expect(step instanceof shim.ReplaceStep).toBe(false)

        shim.learnReplaceStep(doc)

        expect(step).toBeInstanceOf(RealReplaceStep)
        expect(step instanceof shim.ReplaceStep).toBe(true)
        expect({} instanceof shim.ReplaceStep).toBe(false)
        expect(shim.replaceStep(doc, 1, 3)).toBeInstanceOf(RealReplaceStep)

        // y-tiptap builds a mapping of its own and appends the editor's to it.
        const mapping = new shim.Mapping()
        mapping.appendMapping(new Transform(doc).insert(1, schema.text('Oh ')).mapping)

        expect(mapping).toBeInstanceOf(RealMapping)
        expect(mapping.map(3)).toBe(6)
    })

    it('keeps a document that is shared from being replaced from outside it', async () => {
        const { index } = await load()
        // As ProseMirror reads it: a plugin key by its string.
        const tr = (meta, docChanged = true) => ({ docChanged, getMeta: (key) => meta[typeof key === 'string' ? key : key.key] })

        // `setContent`, which is what Filament runs when the Livewire state changes.
        expect(index.replacesFromOutside(tr({ preventUpdate: false }))).toBe(true)
        expect(index.replacesFromOutside(tr({ preventUpdate: true }))).toBe(true)
        // Typing, and the shared document binding itself.
        expect(index.replacesFromOutside(tr({}))).toBe(false)
        expect(index.replacesFromOutside(tr({ preventUpdate: false, 'y-sync$': {} }))).toBe(false)
        expect(index.replacesFromOutside(tr({ preventUpdate: false }, false))).toBe(false)
    })

    it('hands Filament the selection an action brings back as the editor has moved it', async () => {
        const { index } = await load()
        const calls = []
        const data = {
            setEditorSelection(selection) {
                calls.push([this, selection])
            },
        }
        const editor = { options: { element: {} } }

        window.Alpine = { $data: () => data }

        const unwrap = index.wrapSelectionSetter(editor, (selection) => ({ ...selection, anchor: selection.anchor + 6 }))

        data.setEditorSelection({ type: 'text', anchor: 1, head: 2 })

        expect(calls[0][0]).toBe(data)
        expect(calls[0][1]).toEqual({ type: 'text', anchor: 7, head: 2 })

        // And Filament's own again once the field is gone.
        unwrap()
        data.setEditorSelection({ type: 'text', anchor: 1, head: 2 })

        expect(calls[1][1]).toEqual({ type: 'text', anchor: 1, head: 2 })

        // A Filament without the method: nothing to wrap, nothing that breaks.
        window.Alpine = { $data: () => ({}) }
        expect(() => index.wrapSelectionSetter(editor, (selection) => selection)()).not.toThrow()

        delete window.Alpine
    })

    it('recognises the selection an action took to the server', async () => {
        const { index } = await load()

        expect(index.sameSelection({ type: 'text', anchor: 3, head: 5 }, { type: 'text', anchor: 3, head: 5 })).toBe(true)
        expect(index.sameSelection({ type: 'node', anchor: 3 }, { type: 'node', anchor: 3 })).toBe(true)
        expect(index.sameSelection({ type: 'text', anchor: 3, head: 5 }, { type: 'text', anchor: 3, head: 6 })).toBe(false)
        expect(index.sameSelection({ type: 'text', anchor: 3, head: 3 }, null)).toBe(false)
    })
})
