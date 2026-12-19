<script setup lang="ts">
useSeoPage('Privacy policy', 'What 247.bd collects when you use bio pages and short links, why, how long we keep it, and how to ask for a copy or deletion.', '/privacy')
const site = useSiteSettings()
const operator = computed(() => site.value.copyright || site.value.name)
</script>
<template>
  <article class="container-shell py-20">
    <div class="article-prose mx-auto max-w-3xl">
      <p class="eyebrow">Legal</p>
      <h1>Privacy policy</h1>
      <p>Last updated December 19, 2026</p>

      <h2>Who we are</h2>
      <p>{{ site.name }} is operated by {{ operator }}, based in Bangladesh<template v-if="site.address"> ({{ site.address }})</template>. We decide how the personal data described here is used. Questions and requests go to <a :href="`mailto:${site.support_email}`">{{ site.support_email }}</a>.</p>

      <h2>What we collect</h2>
      <ul>
        <li><strong>Account details:</strong> your name, email address and a securely hashed password. If you sign in with Google or Apple we receive your name, email address and an account identifier from that provider, never your password.</li>
        <li><strong>Content you add:</strong> your username, bio page text, photo, links and social profiles, and the short links you create with their titles, tags and expiry dates. A published bio page is public.</li>
        <li><strong>Visit and click statistics:</strong> the time, the site a visitor came from, device type, browser, operating system, campaign (UTM) values and country. We do not store visitors’ IP addresses. Visitors are counted with a one-way daily code that cannot be turned back into an IP address.</li>
        <li><strong>Billing records:</strong> your plan, invoices and payment status. Card details are handled by the payment provider and never reach our servers.</li>
        <li><strong>Messages:</strong> emails and abuse reports you send us.</li>
      </ul>

      <h2>Why we use it</h2>
      <ul>
        <li>To run your account, bio page and short links, which is necessary to provide the service you signed up for.</li>
        <li>To show you statistics for your own pages and links.</li>
        <li>To keep the service safe: preventing spam, phishing and abuse, and handling reports.</li>
        <li>To send service emails such as verification, password reset and billing notices.</li>
        <li>To meet legal, tax and accounting duties.</li>
      </ul>
      <p>We do not sell personal data.</p>

      <h2>Cookies and advertising</h2>
      <p>We use one essential cookie to keep you signed in, and small cookies that remember choices such as your advertising preference. Advertising and measurement tools (for example Google or Meta) load only if they are switched on for a page and only after you choose “Allow advertising” in the banner. You can change that choice at any time with the “Privacy choices” button. A bio page owner can add their own tracking IDs to their page; those too load only after the visitor allows them.</p>

      <h2>Who we share it with</h2>
      <p>We use trusted companies to run the service: hosting and network providers, an email delivery provider, sign-in providers (Google and Apple) when you choose them, and a payment provider when you pay online. They may process data outside Bangladesh and only on our instructions. We also disclose information when the law requires it.</p>

      <h2>How long we keep it</h2>
      <ul>
        <li>Individual short-link click records: 90 days. Bio page visit records: 30 days. Daily totals without visitor detail are kept longer so your charts keep their history.</li>
        <li>Your account and content: until you delete them or ask us to.</li>
        <li>Invoices and payment records: as long as tax and accounting law requires.</li>
      </ul>

      <h2>Your choices and rights</h2>
      <p>You can edit or delete your links and bio page, and revoke API tokens, from your dashboard. To get a copy of your data, correct it, or delete your account, email <a :href="`mailto:${site.support_email}`">{{ site.support_email }}</a> from the address on your account. We answer within 30 days.</p>

      <h2>Security</h2>
      <p>Connections are encrypted, passwords are hashed, and API tokens are scoped and expire. No online service is perfectly secure; tell us at once if you think your account has been misused.</p>

      <h2>Children</h2>
      <p>{{ site.name }} is not meant for children under 13, and we do not knowingly collect their data.</p>

      <h2>Changes</h2>
      <p>If we change this policy we will update the date above, and tell account holders by email when a change is significant.</p>
    </div>
  </article>
</template>
