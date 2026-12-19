import { packageFeed } from '../../utils/packageFeed'
export default defineEventHandler(event => packageFeed(event, 'csv'))
