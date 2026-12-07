/*
 * Letting the text run beside a picture.
 *
 * A GLOBAL attribute on the image node rather than a replacement for it, exactly as the
 * rotation is and for the reasons written there: replacing the node would mean reproducing
 * Filament's own image extension, its resize node view and its attachment id handling.
 *
 * The side travels inside the inline `style`, because Filament's sanitiser keeps `style`
 * and drops anything not on its short allow list. Nothing validates CSS on the way, so the
 * side is whitelisted to two words before it is written.
 *
 * What actually floats in the editor is not this element. Filament draws an image through
 * a resize node view, which puts the picture in a wrapper and the wrapper in a container,
 * and a float on a picture inside a block wrapper moves nothing. The stylesheet floats the
 * container instead, keyed on the `data-float` that `floatPlugin()` puts on it - see
 * `[data-resize-container][data-float='left']`.
 */

const PLACEMENTS = ['left', 'center', 'right']

const normalise = (value) => {
    const placement = typeof value === 'string' ? value.trim().toLowerCase() : null

    return PLACEMENTS.includes(placement) ? placement : null
}

/*
 * Where a transaction changed its document, as ranges of the document it produced.
 *
 * Read from each step's own map, moved through every step after it. A step that changes an
 * attribute or a mark moves nothing, so its map is empty - and an attribute step is one way a
 * float changes - so such a step is read by the position it names instead. A step that names
 * none comes back as `null`, and the whole document is read again.
 */
export function touchedRanges(tr) {
    const ranges = []

    for (let index = 0; index < tr.steps.length; index++) {
        const step = tr.steps[index]
        const after = tr.mapping.slice(index + 1)
        let moved = false

        step.getMap().forEach((_oldStart, _oldEnd, newStart, newEnd) => {
            moved = true
            ranges.push([after.map(newStart, -1), after.map(newEnd, 1)])
        })

        if (moved) {
            continue
        }

        const from = Number.isInteger(step.pos) ? step.pos : step.from
        const to = Number.isInteger(step.pos) ? step.pos + 1 : step.to

        if (!Number.isInteger(from) || !Number.isInteger(to)) {
            return null
        }

        ranges.push([after.map(from, -1), after.map(to, 1)])
    }

    return ranges
}

/*
 * Tells the stylesheet which way each picture in the document is placed: `data-float` on
 * the box the editor lays out, `left`, `right` or `center`, and nothing on a picture in the
 * ordinary flow.
 *
 * A node decoration rather than an attribute the node view writes. The node view is TipTap's
 * and nothing here replaces it - and ProseMirror applies a decoration's attributes itself,
 * while it draws, with its DOM observer switched off. An attribute this package wrote into
 * the editable DOM on its own would be a mutation ProseMirror reads back, and every read
 * makes the browser work out the page's styles; see `image-resize.js`.
 *
 * Never stored: a decoration is part of the view and not of the document, so neither the
 * markup a save writes nor the clipboard ever sees it, and the sanitiser never has to.
 *
 * Only what an edit touched is read again. A keystroke is a range one character wide, and
 * walking the whole document for each would cost a long document on every one of them.
 */
export function floatPlugin({ Plugin, PluginKey, Decoration, DecorationSet }) {
    const key = new PluginKey('arteImageFloat')

    // The pictures lying wholly inside the range. A picture a range only grazes is left to
    // the range that covers it, so that what `stale()` takes away and this puts back are
    // always the same pictures.
    const decorationsBetween = (doc, from, to) => {
        const found = []

        doc.nodesBetween(from, to, (node, pos) => {
            if (node.type.name !== 'image' || pos < from || pos + node.nodeSize > to) {
                return true
            }

            const placement = normalise(node.attrs.float)

            if (placement) {
                found.push(Decoration.node(pos, pos + node.nodeSize, { 'data-float': placement }))
            }

            return false
        })

        return found
    }

    const everywhere = (doc) => DecorationSet.create(doc, decorationsBetween(doc, 0, doc.content.size))

    const stale = (decorations, from, to) =>
        decorations.find(from, to).filter((decoration) => decoration.from >= from && decoration.to <= to)

    return new Plugin({
        key,
        state: {
            init: (_config, state) => everywhere(state.doc),

            apply(tr, decorations, _oldState, state) {
                if (!tr.docChanged) {
                    return decorations
                }

                const ranges = touchedRanges(tr)

                if (ranges === null) {
                    return everywhere(state.doc)
                }

                let next = decorations.map(tr.mapping, state.doc)

                for (const [from, to] of ranges) {
                    const old = stale(next, from, to)

                    if (old.length > 0) {
                        next = next.remove(old)
                    }

                    const fresh = decorationsBetween(state.doc, from, to)

                    if (fresh.length > 0) {
                        next = next.add(state.doc, fresh)
                    }
                }

                return next
            },
        },
        props: {
            decorations: (state) => key.getState(state),
        },
    })
}

export default () => {
    const tiptap = window.FilamentRichEditor?.tiptap?.core

    if (!tiptap) {
        console.error(
            'The advanced rich editor image float needs window.FilamentRichEditor.tiptap, which Filament did not expose.',
        )

        return null
    }

    const { Extension } = tiptap

    // The image has to stay selected after a side is chosen, and re-selecting it needs the
    // class the selection is made of. Missing only on a build that does not expose
    // ProseMirror's own state module, where the float still works and the toolbar blinks.
    const NodeSelection = window.FilamentRichEditor?.tiptap?.pmState?.NodeSelection ?? null

    const pmState = window.FilamentRichEditor?.tiptap?.pmState
    const pmView = window.FilamentRichEditor?.tiptap?.pmView

    /*
     * The placement and nothing else. The gap beside a floated picture is written by the
     * PHP half, and only by it: what a save stores is rendered from the document in PHP,
     * not from this DOM, so a second copy of the margins here would reach nobody. Inside
     * the editor the gap comes from the stylesheet, which reads the same configured value
     * off a custom property on the field.
     */
    const styleFor = (placement) => {
        if (!placement) {
            return {}
        }

        return {
            style:
                placement === 'center'
                    ? 'display: block; margin-inline: auto'
                    : `float: ${placement}`,
        }
    }

    return Extension.create({
        name: 'arteImageFloat',

        addGlobalAttributes() {
            return [
                {
                    types: ['image'],
                    attributes: {
                        float: {
                            default: null,

                            parseHTML: (element) => {
                                const style = element.getAttribute('style') ?? ''
                                const match = /(?:^|[;\s])float\s*:\s*(left|right)/i.exec(style)

                                if (match) {
                                    return normalise(match[1])
                                }

                                // The automatic margin is what centres the picture, so it
                                // is what says it was centred.
                                return /(?:^|[;\s])margin-inline\s*:\s*auto/i.test(style) ? 'center' : null
                            },

                            renderHTML: (attributes) => styleFor(normalise(attributes.float)),
                        },
                    },
                },
            ]
        },

        // Without ProseMirror's own modules the pictures are still placed in what a save
        // stores, and the editor shows them in the ordinary flow.
        addProseMirrorPlugins() {
            if (!pmState?.Plugin || !pmView?.Decoration) {
                return []
            }

            return [
                floatPlugin({
                    Plugin: pmState.Plugin,
                    PluginKey: pmState.PluginKey,
                    Decoration: pmView.Decoration,
                    DecorationSet: pmView.DecorationSet,
                }),
            ]
        },

        addCommands() {
            return {
                /*
                 * Reads the side off the node at the selection rather than through
                 * `getAttributes()`, and writes it with `setNodeMarkup` rather than
                 * `updateAttributes`. Both matter for the same reason the rotation gives:
                 * focusing the editor collapses the node selection a click on an image
                 * produced, and once it is a caret the attribute lookup comes back empty.
                 *
                 * Choosing the placement an image already has takes it off, back to the
                 * ordinary flow. That is the idiom the callouts already use - the button
                 * that put something there is the one that takes it away - and it means
                 * three buttons cover four states.
                 */
                setImageFloat:
                    (placement) =>
                    ({ state, tr, dispatch }) => {
                        const position = state.selection.from
                        const node = state.doc.nodeAt(position)

                        if (node?.type.name !== 'image') {
                            return false
                        }

                        const wanted = normalise(placement)
                        const current = normalise(node.attrs.float)

                        if (dispatch) {
                            tr.setNodeMarkup(position, undefined, {
                                ...node.attrs,
                                float: current === wanted ? null : wanted,
                            })

                            /*
                             * `setNodeMarkup` writes a new node over the old one, and the
                             * selection that survives is a caret beside it rather than a
                             * selection OF it - which takes the floating toolbar away,
                             * along with the button that was just pressed.
                             */
                            if (NodeSelection?.isSelectable(tr.doc.nodeAt(position))) {
                                tr.setSelection(NodeSelection.create(tr.doc, position))
                            }

                            dispatch(tr)
                        }

                        return true
                    },
            }
        },
    })
}
