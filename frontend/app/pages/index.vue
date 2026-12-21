<script setup lang="ts">
useSeoPage('Free link in bio page, URL shortener and QR codes', '247.bd is a free link in bio tool: one page for all your links, with a URL shortener, QR codes and click analytics included. Free to start, for creators and businesses anywhere.', '/')
const theme = ref(0), handle = ref('')
async function startPage() { await navigateTo({path:'/dashboard/bio',query:handle.value?{username:handle.value}:{}}) }
const themes = ['#e9c4f3', '#d9efb5', '#f6b49b']
const faqs: [string, string][] = [
  ['What is a link in bio?', 'A link in bio is the single clickable link in your social media profile. A link in bio page, like the one 247.bd gives you, sits behind that link and holds all the places you want to send people.'],
  ['Is 247.bd free?', 'Yes. The free plan includes a bio page, short links, a QR code and analytics. Paid plans start at $3 a month and add branding removal, the developer API, email sign-ups and a custom domain.'],
  ['Where can I use 247.bd?', 'Anywhere. 247.bd works in any country and your page can be written in any language. Paid plans are billed in US dollars.'],
  ['What is a 247.bd bio page?', 'It is a personal page for your links, social profiles and content. Share your 247.bd/@username address so people can find everything you want to share in one place.'],
  ['Can I make it look like me?', 'Yes. Add your name, bio and avatar, arrange your links, and choose a theme. Preview your page before publishing it.'],
  ['Where can I share my page?', 'Add your page URL to your Instagram, TikTok or other social bio, your email signature, or your business card. You can also download a QR code from the editor.'],
  ['Can I see which links people click?', 'Your bio insights show page views, link clicks and approximate visitor trends. Automated previews are excluded where detected.'],
  ['Can I still shorten a regular link?', 'Absolutely. Create short links from the quick form below, or use your dashboard to manage destinations and view their analytics.'],
  ['How do I publish my page?', 'Create an account, verify your email, and open Bio Page in your dashboard. Claim a username, add your content, and publish when you are ready.'],
]
const config = useRuntimeConfig()
useHead({ script: [
  { key: 'home-faq', type: 'application/ld+json', innerHTML: JSON.stringify({ '@context': 'https://schema.org', '@type': 'FAQPage', mainEntity: faqs.map(([name, text]) => ({ '@type': 'Question', name, acceptedAnswer: { '@type': 'Answer', text } })) }) },
  { key: 'home-app', type: 'application/ld+json', innerHTML: JSON.stringify({ '@context': 'https://schema.org', '@type': 'WebApplication', name: '247.bd', url: config.public.siteUrl, applicationCategory: 'BusinessApplication', operatingSystem: 'Web', browserRequirements: 'Requires a modern web browser', description: 'Free link in bio page with a URL shortener, QR codes and click analytics.', featureList: ['Link in bio page', 'URL shortener with custom aliases', 'QR codes', 'Page and link analytics', 'Templates and themes', 'Custom domain'], offers: { '@type': 'Offer', price: '0', priceCurrency: 'USD', description: 'Free plan' } }) },
] })
</script>

<template>
  <div class="creator-home">
    <section class="creator-hero">
      <div class="creator-wrap hero-grid">
        <div class="hero-copy">
          <p class="creator-eyebrow">YOUR LINKS. YOUR PEOPLE. YOUR SPACE.</p>
          <h1>A link in bio. <br>A world of <br><span class="hero-word">you.</span></h1>
          <p class="hero-description">Everything you create, sell and share, together on one free bio page, with short links, QR codes and real analytics included. Free to start, wherever you are.</p>
          <form class="hero-claim-form" @submit.prevent="startPage"><label><span>247.bd/@</span><input v-model="handle" aria-label="Your username" placeholder="yourname" maxlength="30" pattern="[A-Za-z0-9][A-Za-z0-9_-]{1,28}[A-Za-z0-9]" title="Use 3–30 letters, numbers, underscores or hyphens" /></label><button type="submit" class="creator-button plum-button">Get started free <span aria-hidden="true">↗</span></button></form><a href="#possibilities" class="hero-text-link">Explore the possibilities ↓</a>
          <p class="hero-small">Your next chapter starts at <strong>247.bd/@you</strong></p>
        </div>
        <div class="hero-art" aria-label="Illustrative creator bio page">
          <span class="orbit orbit-one" aria-hidden="true"/><span class="orbit orbit-two" aria-hidden="true"/>
          <div class="floating-label label-top"><span class="label-spark" aria-hidden="true">✳</span> A little more you.</div>
          <div class="creator-phone" :style="{ backgroundColor: themes[theme] }">
            <div class="phone-top"><span>9:41</span><span aria-hidden="true">● ▰</span></div>
            <img src="/images/creator-portrait.webp" alt="" class="phone-portrait" width="650" height="850" fetchpriority="high">
            <div class="phone-content"><p class="phone-handle">@maya-creates</p><p class="phone-bio">Making things. Finding joy. ✷</p><div class="phone-socials" aria-hidden="true">◎ &nbsp; ▶ &nbsp; ♫ &nbsp; ↗</div><div class="demo-link"><span>✳</span> A little about me <span>↗</span></div><div class="demo-link"><span>♫</span> My latest playlist <span>↗</span></div><div class="demo-link"><span>↗</span> Let’s work together <span>↗</span></div><span class="phone-brand"><BrandImage size="sm" /></span></div>
          </div>
          <div class="floating-url"><span aria-hidden="true">↗</span> 247.bd/@maya-creates</div>
          <div class="theme-picker"><span>Make it your vibe</span><div><button v-for="(color, i) in themes" :key="color" type="button" :aria-label="`Preview ${['lilac', 'sage', 'peach'][i]} theme`" :aria-pressed="theme === i" :style="{ backgroundColor: color }" @click="theme = i"><span v-if="theme === i" aria-hidden="true">✓</span></button></div></div>
          <span class="art-star" aria-hidden="true">✳</span><p class="demo-caption"><a href="/@maya-creates">See this example page</a> · try a color</p>
        </div>
      </div>
      <div class="creator-ticker" aria-label="Made for creators, small businesses, artists and you"><span>Creators</span><i>✳</i><span>Small businesses</span><i>✳</i><span>Artists</span><i>✳</i><span>Big ideas</span><i>✳</i><span>You.</span></div>
    </section>

    <section id="possibilities" class="creator-section create-section">
      <div class="creator-wrap story-grid">
        <div class="build-art" aria-label="Example of a customizable bio page">
          <div class="mini-editor"><div class="editor-heading"><span class="editor-mark">↗</span><strong>Your page, your way</strong><span class="editor-dots">•••</span></div><div class="editor-profile"><img src="/images/creator-portrait.webp" alt="" width="48" height="48" loading="lazy"><div><strong>Maya Creates</strong><span>247.bd/@maya-creates</span></div><span class="editor-check">✓</span></div><div v-for="(link, i) in ['My creative corner', 'Listen to my playlist', 'Say hello']" :key="link" class="editor-row"><span class="drag-mark" aria-hidden="true">⠿</span><span class="editor-link-icon" :class="`icon-${i}`">{{ ['↗', '♫', '✉'][i] }}</span><strong>{{ link }}</strong><span class="editor-toggle"/></div><div class="editor-add">+ &nbsp; Your next idea goes here</div></div>
          <div class="style-chip"><span aria-hidden="true">✦</span> A style for every side of you.</div>
          <span class="build-star" aria-hidden="true">✳</span>
        </div>
        <div class="story-copy"><p class="creator-eyebrow">LESS SETUP. MORE SELF-EXPRESSION.</p><h2>A page that <br>feels like <em>you.</em></h2><p>Pick a theme. Add your favorite links. Bring your personality. Go from a blank page to your own corner of the internet in minutes.</p><NuxtLink to="/dashboard/bio" class="creator-button plum-button">Make it yours <span aria-hidden="true">↗</span></NuxtLink></div>
      </div>
    </section>

    <section class="creator-section share-section">
      <div class="creator-wrap story-grid"><div class="story-copy"><p class="creator-eyebrow">ONE LINK. EVERYWHERE YOU ARE.</p><h2>Small link. <br>Big possibilities.</h2><p>Your social bio, your next event, the back of a business card. Wherever people find you, help them find everything else.</p><NuxtLink to="/dashboard/bio" class="creator-button lime-button">Find your people <span aria-hidden="true">↗</span></NuxtLink></div><div class="share-art" aria-label="Example bio page sharing options"><div class="share-profile"><img src="/images/creator-plants.webp" alt="Green plants in a sunlit creative space" width="650" height="550" loading="lazy"><div><span>THE EVERYDAY STUDIO</span><strong>Room to grow.</strong><span>Plants, projects & little joys.</span></div></div><div class="qr-card"><img src="/images/247bd-home-qr.svg" width="112" height="112" alt="Scan to visit 247.bd" loading="lazy"><span>Scan. Meet 247.bd.</span></div><a class="share-url" href="/@everyday-studio">247.bd/@everyday-studio <span aria-hidden="true">↗</span></a><span class="share-asterisk" aria-hidden="true">✳</span><span class="share-caption">Example profile</span></div></div>
    </section>

    <section class="creator-section insights-section"><div class="creator-wrap story-grid"><div class="insights-art"><div class="insights-card"><div class="insights-heading"><span>YOUR BIO INSIGHTS</span><span>Last 7 days ↙</span></div><div class="insights-numbers"><div><span>Page views</span><strong>2,486</strong></div><div><span>Link clicks</span><strong>1,204</strong></div></div><svg class="insights-chart" viewBox="0 0 420 150" role="img" aria-label="Illustrative chart showing increasing engagement"><path d="M0 130H420M0 80H420M0 30H420" stroke="#e8e4db" stroke-dasharray="4 5"/><path d="M0 138L42 118L84 125L126 74L168 92L210 65L252 79L294 32L336 49L378 16L420 22" fill="none" stroke="#335b3c" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="378" cy="16" r="7" fill="#d5ee94" stroke="#335b3c" stroke-width="3"/></svg><div class="chart-days"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div><div class="insights-link"><span>↗ &nbsp; My latest project</span><strong>482 clicks</strong></div><p>Illustrative analytics · demo data</p></div><span class="insights-note">More insight. <br>More connection.</span></div><div class="story-copy"><p class="creator-eyebrow">GET TO KNOW YOUR AUDIENCE.</p><h2>See what <br>clicks.</h2><p>Discover what brings people to your page and which links they love. Use views, clicks and visitor trends to decide what to share next.</p><NuxtLink to="/dashboard/bio-insights" class="creator-button plum-button">Explore your insights <span aria-hidden="true">↗</span></NuxtLink></div></div></section>

    <section class="creator-gallery"><div class="creator-wrap"><p class="creator-eyebrow">MANY SIDES. ONE YOU.</p><h2>Whatever you’re into, <br>bring it all together.</h2><div class="gallery-grid"><article class="gallery-tile music-tile"><img src="/images/creator-music.webp" alt="A microphone ready for the next performance" width="650" height="700" loading="lazy"><div><span>FOR THE NEXT BIG THING</span><h3>Your sound. <br>Your stage.</h3></div></article><article class="gallery-tile creative-tile"><span class="tile-flower" aria-hidden="true">✳</span><div><span>FOR YOUR CREATIVE SIDE</span><h3>Made by you. <br>Shared with everyone.</h3></div></article><article class="gallery-tile plant-tile"><img src="/images/creator-plants.webp" alt="A collection of houseplants" width="650" height="550" loading="lazy"><div><span>FOR THAT THING YOU LOVE</span><h3>Let your <br>ideas grow.</h3></div></article></div><NuxtLink to="/dashboard/bio" class="creator-button plum-button">Create your own space <span aria-hidden="true">↗</span></NuxtLink></div></section>

    <section id="short-links" class="short-links-section"><div class="creator-wrap"><div class="short-links-heading"><div><p class="creator-eyebrow">A LITTLE SHORTER. A LOT EASIER.</p><h2>Long URL? <br>Let’s keep it short.</h2></div><p>Your bio page is just the beginning. Turn any destination into a short, shareable 247.bd link.</p></div><div class="home-shortener"><UrlShortenerForm landing /></div></div></section>

    <section class="creator-faq"><div class="creator-wrap"><p class="creator-eyebrow">GOOD TO KNOW</p><h2>A few things <br>you might be wondering.</h2><p class="faq-lede"><strong>247.bd is a free link in bio tool.</strong> It gives you one page at 247.bd/@username for all your links, plus a URL shortener, QR codes and click analytics, for creators and businesses anywhere in the world.</p><div class="faq-list"><details v-for="item in faqs" :key="item[0]"><summary>{{ item[0] }}<span aria-hidden="true">+</span></summary><p>{{ item[1] }}</p></details></div><p class="faq-help">Still curious? <NuxtLink to="/contact">Let’s talk.</NuxtLink></p></div></section>
    <section class="creator-final"><div class="creator-wrap"><span class="final-spark" aria-hidden="true">✳</span><p class="creator-eyebrow">IT STARTS WITH ONE LINK.</p><h2>Make room <br>for all of <em>you.</em></h2><NuxtLink to="/dashboard/bio" class="creator-button pink-button">Get started with 247.bd <span aria-hidden="true">↗</span></NuxtLink><p>Bio pages. Short links. New possibilities.</p></div></section>
  </div>
</template>
