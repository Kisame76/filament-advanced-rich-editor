// A small collaboration server for fields that use `->collaborative()`.
//
// It lets a browser into a document only with a token the field signed for that document,
// and makes the connection read-only where the token says so - a disabled field. Documents
// live in memory: one stays while somebody has it open and is gone when the last person
// leaves, which is fine because the record is what keeps the text. Whoever saves the form
// stores the shared document, exactly as without this server.
//
//     RICH_EDITOR_COLLABORATION_SECRET=... node server.mjs
//
// PORT (1234) and HOST (127.0.0.1) say where it listens. Put it behind the same TLS proxy
// as the application and point `collaboration.url` at it as `wss://`. COLLABORATION_STORAGE
// names a directory that carries the open documents through a restart - see `storage.mjs`.
//
// One server, not several: two of them would each hold a document of the same name, and the
// people on one would not see the people on the other.

import { Server } from '@hocuspocus/server'
import * as Y from 'yjs'
import { openStorage } from './storage.mjs'
import { verify } from './token.mjs'

const secret = process.env.RICH_EDITOR_COLLABORATION_SECRET ?? ''

// Refused at start rather than on the first connection: a server that cannot check tokens
// must not be reachable at all.
verify('', '', secret)

const storage = process.env.COLLABORATION_STORAGE ? await openStorage(process.env.COLLABORATION_STORAGE) : null

/**
 * Keeping documents through a restart is an extra: a full disk is a line in the log, not a
 * reason to stop anybody from writing.
 */
const attempt = async (what, documentName, run) => {
    try {
        return await run()
    } catch (error) {
        console.error(`Could not ${what} "${documentName}":`, error.message)

        return null
    }
}

const store = (document, documentName) =>
    attempt('store', documentName, () => storage?.save(documentName, Y.encodeStateAsUpdate(document)))

let stopping = false

const server = new Server({
    port: Number(process.env.PORT ?? 1234),
    address: process.env.HOST ?? '127.0.0.1',
    quiet: true,
    stopOnSignals: false,

    async onAuthenticate({ token, documentName, connectionConfig }) {
        const claims = verify(token, documentName, secret)

        if (claims === null) {
            throw new Error('Not allowed.')
        }

        connectionConfig.readOnly = claims.ro

        return { user: claims.sub }
    },

    async onLoadDocument({ documentName }) {
        return attempt('load', documentName, async () => {
            const state = await storage?.load(documentName)

            if (!state) {
                return null
            }

            // Into a document of its own first: a state that turns out to be unreadable
            // halfway through must not leave half of it in the shared one.
            const document = new Y.Doc()

            Y.applyUpdate(document, state)

            return document
        })
    },

    async onStoreDocument({ document, documentName }) {
        await store(document, documentName)
    },

    // The last person has left. Everybody leaves when the server stops, too, and that is the
    // one time their document has to stay.
    async afterUnloadDocument({ documentName }) {
        if (!stopping) {
            await attempt('forget', documentName, () => storage?.forget(documentName))
        }
    },
})

/** What `docker stop` waits for before it stops asking is ten seconds. */
const PATIENCE = 5000

const stop = async () => {
    if (stopping) {
        return
    }

    stopping = true

    // All of them, not only those with changes waiting: this is also what says that they were
    // open a moment ago.
    await Promise.all([...server.hocuspocus.documents].map(([name, document]) => store(document, name)))
    await Promise.race([server.destroy(), new Promise((resolve) => setTimeout(resolve, PATIENCE))])

    process.exit(0)
}

process.on('SIGINT', stop)
process.on('SIGTERM', stop)

await server.listen()

console.log(`Collaboration server on ws://${process.env.HOST ?? '127.0.0.1'}:${process.env.PORT ?? 1234}`)
