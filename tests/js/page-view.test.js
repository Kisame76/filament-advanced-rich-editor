import { afterEach, describe, expect, it, vi } from 'vitest'
import pageViewExtension, {
    effectiveZoom,
    fitZoom,
    pageAt,
    paginate,
    percent,
    readMode,
    STORAGE_KEY,
    settingsOf,
    stepFrom,
    writeMode,
    zoomFor,
} from '../../resources/js/page-view.js'

/**
 * The page view's zoom: how large the sheet is drawn, where it starts, what the buttons step
 * through and what the browser remembers. The sheet itself is the stylesheet's and is
 * asserted from PHP - see `PageViewTest`.
 */

afterEach(() => {
    vi.unstubAllGlobals()
    delete window.FilamentRichEditor
    window.localStorage.clear()
})

const memory = () => {
    const values = new Map()

    return {
        getItem: (key) => (values.has(key) ? values.get(key) : null),
        setItem: (key, value) => values.set(key, String(value)),
    }
}

describe('the settings the field hands over', () => {
    it('are the width of the sheet and the words on the bar', () => {
        const element = document.createElement('div')
        element.dataset.artePage = JSON.stringify({ width: 210, labels: { fit: 'Fit width' } })

        expect(settingsOf(element)).toEqual({ width: 210, height: null, margins: [0, 0, 0, 0], labels: { fit: 'Fit width' } })
    })

    it('are the height and the margins too, which is what cuts the sheet into pages', () => {
        const element = document.createElement('div')
        element.dataset.artePage = JSON.stringify({ width: 210, height: 297, margins: [20, 15, 25, 15], labels: {} })

        expect(settingsOf(element)).toEqual({ width: 210, height: 297, margins: [20, 15, 25, 15], labels: {} })

        // A height the margins leave no room in is no page at all.
        element.dataset.artePage = JSON.stringify({ width: 210, height: 40, margins: [20, 15, 25, 15] })
        expect(settingsOf(element).height).toBeNull()
    })

    it('are nothing where there is no sheet to read', () => {
        const element = document.createElement('div')

        expect(settingsOf(element)).toBeNull()

        element.dataset.artePage = '{broken'
        expect(settingsOf(element)).toBeNull()

        element.dataset.artePage = JSON.stringify({ width: 0 })
        expect(settingsOf(element)).toBeNull()
    })
})

describe('the size of the sheet', () => {
    it('steps up and down through the sizes on the bar, from anywhere between them', () => {
        expect(stepFrom(1, 1)).toBe(1.1)
        expect(stepFrom(1, -1)).toBe(0.9)
        expect(stepFrom(0.8, 1)).toBe(0.9)
        expect(stepFrom(0.8, -1)).toBe(0.75)
        expect(stepFrom(2, 1)).toBe(2)
        expect(stepFrom(0.5, -1)).toBe(0.5)
    })

    it('fills the room there is when fitted, within a quarter and twice the size', () => {
        // An A4 sheet is 793.7 pixels wide.
        expect(fitZoom(397, 210)).toBe(0.5)
        expect(fitZoom(1587, 210)).toBe(1.99)
        expect(fitZoom(100, 210)).toBe(0.25)
        expect(fitZoom(0, 210)).toBe(1)
    })

    it('starts at the width that fits, but never larger than the sheet itself', () => {
        expect(zoomFor('auto', 400, 210)).toBe(0.5)
        expect(zoomFor('auto', 1600, 210)).toBe(1)
        expect(zoomFor('fit', 1600, 210)).toBe(2)
        expect(zoomFor(1.25, 400, 210)).toBe(1.25)
        expect(zoomFor(9, 400, 210)).toBe(2)
    })

    it('writes the size as a percentage', () => {
        expect(percent(1)).toBe('100%')
        expect(percent(0.666)).toBe('67%')
    })

    it('multiplies every zoom on the way up, as the browser draws it', () => {
        const outer = document.createElement('div')
        const inner = document.createElement('div')

        outer.append(inner)

        expect(effectiveZoom(inner, (node) => ({ zoom: node === outer ? '2' : '0.5' }))).toBe(1)
        expect(effectiveZoom(inner, () => ({ zoom: 'normal' }))).toBe(1)
    })
})

describe('what the browser remembers', () => {
    it('is the size somebody chose, or fitting, for every field', () => {
        const storage = memory()

        writeMode(storage, 1.5)
        expect(readMode(storage)).toBe(1.5)

        writeMode(storage, 'fit')
        expect(readMode(storage)).toBe('fit')
    })

    it('starts fresh from anything it cannot read, or cannot reach', () => {
        const storage = memory()

        storage.setItem(STORAGE_KEY, 'huge')
        expect(readMode(storage)).toBe('auto')

        storage.setItem(STORAGE_KEY, '40')
        expect(readMode(storage)).toBe('auto')

        const refusing = {
            getItem: () => {
                throw new Error('denied')
            },
            setItem: () => {
                throw new Error('denied')
            },
        }

        expect(readMode(refusing)).toBe('auto')
        expect(() => writeMode(refusing, 2)).not.toThrow()
        expect(readMode(null)).toBe('auto')
    })
})

describe('the bar', () => {
    const start = ({ settings = { width: 210, labels: { sheet: 'A4 · Portrait', zoomIn: 'Zoom in', fit: 'Fit width' } }, room = 1000 } = {}) => {
        window.FilamentRichEditor = {
            tiptap: {
                core: { Extension: { create: (definition) => definition } },
                pmState: {
                    Plugin: class {
                        constructor(spec) {
                            this.spec = spec
                        }
                    },
                    PluginKey: class {},
                },
                pmView: { Decoration: { widget: () => ({}) }, DecorationSet: { empty: {}, create: () => ({}) } },
            },
        }

        const desk = document.createElement('div')
        const sheet = document.createElement('div')

        sheet.className = 'tiptap'
        desk.append(sheet)

        if (settings) {
            desk.dataset.artePage = JSON.stringify(settings)
        }

        Object.defineProperty(desk, 'clientWidth', { configurable: true, value: room })
        document.body.append(desk)

        const extension = pageViewExtension()

        extension.editor = { options: { element: desk } }
        extension.storage = extension.addStorage()
        extension.onCreate.call(extension)

        return { extension, desk, bar: desk.querySelector('.fi-arte-page-bar') }
    }

    it('names the sheet and starts at its own size where it fits', () => {
        const { desk, bar } = start()

        expect(bar).not.toBeNull()
        expect(desk.firstElementChild).toBe(bar)
        expect(bar.contentEditable).toBe('false')
        expect(bar.querySelector('.fi-arte-page-bar-sheet').textContent).toBe('A4 · Portrait')
        expect(desk.style.getPropertyValue('--fi-arte-page-zoom')).toBe('1')
        expect(desk.classList.contains('fi-arte-page-overflowing')).toBe(false)
    })

    it('starts smaller on a narrow desk, so it does not have to scroll', () => {
        const { desk } = start({ room: 397 })

        expect(desk.style.getPropertyValue('--fi-arte-page-zoom')).toBe('0.5')
    })

    it('zooms in step by step, scrolls sideways once the sheet is wider than the desk, and remembers', () => {
        const { desk, bar } = start({ room: 800 })
        const [smaller, size, larger, fit] = bar.querySelectorAll('button')

        larger.click()

        expect(desk.style.getPropertyValue('--fi-arte-page-zoom')).toBe('1.1')
        expect(size.textContent).toBe('110%')
        expect(desk.classList.contains('fi-arte-page-overflowing')).toBe(true)
        expect(window.localStorage.getItem(STORAGE_KEY)).toBe('1.1')

        smaller.click()
        smaller.click()
        expect(desk.style.getPropertyValue('--fi-arte-page-zoom')).toBe('0.9')

        fit.click()
        expect(fit.getAttribute('aria-pressed')).toBe('true')
        expect(desk.style.getPropertyValue('--fi-arte-page-zoom')).toBe('1')

        size.click()
        expect(fit.getAttribute('aria-pressed')).toBe('false')
        expect(window.localStorage.getItem(STORAGE_KEY)).toBe('1')
    })

    it('buttons that never submit the form around the field', () => {
        const { bar } = start()

        for (const button of bar.querySelectorAll('button')) {
            expect(button.type).toBe('button')
        }
    })

    it('takes itself away again with the editor', () => {
        const { extension, desk } = start()

        extension.onDestroy.call(extension)

        expect(desk.querySelector('.fi-arte-page-bar')).toBeNull()
        expect(desk.style.getPropertyValue('--fi-arte-page-zoom')).toBe('')
    })

    it('draws nothing on a field without a sheet', () => {
        const { desk } = start({ settings: null })

        expect(desk.querySelector('.fi-arte-page-bar')).toBeNull()
    })

    it('says what is missing instead of breaking the editor without TipTap', () => {
        const error = vi.spyOn(console, 'error').mockImplementation(() => {})

        expect(pageViewExtension()).toBeNull()
        expect(error).toHaveBeenCalledOnce()
    })
})

/**
 * A block as `paginate()` reads one: its height and margins, in pixels.
 */
const block = (height, extra = {}) => ({ height, marginTop: 10, marginBottom: 10, pageBreak: false, keepWithNext: false, ...extra })

/**
 * A small sheet that is easy to count on: 100 pixels of text per page, 20 of margin above and
 * below, a strip of 10 between two sheets.
 */
const SHEET = { content: 100, marginTop: 20, marginBottom: 20, strip: 10 }

describe('where the sheets end', () => {
    it('is nowhere while everything fits on one page', () => {
        expect(paginate([block(40), block(40)], SHEET)).toEqual({ gaps: [], pages: 1 })
    })

    it('moves a block that would run past the end of its page to the top of the next', () => {
        // Tops at 10 and 60; the second ends at 100, the third would end at 150.
        const { gaps, pages } = paginate([block(40), block(40), block(40)], SHEET)

        expect(pages).toBe(2)
        // After the second block and its margin (110), to the next page's text (100 + 20 + 10
        // + 20 = 150), less the third block's own top margin, which the page drops.
        expect(gaps).toEqual([{ index: 2, height: 30, strip: 10 }])
    })

    it('counts from the top of the new page on, page after page', () => {
        const { gaps, pages } = paginate([block(60), block(60), block(60), block(60)], SHEET)

        expect(pages).toBe(4)
        expect(gaps.map((gap) => gap.index)).toEqual([1, 2, 3])
    })

    it('lets a block taller than a page stretch it, rather than moving it on forever', () => {
        const { gaps, pages } = paginate([block(250), block(20)], SHEET)

        expect(pages).toBe(2)
        // The tall block ends at 260 and its page with it; the gap runs from its margin (270)
        // to the next page's text (310), less the next block's own top margin.
        expect(gaps).toEqual([{ index: 1, height: 30, strip: 10 }])
    })

    it('fills the rest of the page before a page break, and starts the next page after it', () => {
        const pageBreak = block(10, { pageBreak: true, marginTop: 20, marginBottom: 20 })
        const { gaps, pages } = paginate([block(30), pageBreak, block(30)], SHEET)

        expect(pages).toBe(2)
        // White from the first block's margin (50) to the end of the page (100), no strip: the
        // break draws its own.
        expect(gaps).toEqual([{ index: 1, height: 50, strip: null }])
    })

    it('does not fill a page a block already ran to the end of', () => {
        const pageBreak = block(10, { pageBreak: true, marginTop: 20, marginBottom: 20 })

        expect(paginate([block(95), pageBreak], SHEET).gaps).toEqual([])
    })

    it('takes a heading over with the block after it, rather than leaving it at the foot of a page', () => {
        const heading = block(20, { keepWithNext: true })
        const { gaps } = paginate([block(40), heading, block(40)], SHEET)

        // The heading would end at 80 and fit; the text after it would not.
        expect(gaps.map((gap) => gap.index)).toEqual([1])
    })

    it('leaves a heading where it is when the two would not fit on a page together anyway', () => {
        const heading = block(20, { keepWithNext: true })

        expect(paginate([block(40), heading, block(150)], SHEET).gaps.map((gap) => gap.index)).toEqual([2])
    })

    it('never moves the first block on a page, which would leave the page empty', () => {
        expect(paginate([block(120)], SHEET)).toEqual({ gaps: [], pages: 1 })
    })
})

describe('the page the caret is on', () => {
    it('is one more than the page ends before it', () => {
        expect(pageAt(5, [])).toBe(1)
        expect(pageAt(5, [10, 20])).toBe(1)
        expect(pageAt(15, [10, 20])).toBe(2)
        expect(pageAt(25, [10, 20])).toBe(3)
    })
})
