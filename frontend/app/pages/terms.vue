<script setup lang="ts">
useSeoPage('Terms of service', 'The rules for using 247.bd bio pages, short links and paid plans: acceptable use, payment, refunds, liability and governing law.', '/terms')
const site = useSiteSettings()
const operator = computed(() => site.value.copyright || site.value.name)
</script>
<template>
  <article class="container-shell py-20">
    <div class="article-prose mx-auto max-w-3xl">
      <p class="eyebrow">Legal</p>
      <h1>Terms of service</h1>
      <p>Last updated December 19, 2026</p>

      <h2>1. Agreement</h2>
      <p>These terms are an agreement between you and {{ operator }}, which operates {{ site.name }}<template v-if="site.address"> ({{ site.address }})</template>. By creating an account or using the service you accept them. If you do not agree, do not use the service.</p>

      <h2>2. Your account</h2>
      <p>You must be at least 13 years old, and old enough to enter a contract where you live or have a parent or guardian’s permission. Give accurate details, keep your password and API tokens secret, and tell us promptly if you suspect someone else has used your account. You are responsible for what happens under your account.</p>

      <h2>3. Acceptable use</h2>
      <p>Do not use {{ site.name }} for phishing, malware, spam, scams, illegal content, impersonation, stealing credentials, or to hide a harmful destination. Do not try to break, overload or get around the service’s safety systems. We may remove links or pages, and suspend or close accounts, that break these rules or the law.</p>

      <h2>4. Your content</h2>
      <p>You keep ownership of the links, text and images you add. You give us permission to store and display them so the service can work. You confirm that you have the right to share them. Usernames and custom short-link names are given first come, first served; we may reclaim names that are reserved, misleading or abusive.</p>

      <h2>5. Plans and payment</h2>
      <p>The Starter plan is free. Paid plans are billed in advance for each period at the price shown when you subscribe, and renew until cancelled. Features marked “Upcoming” are not part of what you are buying today. We will give notice before changing the price of a plan you are on; the change applies from your next period.</p>

      <h2>6. Cancellation and refunds</h2>
      <p>You can cancel at any time and keep your paid features until the end of the period you have paid for. If you are not satisfied with a first purchase, ask for a refund within 7 days of payment by emailing <a :href="`mailto:${site.support_email}`">{{ site.support_email }}</a>. Other payments are not refundable unless the law requires it or we fail to provide the paid service.</p>

      <h2>7. Availability</h2>
      <p>We work to keep the service running but do not promise it will be uninterrupted or error-free. We may change or retire features, and will give reasonable notice of changes that remove something you pay for.</p>

      <h2>8. Liability</h2>
      <p>The service is provided “as is”. To the extent the law allows, {{ operator }} is not liable for indirect or consequential loss, lost profit, or lost data, and our total liability to you is limited to the amount you paid us in the 12 months before the claim. Nothing in these terms limits liability that cannot be limited by law.</p>

      <h2>9. Ending these terms</h2>
      <p>You may stop using the service and ask us to delete your account at any time. We may suspend or end your access if you break these terms. Short links and pages stop working when an account is closed.</p>

      <h2>10. Governing law</h2>
      <p>These terms are governed by the laws of the country where {{ operator }} is established. Disputes that cannot be settled by talking to us will be decided by the courts of that country. If you are a consumer, this does not take away any rights or protections the law of the country where you live gives you.</p>

      <h2>11. Changes and contact</h2>
      <p>We may update these terms and will change the date above when we do; continuing to use the service means you accept the update. Contact us at <a :href="`mailto:${site.support_email}`">{{ site.support_email }}</a>. See also our <NuxtLink to="/privacy">Privacy policy</NuxtLink>.</p>
    </div>
  </article>
</template>
