// Bundles `resources/js/collaboration/index.js` - Yjs, y-tiptap and the Hocuspocus provider -
// into the one file Filament loads for a shared field, `resources/dist/js/collaboration.js`.
//
// Every import of TipTap or ProseMirror that Filament already ships is pointed at the copy
// Filament put on `window.FilamentRichEditor.tiptap`: a second copy breaks PluginKeys and
// `instanceof`, and the editor then refuses the plugins without saying why. Transform is not
// on that object, so it goes to `transform-shim.js`. The build fails if a second copy of any of
// them makes it into the file anyway; esbuild itself refuses a name y-tiptap imports from
// transform that the shim does not export.
//
// The output is committed, like every other file in `resources/dist`: a project installing
// the package from Composer has no Node to build it with. CI builds it again and fails when
// the two differ.

import { build } from 'esbuild'
import { fileURLToPath } from 'node:url'

const root = new URL('../', import.meta.url)
const path = (relative) => fileURLToPath(new URL(relative, root))

const GLOBALS = {
    '@tiptap/core': 'core',
    '@tiptap/pm/state': 'pmState',
    'prosemirror-state': 'pmState',
    '@tiptap/pm/view': 'pmView',
    'prosemirror-view': 'pmView',
    '@tiptap/pm/model': 'pmModel',
    'prosemirror-model': 'pmModel',
}

const filamentTipTap = {
    name: 'filament-tiptap',
    setup(build) {
        build.onResolve({ filter: /^(@tiptap\/core|@tiptap\/pm\/(state|view|model)|prosemirror-(state|view|model))$/ }, (args) => ({
            path: args.path,
            namespace: 'filament-tiptap',
        }))

        build.onLoad({ filter: /.*/, namespace: 'filament-tiptap' }, (args) => ({
            contents: `module.exports = window.FilamentRichEditor.tiptap.${GLOBALS[args.path]}`,
            loader: 'js',
        }))

        build.onResolve({ filter: /^(@tiptap\/pm\/transform|prosemirror-transform)$/ }, () => ({
            path: path('resources/js/collaboration/transform-shim.js'),
        }))
    },
}

const result = await build({
    absWorkingDir: path('.'),
    entryPoints: ['resources/js/collaboration/index.js'],
    bundle: true,
    format: 'esm',
    target: 'es2020',
    minify: true,
    legalComments: 'eof',
    outfile: 'resources/dist/js/collaboration.js',
    plugins: [filamentTipTap],
    metafile: true,
    logLevel: 'info',
})

const inputs = result.metafile.inputs

for (const forbidden of ['prosemirror-state/', 'prosemirror-view/', 'prosemirror-model/', 'prosemirror-transform/', '@tiptap/core/']) {
    if (Object.keys(inputs).some((input) => input.includes(`node_modules/${forbidden}`))) {
        throw new Error(`A second copy of ${forbidden} made it into the bundle.`)
    }
}
