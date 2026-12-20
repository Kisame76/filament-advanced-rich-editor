// What `@tiptap/y-tiptap` takes from `prosemirror-transform`, answered by the copy Filament
// already runs.
//
// Filament puts its TipTap and ProseMirror on `window.FilamentRichEditor.tiptap` - core, state,
// view and model, but not transform. A second copy of transform in the bundle would build
// steps whose class Filament's editor does not know, and y-tiptap checks steps with
// `instanceof`. So the build points every import of `prosemirror-transform` here instead.
//
// Filament's `Transform` is reachable without being exported: it is the class `Transaction`
// extends. Its `Mapping` is too: every transform makes one in its constructor, and an empty
// transform needs no document to do it. `ReplaceStep` is not reachable at all, so it is
// learned from the first step this editor makes, and `instanceof ReplaceStep` asks that class
// through `Symbol.hasInstance`.
//
// y-tiptap imports exactly these three names. The build fails when it starts importing more.

const { Transaction } = window.FilamentRichEditor.tiptap.pmState
const { Slice } = window.FilamentRichEditor.tiptap.pmModel

const Transform = Object.getPrototypeOf(Transaction)

export const Mapping = new Transform(null).mapping.constructor

let replaceStepClass = null

/**
 * Learns Filament's `ReplaceStep` from a step made on this document and thrown away.
 *
 * Needed once per page, before the shared document is bound: every editor on the page shares
 * the one ProseMirror, so whichever editor binds first teaches all of them.
 */
export function learnReplaceStep(doc) {
    if (replaceStepClass !== null) {
        return
    }

    const paragraph = doc.type.schema.nodes.paragraph

    if (!paragraph) {
        return
    }

    const step = new Transform(doc).insert(doc.content.size, paragraph.create()).steps[0]

    if (step) {
        replaceStepClass = step.constructor
    }
}

export const ReplaceStep = {
    [Symbol.hasInstance]: (value) => replaceStepClass !== null && value instanceof replaceStepClass,
}

export function replaceStep(doc, from, to = from, slice = Slice.empty) {
    return new Transform(doc).replace(from, to, slice).steps[0] ?? null
}
