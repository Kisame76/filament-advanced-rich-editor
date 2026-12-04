/**
 * The file a document card opens, shown over the page while the pointer rests on the card.
 *
 * For the page a document is published on and for a view page in the panel: no Alpine, no
 * Filament, no bundler - one module, loaded by `<x-arte-file-preview />` on a page and by the
 * entry's own `x-load-js` in the panel. What it works on is the link the renderer wrote for a
 * card that opens (`OpenFileCards`), and only one the renderer marked with
 * `data-arte-file-preview`: the renderer decides which files may be loaded without a click,
 * this only decides when.
 *
 * Without this file, or with scripts off, nothing is lost: the card opens the file in a new
 * tab, which is what it does anyway.
 *
 * **Late, and only on a pointer that rests.** A pointer crossing a card on its way somewhere
 * else loads nothing: the frame is made after `DELAY`, never while the page renders, and a
 * screen with no pointer to rest - a phone - is never shown one. A tap opens the tab.
 *
 * **It never takes the focus.** The frame is out of the tab order and out of what a screen
 * reader reads: the card is the way to the file, and it already says so. It goes on Escape, on
 * a click anywhere, and once the pointer has left both the card and the frame - with a moment's
 * grace between the two, so a reader can move into it and scroll the file.
 *
 * Escape only reaches this page while the focus is on it. A reader who clicked into the file
 * gave the focus to the frame, and the click outside, or leaving it, closes it then.
 */

/** How long the pointer rests on a card before the file is loaded, in milliseconds. */
export const DELAY = 300

/** How long the preview waits for a pointer travelling from the card into it. */
export const GRACE = 200

/** The size the preview would like, before the window has its say. */
export const SIZE = { width: 420, height: 560 }

const LINK = 'a[data-arte-file-preview]'

/** Between the card and the preview, and between the preview and the window's edge. */
const GAP = 8

const installed = new WeakSet()

let shown = null
let shownFor = null
let opening = null
let closing = null

/** The preview on the page, or null. */
export const current = () => shown

/**
 * Whether the screen has a pointer that can rest. A browser too old to say is taken at its
 * word that it has a mouse: the worst it gets is a preview it did not ask for.
 */
const canHover = () =>
    typeof window.matchMedia !== 'function' || window.matchMedia('(hover: hover)').matches === true

/** The shortest preview worth drawing beside a card rather than over it. */
const MIN_HEIGHT = 200

/**
 * Where the preview goes: under the card from its left edge, above it where there is no room
 * underneath, and inside the window whatever happens - narrower than it would like where the
 * window is narrower than it.
 *
 * Where neither side has the height, it takes the side with more room and is shorter there:
 * drawn over the card it would cover the download button beside it, and the file scrolls
 * anyway. Only where no side has room for a preview worth the name does it cover the card.
 *
 * @param {{top: number, bottom: number, left: number, right: number}} anchor
 * @param {{width: number, height: number}} viewport
 * @param {{width: number, height: number}} size
 */
export function place(anchor, viewport, size = SIZE) {
    const width = Math.max(0, Math.min(size.width, viewport.width - GAP * 2))
    let height = Math.max(0, Math.min(size.height, viewport.height - GAP * 2))

    const roomBelow = viewport.height - GAP - (anchor.bottom + GAP)
    const roomAbove = anchor.top - GAP - GAP

    let side

    if (height <= roomBelow) {
        side = 'below'
    } else if (height <= roomAbove) {
        side = 'above'
    } else {
        side = roomBelow >= roomAbove ? 'below' : 'above'

        const room = Math.max(roomBelow, roomAbove)

        if (room >= MIN_HEIGHT) {
            height = room
        }
    }

    let top = side === 'below' ? anchor.bottom + GAP : anchor.top - GAP - height

    top = Math.min(Math.max(top, GAP), viewport.height - GAP - height)

    const left = Math.max(GAP, Math.min(anchor.left, viewport.width - GAP - width))

    return { top, left, width, height, side }
}

const cancel = () => {
    clearTimeout(opening)
    clearTimeout(closing)
    opening = null
    closing = null
}

/** Takes the preview off the page, and the file with it. */
export function dismiss() {
    cancel()

    shown?.remove()
    shown = null
    shownFor = null
}

function position() {
    if (!shown) {
        return
    }

    // Swapped out from under it - a Livewire update, a client-side navigation.
    if (!shownFor?.isConnected) {
        dismiss()

        return
    }

    const placed = place(shownFor.getBoundingClientRect(), {
        width: window.innerWidth,
        height: window.innerHeight,
    })

    Object.assign(shown.style, {
        top: `${placed.top}px`,
        left: `${placed.left}px`,
        width: `${placed.width}px`,
        height: `${placed.height}px`,
    })

    shown.dataset.side = placed.side
}

/**
 * The preview for one card's link, drawn through its style rather than a stylesheet: the page
 * may have none of this package's, and a style set from a script is one a strict content
 * security policy still allows.
 */
function open(link) {
    dismiss()

    const dark = document.documentElement.classList.contains('dark')

    const box = document.createElement('div')
    box.className = 'fi-arte-file-preview'
    box.dataset.theme = dark ? 'dark' : 'light'
    box.setAttribute('aria-hidden', 'true')

    Object.assign(box.style, {
        position: 'fixed',
        zIndex: '60',
        boxSizing: 'border-box',
        overflow: 'hidden',
        borderRadius: '0.5rem',
        border: `1px solid ${dark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(113, 113, 122, 0.25)'}`,
        backgroundColor: dark ? 'rgb(24, 24, 27)' : 'rgb(255, 255, 255)',
        boxShadow: '0 10px 30px -5px rgba(0, 0, 0, 0.3)',
    })

    const frame = document.createElement('iframe')
    frame.setAttribute('src', link.getAttribute('href'))
    frame.setAttribute('title', link.dataset.arteFilePreview ?? '')
    frame.setAttribute('tabindex', '-1')

    Object.assign(frame.style, {
        display: 'block',
        width: '100%',
        height: '100%',
        border: '0',
    })

    box.append(frame)
    document.body.append(box)

    shown = box
    shownFor = link

    position()
}

const inside = (node, element) => !!node && !!element && (node === element || element.contains(node))

const isPart = (node) => inside(node, shown) || inside(node, shownFor)

function onOver(event) {
    if (inside(event.target, shown)) {
        clearTimeout(closing)
        closing = null

        return
    }

    const link = event.target?.closest?.(LINK)

    // Somewhere that is neither the card nor the preview. Usually the `mouseout` before this
    // said so already; coming back out of the file it did not, because the frame is another
    // document and the page only hears where the pointer landed.
    if (shown && link !== shownFor && !closing) {
        closing = setTimeout(dismiss, GRACE)
    }

    if (!link || !canHover()) {
        return
    }

    if (link === shownFor) {
        clearTimeout(closing)
        closing = null

        return
    }

    clearTimeout(opening)
    opening = setTimeout(() => {
        opening = null

        if (link.isConnected) {
            open(link)
        }
    }, DELAY)
}

function onOut(event) {
    const link = event.target?.closest?.(LINK)

    // Leaving a card before its preview came: it never comes.
    if (link && opening && !inside(event.relatedTarget, link)) {
        clearTimeout(opening)
        opening = null
    }

    if (!shown || !isPart(event.target) || isPart(event.relatedTarget)) {
        return
    }

    clearTimeout(closing)
    closing = setTimeout(dismiss, GRACE)
}

function onKey(event) {
    if (event.key === 'Escape' && (shown || opening)) {
        dismiss()
    }
}

function onPointerDown(event) {
    if (!inside(event.target, shown)) {
        dismiss()
    }
}

/**
 * Listens on the page, once however often it is asked: the module runs once a page, but a
 * page may call this for a root of its own too.
 */
export function install(root) {
    if (installed.has(root)) {
        return
    }

    installed.add(root)
    root.addEventListener('mouseover', onOver)
    root.addEventListener('mouseout', onOut)
    root.addEventListener('keydown', onKey)
    root.addEventListener('pointerdown', onPointerDown, true)

    if (root === document && typeof window !== 'undefined') {
        window.addEventListener('scroll', position, { capture: true, passive: true })
        window.addEventListener('resize', position, { passive: true })
    }
}

if (typeof document !== 'undefined') {
    install(document)
}
