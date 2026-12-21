import type { ResourceArticle } from '../composables/useResources'

// Comparison pages. Statements about other products are limited to what their own
// published plan pages said when checked in December 2026, and carry no prices:
// those change often, so readers are sent to the vendor for current figures.
export const comparisonArticles: ResourceArticle[] = [
  {
    slug: '247bd-vs-linktree', category: 'Comparisons', date: 'Dec 21, 2026', readTime: '',
    title: '247.bd vs Linktree: which link in bio tool fits you?',
    description: 'A fair comparison of 247.bd and Linktree: what each includes for free, where they differ on short links, analytics, selling and custom domains, and who each one suits.',
    faqs: [
      ['Is 247.bd a Linktree alternative?', 'Yes. Both give you one page for all your links. 247.bd also includes a URL shortener with its own analytics in the same account, while Linktree offers more tools for selling and a wider range of integrations.'],
      ['Which is cheaper, 247.bd or Linktree?', 'Both have a free plan. 247.bd paid plans start at $3 a month. Linktree’s prices vary by country and change over time, so check its pricing page for the current figure.'],
      ['Can I move from Linktree to 247.bd?', 'Yes. Create your 247.bd page, add the same links, then replace the address in your social profiles. There is no import tool, so links are added by hand.'],
    ],
    sections: [
      { heading: 'The short answer', paragraphs: [
        'Choose 247.bd if you want a simple link in bio page with a URL shortener, QR code and analytics in one free account, and low-priced upgrades. Choose Linktree if you want to sell products from your page or need its larger range of integrations and commerce features.',
        'Both are link in bio tools and both have a free plan. The difference is in what surrounds the page.',
      ] },
      { heading: 'At a glance', paragraphs: [
        'This table covers the points people ask about most. Details for Linktree reflect its published plans in December 2026 and may have changed.',
      ], table: { headers: ['', '247.bd', 'Linktree'], rows: [
        ['Free plan', 'Yes', 'Yes'],
        ['Link in bio page', 'Yes, at 247.bd/@username', 'Yes, at linktr.ee/username'],
        ['URL shortener', 'Built in, with custom endings and per-link analytics', 'Not its focus'],
        ['QR code for your page', 'Free, as an SVG file', 'Available'],
        ['Analytics', 'Views, clicks, top links, referrers and devices on the free plan', 'Basic insights free; more detail on paid plans'],
        ['Selling products', 'Not available', 'Available'],
        ['Email sign-ups', 'Pro plan and above', 'Available'],
        ['Custom domain', 'Premium plan', 'Check current plans'],
        ['Paid plans', 'From $3 a month', 'Several paid tiers; see its pricing page'],
      ] } },
      { heading: 'What both do well', paragraphs: [
        'Either tool will give you a clean, mobile-friendly page with your links as buttons, your social icons and a choice of designs. Both let you reorder links, hide them without deleting them and see how many people visited. For the basic job of turning one profile link into many, they are equivalent.',
      ] },
      { heading: 'Where 247.bd is different', paragraphs: [
        'The main difference is the URL shortener. A 247.bd account includes managed short links with custom endings, expiry dates, the ability to change the destination later and a click history for each link. If you promote things outside your bio, in newsletters, video descriptions or print, you can track each one without a second tool.',
        'Analytics are included on the free plan: page views, link clicks, your most-clicked links, referrers and device types. Visits are counted without storing visitors’ IP addresses.',
        'Upgrades are priced low and each adds a specific thing. Lite removes the 247.bd badge and adds the developer API. Pro adds email sign-up collection, with CSV and Excel export and a webhook. Premium adds a custom domain.',
      ] },
      { heading: 'Where Linktree is stronger', paragraphs: [
        'Linktree is the larger and longer-established product, and it shows in breadth. It offers tools for selling products and courses directly from your page, a wide catalogue of integrations with other services, and more link types and embeds.',
        'If your page needs to take payments, or you rely on a specific integration, Linktree is the more capable choice today. 247.bd does not offer selling from the page.',
      ] },
      { heading: 'Pricing', paragraphs: [
        '247.bd is free to start, with paid plans from $3 a month and a lower rate when paid yearly. Prices are listed in US dollars on the pricing page.',
        'Linktree has a free plan and several paid tiers. Its prices differ by country and have changed more than once, so we do not quote them here. Check Linktree’s own pricing page for what applies to you.',
      ] },
      { heading: 'Who should choose which', paragraphs: [
        'Neither is better for everyone.',
      ], bullets: [
        'Choose 247.bd if you want the page, short links, QR code and analytics together for free.',
        'Choose 247.bd if you share links in print or in campaigns and want each one tracked.',
        'Choose 247.bd if you want a short address and low-cost upgrades.',
        'Choose Linktree if you want to sell from your page.',
        'Choose Linktree if you depend on a particular integration it supports.',
      ] },
      { heading: 'Switching', paragraphs: [
        'Moving between link in bio tools takes a few minutes. Create your new page, add the same links in the same order, publish, and replace the address in each social profile. Leave the old page live for a few weeks with a link to the new one, because older posts and printed materials may still point to it.',
      ] },
    ],
  },
  {
    slug: '247bd-vs-bitly', category: 'Comparisons', date: 'Dec 21, 2026', readTime: '',
    title: '247.bd vs Bitly: URL shorteners compared',
    description: 'How 247.bd and Bitly compare for shortening links: free plan limits, custom endings, analytics, QR codes, link in bio pages and who each one suits.',
    faqs: [
      ['Is 247.bd a Bitly alternative?', 'Yes, for individuals and small teams. Both shorten links, support custom endings and report clicks. Bitly is aimed more at large organisations, with branded short domains and enterprise controls.'],
      ['How many links can I create for free on Bitly?', 'Bitly’s own plan information, checked in December 2026, lists 5 links a month on its free plan. Check Bitly for the current limit.'],
      ['Does 247.bd include a link in bio page?', 'Yes. Every account includes a link in bio page at 247.bd/@username alongside the URL shortener, on the free plan.'],
    ],
    sections: [
      { heading: 'The short answer', paragraphs: [
        'Choose 247.bd if you are an individual, creator or small business that wants short links, a link in bio page, a QR code and analytics together in one free account. Choose Bitly if you are a larger organisation that needs branded short domains, team controls and enterprise support.',
      ] },
      { heading: 'At a glance', paragraphs: [
        'Details for Bitly reflect its published plans in December 2026 and may have changed.',
      ], table: { headers: ['', '247.bd', 'Bitly'], rows: [
        ['Free plan', 'Yes', 'Yes, with a monthly cap on new links'],
        ['Custom endings', 'Yes', 'Yes, limited on the free plan'],
        ['Change the destination later', 'Yes', 'On paid plans'],
        ['Expiry dates', 'Yes', 'Check current plans'],
        ['Click analytics', 'History, referrers and devices on the free plan', 'Yes; depth depends on plan'],
        ['Link in bio page', 'Included free', 'Available as a separate feature'],
        ['QR codes', 'Free for your page', 'Yes, with monthly limits'],
        ['Branded short domain', 'Not for short links', 'Yes, on paid plans'],
        ['API', 'Lite plan and above', 'Yes'],
        ['Paid plans', 'From $3 a month', 'Several paid tiers; see its pricing page'],
      ] } },
      { heading: 'What both do well', paragraphs: [
        'Both turn a long address into a short one that redirects reliably, let you choose a readable ending and tell you how many times the link was opened. For a one-off link in a message or on a slide, either does the job.',
      ] },
      { heading: 'Where 247.bd is different', paragraphs: [
        'A 247.bd account is a URL shortener and a link in bio page together. The same sign-in manages your short links and your page at 247.bd/@username, and both have analytics. For someone whose links live mostly on social media, that removes the need for two tools.',
        'Managed short links can be pointed at a new destination at any time, can carry an expiry date and keep a click history with referrers and device types. These are part of the free plan.',
        'Paid plans are priced for individuals. They add badge removal and the developer API, then email sign-up collection, then a custom domain for your page.',
      ] },
      { heading: 'Where Bitly is stronger', paragraphs: [
        'Bitly is built for scale. It offers branded short domains, so links use your own domain name instead of a shared one, along with team workspaces, bulk tools, a mature API and enterprise support and compliance features.',
        'If you run campaigns across a large organisation, need every link on your own short domain or require enterprise agreements, Bitly is the stronger choice. 247.bd short links use the 247.bd domain.',
      ] },
      { heading: 'Free plan limits', paragraphs: [
        'This is where most individuals notice a difference. Bitly’s plan information in December 2026 lists 5 new links a month on its free plan, with small monthly allowances for QR codes. That suits occasional use and becomes restrictive if you create links regularly.',
        'On 247.bd, creating and managing short links with analytics is part of the free plan. Limits and prices on both services can change, so check each pricing page before you commit.',
      ] },
      { heading: 'Who should choose which', paragraphs: [
        'The right tool depends on scale.',
      ], bullets: [
        'Choose 247.bd if you want short links and a link in bio page in one account.',
        'Choose 247.bd if you create links regularly and want to stay on a free plan.',
        'Choose 247.bd if you need to change destinations or set expiry dates without paying.',
        'Choose Bitly if you need links on your own branded short domain.',
        'Choose Bitly if you need team management and enterprise support.',
      ] },
      { heading: 'A note on existing links', paragraphs: [
        'Short links cannot be moved between services: a link created on one shortener keeps working only while that account does. If you switch, leave your old links in place and create new ones on the new service from then on.',
      ] },
    ],
  },
  {
    slug: 'link-in-bio-vs-website', category: 'Comparisons', date: 'Dec 21, 2026', readTime: '',
    title: 'Link in bio page vs website: which do you need?',
    description: 'How a link in bio page differs from a website in cost, effort and purpose, when one is enough, and how to use both together.',
    faqs: [
      ['Can a link in bio page replace a website?', 'For many creators and small businesses, yes, when their content, bookings and sales already happen on other platforms. A business that needs detailed pages, its own checkout or search visibility for many topics still needs a website.'],
      ['Is a link in bio page good for SEO?', 'It can appear in search results for your name or brand. It will not rank for many different topics, because it is a single short page. A website is the better tool for that.'],
      ['Should I link my website from my link in bio page?', 'Yes. Link to the specific pages people want, such as your shop, your booking page or your contact page, rather than only to the home page.'],
    ],
    sections: [
      { heading: 'The short answer', paragraphs: [
        'A link in bio page is a signpost. A website is a destination. If what you offer already lives on social platforms, marketplaces, booking tools or streaming services, a link in bio page is enough. If you need pages of detail, your own checkout or to be found in search for many topics, you need a website, and the link in bio page becomes the fast route into it.',
      ] },
      { heading: 'How they differ', paragraphs: [
        'The two are built for different moments.',
      ], table: { headers: ['', 'Link in bio page', 'Website'], rows: [
        ['Purpose', 'Send visitors onward quickly', 'Hold detailed content and services'],
        ['Setup time', 'Minutes', 'Days to weeks'],
        ['Cost', 'Free or a few dollars a month', 'Domain, hosting and often a builder or developer'],
        ['Maintenance', 'Edit a list of links', 'Updates, security and content upkeep'],
        ['Pages', 'One', 'As many as you need'],
        ['Best on', 'Phones, from a social profile', 'Any device, from search or direct visits'],
        ['Search visibility', 'Your name or brand', 'Many topics, with the right content'],
        ['Selling', 'Links to where you sell', 'Your own checkout'],
      ] } },
      { heading: 'When a link in bio page is enough', paragraphs: [
        'Plenty of people run their whole online presence without a website.',
      ], bullets: [
        'Creators whose work is on video, audio or social platforms.',
        'Musicians whose releases are on streaming services.',
        'Sellers who use a marketplace or a hosted shop.',
        'Service providers who take bookings through a booking tool or by message.',
        'Anyone starting out who wants to be findable today.',
      ] },
      { heading: 'When you need a website', paragraphs: [
        'A website earns its cost when a single page cannot hold what you need to say or do.',
      ], bullets: [
        'You publish articles, guides or documentation.',
        'You sell through your own checkout.',
        'Customers expect detailed product or service pages.',
        'You want to appear in search for topics beyond your name.',
        'You need pages for policies, careers or support.',
      ] },
      { heading: 'Using both together', paragraphs: [
        'Most established businesses use both. The website holds the detail. The link in bio page is what goes in social profiles, because visitors arriving from a phone want the right page in one tap, not a home page to explore.',
        'Link to the specific pages people ask for: this week’s offer, the booking form, the contact page. Update those links as your priorities change, and leave the website itself alone.',
      ] },
      { heading: 'Your own domain', paragraphs: [
        'One reason people build a website is to have their own address. A link in bio page can use one too. On the 247.bd Premium plan you can connect a domain you own, such as links.yourname.com, so your page is reached at your address rather than ours.',
      ] },
      { heading: 'Cost and effort', paragraphs: [
        'A link in bio page costs nothing to start and takes minutes. A website has ongoing costs: a domain name, hosting, a builder subscription or a developer, and time spent keeping it current and secure. Neither figure is large for an established business, but for someone starting out, the difference decides whether they get online this week or next quarter.',
        'A sensible path is to start with a link in bio page, learn from its analytics what visitors want, and build a website when a single page is no longer enough.',
      ] },
    ],
  },
  {
    slug: 'how-to-choose-a-link-in-bio-tool', category: 'Comparisons', date: 'Dec 21, 2026', readTime: '',
    title: 'How to choose a link in bio tool: a buyer’s checklist',
    description: 'What to compare when choosing a link in bio tool: free plan limits, design control, analytics, privacy, selling, custom domains and price.',
    faqs: [
      ['What is the best free link in bio tool?', 'The best one is the tool whose free plan covers what you need. Compare what is included without paying: the number of links, analytics, a QR code and whether the tool’s branding can be removed.'],
      ['What should I look for in a link in bio tool?', 'A short, memorable address, a design you can make your own, analytics that show views and clicks, clear pricing and an easy way to leave if your needs change.'],
      ['Are link in bio tools safe?', 'Established tools are safe to use. Check that the service has a privacy policy, uses HTTPS and offers a way to report harmful pages.'],
    ],
    sections: [
      { heading: 'Start with what you need the page to do', paragraphs: [
        'Link in bio tools look alike and differ in what surrounds the page. Before comparing them, write down your main goal. Sending followers to content needs little. Selling products, collecting email addresses or tracking campaigns each need specific features, and those features sit on different plans in different tools.',
      ] },
      { heading: '1. What the free plan really includes', paragraphs: [
        'Every tool advertises a free plan. Read what is in it.',
      ], bullets: [
        'How many links and pages can you have?',
        'Are analytics included, or only a total view count?',
        'Is a QR code included?',
        'Does the page carry the tool’s branding, and can you remove it?',
        'Are there advertisements on your page or links?',
      ] },
      { heading: '2. Your address', paragraphs: [
        'You will say this address aloud and print it. Shorter is better. Check whether your preferred username is available, and whether you can connect your own domain later if you want one.',
      ] },
      { heading: '3. Design control', paragraphs: [
        'Look for templates you can change, not just choose. At a minimum you should be able to set colours, fonts and button shapes, and preview the result on a phone-sized screen before publishing.',
      ] },
      { heading: '4. Analytics', paragraphs: [
        'A view count alone tells you little. Useful analytics show clicks per link, activity over time, where visitors came from and what devices they used. Check how far back the history goes and whether these figures are on the plan you intend to use.',
      ] },
      { heading: '5. Privacy', paragraphs: [
        'Your visitors’ data passes through the tool you choose. Read the privacy policy. Look for what is collected about visitors, whether advertising trackers load on your page by default, and how to request deletion of your own data.',
      ] },
      { heading: '6. Short links', paragraphs: [
        'If you share links outside your bio, in emails, video descriptions or print, a built-in URL shortener saves you a second tool. Check for custom endings, the ability to change a destination later and click counts for each link.',
      ] },
      { heading: '7. Selling and email', paragraphs: [
        'If you want to take payments from your page, check which tools support it and what fees they charge on each sale, as these vary widely. If you only want to grow a mailing list, check for a sign-up form and a way to export the addresses or send them to your email tool.',
      ] },
      { heading: '8. Price and how it grows', paragraphs: [
        'Compare the plan you will need in a year, not only the cheapest one. Note whether prices are monthly or yearly, what currency they are in, and whether a feature you need sits on a much higher tier.',
      ] },
      { heading: '9. Leaving', paragraphs: [
        'Check how easily you could move away. A link in bio page is quick to rebuild elsewhere, but subscribers and short links are not. Prefer tools that let you export your email list, and remember that short links only work while the account that owns them exists.',
      ] },
      { heading: 'How 247.bd answers the checklist', paragraphs: [
        'For reference, this is where 247.bd stands on each point.',
      ], table: { headers: ['Question', '247.bd'], rows: [
        ['Free plan', 'Link in bio page, short links, QR code and analytics'],
        ['Address', '247.bd/@username; custom domain on Premium'],
        ['Design', 'Templates, colours, fonts and button shapes with live preview'],
        ['Analytics', 'Views, clicks, top links, referrers and devices'],
        ['Privacy', 'Visits counted without storing visitors’ IP addresses'],
        ['Short links', 'Custom endings, editable destinations, expiry dates, per-link analytics'],
        ['Selling', 'Not available'],
        ['Email sign-ups', 'Pro plan and above, with CSV and Excel export and a webhook'],
        ['Price', 'Free, then from $3 a month'],
      ] } },
      { heading: 'A quick decision', paragraphs: [
        'If you need a page, short links and analytics without paying, 247.bd covers that. If you need to sell from your page, choose a tool built for commerce. If you need branded short domains across a large team, choose an enterprise link manager. Our comparisons with Linktree and Bitly go into each case.',
      ] },
    ],
  },
]
