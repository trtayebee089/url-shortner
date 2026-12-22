import { computed } from 'vue'
import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import PricingPlans from '../app/components/PricingPlans.vue'
import PricingFeatureValue from '../app/components/PricingFeatureValue.vue'
import PlanFeatureEditor from '../app/components/PlanFeatureEditor.vue'
import { comparisonGroups, featureStatus, pricingDestination } from '../app/utils/pricing'
import type { Plan } from '../app/types/billing'

afterEach(() => vi.unstubAllGlobals())
const request = vi.fn()
const session = { value: null as string | null }
beforeEach(() => { request.mockReset(); session.value = null; vi.stubGlobal('useApi', () => ({ request })); vi.stubGlobal('useCookie', () => session) })
const plans = [
  {id:1,name:'Starter',slug:'free',monthly_price:0,currency:'USD',features:[],comparison_features:[{key:'bio_page',label:'Personal page',group:'Create',value:'',included:true,status:'available'}]},
  {id:2,name:'Pro',slug:'pro',monthly_price:900,currency:'USD',features:[],comparison_features:[{key:'bio_page',label:'Personal page',group:'Create',value:'',included:true,status:'available'},{key:'ai_tools',label:'AI tools',group:'Grow',value:'',included:true,status:'upcoming'}]},
  {id:3,name:'Premium',slug:'premium',monthly_price:1900,currency:'USD',features:[],comparison_features:[{key:'ai_tools',label:'AI tools',group:'Grow',value:'',included:true,status:'upcoming'}]},
] as Plan[]
describe('public pricing and administration', () => {
  it('sends a signed-in customer straight to Stripe and leaves the link alone for visitors', async () => {
    vi.stubGlobal('computed', computed)
    const navigateTo = vi.fn()
    vi.stubGlobal('navigateTo', navigateTo)
    const payable = plans.map(plan => ({ ...plan, checkout_monthly: plan.monthly_price > 0 })) as Plan[]
    const wrapper = mount(PricingPlans, { props: { plans: payable }, global: { components: { PricingFeatureValue }, stubs: { NuxtLink: {props:['to'],template:'<a :href="to"><slot/></a>'} } } })
    const button = wrapper.findAll('.pricing-plan-button')[1]!
    expect(button.attributes('href')).toBe('/dashboard/billing?plan=2')
    await button.trigger('click')
    expect(request).not.toHaveBeenCalled()
    expect(navigateTo).toHaveBeenLastCalledWith('/dashboard/billing?plan=2')

    session.value = 'token'
    request.mockRejectedValueOnce({ data: { message: 'You already have a subscription. Use Manage billing or contact support.' } })
    await wrapper.findAll('.pricing-plan-button')[2]!.trigger('click')
    await vi.waitFor(() => expect(wrapper.find('.pricing-plan-error').text()).toContain('You already have a subscription'))

    request.mockResolvedValueOnce({ data: { url: 'https://checkout.stripe.com/c/pay' } })
    await button.trigger('click')
    await vi.waitFor(() => expect(navigateTo).toHaveBeenCalledWith('https://checkout.stripe.com/c/pay', { external: true }))
    expect(request).toHaveBeenLastCalledWith('billing/checkout', { method: 'POST', body: { plan_id: 2, interval: 'month' } })
  })
  it('renders the requested prices and a real feature comparison with upcoming badges', () => {
    vi.stubGlobal('computed', computed)
    const wrapper = mount(PricingPlans, { props: { plans }, global: { components: { PricingFeatureValue }, stubs: { NuxtLink: {props:['to'],template:'<a :href="to"><slot/></a>'} } } })
    expect(wrapper.text()).toContain('$9')
    expect(wrapper.text()).toContain('$19')
    expect(wrapper.text()).toContain('$0')
    expect(wrapper.findAll('thead th')).toHaveLength(4)
    expect(wrapper.findAll('tbody')).toHaveLength(2)
    expect(wrapper.findAll('.pricing-upcoming').length).toBeGreaterThan(2)
    expect(wrapper.find('a[href="/register"]').exists()).toBe(true)
    expect(wrapper.find('a[href="/contact?plan=Pro"]').exists()).toBe(true)
    expect(wrapper.text()).not.toContain('Try free for 7 days')
  })
  it('switches to yearly prices, shows the saving and carries the interval into checkout', async () => {
    const yearly = [plans[0]!, { ...plans[1]!, yearly_price: 9000, checkout_monthly: true, checkout_yearly: true }, plans[2]!] as Plan[]
    const wrapper = mount(PricingPlans, { props: { plans: yearly }, global: { components: { PricingFeatureValue }, stubs: { NuxtLink: {props:['to'],template:'<a :href="to"><slot/></a>'} } } })
    expect(wrapper.find('.pricing-interval').text()).toContain('save 17%')
    expect(wrapper.find('a[href="/dashboard/billing?plan=2"]').exists()).toBe(true)
    await wrapper.findAll('.pricing-interval button')[1]!.trigger('click')
    expect(wrapper.text()).toContain('$90.00USD / year')
    expect(wrapper.text()).toContain('Billed yearly · save 17%')
    expect(wrapper.find('a[href="/dashboard/billing?plan=2&interval=year"]').exists()).toBe(true)
    // A plan without a yearly price keeps its monthly price rather than showing nothing.
    expect(wrapper.text()).toContain('$19.00USD / month')
    expect(pricingDestination({ ...yearly[1]!, checkout_yearly: false }, 'year')).toBe('/contact?plan=Pro')
  })
  it('hides the billing period switch when no plan has a yearly price', () => {
    const wrapper = mount(PricingPlans, { props: { plans }, global: { components: { PricingFeatureValue }, stubs: { NuxtLink: {props:['to'],template:'<a :href="to"><slot/></a>'} } } })
    expect(wrapper.find('.pricing-interval').exists()).toBe(false)
  })
  it('merges missing rows as unavailable and never treats unknown status as available', () => {
    expect(comparisonGroups(plans).flatMap(group => group.features)).toHaveLength(2)
    expect(featureStatus()).toBe('unavailable')
    expect(featureStatus({key:'new',label:'New',group:'New',value:'',included:true})).toBe('upcoming')
    expect(pricingDestination({...plans[1]!,checkout_monthly:true})).toBe('/dashboard/billing?plan=2')
  })
  it('lets an administrator edit a feature label, availability and ordering', async () => {
    const rows = plans[1]!.comparison_features!
    const wrapper = mount(PlanFeatureEditor, {props:{modelValue:rows,catalog:{bio_page:{label:'Personal page',group:'Create',implemented:true},ai_tools:{label:'AI tools',group:'Grow',implemented:false}}}})
    await wrapper.get('[aria-label="Feature 1 label"]').setValue('Your personal page')
    expect((wrapper.emitted('update:modelValue')![0]![0] as typeof rows)[0]!.label).toBe('Your personal page')
    await wrapper.get('[aria-label="Include feature 2"]').setValue(false)
    expect((wrapper.emitted('update:modelValue')![1]![0] as typeof rows)[1]!.included).toBe(false)
    await wrapper.get('[aria-label="Move feature 2 up"]').trigger('click')
    expect((wrapper.emitted('update:modelValue')![2]![0] as typeof rows)[0]!.key).toBe('ai_tools')
    expect(wrapper.text()).toContain('UPCOMING')
  })
})
