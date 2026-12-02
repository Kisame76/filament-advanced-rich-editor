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
// as the application and point `collaboration.url` at it as `wss://`.

import { Server } from '@hocuspocus/server'
import { verify } from './token.mjs'

const secret = process.env.RICH_EDITOR_COLLABORATION_SECRET ?? ''

// Refused at start rather than on the first connection: a server that cannot check tokens
// must not be reachable at all.
verify('', '', secret)

const server = new Server({
    port: Number(process.env.PORT ?? 1234),
    address: process.env.HOST ?? '127.0.0.1',
    quiet: true,

    async onAuthenticate({ token, documentName, connectionConfig }) {
        const claims = verify(token, documentName, secret)

        if (claims === null) {
            throw new Error('Not allowed.')
        }

        connectionConfig.readOnly = claims.ro

        return { user: claims.sub }
    },
})

await server.listen()

console.log(`Collaboration server on ws://${process.env.HOST ?? '127.0.0.1'}:${process.env.PORT ?? 1234}`)
