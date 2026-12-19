import { recordBehaviour, pageContext } from '~/utils/tracking'

export default defineNuxtPlugin((app) => {
  const router = useRouter()
  let previous = ''
  app.hook('page:finish', () => {
    if (router.currentRoute.value.fullPath !== previous) {
      previous = router.currentRoute.value.fullPath
      recordBehaviour('page_view')
    }
  })
  document.addEventListener('click', (event) => {
    if (pageContext(location.pathname).page_type === 'admin') return
    const element = (event.target as Element)?.closest<HTMLElement>('[data-track-event]')
    if (element?.dataset.trackEvent === 'select_plan') recordBehaviour('select_plan', { plan_id: Number(element.dataset.planId), billing_interval: element.dataset.interval === 'year' ? 'year' : 'month' })
  })
})
