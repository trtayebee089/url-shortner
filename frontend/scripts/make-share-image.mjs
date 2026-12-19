// Builds the 1200x630 social share card: node scripts/make-share-image.mjs
import { readFileSync, writeFileSync } from 'node:fs'
import satori from 'satori'
import { Resvg } from '@resvg/resvg-js'

const root = new URL('../app/', import.meta.url)
const read = path => readFileSync(new URL(path, root))
const logo = `data:image/png;base64,${read('public/images/247bd-logo-v2-20261124.png').toString('base64')}`
const text = (children, style) => ({ type: 'div', props: { style: { display: typeof children === 'string' ? 'block' : 'flex', ...style }, children } })

const svg = await satori({ type: 'div', props: {
  style: { display: 'flex', flexDirection: 'column', justifyContent: 'space-between', width: 1200, height: 630, boxSizing: 'border-box', background: '#faf9f6', color: '#183b25', fontFamily: 'Latin', padding: 72 },
  children: [
    { type: 'img', props: { src: logo, width: 314, height: 80 } },
    text([
      text('One free page for everything you share.', { width: 900, fontSize: 68, lineHeight: 1.1, letterSpacing: -2 }),
      text('Link in bio · Short links · QR codes · Analytics', { fontSize: 30, marginTop: 26, color: '#335b3c' }),
    ], { flexDirection: 'column', width: '100%' }),
    text([
      text('247.bd/@you', { display: 'flex', background: '#d8ec29', borderRadius: 40, padding: '14px 30px', fontSize: 30 }),
      text('Built for Bangladesh', { display: 'flex', fontSize: 26, color: '#335b3c' }),
    ], { justifyContent: 'space-between', alignItems: 'center', width: '100%', height: 70 }),
  ],
} }, { width: 1200, height: 630, fonts: [{ name: 'Latin', data: read('server/assets/bio-fonts/latin.woff'), weight: 400, style: 'normal' }] })

writeFileSync(new URL('public/images/247bd-share-1200x630.png', root), new Resvg(svg).render().asPng())
console.log('Wrote public/images/247bd-share-1200x630.png')
