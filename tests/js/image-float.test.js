import { DOMSerializer, Schema } from 'prosemirror-model'
import { EditorState, Plugin, PluginKey } from 'prosemirror-state'
import { Decoration, DecorationSet, EditorView } from 'prosemirror-view'
import { afterEach, describe, expect, it } from 'vitest'
import imageFloatExtension, { floatPlugin, touchedRanges } from '../../resources/js/image-float.js'

/**
 * Which box the stylesheet floats, inside the editor.
 *
 * The stylesheet used to find it with `:has(> [data-resize-wrapper] img[style*='float: left'])`,
 * which put every inline style written anywhere on the page - a sortable list dragged, a
 * tooltip placed - through the browser's `:has()` invalidation. So the box now carries the
 * placement itself, as `data-float`, and these tests hold that attribute to the document:
 * there whenever a picture is placed, gone when it is not, and never in what a save stores.
 *
 * Run in a real ProseMirror view. The node view stands in for TipTap's resizable one, which
 * draws the same three elements: a container, a wrapper, the picture.
 */

const schema = new Schema({
    nodes: {
        doc: { content: 'block+' },
        paragraph: { group: 'block', content: 'inline*', toDOM: () => ['p', 0] },
        blockquote: { group: 'block', content: 'block+', toDOM: () => ['blockquote', 0] },
        text: { group: 'inline' },
        image: {
            group: 'inline',
            inline: true,
            atom: true,
            attrs: { src: { default: null }, float: { default: null } },
            toDOM: (node) => [
                'img',
                {
                    src: node.attrs.src,
                    style: node.attrs.float ? `float: ${node.attrs.float}` : null,
                },
            ],
        },
    },
})

const resizableImage = (node) => {
    const container = document.createElement('div')
    const wrapper = document.createElement('div')
    const image = document.createElement('img')

    container.dataset.resizeContainer = ''
    wrapper.dataset.resizeWrapper = ''
    image.src = node.attrs.src
    wrapper.appendChild(image)
    container.appendChild(wrapper)

    return {
        dom: container,
        update: (updated) => updated.type === node.type,
    }
}

const image = (src, float = null) => schema.nodes.image.create({ src, float })
const paragraph = (...content) =>
    schema.nodes.paragraph.create(null, content.map((part) => (typeof part === 'string' ? schema.text(part) : part)))

let view = null

const mountView = (...blocks) => {
    view = new EditorView(document.createElement('div'), {
        state: EditorState.create({
            doc: schema.nodes.doc.create(null, blocks),
            plugins: [floatPlugin({ Plugin, PluginKey, Decoration, DecorationSet })],
        }),
        nodeViews: { image: resizableImage },
    })

    return view
}

const placements = () =>
    [...view.dom.querySelectorAll('[data-resize-container]')].map((container) => [
        container.querySelector('img').getAttribute('src'),
        container.getAttribute('data-float'),
    ])

const positionOf = (src) => {
    let found = null

    view.state.doc.descendants((node, pos) => {
        if (node.type.name === 'image' && node.attrs.src === src) {
            found = pos
        }
    })

    return found
}

const place = (src, float) => {
    const pos = positionOf(src)

    view.dispatch(view.state.tr.setNodeMarkup(pos, undefined, { ...view.state.doc.nodeAt(pos).attrs, float }))
}

afterEach(() => {
    view?.destroy()
    view = null
})

describe('the placement on the box the editor lays out', () => {
    it('marks every placed picture as the editor opens, and leaves the others alone', () => {
        mountView(
            paragraph(image('a.png', 'left'), 'Text'),
            paragraph(image('b.png')),
            schema.nodes.blockquote.create(null, [paragraph('Quote ', image('c.png', 'center'))]),
            paragraph(image('d.png', 'right')),
        )

        expect(placements()).toEqual([
            ['a.png', 'left'],
            ['b.png', null],
            ['c.png', 'center'],
            ['d.png', 'right'],
        ])
    })

    it('follows a picture from one side to the other, to the middle and back into the flow', () => {
        mountView(paragraph(image('a.png'), 'Text'))

        place('a.png', 'left')
        expect(placements()).toEqual([['a.png', 'left']])

        place('a.png', 'right')
        expect(placements()).toEqual([['a.png', 'right']])

        place('a.png', 'center')
        expect(placements()).toEqual([['a.png', 'center']])

        place('a.png', null)
        expect(placements()).toEqual([['a.png', null]])
    })

    it('follows an attribute step, which moves nothing and so has no range of its own', () => {
        mountView(paragraph('Text ', image('a.png')))

        view.dispatch(view.state.tr.setNodeAttribute(positionOf('a.png'), 'float', 'right'))

        expect(placements()).toEqual([['a.png', 'right']])
    })

    it('keeps the mark on a picture while text is typed and deleted before it', () => {
        mountView(paragraph('Text ', image('a.png', 'left')), paragraph(image('b.png', 'right')))

        view.dispatch(view.state.tr.insertText('More ', 1))
        view.dispatch(view.state.tr.insertText('And a new paragraph', view.state.doc.content.size))
        view.dispatch(view.state.tr.delete(1, 3))

        expect(placements()).toEqual([
            ['a.png', 'left'],
            ['b.png', 'right'],
        ])
    })

    it('marks a placed picture that is pasted in, and forgets one that is deleted', () => {
        mountView(paragraph('Text ', image('a.png', 'left')))

        view.dispatch(view.state.tr.insert(1, image('b.png', 'center')))
        expect(placements()).toEqual([
            ['b.png', 'center'],
            ['a.png', 'left'],
        ])

        const pos = positionOf('a.png')
        view.dispatch(view.state.tr.delete(pos, pos + 1))
        expect(placements()).toEqual([['b.png', 'center']])
    })

    it('marks a picture moved by a step that also places it', () => {
        mountView(paragraph('Text ', image('a.png')))

        const pos = positionOf('a.png')
        view.dispatch(view.state.tr.replaceWith(pos, pos + 1, image('a.png', 'right')).insertText('Before ', 1))

        expect(placements()).toEqual([['a.png', 'right']])
    })

    it('writes nothing of it into what a save stores', () => {
        mountView(paragraph(image('a.png', 'left'), 'Text'))

        const stored = document.createElement('div')
        stored.appendChild(DOMSerializer.fromSchema(schema).serializeFragment(view.state.doc.content))

        expect(view.dom.querySelector('[data-float]')).not.toBeNull()
        expect(stored.innerHTML).not.toContain('data-float')
        expect(stored.innerHTML).toContain('float: left')
    })
})

describe('what an edit touched', () => {
    it('is the range each step wrote, moved through the steps after it', () => {
        mountView(paragraph('Text'))

        const tr = view.state.tr.insertText('ab', 2).insertText('c', 1)

        // `ab` lands at 2-4, and `c` in front of it pushes that to 3-5.
        expect(touchedRanges(tr)).toEqual([
            [3, 5],
            [1, 2],
        ])

        // Written right at the edge of an earlier range, the range grows rather than moves:
        // reading one character too many costs nothing, one too few misses a picture.
        expect(touchedRanges(view.state.tr.insertText('ab', 1).insertText('c', 1))).toEqual([
            [1, 4],
            [1, 2],
        ])
    })

    it('reads a step with no range by the position it names', () => {
        mountView(paragraph('Text ', image('a.png')))

        const tr = view.state.tr.setNodeAttribute(6, 'float', 'left')

        expect(touchedRanges(tr)).toEqual([[6, 7]])
    })

    it('gives up on a step that names no position, so the whole document is read again', () => {
        const step = { pos: undefined, getMap: () => ({ forEach: () => {} }) }

        expect(touchedRanges({ steps: [step], mapping: { slice: () => ({ map: (pos) => pos }) } })).toBeNull()
    })
})

describe('the extension', () => {
    afterEach(() => {
        delete window.FilamentRichEditor
    })

    const extensionWith = (tiptap) => {
        window.FilamentRichEditor = {
            tiptap: { core: { Extension: { create: (config) => config } }, ...tiptap },
        }

        return imageFloatExtension()
    }

    it('adds the plugin from the ProseMirror modules Filament exposes', () => {
        const extension = extensionWith({
            pmState: { Plugin, PluginKey },
            pmView: { Decoration, DecorationSet },
        })

        const plugins = extension.addProseMirrorPlugins()

        expect(plugins).toHaveLength(1)
        expect(plugins[0]).toBeInstanceOf(Plugin)
    })

    it('still places pictures without them, and draws them in the flow', () => {
        const extension = extensionWith({ pmState: { Plugin, PluginKey } })

        expect(extension.addProseMirrorPlugins()).toEqual([])
    })
})
