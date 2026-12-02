// The first version of a shared document, written so that two people writing it at once
// write it once.
//
// A shared document starts empty on the server, and the first editor to find it empty puts
// its own content in. Two editors can find it empty at the same moment, and Yjs keeps
// everything both of them wrote: the text would be there twice. So the first version is
// written by a made-up client whose number is the content's own hash. Two editors starting
// from the same content write the same change under the same client and clock, and Yjs
// keeps a change it has already seen once. Two editors starting from different content -
// someone saved in between - write under two clients, and both versions are kept, one after
// the other: visible, and fixable by deleting one, where a shared client would have let the
// two screens drift apart without a word.

import { prosemirrorJSONToYXmlFragment } from '@tiptap/y-tiptap'
import * as Y from 'yjs'

/** The name TipTap's own collaboration uses, so a server written for that finds it. */
export const FIELD = 'default'

/** FNV-1a over the JSON: 32 bits, which is the size of a Yjs client number. */
export function clientIdFor(json) {
    const text = JSON.stringify(json)
    let hash = 0x811c9dc5

    for (let i = 0; i < text.length; i++) {
        hash ^= text.charCodeAt(i)
        hash = Math.imul(hash, 0x01000193)
    }

    return hash >>> 0
}

/**
 * Writes `json` into the shared document as its first version.
 */
export function seed(doc, schema, json) {
    const first = new Y.Doc()

    first.clientID = clientIdFor(json)

    prosemirrorJSONToYXmlFragment(schema, json, first.getXmlFragment(FIELD))

    Y.applyUpdate(doc, Y.encodeStateAsUpdate(first))

    first.destroy()
}
