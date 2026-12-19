<script setup lang="ts">
useSeoPage('FAQ', 'Answers about 247.bd bio pages, short links, analytics, privacy, custom domains, payment and the free API.', '/faq')
const items: [string, string][] = [["What is a 247.bd bio page?", "Your personal page at 247.bd/@username brings your links, social profiles and content together. Share one address wherever people find you."], ["Is 247.bd free?", "Yes. The Starter plan is free and includes a bio page, short links, analytics and a QR code. Paid plans add higher limits and new features as they are released."], ["Can I change how my page looks?", "Yes. Choose a template in Design, then customize colors, fonts and button shapes. Templates keep your profile and links. English and Bangla text are both supported."], ["Are saved drafts public?", "No. Save draft keeps your changes private. Publish makes your page public, Update published page replaces the live version, and Unpublish takes the page offline."], ["How do I share my page?", "Publish your page, then open Share & QR. Copy the page address, use your phone’s share menu or download your QR code."], ["Can I choose my own short link name?", "Yes. When you create a short link from your dashboard you can pick your own ending, using letters, numbers, hyphens and underscores, as long as nobody has taken it."], ["What happens when I change where a short link goes?", "The same short link starts sending people to the new address straight away. Anything you have already printed or posted keeps working."], ["Do links expire?", "Only if you set an expiry date. After that date the link shows a “link unavailable” page instead of opening the destination."], ["How are visitors counted?", "We count visits without storing anyone’s IP address. Visitor numbers are daily estimates, so the same person on two different days is counted twice."], ["Will analytics slow my links down?", "No. Visitors are sent to your destination first, and the click is recorded afterwards."], ["Can I use my own domain?", "Not yet. Custom domains are planned for the Premium plan. Until then your page lives at 247.bd/@username and your short links at 247.bd."], ["How do I pay for a paid plan?", "Open Billing in your account, or choose a plan on the Pricing page. If online checkout is not available for your plan yet, contact us and we will arrange your subscription."], ["Is there an API?", "Yes, and it is free. Create an API token in your dashboard to make short links and read analytics from your own tools. A token is shown once and expires after 90 days by default."]]
const open = ref<number | null>(0)

useHead({
  script: [{
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'FAQPage',
      mainEntity: items.map(([name, text]) => ({
        '@type': 'Question',
        name,
        acceptedAnswer: { '@type': 'Answer', text },
      })),
    }),
  }],
})
</script>
<template><section class="creator-support-page container-shell grid gap-12 py-20 lg:grid-cols-[.75fr_1.25fr]"><div><p class="eyebrow">Support</p><h1 class="mt-3 text-5xl font-bold tracking-[-0.035em]">Frequently asked questions.</h1><p class="mt-5 text-base text-text-secondary">Plain answers about how 247.bd works today. Still need help? <NuxtLink to="/contact" class="text-brand">Contact us.</NuxtLink></p></div><div class="divide-y divide-border border-y border-border"><div v-for="(item,i) in items" :key="item[0]"><button class="flex w-full items-center justify-between gap-4 py-4 text-left text-sm font-medium" :aria-expanded="open===i" @click="open=open===i?null:i"><span>{{ item[0] }}</span><span class="text-text-muted">{{ open===i?'−':'+' }}</span></button><p v-if="open===i" class="pb-4 text-sm leading-relaxed text-text-secondary">{{ item[1] }}</p></div></div></section></template>
