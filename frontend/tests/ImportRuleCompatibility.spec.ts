import { Linter } from 'eslint'
import plugin from 'eslint-plugin-import-x'
import { createRequire } from 'node:module'
import { describe, expect, it } from 'vitest'

const require = createRequire(import.meta.url)
describe('patched import rule with minimatch 11', () => {
  for (const [format, implementation] of [['ESM', plugin], ['CommonJS', require('eslint-plugin-import-x')]] as const) {
    it(`${format} still rejects forbidden imports and allows public modules`, () => {
      const linter = new Linter()
      const config = { plugins: { 'import-x': implementation }, rules: { 'import-x/no-internal-modules': ['error', { forbid: ['**/private/**'] }] as const } }
      const forbidden = linter.verify('import thing from "./private/secret.js"', config)
      expect(forbidden.some(message => message.ruleId === 'import-x/no-internal-modules')).toBe(true)
      expect(linter.verify('import thing from "./public/visible.js"', config)).toHaveLength(0)
    })
  }
})
