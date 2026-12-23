// Several people in one field at the same time, through Yjs and a Hocuspocus server.
//
// The editor starts exactly as every other one does, from the Livewire state, and nothing
// about it changes until the server has answered. Only then is the shared document bound to
// it, at runtime, with `editor.registerPlugin()`: if the shared document is empty this
// editor's content becomes its first version, and either way the editor shows the shared
// document from then on. A server that is down, slow or never there leaves an ordinary field
// that saves the way it always did.
//
// Built by `npm run build` into `resources/dist/js/collaboration.js`, with every import of
// TipTap or ProseMirror pointed at the copy Filament already runs - see
// `scripts/build-collaboration.mjs`.

import { HocuspocusProvider } from '@hocuspocus/provider'
import { redo, undo, yCursorPlugin, ySyncPlugin, ySyncPluginKey, yUndoPlugin, yUndoPluginKey } from '@tiptap/y-tiptap'
import * as Y from 'yjs'
import { announcer, dispatch, snapshot } from './events.js'
import { caretFor, describe, forgetOthers, peopleIn, renew, selectionFor } from './presence.js'
import { FIELD, seed } from './seed.js'
import { settingsOf, tokenSource } from './settings.js'
import { learnReplaceStep } from './transform-shim.js'
import { keepUploadsCurrent } from './uploads.js'

const NAME = 'arteCollaboration'

/** A plugin added this way goes first, before everything the editor was made with. */
const first = (plugin, plugins) => [plugin, ...plugins]

/**
 * A transaction the shared document made: somebody else's change arriving, the document being
 * bound, or an undo. Every hook in this package that refuses or adds to transactions lets these
 * through untouched - see `fromSharedDocument()` in the files that have one.
 */
export function fromSharedDocument(tr) {
    return tr.getMeta(ySyncPluginKey) !== undefined
}

/**
 * A transaction that replaces the whole document from outside it: TipTap's `setContent`,
 * which is what Filament runs when the Livewire state changes under the editor.
 */
export function replacesFromOutside(tr) {
    return tr.docChanged && tr.getMeta('preventUpdate') !== undefined && !fromSharedDocument(tr)
}

/**
 * Whether two selections, as `Selection.toJSON()` writes them, are the same one.
 */
export function sameSelection(a, b) {
    return a?.type === b?.type && a?.anchor === b?.anchor && (a?.head ?? null) === (b?.head ?? null)
}

/**
 * The Livewire component the field lives in, reached through Alpine - see `mention.js`.
 */
function wireFor(editor) {
    const element = editor.options.element

    if (!element || !window.Alpine) {
        return null
    }

    try {
        return window.Alpine.evaluate(element, '$wire') ?? null
    } catch {
        return null
    }
}

/**
 * Puts `adjust` in front of Filament's `setEditorSelection()` on this field's component - the
 * method every action's commands go through with the selection the server sent back - and
 * returns what takes it out again.
 *
 * The component rather than the `run-rich-editor-commands` event, because a listener cannot
 * count on being called before Filament's own: on the window both are at their target, and
 * browsers disagree about the order there. Where the method is not there - another Filament -
 * nothing is wrapped and actions work as they would without sharing.
 */
export function wrapSelectionSetter(editor, adjust) {
    let data

    try {
        data = window.Alpine?.$data(editor.options.element)
    } catch {
        return () => {}
    }

    const original = data?.setEditorSelection

    if (typeof original !== 'function') {
        return () => {}
    }

    const wrapped = function (selection) {
        return original.call(this, adjust(selection))
    }

    data.setEditorSelection = wrapped

    return () => {
        if (data.setEditorSelection === wrapped) {
            data.setEditorSelection = original
        }
    }
}

class Session {
    constructor(editor, settings, { Plugin, PluginKey }) {
        this.editor = editor
        this.settings = settings
        this.bound = false
        this.late = false
        this.trouble = false
        this.touched = false
        this.bar = null
        this.timer = null

        this.doc = new Y.Doc()
        this.fragment = this.doc.getXmlFragment(FIELD)

        // Whatever is typed before the server answers belongs to this screen only; if the
        // shared document already has content by then, it cannot be bound without losing it.
        this.onUpdate = () => {
            if (!this.bound && editor.isFocused) {
                this.touched = true
            }
        }

        editor.on('update', this.onUpdate)

        // A Filament action - a link, an image, anything with a modal - takes the selection
        // to the server when it opens and hands the same numbers back when it is done. Others
        // may have typed in between, which moves the text and not the numbers: the link
        // would land wherever their typing pushed the old position. The selection in the
        // editor has moved with the text, so where the numbers are still the ones this
        // screen last chose, they are swapped for where that selection is now.
        this.chosen = null

        // Only what this screen did counts as choosing: the carets of the others redraw
        // through transactions of their own that set nothing, and a change arriving from
        // them moves the selection without anybody here choosing anything.
        this.onTransaction = ({ transaction }) => {
            if ((transaction.docChanged || transaction.selectionSet) && !fromSharedDocument(transaction)) {
                this.chosen = editor.state.selection.toJSON()
            }
        }

        editor.on('transaction', this.onTransaction)

        this.unwrap = wrapSelectionSetter(editor, (selection) => this.mapped(selection))

        this.leaveUploads = keepUploadsCurrent({
            editor,
            document: settings.document,
            isBound: () => this.bound,
            ask: (id) => wireFor(editor)?.callSchemaComponentMethod(settings.key, 'getSharedAttachmentForJs', { id }),
        })

        this.guard = new Plugin({
            key: new PluginKey(`${NAME}Guard`),

            // A state the server sent - the echo of a save, a value set from another field -
            // would replace everybody's document with this person's, typing included that has
            // not reached the server yet. While the document is shared it is the document; the
            // form's state follows it, not the other way round.
            filterTransaction: (tr) => !(this.bound && replacesFromOutside(tr)),

            props: {
                handleDOMEvents: {
                    // The browser's own undo - the Edit menu, a shake on a phone - which
                    // Filament's history used to answer and nothing does once it is gone.
                    beforeinput: (_view, event) => {
                        const command = { historyUndo: 'undo', historyRedo: 'redo' }[event.inputType]

                        if (!this.bound || !command) {
                            return false
                        }

                        event.preventDefault()
                        editor.commands[command]()

                        return true
                    },
                },
            },
        })

        this.provider = new HocuspocusProvider({
            url: settings.url,
            name: settings.document,
            document: this.doc,
            token: tokenSource(settings, () => wireFor(editor)),
        })

        this.provider.setAwarenessField('user', settings.user)

        this.announcer = announcer(
            () => snapshot({ ...this.state(), synced: this.provider.synced }),
            (state) => dispatch(editor.view.dom, { document: settings.document, ...state }),
        )

        this.provider.on('synced', () => {
            this.bind()

            // Bound already when this is a reconnect, and then this is the moment the list
            // of who else is here means something again - for this screen and for the others.
            if (this.provider.awareness) {
                renew(this.provider.awareness)
            }

            this.announcer.soon()
        })
        this.provider.on('status', ({ status }) => this.status(status))
        this.provider.on('authenticationFailed', () => this.fail())
        this.provider.awareness?.on('change', () => this.render())

        this.wait()
    }

    /** The selection an action brought back from the server, where it is now. */
    mapped(selection) {
        if (!this.bound || this.editor.isDestroyed || !sameSelection(selection, this.chosen)) {
            return selection
        }

        return this.editor.state.selection.toJSON()
    }

    bind() {
        const editor = this.editor

        if (this.bound || this.late || editor.isDestroyed) {
            return
        }

        if (this.fragment.length > 0 && this.touched) {
            this.late = true
            this.provider.destroy()
            editor.view.dom.dataset.collaboration = 'late'
            this.render()

            return
        }

        learnReplaceStep(editor.state.doc)

        if (this.fragment.length === 0) {
            seed(this.doc, editor.schema, editor.getJSON())
        }

        // Filament's history knows nothing about other people: undoing there would take
        // back their typing along with this person's. The shared one only takes back what
        // was done on this screen - see `addCommands()`.
        editor.unregisterPlugin('history')

        this.bound = true

        editor.registerPlugin(this.guard, first)
        editor.registerPlugin(ySyncPlugin(this.fragment))
        editor.registerPlugin(
            yCursorPlugin(this.provider.awareness, {
                cursorBuilder: caretFor,
                selectionBuilder: selectionFor,
            }),
        )
        editor.registerPlugin(yUndoPlugin())

        editor.off('update', this.onUpdate)

        this.settle()
    }

    status(status) {
        if (this.editor.isDestroyed) {
            return
        }

        this.editor.view.dom.dataset.collaboration = status

        if (status === 'connected' && this.bound) {
            this.settle()
        } else if (status !== 'connected') {
            if (this.provider.awareness) {
                forgetOthers(this.provider.awareness)
            }

            this.wait()
        }
    }

    fail() {
        clearTimeout(this.timer)
        this.trouble = true
        this.render()
    }

    /** Trouble is only trouble once it has lasted: a reconnect that takes a second is not news. */
    wait() {
        if (this.timer !== null || this.trouble) {
            return
        }

        this.timer = setTimeout(() => {
            this.timer = null
            this.trouble = true
            this.render()
        }, this.settings.patience)
    }

    settle() {
        clearTimeout(this.timer)
        this.timer = null
        this.trouble = false
        this.render()
    }

    /** Where the field stands and who else is there, for the bar and for the page around it. */
    state() {
        return {
            bound: this.bound,
            late: this.late,
            trouble: this.trouble,
            people: this.provider.awareness ? peopleIn(this.provider.awareness) : [],
        }
    }

    render() {
        if (this.editor.isDestroyed) {
            return
        }

        this.announcer.soon()

        const message = describe(this.state(), this.settings.labels)

        if (message === null) {
            this.bar?.remove()
            this.bar = null

            return
        }

        if (this.bar === null) {
            this.bar = document.createElement('div')
            this.bar.className = 'fi-arte-collaboration-bar'
            this.bar.setAttribute('role', 'status')

            // Between the toolbar and the document, where the draft bar goes - see
            // `autosave.js` for why that is the one place that is the full width of the field.
            const main = this.editor.view.dom.closest('.fi-fo-rich-editor')?.querySelector('.fi-fo-rich-editor-main')

            if (main) {
                main.before(this.bar)
            } else {
                this.editor.view.dom.parentElement?.insertBefore(this.bar, this.editor.view.dom)
            }
        }

        this.bar.dataset.tone = message.tone

        const text = document.createElement('span')

        text.className = 'fi-arte-collaboration-message'
        text.textContent = message.text

        const people = (message.people ?? []).map(({ name, color }) => {
            const person = document.createElement('span')

            person.className = 'fi-arte-collaboration-person'
            person.style.setProperty('--fi-arte-collaboration-color', color)
            person.textContent = name

            return person
        })

        this.bar.replaceChildren(text, ...people)
    }

    destroy() {
        clearTimeout(this.timer)
        this.announcer.stop()
        this.editor.off('update', this.onUpdate)
        this.editor.off('transaction', this.onTransaction)
        this.unwrap()
        this.leaveUploads()
        this.provider.destroy()
        this.doc.destroy()
        this.bar?.remove()
    }
}

export default () => {
    const { Extension, getExtensionField } = window.FilamentRichEditor.tiptap.core
    const { Plugin, PluginKey } = window.FilamentRichEditor.tiptap.pmState

    /**
     * Filament's own `undo` or `redo`, for the time before the document is bound and for a
     * field whose server never answered.
     */
    const historyCommand = (editor, name) => {
        const extension = editor.extensionManager.extensions.find((candidate) => candidate.name === 'undoRedo')

        if (!extension) {
            return null
        }

        const addCommands = getExtensionField(extension, 'addCommands', {
            name: extension.name,
            options: extension.options,
            storage: editor.storage?.[extension.name],
            editor,
            type: null,
        })

        return addCommands?.()?.[name] ?? null
    }

    /**
     * The shared `undo` or `redo`: only what was done on this screen, mapped through everything
     * the others did since.
     *
     * The change reaches the editor as a transaction of its own, made by y-tiptap, so the one
     * TipTap was building for this command is not sent - sending it as well would apply a
     * transaction made for a document that no longer exists.
     */
    const sharedCommand = (name) => ({ tr, state, dispatch }) => {
        tr.setMeta('preventDispatch', true)

        const manager = yUndoPluginKey.getState(state)?.undoManager
        const stack = name === 'undo' ? manager?.undoStack : manager?.redoStack

        if (!stack?.length) {
            return false
        }

        if (!dispatch) {
            return true
        }

        return (name === 'undo' ? undo : redo)(state) ?? false
    }

    return Extension.create({
        name: NAME,

        // Below Filament's history, so the `undo` and `redo` here are the ones the editor
        // keeps: of two extensions with the same command the later one wins, and a lower
        // priority comes later. Its keyboard shortcuts and the toolbar's buttons both run
        // the command, so they follow without being touched.
        priority: 50,

        addStorage() {
            return { session: null }
        },

        addCommands() {
            const editor = this.editor
            const storage = this.storage

            const command = (name) => () => (props) => {
                if (storage.session?.bound) {
                    return sharedCommand(name)(props)
                }

                return historyCommand(editor, name)?.()(props) ?? false
            }

            return {
                undo: command('undo'),
                redo: command('redo'),
            }
        },

        onCreate() {
            const settings = settingsOf(this.editor.options.element)

            if (settings === null) {
                return
            }

            this.storage.session = new Session(this.editor, settings, { Plugin, PluginKey })
        },

        onDestroy() {
            this.storage.session?.destroy()
            this.storage.session = null
        },
    })
}
