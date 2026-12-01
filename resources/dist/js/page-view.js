/**
 * The page view: a bar over the sheet with its format, the page the caret is on, smaller, the
 * size it is at, larger, and fit to the width - and the sheets themselves, one after another
 * the way Word lays them out.
 *
 * Filament loads this verbatim through a dynamic `import()`, so there are no `import`
 * statements here and TipTap is read from the global the editor publishes. See
 * `task-list.js` for the whole reasoning.
 *
 * The sheet itself is the stylesheet's, from what the field writes on its wrapper; this only
 * sets how large it is drawn. CSS `zoom` rather than a transform: a scaled box keeps its old
 * size in the layout and leaves the space around it empty, a zoomed one takes the size it is
 * drawn at. A picture's resize handles still measure the pointer in screen pixels - see
 * `effectiveZoom()` and `image-resize.js`, which divides them back.
 *
 * Where it starts: the width that fits, and never larger than the sheet itself - the desk
 * does not scroll unless somebody zooms in past it, because a box that scrolls clips the
 * toolbars inside it. A size somebody chose is remembered in the browser, for every field.
 */

export const NAME = 'artePageView'

/**
 * The strip of desk between two sheets, in `rem` - the height a page break draws too.
 */
export const STRIP_REM = 1.25

/**
 * How far a block may run past the end of its page before it is moved to the next one, in
 * pixels: what rounding leaves over, and no more.
 */
const TOLERANCE = 0.5

/**
 * The sizes the buttons step through.
 */
export const STEPS = [0.5, 0.67, 0.75, 0.9, 1, 1.1, 1.25, 1.5, 1.75, 2]

export const STORAGE_KEY = 'filament-advanced-rich-editor.page-zoom'

const PIXELS_PER_MILLIMETRE = 96 / 25.4

const MINIMUM = 0.25

const MAXIMUM = 2

/**
 * What the field handed over: the sheet and its margins in millimetres, and the words on the
 * bar. Null where there is no width to read - the field then simply has no zoom; a height of
 * null where there is none, and the sheet is then not cut into pages.
 */
export function settingsOf(element) {
    try {
        const settings = JSON.parse(element?.dataset?.artePage ?? 'null')
        const width = Number(settings?.width)
        const height = Number(settings?.height)

        if (!Number.isFinite(width) || width <= 0) {
            return null
        }

        const margins = Array.isArray(settings.margins) && settings.margins.length === 4 ? settings.margins.map((margin) => Math.max(0, Number(margin) || 0)) : [0, 0, 0, 0]

        return {
            width,
            height: Number.isFinite(height) && height > margins[0] + margins[2] ? height : null,
            margins,
            labels: { ...(settings.labels ?? {}) },
        }
    } catch {
        return null
    }
}

/**
 * Where the sheets end, from the blocks as they stand without any gaps between them.
 *
 * Each block is measured - its height and its margins - and laid out again on paper: blocks
 * follow each other with their margins collapsed, the way the browser sets them, and a block
 * that would run past the end of its page goes to the top of the next one, its own top
 * margin dropped there, as a word processor drops the space above a paragraph at the top of
 * a page. Only the first block on a page stays where it is whatever its size, so a block
 * taller than a page stretches that page rather than moving on forever.
 *
 * A page break the author set ends its page where it stands: the rest of the page is filled,
 * and the break itself is drawn as the strip between two sheets by the stylesheet. A block
 * that keeps with the next one - a heading - goes over with it rather than being left alone
 * at the foot of a page, as long as the two fit on a page together.
 *
 * What comes back are the gaps to put in front of the blocks that start a page - how tall
 * each is, and where in it the strip of desk is, or null for the white that only fills a page
 * up to a break - and how many pages there are. All of it in the units the blocks were
 * measured in, with the sheet's content height and margins given in the same.
 */
export function paginate(blocks, sheet) {
    const gaps = []
    let pages = 1
    let end = sheet.content
    let previous = null
    let first = true

    blocks.forEach((block, index) => {
        let top = previous ? previous.bottom + Math.max(previous.marginBottom, block.marginTop) : block.marginTop
        const after = previous ? previous.bottom + previous.marginBottom : 0

        if (block.pageBreak) {
            const fill = end - after

            if (fill > TOLERANCE) {
                gaps.push({ index, height: round(fill), strip: null })
                top = end + block.marginTop
            }

            const bottom = top + block.height

            end = bottom + block.marginBottom + sheet.content
            pages++
            previous = { bottom, marginBottom: block.marginBottom }
            first = true

            return
        }

        if (!first && (top + block.height > end + TOLERANCE || strandedAbove(blocks[index + 1], top + block.height, block, end, sheet))) {
            const next = end + sheet.marginBottom + sheet.strip + sheet.marginTop

            gaps.push({ index, height: round(next - after - block.marginTop), strip: round(end + sheet.marginBottom - after) })

            top = next
            end = next + sheet.content
            pages++
        }

        const bottom = top + block.height

        end = Math.max(end, bottom)
        previous = { bottom, marginBottom: block.marginBottom }
        first = false
    })

    return { gaps, pages }
}

const round = (value) => Math.round(value * 100) / 100

/**
 * Whether a block that keeps with the next would stand at the foot of its page with the next
 * block over on the following one - and both would fit on that one, so moving makes it better.
 */
function strandedAbove(next, bottom, block, end, sheet) {
    if (!block.keepWithNext || !next || next.pageBreak) {
        return false
    }

    const together = block.height + Math.max(block.marginBottom, next.marginTop) + next.height

    return bottom + Math.max(block.marginBottom, next.marginTop) + next.height > end + TOLERANCE && together <= sheet.content
}

/**
 * The page a position is on: one more than the sheets that end before it, whether a gap or a
 * page break ends them.
 */
export function pageAt(position, ends) {
    return 1 + ends.filter((end) => end < position).length
}

/**
 * The next size from the one it is at, up or down, among the steps - from a size between two
 * of them, the nearer one in that direction.
 */
export function stepFrom(zoom, direction) {
    if (direction > 0) {
        return STEPS.find((step) => step > zoom + 0.001) ?? STEPS[STEPS.length - 1]
    }

    return [...STEPS].reverse().find((step) => step < zoom - 0.001) ?? STEPS[0]
}

/**
 * The size at which a sheet this wide fills the room there is.
 */
export function fitZoom(available, widthInMillimetres) {
    const sheet = widthInMillimetres * PIXELS_PER_MILLIMETRE

    if (!(available > 0) || !(sheet > 0)) {
        return 1
    }

    return Math.min(MAXIMUM, Math.max(MINIMUM, Math.floor((available / sheet) * 100) / 100))
}

/**
 * The size a mode stands for: `auto` is the width that fits but never larger than the sheet,
 * `fit` the width that fits, and a number itself.
 */
export function zoomFor(mode, available, widthInMillimetres) {
    if (mode === 'fit') {
        return fitZoom(available, widthInMillimetres)
    }

    if (typeof mode === 'number') {
        return Math.min(MAXIMUM, Math.max(MINIMUM, mode))
    }

    return Math.min(1, fitZoom(available, widthInMillimetres))
}

/**
 * The mode remembered in this browser, or `auto`. Storage can be missing or refuse to be
 * read, in a private window or a sandbox, and the zoom then simply starts fresh.
 */
export function readMode(storage) {
    try {
        const value = storage?.getItem(STORAGE_KEY)

        if (value === 'fit' || value === 'auto') {
            return value
        }

        const number = Number.parseFloat(value)

        return Number.isFinite(number) && number >= MINIMUM && number <= MAXIMUM ? number : 'auto'
    } catch {
        return 'auto'
    }
}

export function writeMode(storage, mode) {
    try {
        storage?.setItem(STORAGE_KEY, String(mode))
    } catch {
        // Nothing to do: the next page starts at the width that fits.
    }
}

export function percent(zoom) {
    return `${Math.round(zoom * 100)}%`
}

/**
 * How much larger an element is drawn than it is laid out: every `zoom` on the way up
 * multiplied together, as the browser does.
 */
export function effectiveZoom(element, style = (node) => window.getComputedStyle(node)) {
    let zoom = 1

    for (let node = element; node && node.nodeType === 1; node = node.parentElement) {
        const own = Number.parseFloat(style(node)?.zoom)

        if (Number.isFinite(own) && own > 0) {
            zoom *= own
        }
    }

    return zoom
}

export default () => {
    const tiptap = window.FilamentRichEditor?.tiptap?.core

    const pmState = window.FilamentRichEditor?.tiptap?.pmState
    const pmView = window.FilamentRichEditor?.tiptap?.pmView

    if (!tiptap || !pmState || !pmView) {
        console.error(
            'The advanced rich editor page view needs window.FilamentRichEditor.tiptap, which Filament did not expose.',
        )

        return null
    }

    const { Plugin, PluginKey } = pmState
    const { Decoration, DecorationSet } = pmView
    const key = new PluginKey('artePageSheets')

    /**
     * One gap: the white that finishes a page, and where it has one the strip of desk and the
     * top margin of the next page. Not part of the document - nothing of it is saved.
     */
    const drawGap = ({ height, strip, stripHeight }) => {
        const gap = document.createElement('div')

        gap.className = 'fi-arte-page-gap'
        gap.contentEditable = 'false'
        gap.setAttribute('aria-hidden', 'true')
        gap.style.height = `${height}px`

        if (strip !== null) {
            const desk = document.createElement('div')

            desk.className = 'fi-arte-page-gap-strip'
            desk.style.top = `${strip}px`
            desk.style.height = `${stripHeight}px`
            gap.append(desk)
        }

        return gap
    }

    const decorate = (doc, gaps) =>
        DecorationSet.create(
            doc,
            gaps.map((gap) =>
                Decoration.widget(gap.pos, () => drawGap(gap), {
                    side: -1,
                    ignoreSelection: true,
                    // The size is in the key, so a gap that has to grow is drawn anew rather
                    // than kept at the height it had.
                    key: `arte-page-gap:${gap.height}:${gap.strip}`,
                }),
            ),
        )

    return tiptap.Extension.create({
        name: NAME,

        addStorage() {
            return { teardown: null, position: null, labels: {} }
        },

        addProseMirrorPlugins() {
            const settings = settingsOf(this.editor.options.element)
            const storage = this.storage
            const desk = this.editor.options.element

            if (!settings?.height || typeof document === 'undefined') {
                return []
            }

            const millimetres = (value) => value * PIXELS_PER_MILLIMETRE

            /**
             * Every top-level block as `paginate()` reads it, in the sheet's own pixels: the
             * height it is drawn at, divided by how much larger than the sheet's own width the
             * sheet is drawn - the zoom, and nothing else. Drawn sizes rather than
             * `offsetHeight`, which rounds to a whole pixel, and a page of forty paragraphs
             * would end twenty pixels off.
             */
            const measure = (view) => {
                const drawn = view.dom.getBoundingClientRect().width
                const scale = drawn > 0 ? drawn / millimetres(settings.width) : 1
                const blocks = []
                const positions = []

                view.state.doc.forEach((node, offset) => {
                    const element = view.nodeDOM(offset)

                    if (!(element instanceof HTMLElement)) {
                        return
                    }

                    const style = window.getComputedStyle(element)

                    blocks.push({
                        height: element.getBoundingClientRect().height / scale,
                        marginTop: Number.parseFloat(style.marginTop) || 0,
                        marginBottom: Number.parseFloat(style.marginBottom) || 0,
                        pageBreak: node.type.name === 'pageBreak',
                        keepWithNext: node.type.name === 'heading',
                    })
                    positions.push(offset)
                })

                const [top, , bottom] = settings.margins
                const rem = Number.parseFloat(window.getComputedStyle(document.documentElement).fontSize) || 16
                const stripHeight = STRIP_REM * rem
                const { gaps, pages } = paginate(blocks, {
                    content: millimetres(settings.height - top - bottom),
                    marginTop: millimetres(top),
                    marginBottom: millimetres(bottom),
                    strip: stripHeight,
                })

                return {
                    pages,
                    gaps: gaps.map((gap) => ({ ...gap, pos: positions[gap.index], stripHeight })),
                }
            }

            const same = (one, two) =>
                one.length === two.length && one.every((gap, index) => gap.pos === two[index].pos && gap.height === two[index].height && gap.strip === two[index].strip)

            /**
             * Where each page ends, for the page the caret is on: every gap that draws a
             * strip, and every page break.
             */
            const ends = (state) => {
                const found = []

                key.getState(state)
                    ?.decorations.find()
                    .forEach((decoration) => {
                        if (decoration.spec.key?.endsWith(':null') === false) {
                            found.push(decoration.from)
                        }
                    })

                state.doc.forEach((node, offset) => {
                    if (node.type.name === 'pageBreak') {
                        found.push(offset + node.nodeSize)
                    }
                })

                return found
            }

            const label = (state) => {
                const element = storage.position
                const pages = key.getState(state)?.pages ?? 1

                if (!element) {
                    return
                }

                const template = storage.labels.page ?? ''
                const page = Math.min(pages, pageAt(state.selection.from, ends(state)))

                element.textContent = template.replace(':page', String(page)).replace(':pages', String(pages))
            }

            return [
                new Plugin({
                    key,

                    state: {
                        init: () => ({ gaps: [], pages: 1, decorations: DecorationSet.empty }),

                        apply: (tr, value, _oldState, newState) => {
                            const next = tr.getMeta(key)

                            if (next) {
                                return { gaps: next.gaps, pages: next.pages, decorations: decorate(newState.doc, next.gaps) }
                            }

                            return tr.docChanged ? { ...value, decorations: value.decorations.map(tr.mapping, tr.doc) } : value
                        },
                    },

                    props: {
                        decorations: (state) => key.getState(state)?.decorations,
                    },

                    view: (view) => {
                        let frame = null

                        // Read once the browser has laid the change out, and once per frame
                        // however many changes came in it.
                        const update = () => {
                            frame = null

                            if (view.isDestroyed) {
                                return
                            }

                            const measured = measure(view)
                            const current = key.getState(view.state)

                            if (measured.pages !== current.pages || !same(measured.gaps, current.gaps)) {
                                view.dispatch(view.state.tr.setMeta(key, measured).setMeta('addToHistory', false))
                            }

                            // So the last sheet is a whole page too, however little is on it.
                            desk?.style.setProperty('--fi-arte-page-count', String(measured.pages))
                            label(view.state)
                        }

                        const schedule = () => {
                            frame ??= window.requestAnimationFrame(update)
                        }

                        // A picture that finishes loading, a font that arrives, a sheet turned
                        // or set narrower: anything that changes a block's height without
                        // changing the document. Gaps changing the sheet's height read the
                        // same blocks again and find nothing new, so this settles.
                        const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(schedule) : null

                        observer?.observe(view.dom)
                        schedule()

                        return {
                            update: (updated, previous) => {
                                if (!updated.state.doc.eq(previous.doc)) {
                                    schedule()
                                } else if (!updated.state.selection.eq(previous.selection)) {
                                    label(updated.state)
                                }
                            },
                            destroy: () => {
                                observer?.disconnect()
                                desk?.style.removeProperty('--fi-arte-page-count')

                                if (frame !== null) {
                                    window.cancelAnimationFrame(frame)
                                }
                            },
                        }
                    },
                }),
            ]
        },

        onCreate() {
            const desk = this.editor.options.element
            const settings = settingsOf(desk)

            if (!settings || !desk || typeof document === 'undefined') {
                return
            }

            const storage = (() => {
                try {
                    return window.localStorage
                } catch {
                    return null
                }
            })()

            let mode = readMode(storage)
            let zoom = 1

            const bar = document.createElement('div')
            bar.className = 'fi-arte-page-bar'
            bar.contentEditable = 'false'
            bar.setAttribute('role', 'toolbar')
            bar.setAttribute('aria-label', settings.labels.zoom ?? 'Zoom')

            const sheet = document.createElement('span')
            sheet.className = 'fi-arte-page-bar-sheet'
            sheet.textContent = settings.labels.sheet ?? ''

            // The page the caret is on, of how many - filled in by the sheets' plugin as
            // soon as it has measured them.
            const position = document.createElement('span')
            position.className = 'fi-arte-page-bar-position'
            sheet.append(position)

            this.storage.position = settings.height ? position : null
            this.storage.labels = settings.labels

            const button = (text, label) => {
                const element = document.createElement('button')
                element.type = 'button'
                element.className = 'fi-arte-page-bar-button'
                element.textContent = text
                element.title = label ?? ''
                element.setAttribute('aria-label', label ?? text)

                return element
            }

            const smaller = button('−', settings.labels.zoomOut)
            const size = button('100%', settings.labels.reset)
            const larger = button('+', settings.labels.zoomIn)
            const fit = button('↔', settings.labels.fit)

            bar.append(sheet, smaller, size, larger, fit)
            desk.prepend(bar)

            const available = () => {
                const style = window.getComputedStyle(desk)

                return desk.clientWidth - Number.parseFloat(style.paddingLeft || '0') - Number.parseFloat(style.paddingRight || '0')
            }

            const apply = () => {
                const room = available()
                zoom = zoomFor(mode, room, settings.width)

                desk.style.setProperty('--fi-arte-page-zoom', String(zoom))
                desk.classList.toggle('fi-arte-page-overflowing', zoom * settings.width * PIXELS_PER_MILLIMETRE > room + 1)

                size.textContent = percent(zoom)
                fit.setAttribute('aria-pressed', mode === 'fit' ? 'true' : 'false')
            }

            const choose = (next) => {
                mode = next
                writeMode(storage, mode)
                apply()
            }

            smaller.addEventListener('click', () => choose(stepFrom(zoom, -1)))
            larger.addEventListener('click', () => choose(stepFrom(zoom, 1)))
            size.addEventListener('click', () => choose(1))
            fit.addEventListener('click', () => choose(mode === 'fit' ? 'auto' : 'fit'))

            const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(() => apply()) : null
            observer?.observe(desk)

            apply()

            this.storage.teardown = () => {
                observer?.disconnect()
                this.storage.position = null
                bar.remove()
                desk.style.removeProperty('--fi-arte-page-zoom')
                desk.classList.remove('fi-arte-page-overflowing')
            }
        },

        onDestroy() {
            this.storage.teardown?.()
            this.storage.teardown = null
        },
    })
}
