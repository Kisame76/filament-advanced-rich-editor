// @vitest-environment node

import { HocuspocusProvider } from '@hocuspocus/provider'
import { spawn } from 'node:child_process'
import { createHmac } from 'node:crypto'
import { existsSync } from 'node:fs'
import { mkdtemp, readFile, readdir, rm, stat, utimes, writeFile } from 'node:fs/promises'
import { createServer } from 'node:net'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import * as Y from 'yjs'
import { KEEP, openStorage } from '../../examples/collaboration-server/storage.mjs'

/**
 * The example server keeps a document through its own restart and no longer. The record is
 * what keeps the text: a shared document that outlived the people in it would come back over
 * whatever was saved since.
 */

let directory

beforeEach(async () => {
    directory = await mkdtemp(join(tmpdir(), 'collaboration-'))
})

afterEach(() => rm(directory, { recursive: true, force: true }))

const bytes = (...values) => new Uint8Array(values)
const files = () => readdir(directory)

const age = async (milliseconds) => {
    const then = new Date(Date.now() - milliseconds)

    for (const file of await files()) {
        await utimes(join(directory, file), then, then)
    }
}

describe('what the server keeps on disk', () => {
    it('is the last version of each document', async () => {
        const storage = await openStorage(directory)

        await storage.save('a', bytes(1))
        await storage.save('a', bytes(1, 2))
        await storage.save('b', bytes(3))

        expect(await storage.load('a')).toEqual(bytes(1, 2))
        expect(await storage.load('b')).toEqual(bytes(3))
        expect(await storage.load('c')).toBeNull()
        expect(await files()).toHaveLength(2)
    })

    it('never takes a path from the name of a document', async () => {
        const storage = await openStorage(join(directory, 'documents'))
        const name = '../../App\\Models\\Article.1.data.content'

        await storage.save(name, bytes(1))

        expect(await storage.load(name)).toEqual(bytes(1))
        expect(await files()).toEqual(['documents'])
        expect(await readdir(join(directory, 'documents'))).toEqual([expect.stringMatching(/^[0-9a-f]{64}\.yjs$/)])
    })

    it('is for the server alone to read', async () => {
        const storage = await openStorage(join(directory, 'documents'))

        await storage.save('a', bytes(1))

        const [file] = await readdir(join(directory, 'documents'))

        expect((await stat(join(directory, 'documents'))).mode & 0o777).toBe(0o700)
        expect((await stat(join(directory, 'documents', file))).mode & 0o777).toBe(0o600)
    })

    it('is gone once the document is', async () => {
        const storage = await openStorage(directory)

        await storage.save('a', bytes(1))
        await storage.forget('a')
        await storage.forget('never there')

        expect(await storage.load('a')).toBeNull()
        expect(await files()).toEqual([])
    })

    it('is not used once it is older than a restart takes', async () => {
        const storage = await openStorage(directory)

        await storage.save('a', bytes(1))
        await age(KEEP - 10_000)
        expect(await storage.load('a')).toEqual(bytes(1))

        // Somebody may have saved the record since: the record is right, this is not.
        await age(KEEP + 10_000)
        expect(await storage.load('a')).toBeNull()
        expect(await files()).toEqual([])
    })

    it('is cleared of what a crash left behind when the server starts', async () => {
        const storage = await openStorage(directory)

        await storage.save('old', bytes(1))
        await age(KEEP + 10_000)
        await storage.save('new', bytes(2))
        await writeFile(join(directory, 'something-else.txt'), 'not ours')
        await utimes(join(directory, 'something-else.txt'), new Date(0), new Date(0))

        await openStorage(directory)

        expect(await storage.load('new')).toEqual(bytes(2))
        expect(await files()).toHaveLength(2)
        expect(await readFile(join(directory, 'something-else.txt'), 'utf8')).toBe('not ours')
    })
})

const server = fileURLToPath(new URL('../../examples/collaboration-server/', import.meta.url))
const secret = '0123456789abcdef0123456789abcdef'

// The example has dependencies of its own. CI installs them; without them there is no server
// to start - `cd examples/collaboration-server && npm ci`.
describe.skipIf(!existsSync(join(server, 'node_modules')))('the server itself', () => {
    const running = new Set()
    const open = new Set()

    const freePort = () =>
        new Promise((resolve) => {
            const probe = createServer()

            probe.listen(0, '127.0.0.1', () => {
                const { port } = probe.address()

                probe.close(() => resolve(port))
            })
        })

    const start = (port, environment = {}) =>
        new Promise((resolve, reject) => {
            const child = spawn(process.execPath, ['server.mjs'], {
                cwd: server,
                env: { ...process.env, RICH_EDITOR_COLLABORATION_SECRET: secret, PORT: String(port), ...environment },
            })
            let output = ''

            const hear = (chunk) => {
                output += chunk

                if (output.includes('Collaboration server on')) {
                    resolve(child)
                }
            }

            running.add(child)
            child.stdout.on('data', hear)
            child.stderr.on('data', hear)
            child.once('exit', (code) => {
                running.delete(child)
                reject(new Error(`The server stopped with ${code}: ${output}`))
            })
        })

    const stop = (child, signal = 'SIGTERM') =>
        new Promise((resolve) => {
            child.once('exit', resolve)
            child.kill(signal)
        })

    const token = (name) => {
        const payload = Buffer.from(
            JSON.stringify({ doc: name, ro: false, sub: null, exp: Math.floor(Date.now() / 1000) + 60 }),
        ).toString('base64url')

        return `${payload}.${createHmac('sha256', secret).update(payload).digest('base64url')}`
    }

    const enter = (port, name = 'posts.7.content') =>
        new Promise((resolve) => {
            const document = new Y.Doc()
            const provider = new HocuspocusProvider({
                url: `ws://127.0.0.1:${port}`,
                name,
                document,
                token: token(name),
                onSynced: () => resolve({ provider, text: document.getText('t') }),
            })

            open.add(provider)
        })

    const leave = ({ provider }) => {
        open.delete(provider)
        provider.destroy()
    }

    /** Until the server has everything this side wrote. */
    const settled = async ({ provider }) => {
        while (provider.hasUnsyncedChanges) {
            await new Promise((resolve) => setTimeout(resolve, 10))
        }
    }

    const until = async (check) => {
        while (!(await check())) {
            await new Promise((resolve) => setTimeout(resolve, 10))
        }
    }

    afterEach(async () => {
        for (const provider of open) {
            provider.destroy()
        }

        open.clear()
        await Promise.all([...running].map((child) => stop(child, 'SIGKILL')))
    })

    it('has an open document again after a restart, before anybody brings it back', async () => {
        const port = await freePort()
        const first = await start(port, { COLLABORATION_STORAGE: directory })
        const ada = await enter(port)

        ada.text.insert(0, 'typed, not saved')
        await settled(ada)

        const code = await stop(first)

        // Ada's browser is still trying to come back. Somebody else is faster: finding the
        // document empty, their editor would write the record into it, and Ada's would follow.
        leave(ada)
        await start(port, { COLLABORATION_STORAGE: directory })

        expect(code).toBe(0)
        expect((await enter(port)).text.toString()).toBe('typed, not saved')
    })

    it('has one that nobody has changed for a while, too', async () => {
        const port = await freePort()
        const storage = await openStorage(directory)
        const kept = new Y.Doc()

        kept.getText('t').insert(0, 'being read')
        await storage.save('posts.7.content', Y.encodeStateAsUpdate(kept))

        const first = await start(port, { COLLABORATION_STORAGE: directory })
        const ada = await enter(port)

        // Written to disk once and only read since, for longer than a file is trusted.
        await age(KEEP + 10_000)
        await stop(first)
        leave(ada)
        await start(port, { COLLABORATION_STORAGE: directory })

        expect((await enter(port)).text.toString()).toBe('being read')
    })

    it('starts over once the last person has left', async () => {
        const port = await freePort()
        const storage = await openStorage(directory)
        const kept = new Y.Doc()

        kept.getText('t').insert(0, 'typed, not saved')
        await storage.save('posts.7.content', Y.encodeStateAsUpdate(kept))
        await start(port, { COLLABORATION_STORAGE: directory })

        const ada = await enter(port)
        const grace = await enter(port)

        leave(ada)
        await new Promise((resolve) => setTimeout(resolve, 100))

        // One of two leaving is not the last.
        expect(await files()).toHaveLength(1)
        expect(grace.text.toString()).toBe('typed, not saved')

        leave(grace)
        await until(async () => (await files()).length === 0)

        // The record is what the next person starts from.
        expect((await enter(port)).text.toString()).toBe('')
    })

    it('lets people in where what it kept cannot be read', async () => {
        const port = await freePort()
        const storage = await openStorage(directory)

        await storage.save('posts.7.content', bytes(255, 255, 255, 255, 1))
        await start(port, { COLLABORATION_STORAGE: directory })

        expect((await enter(port)).text.toString()).toBe('')
    })

    it('keeps nothing on disk unless it is told where', async () => {
        const port = await freePort()
        const child = await start(port)
        const ada = await enter(port)

        ada.text.insert(0, 'typed')
        await settled(ada)

        expect(await stop(child)).toBe(0)
        expect(await files()).toEqual([])
    })

    it('refuses to start where it cannot write', async () => {
        await writeFile(join(directory, 'a-file'), '')

        await expect(start(await freePort(), { COLLABORATION_STORAGE: join(directory, 'a-file') })).rejects.toThrow(/stopped with 1/)
    })
})
