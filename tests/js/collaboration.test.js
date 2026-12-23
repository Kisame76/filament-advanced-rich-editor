import { Schema } from 'prosemirror-model'
import * as pmModel from 'prosemirror-model'
import * as pmState from 'prosemirror-state'
import { EditorView } from 'prosemirror-view'
import { Mapping as RealMapping, ReplaceStep as RealReplaceStep, Transform } from 'prosemirror-transform'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Awareness, applyAwarenessUpdate, encodeAwarenessUpdate, removeAwarenessStates } from 'y-protocols/awareness'
import * as Y from 'yjs'
import { yXmlFragmentToProsemirrorJSON } from '@tiptap/y-tiptap'
import { verify } from '../../examples/collaboration-server/token.mjs'
import { allowsTransaction, fromSharedDocument as countFromShared } from '../../resources/js/character-count.js'
import { fromSharedDocument as listFromShared } from '../../resources/js/description-list.js'
import { fromSharedDocument as footnoteFromShared } from '../../resources/js/footnote.js'
import { fromSharedDocument as lockedFromShared } from '../../resources/js/locked.js'
import { EVENT, announcer, dispatch, snapshot } from '../../resources/js/collaboration/events.js'
import { caretFor, describe as describeBar, forgetOthers, peopleIn, renew, safeColor, selectionFor } from '../../resources/js/collaboration/presence.js'
import { FIELD, clientIdFor, seed } from '../../resources/js/collaboration/seed.js'
import { settingsOf, tokenSource } from '../../resources/js/collaboration/settings.js'
import { STORED, addressBook, keepUploadsCurrent, replaceUploads } from '../../resources/js/collaboration/uploads.js'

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

describe('who else is there once a lost connection is back', () => {
    // The real thing on both ends: what goes wrong here is which version of a person's state
    // each side remembers having seen.
    const join = (name) => {
        const awareness = new Awareness(new Y.Doc())

        awareness.setLocalStateField('user', { name, color: '#123abc' })

        return awareness
    }
    const send = (from, to, of = from) => applyAwarenessUpdate(to, encodeAwarenessUpdate(from, [of.clientID]), 'server')
    const names = (awareness) => peopleIn(awareness).map(({ name }) => name)

    let me
    let ada
    let server

    beforeEach(() => {
        me = join('Me')
        ada = join('Ada')
        server = new Awareness(new Y.Doc())
        server.setLocalState(null)

        send(me, server)
        send(ada, server)
        send(server, me, ada)
        send(server, ada, me)
    })

    afterEach(() => {
        for (const awareness of [me, ada, server]) {
            awareness.destroy()
        }
    })

    it('is everybody who stayed, at once', () => {
        expect(names(me)).toEqual(['Ada'])

        // What the provider does when the connection closes, and the server when it is back.
        removeAwarenessStates(me, [ada.clientID], 'provider')
        expect(names(me)).toEqual([])

        forgetOthers(me)
        send(server, me, ada)

        // Ada has not moved, so her state is the version this screen saw before: without
        // forgetting that it did, she is missing until her browser renews it, 15 seconds on.
        expect(names(me)).toEqual(['Ada'])
    })

    it('is this person again for the others, at once', () => {
        expect(names(ada)).toEqual(['Me'])

        // The server takes somebody off everybody's list when their connection closes.
        removeAwarenessStates(server, [me.clientID], 'closed')
        applyAwarenessUpdate(ada, encodeAwarenessUpdate(server, [me.clientID], new Map()), 'server')
        expect(names(ada)).toEqual([])

        renew(me)
        send(me, server)
        send(server, ada, me)

        expect(names(ada)).toEqual(['Me'])
    })

    it('leaves this screen where it was', () => {
        me.setLocalStateField('cursor', { anchor: 1 })
        forgetOthers(me)
        renew(me)

        expect(me.getLocalState()).toEqual({ user: { name: 'Me', color: '#123abc' }, cursor: { anchor: 1 } })

        // Somebody who already left does not come back by being renewed.
        me.setLocalState(null)
        renew(me)

        expect(me.getStates().has(me.clientID)).toBe(false)
    })
})

describe('what the page around the field is told', () => {
    const ada = { name: 'Ada', color: '#123abc' }
    const state = (changes) => ({ bound: true, late: false, trouble: false, synced: true, people: [], ...changes })

    it('is one word for where the field stands, and who else is in it', () => {
        expect(snapshot(state({ people: [ada] }))).toEqual({ status: 'shared', people: [ada] })
        expect(snapshot(state({ bound: false, synced: false }))).toEqual({ status: 'connecting', people: [] })
        expect(snapshot(state({ synced: false, trouble: true }))).toEqual({ status: 'offline', people: [] })
        expect(snapshot(state({ bound: false, synced: false, trouble: true }))).toEqual({ status: 'unavailable', people: [] })
        expect(snapshot(state({ bound: false, late: true, trouble: true }))).toEqual({ status: 'late', people: [] })
    })

    it('names nobody unless the document is shared right now', () => {
        // A field that stayed on its own keeps the last list its connection had.
        expect(snapshot(state({ bound: false, late: true, people: [ada] })).people).toEqual([])
        expect(snapshot(state({ trouble: true, people: [ada] })).people).toEqual([])
    })

    it('is nothing while a lost connection may still come straight back', () => {
        // The others are gone from the list the moment the connection is: "shared, and nobody
        // else here" would be wrong for as long as nobody knows.
        expect(snapshot(state({ synced: false }))).toBeNull()
    })

    it('leaves the editor as one event that reaches the window', () => {
        const field = document.createElement('div')
        const heard = vi.fn()

        document.body.append(field)
        window.addEventListener(EVENT, heard)

        dispatch(field, { document: 'posts.7.content', status: 'shared', people: [ada] })

        // The window is where Livewire's `#[On]` listens.
        expect(EVENT).toBe('arte-collaboration')
        expect(heard).toHaveBeenCalledTimes(1)
        expect(heard.mock.calls[0][0].target).toBe(field)
        expect(heard.mock.calls[0][0].detail).toEqual({ document: 'posts.7.content', status: 'shared', people: [ada] })

        window.removeEventListener(EVENT, heard)
        field.remove()
    })

    describe('and when', () => {
        beforeEach(() => vi.useFakeTimers())
        afterEach(() => vi.useRealTimers())

        const start = () => {
            const test = { now: { status: 'connecting', people: [] }, send: vi.fn() }

            test.announcer = announcer(() => test.now, test.send)
            test.change = (now) => {
                test.now = now
                test.announcer.soon()
            }

            return test
        }

        it('says once what changed several times in one go', () => {
            const { change, send } = start()

            // Joining: bound first, the others a moment later.
            change({ status: 'shared', people: [] })
            change({ status: 'shared', people: [ada] })
            expect(send).not.toHaveBeenCalled()

            vi.runAllTimers()

            expect(send.mock.calls).toEqual([[{ status: 'shared', people: [ada] }]])
        })

        it('stays quiet while others only type and move their carets', () => {
            const { change, send } = start()

            change({ status: 'shared', people: [ada] })
            vi.runAllTimers()

            // Every caret that moves is an awareness change; a listener on the server would
            // answer each with a request.
            for (let i = 0; i < 20; i++) {
                change({ status: 'shared', people: [{ ...ada }] })
                vi.runAllTimers()
            }

            expect(send).toHaveBeenCalledTimes(1)
        })

        it('does not wait for the changes to stop', () => {
            const { change, send } = start()

            change({ status: 'shared', people: [ada] })

            for (let i = 0; i < 20; i++) {
                vi.advanceTimersByTime(50)
                change({ status: 'shared', people: [ada] })
            }

            expect(send).toHaveBeenCalledTimes(1)
        })

        it('says nothing about a field that is still connecting', () => {
            const { announcer, send } = start()

            announcer.soon()
            vi.runAllTimers()

            expect(send).not.toHaveBeenCalled()
        })

        it('says nothing about a connection that was back before anybody noticed', () => {
            const { change, send } = start()

            change({ status: 'shared', people: [ada] })
            vi.runAllTimers()
            change(null)
            vi.runAllTimers()
            change({ status: 'shared', people: [ada] })
            vi.runAllTimers()

            expect(send).toHaveBeenCalledTimes(1)
        })

        it('drops what was about to be said when the field goes away', () => {
            const { change, announcer, send } = start()

            change({ status: 'shared', people: [] })
            announcer.stop()
            vi.runAllTimers()

            expect(send).not.toHaveBeenCalled()
        })

        it('says nothing about the leaving itself', () => {
            const { change, announcer, send } = start()

            change({ status: 'shared', people: [ada] })
            vi.runAllTimers()
            announcer.stop()

            // Closing the connection takes people off the list, which is a change like any
            // other - and by the time it would be said there is no editor to say it from.
            change({ status: 'shared', people: [] })
            vi.runAllTimers()

            expect(send).toHaveBeenCalledTimes(1)
        })
    })
})

describe('a picture somebody uploaded into the document', () => {
    const pictures = new Schema({
        nodes: {
            doc: { content: 'block+' },
            paragraph: { group: 'block', content: 'inline*', toDOM: () => ['p', 0] },
            image: {
                group: 'inline',
                inline: true,
                attrs: { id: { default: null }, src: { default: null }, alt: { default: null } },
                toDOM: ({ attrs }) => ['img', attrs],
            },
            text: { group: 'inline' },
        },
    })

    const picture = (id, alt = null) => pictures.node('image', { id, src: `https://app.test/${id}?expires=1`, alt })
    const stateOf = (...inline) =>
        pmState.EditorState.create({ doc: pictures.node('doc', null, [pictures.node('paragraph', null, inline)]) })
    const attrsIn = (doc) => {
        const found = []

        doc.descendants((node) => {
            if (node.type.name === 'image') {
                found.push(node.attrs)
            }
        })

        return found
    }

    it('gets the id and the address it was stored under, everywhere it is', () => {
        const state = stateOf(picture('upload', 'Harbour'), pictures.text(' and '), picture('other'), picture('upload'))
        const tr = replaceUploads(state, { upload: { id: 'stored', src: 'https://app.test/stored.png' } })

        expect(attrsIn(tr.doc)).toEqual([
            { id: 'stored', src: 'https://app.test/stored.png', alt: 'Harbour' },
            { id: 'other', src: 'https://app.test/other?expires=1', alt: null },
            { id: 'stored', src: 'https://app.test/stored.png', alt: null },
        ])
    })

    it('is not something this person did, and leaves their selection where it is', () => {
        const start = stateOf(picture('upload'), pictures.text('text'))
        const state = start.apply(start.tr.setSelection(pmState.NodeSelection.create(start.doc, 1)))
        const tr = replaceUploads(state, { upload: { id: 'stored', src: 'x' } })

        // Undo has to take back what they typed, not the id of a picture.
        expect(tr.getMeta('addToHistory')).toBe(false)
        expect(tr.selection.toJSON()).toEqual({ type: 'node', anchor: 1 })
    })

    it('is left alone where there is nothing to replace', () => {
        const state = stateOf(picture('other'), pictures.node('image'))

        expect(replaceUploads(state, { upload: { id: 'stored', src: 'x' } })).toBeNull()
        // Not everything an object answers to is an upload.
        expect(replaceUploads(stateOf(picture('constructor')), {})).toBeNull()
        expect(replaceUploads(state, undefined)).toBeNull()
    })

    it('keeps the address it has where the stored one has none to offer', () => {
        const tr = replaceUploads(stateOf(picture('upload')), { upload: { id: 'stored', src: null } })

        expect(attrsIn(tr.doc)).toEqual([{ id: 'stored', src: 'https://app.test/upload?expires=1', alt: null }])
    })

    it('is asked about once, however many of it fail to load', async () => {
        let now = 0
        const ask = vi.fn(async (id) => ({ id, src: `https://app.test/${id}?expires=2` }))
        const addressOf = addressBook(ask, () => now)

        const [a, b] = await Promise.all([addressOf('upload'), addressOf('upload')])

        expect(a).toEqual({ id: 'upload', src: 'https://app.test/upload?expires=2' })
        expect(b).toBe(a)

        // Drawn again from the document, which still has the old address.
        now = 30_000
        expect(await addressOf('upload')).toBe(a)
        expect(ask).toHaveBeenCalledTimes(1)

        // Long enough for that one to have run out, too.
        now = 90_000
        await addressOf('upload')
        expect(ask).toHaveBeenCalledTimes(2)
    })

    it('stays broken where nobody has an answer', async () => {
        expect(await addressBook(async () => null)('upload')).toBeNull()
        expect(await addressBook(async () => ({ id: 'upload' }))('upload')).toBeNull()
        expect(await addressBook(async () => { throw new Error('offline') })('upload')).toBeNull()
    })

    describe('on a page that has the document open', () => {
        let view
        let editor
        let stop
        let bound
        let ask

        const open = (...inline) => {
            view = new EditorView(document.body.appendChild(document.createElement('div')), { state: stateOf(...inline) })
            editor = { view, isDestroyed: false, isEditable: true }
            stop = keepUploadsCurrent({ editor, document: 'post.1', isBound: () => bound, ask })
        }

        const stored = (uploads, name = 'post.1') =>
            window.dispatchEvent(new CustomEvent(STORED, { detail: { document: name, uploads } }))

        const element = (index = 0) => view.dom.querySelectorAll('img[id]')[index]

        // What a browser does for a picture it could not load: an event that does not bubble.
        const fails = async (img) => {
            img.dispatchEvent(new Event('error'))
            await new Promise((resolve) => setTimeout(resolve))
        }

        beforeEach(() => {
            bound = true
            ask = vi.fn(async (id) => ({ id, src: `https://app.test/${id}?expires=2` }))
        })

        afterEach(() => {
            stop?.()
            view?.destroy()
            document.body.replaceChildren()
        })

        it('is replaced when a save says what became of it', () => {
            open(picture('upload'))
            stored({ upload: { id: 'stored', src: 'https://app.test/stored.png' } })

            expect(attrsIn(view.state.doc)).toEqual([{ id: 'stored', src: 'https://app.test/stored.png', alt: null }])
        })

        it('is not touched by a save of another document, before the sharing starts, or after it ended', () => {
            const uploads = { upload: { id: 'stored', src: 'x' } }

            open(picture('upload'))

            stored(uploads, 'post.2')
            bound = false
            stored(uploads)
            bound = true
            stop()
            stored(uploads)

            expect(attrsIn(view.state.doc)[0].id).toBe('upload')
        })

        it('gets a fresh address on this screen, and leaves the document to the others', async () => {
            open(picture('other'), picture('upload'))
            await fails(element(1))

            expect(element(1).getAttribute('src')).toBe('https://app.test/upload?expires=2')
            expect(element(0).getAttribute('src')).toBe('https://app.test/other?expires=1')
            expect(attrsIn(view.state.doc)[1].src).toBe('https://app.test/upload?expires=1')
        })

        it('is not asked about again when the fresh address does not load either', async () => {
            open(picture('upload'))
            await fails(element())

            const set = vi.spyOn(element(), 'setAttribute')

            // Setting it again would load it again, fail again, and never end.
            await fails(element())

            expect(ask).toHaveBeenCalledTimes(1)
            expect(set).not.toHaveBeenCalled()
        })

        it('is replaced for everybody when it turns out to have been stored', async () => {
            ask = vi.fn(async () => ({ id: 'stored', src: 'https://app.test/stored.png' }))
            open(picture('upload'))
            await fails(element())

            expect(attrsIn(view.state.doc)).toEqual([{ id: 'stored', src: 'https://app.test/stored.png', alt: null }])
        })

        it('is only shown, not replaced, to somebody who may not write', async () => {
            ask = vi.fn(async () => ({ id: 'stored', src: 'https://app.test/stored.png' }))
            open(picture('upload'))
            editor.isEditable = false
            await fails(element())

            expect(attrsIn(view.state.doc)[0].id).toBe('upload')
            expect(element().getAttribute('src')).toBe('https://app.test/stored.png')
        })

        it('is left alone where it has no id, or the page is gone when the answer comes', async () => {
            open(pictures.node('image', { src: 'https://elsewhere.test/a.png' }), picture('upload'))
            await fails(view.dom.querySelector('img[src^="https://elsewhere.test"]'))

            expect(ask).not.toHaveBeenCalled()

            const img = element()

            img.dispatchEvent(new Event('error'))
            editor.isDestroyed = true
            await new Promise((resolve) => setTimeout(resolve))

            expect(img.getAttribute('src')).toBe('https://app.test/upload?expires=1')
        })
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
