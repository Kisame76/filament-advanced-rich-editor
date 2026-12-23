// The documents people have open, written to a directory so a restart of the server does not
// take them away.
//
// For a restart and nothing else. The record is what keeps the text, and a shared document
// that outlived the people in it would come back over whatever was saved since. So the server
// forgets a document when the last person leaves, and one that a crash left behind is only
// used for as long as a restart may take.

import { createHash, randomUUID } from 'node:crypto'
import { access, constants, mkdir, readFile, readdir, rename, rm, stat, writeFile } from 'node:fs/promises'
import { join } from 'node:path'

/** Five minutes: a deploy or a crash, not a night. */
export const KEEP = 5 * 60 * 1000

/** Written by this file, finished or not - nothing else in the directory is touched. */
const OURS = /^[0-9a-f]{64}\.yjs(\.[0-9a-f-]{36})?$/

/**
 * Opens the directory, or throws where it cannot be written to: a server that only finds out
 * when the first document is stored has already promised to keep it.
 */
export async function openStorage(directory) {
    // The text of every open document is in here.
    await mkdir(directory, { recursive: true, mode: 0o700 })
    await access(directory, constants.W_OK | constants.X_OK)

    // A document name is whatever the application calls it, slashes and backslashes included.
    const fileFor = (name) => join(directory, `${createHash('sha256').update(name).digest('hex')}.yjs`)

    const isOld = async (file) => Date.now() - (await stat(file)).mtimeMs > KEEP

    for (const file of await readdir(directory)) {
        if (OURS.test(file) && (await isOld(join(directory, file)))) {
            await rm(join(directory, file), { force: true })
        }
    }

    return {
        async load(name) {
            const file = fileFor(name)

            try {
                if (await isOld(file)) {
                    await rm(file, { force: true })

                    return null
                }

                return new Uint8Array(await readFile(file))
            } catch (error) {
                if (error.code === 'ENOENT') {
                    return null
                }

                throw error
            }
        },

        /** Beside the file first and then in its place, so there is never half a document. */
        async save(name, state) {
            const file = fileFor(name)
            const unfinished = `${file}.${randomUUID()}`

            await writeFile(unfinished, state, { mode: 0o600 })
            await rename(unfinished, file)
        },

        async forget(name) {
            await rm(fileFor(name), { force: true })
        },
    }
}
