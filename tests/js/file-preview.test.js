import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { DELAY, current, dismiss, install, place } from '../../resources/js/file-preview.js'

/**
 * The file a document card opens, shown over the page while the pointer rests on the card.
 *
 * Which cards may be previewed, and what the preview is called, is the renderer's and is
 * asserted from PHP. This is the other half: when it appears, where, and when it goes.
 */

beforeAll(() => {
    install(document)
})

beforeEach(() => {
    vi.useFakeTimers()
})

afterEach(() => {
    dismiss()
    vi.useRealTimers()
    document.body.innerHTML = ''
    document.documentElement.classList.remove('dark')
    delete window.matchMedia
})

const page = (attributes = 'data-arte-file-preview="Preview of Q3.pdf"') => {
    document.body.innerHTML = `
        <p><span class="fi-arte-file fi-arte-file-openable" data-type="file">
            <a class="fi-arte-file-open" href="/storage/q3.pdf" target="_blank" rel="noopener noreferrer" ${attributes}>
                <span class="fi-arte-file-kind">PDF</span> <span class="fi-arte-file-name">Q3.pdf</span>
            </a><a class="fi-arte-file-download" href="/storage/q3.pdf" download="Q3.pdf" aria-label="Download Q3.pdf"></a>
        </span></p>
        <button type="button">Elsewhere</button>
    `

    return document.querySelector('a.fi-arte-file-open')
}

const over = (target, related = null) =>
    target.dispatchEvent(new MouseEvent('mouseover', { bubbles: true, relatedTarget: related }))

const out = (target, related = null) =>
    target.dispatchEvent(new MouseEvent('mouseout', { bubbles: true, relatedTarget: related }))

describe('resting on a card', () => {
    it('shows the file after a moment, and not at once', () => {
        const link = page()

        over(link.querySelector('.fi-arte-file-name'))

        // Passing over a card on the way somewhere else loads nothing.
        expect(current()).toBeNull()

        vi.advanceTimersByTime(DELAY)

        const frame = current()?.querySelector('iframe')

        expect(frame?.getAttribute('src')).toBe('/storage/q3.pdf')
        expect(frame?.getAttribute('title')).toBe('Preview of Q3.pdf')
    })

    it('loads nothing for a pointer that only passed', () => {
        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY - 50)
        out(link, document.querySelector('button'))
        vi.advanceTimersByTime(DELAY)

        expect(current()).toBeNull()
    })

    it('leaves a card the renderer did not offer alone', () => {
        const link = page('')

        over(link)
        vi.advanceTimersByTime(DELAY)

        expect(current()).toBeNull()
    })

    it('stays away from a screen without a pointer to rest', () => {
        window.matchMedia = (query) => ({ matches: query !== '(hover: hover)', media: query })

        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY)

        expect(current()).toBeNull()
    })

    it('never takes the focus', () => {
        const link = page()
        const button = document.querySelector('button')

        button.focus()
        over(link)
        vi.advanceTimersByTime(DELAY)

        expect(document.activeElement).toBe(button)
        // Not a stop on the way through the page either: the card already opens the file.
        expect(current().querySelector('iframe').getAttribute('tabindex')).toBe('-1')
        expect(current().getAttribute('aria-hidden')).toBe('true')
    })

    it('follows the panel into the dark', () => {
        document.documentElement.classList.add('dark')

        over(page())
        vi.advanceTimersByTime(DELAY)

        expect(current().dataset.theme).toBe('dark')
    })
})

describe('leaving it', () => {
    it('stays while the pointer moves from the card into the preview, so it can be scrolled', () => {
        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY)

        const shown = current()

        out(link, shown)
        shown.dispatchEvent(new MouseEvent('mouseover', { bubbles: true, relatedTarget: link }))
        vi.advanceTimersByTime(1000)

        expect(current()).toBe(shown)
    })

    it('stays for a pointer that went straight into the file', () => {
        // The frame is another document: what this page hears is the card being left for it,
        // and then nothing.
        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY)

        const shown = current()

        out(link, shown.querySelector('iframe'))
        vi.advanceTimersByTime(1000)

        expect(current()).toBe(shown)
    })

    it('closes once the pointer has left both', () => {
        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY)

        const shown = current()

        out(shown, document.querySelector('button'))
        vi.advanceTimersByTime(1000)

        expect(current()).toBeNull()
        expect(shown.isConnected).toBe(false)
    })

    it('closes when the pointer comes back from the file somewhere else', () => {
        // Leaving the frame, the page hears no `mouseout` - only the `mouseover` of wherever
        // the pointer landed.
        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY)
        out(link, current().querySelector('iframe'))

        over(document.querySelector('button'))
        vi.advanceTimersByTime(1000)

        expect(current()).toBeNull()
    })

    it('closes on Escape', () => {
        over(page())
        vi.advanceTimersByTime(DELAY)

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))

        expect(current()).toBeNull()
    })

    it('closes on a click anywhere outside it, the card included', () => {
        const link = page()

        over(link)
        vi.advanceTimersByTime(DELAY)

        // The click on the card opens the tab; the preview has done its job.
        link.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true }))

        expect(current()).toBeNull()
    })
})

describe('where it goes', () => {
    const size = { width: 420, height: 560 }
    const viewport = { width: 1280, height: 900 }

    it('opens under the card, from its left edge', () => {
        expect(place({ top: 100, bottom: 160, left: 200, right: 420 }, viewport, size)).toEqual({
            top: 168,
            left: 200,
            width: 420,
            height: 560,
            side: 'below',
        })
    })

    it('flips above where there is no room below', () => {
        expect(place({ top: 700, bottom: 760, left: 200, right: 420 }, viewport, size)).toMatchObject({
            top: 132,
            side: 'above',
        })
    })

    it('stays inside the right edge', () => {
        expect(place({ top: 100, bottom: 160, left: 1100, right: 1260 }, viewport, size).left).toBe(852)
    })

    it('takes the side with more room, shorter, rather than covering the card', () => {
        // A card in the middle of a laptop screen: neither side has 560 pixels. Covering the
        // card would cover its download button too.
        expect(place({ top: 352, bottom: 414, left: 117, right: 303 }, { width: 1024, height: 768 }, size)).toEqual({
            top: 422,
            left: 117,
            width: 420,
            height: 338,
            side: 'below',
        })

        expect(place({ top: 420, bottom: 482, left: 117, right: 303 }, { width: 1024, height: 768 }, size)).toMatchObject({
            top: 8,
            height: 404,
            side: 'above',
        })
    })

    it('shrinks to a window smaller than itself, and stays inside it', () => {
        const placed = place({ top: 200, bottom: 260, left: 20, right: 200 }, { width: 360, height: 480 }, size)

        expect(placed.width).toBe(344)
        expect(placed.left).toBeGreaterThanOrEqual(8)
        expect(placed.top).toBeGreaterThanOrEqual(260)
        expect(placed.top + placed.height).toBeLessThanOrEqual(472)
    })

    it('covers the card only where a usable preview fits nowhere else', () => {
        const placed = place({ top: 60, bottom: 120, left: 20, right: 200 }, { width: 360, height: 220 }, size)

        expect(placed.top).toBeGreaterThanOrEqual(8)
        expect(placed.top + placed.height).toBeLessThanOrEqual(212)
        expect(placed.height).toBe(204)
    })
})
