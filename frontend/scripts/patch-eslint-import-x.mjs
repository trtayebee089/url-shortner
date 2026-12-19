// minimatch 11 removes makeRe in favor of bounded glob matching.
// Keep import-x's allow/forbid rule on the patched matcher without disabling it.
import { readFileSync, writeFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { dirname, join } from 'node:path'
const require = createRequire(import.meta.url)
const root = dirname(require.resolve('eslint-plugin-import-x/package.json'))
const patches = [
  ['lib/rules/no-internal-modules.js', [['import { makeRe }', 'import { minimatch }'], ['.map(p => makeRe(p))', '.map(p => ({ test: path => minimatch(path, p) }))']]],
  ['lib/index.cjs', [['(0, minimatch.makeRe)(p)', '({ test: path => (0, minimatch.minimatch)(path, p) })']]],
]
for (const [file, replacements] of patches) {
  const path = join(root, file)
  let source = readFileSync(path, 'utf8')
  for (const [before, after] of replacements) {
    if (!source.includes(before) && !source.includes(after)) throw new Error(`Review import-x matcher compatibility: ${file}`)
    source = source.replaceAll(before, after)
  }
  writeFileSync(path, source)
}
