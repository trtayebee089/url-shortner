import handler from '../utils/bioOg'
import { bioPathname } from '../../utils/bioRouting'
export default defineEventHandler(event => {
  if (/^\/@[a-zA-Z0-9_-]{3,30}\/og\.png$/.test(bioPathname(getRequestURL(event)))) return handler(event)
})
