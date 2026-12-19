import { describe, expect, it } from 'vitest'
import { bioPathname } from '../app/utils/bioRouting'
import { getShortCodeRedirectTarget } from '../app/utils/shortCodeRedirect'

describe('reverse proxy bio routing', () => {
  it('normalizes a proxy-encoded profile marker for images and outbound actions', () => {
    expect(bioPathname(new URL('https://247.bd/%40creator/og.png'))).toBe('/@creator/og.png')
    expect(bioPathname(new URL('https://247.bd/%40creator/out/action'))).toBe('/@creator/out/action')
    expect(bioPathname(new URL('https://247.bd/@creator/og.png'))).toBe('/@creator/og.png')
  })
  it('does not decode encoded path separators or double-encoded markers', () => {
    expect(bioPathname(new URL('https://247.bd/%40creator%2Fother/og.png'))).toBe('/@creator%2Fother/og.png')
    expect(bioPathname(new URL('https://247.bd/%2540creator/og.png'))).toBe('/%2540creator/og.png')
  })
  it('keeps Nuxt error handling on the frontend instead of redirecting it to Laravel', () => {
    expect(getShortCodeRedirectTarget('GET', new URL('https://247.bd/__nuxt_error?statusCode=404'), 'https://api.247.bd/api/v1')).toBeNull()
  })
})
