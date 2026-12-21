import type { ResourceArticle } from '../composables/useResources'

// Long-form guides. Product facts here must match what the app does today.
export const guideArticles: ResourceArticle[] = [
  {
    slug: 'what-is-a-link-in-bio', category: 'Guides', date: 'Dec 21, 2026', readTime: '',
    title: 'What is a link in bio? A complete guide',
    description: 'What “link in bio” means, why social platforms work this way, what a link in bio page is, and how to decide what goes on yours.',
    faqs: [
      ['What does “link in bio” mean?', 'It means the clickable link in a social media profile. Creators say “link in bio” in a post or video because most platforms do not allow clickable links in captions, so the profile is the one place a link works.'],
      ['Is a link in bio page free?', 'It can be. On 247.bd the free plan includes a link in bio page, short links, a QR code and analytics.'],
      ['Do I need a website to use a link in bio?', 'No. A link in bio page is a small hosted page of its own. You only need an account and the places you want to link to.'],
    ],
    sections: [
      { heading: 'The short answer', paragraphs: [
        'A link in bio is the single clickable link in a social media profile. When someone says “link in bio” in a post, a video or a story, they are telling you to open their profile and tap that link.',
        'A link in bio page is the page that sits behind it. Instead of sending people to one destination, the link opens a small page that lists every place you want to send them: your shop, your latest video, your booking form, your other social profiles.',
      ] },
      { heading: 'Why platforms work this way', paragraphs: [
        'Most social platforms do not make links in captions clickable. A web address typed under a photo or a short video is plain text, and nobody copies plain text into a browser. The profile is different: it has a dedicated field for a link, and that link is always tappable.',
        'That leaves you with one working link and many things to promote. Changing the profile link every time you post is tiring, and it breaks older posts that still say “link in bio” but now point somewhere else. A link in bio page solves both problems. The profile link never changes; what is on the page does.',
      ] },
      { heading: 'What a link in bio page contains', paragraphs: [
        'A good page is short and obvious. Most are built from the same few parts.',
      ], bullets: [
        'A name, a photo or logo and a one-line description, so visitors know they are in the right place.',
        'A list of links as large buttons, each with a clear title.',
        'Icons for your social profiles.',
        'Headings or short text to group links when you have more than a handful.',
        'Optionally, a sign-up form to collect email addresses.',
      ] },
      { heading: 'Who uses one', paragraphs: [
        'Anyone with more than one thing to share. Creators link to their newest video, their channel and their merchandise. Musicians link to a new release on every streaming service at once. Small businesses link to a menu, a booking page, directions and a phone number. Freelancers and job seekers link to a portfolio, a CV and a contact form.',
        'The page is not only for social media. The same address fits in an email signature, on a business card, on packaging or behind a QR code on a poster.',
      ] },
      { heading: 'Link in bio page or website?', paragraphs: [
        'They do different jobs. A website holds detail: product pages, articles, policies, a checkout. A link in bio page is a signpost, designed to be read in a few seconds on a phone and to send the visitor onward.',
        'Many people use both, with the link in bio page pointing to the most useful parts of the website. Many others use only the link in bio page, because their content already lives on social platforms, marketplaces and booking tools. If that describes you, you do not need a website to get started.',
      ] },
      { heading: 'What to put on yours', paragraphs: [
        'Start with what you would want a new visitor to do first, and put that at the top. People tap the first one or two links far more than anything below them.',
      ], bullets: [
        'One main action at the top: buy, book, watch, listen or subscribe.',
        'Two to five supporting links. Remove anything you would not miss.',
        'Titles that say what happens next, such as “Book a table” rather than “Click here”.',
        'Your social icons, so visitors can follow you on the platform they prefer.',
      ] },
      { heading: 'How to know it is working', paragraphs: [
        'A link in bio page should tell you how many people opened it and which links they chose. Those two numbers answer most questions: whether your posts are sending people to your profile, and whether the page is sending them where you hoped.',
        'On 247.bd the insights screen shows page views, link clicks, your most-clicked links, where visitors came from and which devices they used. Visits are counted without storing visitors’ IP addresses. If a link near the bottom gets more clicks than the one at the top, move it up.',
      ] },
      { heading: 'How to get one', paragraphs: [
        'On 247.bd you create an account, choose a username and add your links. Your page is published at 247.bd/@username, and that address goes in your social profiles. The free plan includes the page, short links, a QR code and analytics. Paid plans add removal of the 247.bd badge, the developer API, email sign-ups and a custom domain.',
        'The step-by-step version is in our guide to making a link in bio page.',
      ] },
    ],
  },
  {
    slug: 'how-to-make-a-link-in-bio-page', category: 'Guides', date: 'Dec 21, 2026', readTime: '',
    title: 'How to make a link in bio page, step by step',
    description: 'Create a link in bio page in a few minutes: claim a username, add links, choose a design, publish, and add the address to Instagram, TikTok, YouTube and other profiles.',
    faqs: [
      ['How long does it take to make a link in bio page?', 'A few minutes. Creating the account, choosing a username and adding three or four links is enough to publish a first version.'],
      ['Can I change my links after publishing?', 'Yes. Edit the page, then choose Update published page. The address stays the same, so nothing in your social profiles needs changing.'],
      ['Can I change my username later?', 'Not at the moment. On 247.bd a username stays fixed once it is claimed, so choose one you are happy to print.'],
    ],
    sections: [
      { heading: 'Before you start', paragraphs: [
        'Collect the addresses you want to share. Three to six is plenty for a first version: your main destination, one or two supporting links and your social profiles. Decide which one matters most, because it will go at the top.',
      ] },
      { heading: 'Step 1: create an account and verify your email', paragraphs: [
        'Sign up at 247.bd with an email address, or with Google. You will be asked to verify your email before you can publish. This keeps page addresses from being claimed by automated sign-ups.',
      ] },
      { heading: 'Step 2: choose your username', paragraphs: [
        'Open My page in your workspace and choose a username. It becomes your address: 247.bd/@username. A username is 3 to 30 characters and can use letters, numbers, underscores and hyphens.',
        'Pick the name people already know you by, ideally the same handle you use on social media. It stays fixed once claimed, and you will be printing it on things, so keep it short and easy to spell aloud.',
      ] },
      { heading: 'Step 3: add your profile', paragraphs: [
        'Add your name, a photo or logo and a one-line bio. The bio should say what you do in plain words. A visitor who taps through from a video should recognise you immediately.',
      ] },
      { heading: 'Step 4: add your links', paragraphs: [
        'In the editor, add a link for each destination with a title and a web address. Put the most important one first. Use headings or a line of text to group links if the list is getting long, and drag blocks to reorder them.',
        'Each block has a Visible switch. Turn it off to hide a link without deleting it, which is useful for seasonal offers you will bring back later.',
      ], bullets: [
        'Write titles that describe the result: “Watch the new video”, “Order online”, “Book a call”.',
        'Use full web addresses beginning with https.',
        'Add your social profiles in the social links section, so they appear as icons rather than taking up button space.',
      ] },
      { heading: 'Step 5: choose a design', paragraphs: [
        'Open Design and pick a template. A template changes only how the page looks; your profile and links stay as they are. Then adjust the background, text and button colours, the font and the button shape. The phone-sized preview updates as you go.',
        'Keep contrast high. Dark text on a light background, or the reverse, is easier to read outdoors on a phone. The editor warns you when a colour combination is hard to read.',
      ] },
      { heading: 'Step 6: save, preview and publish', paragraphs: [
        'Save draft keeps your changes private. Publish makes the page public at your address. After that, Update published page replaces the live version with your latest draft, and Unpublish takes the page offline.',
        'Open the published address on your own phone before sharing it. Tap every link once.',
      ] },
      { heading: 'Step 7: add the address to your profiles', paragraphs: [
        'Copy your page address from Share & QR and paste it into the link field of each profile. Menu names change from time to time, but the field is usually found in these places.',
      ], bullets: [
        'Instagram: Edit profile, then Links, then Add external link.',
        'TikTok: Edit profile, then Website, where your account has that field.',
        'YouTube: Customise channel, then Links.',
        'X: Edit profile, then Website.',
        'Facebook Page: Edit page info, then Website.',
        'LinkedIn: Edit your intro, then Website or custom button.',
      ] },
      { heading: 'Step 8: share it offline too', paragraphs: [
        'Share & QR also gives you a QR code for your page as an SVG file, which stays sharp at any size. Use it on business cards, menus, posters and packaging. Because the code opens your page rather than a single destination, you can change your links later without reprinting anything.',
      ] },
      { heading: 'Step 9: check your insights after a week', paragraphs: [
        'Open Insights once the page has had some traffic. Look at which links people actually click and reorder the page to match. If the top link is being ignored, rewrite its title before you replace it.',
      ] },
      { heading: 'Common mistakes', paragraphs: [
        'Most pages that underperform have the same few problems.',
      ], bullets: [
        'Too many links. Ten equal buttons give a visitor no reason to choose any of them.',
        'Vague titles such as “Link” or “New”.',
        'An outdated top link promoting something that has ended.',
        'A different address in each profile. Use the same one everywhere so your insights show the whole picture.',
      ] },
    ],
  },
  {
    slug: 'link-in-bio-ideas-and-best-practices', category: 'Guides', date: 'Dec 21, 2026', readTime: '',
    title: 'Link in bio ideas and best practices',
    description: 'What to put on a link in bio page, how to order it, and examples for creators, musicians, small businesses, podcasters and professionals.',
    faqs: [
      ['How many links should a link in bio page have?', 'Between three and seven works well for most people. Visitors decide in a few seconds, and the first two links receive most of the taps.'],
      ['What should be the first link?', 'The one action you most want a new visitor to take right now, such as your latest release, your shop or your booking page.'],
      ['How often should I update my link in bio page?', 'Whenever your main promotion changes. Checking it once a month is a sensible minimum, to remove expired offers and reorder links by what people click.'],
    ],
    sections: [
      { heading: 'Start with one goal', paragraphs: [
        'A link in bio page works best when it has one job. Decide what you most want a visitor to do this month, whether that is to buy, book, watch, listen or subscribe, and build the page around that action. Everything else is supporting material.',
        'A page that gives ten links equal weight asks the visitor to do your prioritising for you. Most will leave instead.',
      ] },
      { heading: 'Order links by importance, not by date', paragraphs: [
        'Position matters more than anything else on the page. The top link gets the most taps, the second gets fewer, and interest falls away quickly after that. Put your goal first, then the links that support it.',
        'Review the order whenever your insights disagree with it. If the fourth link is getting the most clicks, your visitors are telling you what they came for.',
      ] },
      { heading: 'Write titles people can act on', paragraphs: [
        'A title should say what happens after the tap. Compare “Website” with “See this week’s menu”, or “YouTube” with “Watch the full tutorial”. Specific titles are clicked more because they remove doubt.',
      ], bullets: [
        'Begin with a verb: watch, read, book, order, listen, download.',
        'Name the thing: the episode, the product, the event.',
        'Keep it to a few words so it fits on one line on a phone.',
      ] },
      { heading: 'Keep it short', paragraphs: [
        'Three to seven links suit most pages. If you need more, group them under headings such as “Shop”, “Listen” and “Contact”, so a visitor can skip to the right section. Hide links that are out of season rather than leaving them on show.',
      ] },
      { heading: 'Make it look like you', paragraphs: [
        'Visitors arrive from your profile, so the page should feel like a continuation of it. Use the same photo or logo, the same name and colours that match your content. Choose a template close to your style and adjust it rather than starting from nothing.',
        'Readability comes first. Strong contrast between text and background, a clear font and generous button sizes matter more than decoration.',
      ] },
      { heading: 'Ideas for creators', paragraphs: [
        'Lead with your newest piece of work and keep a permanent link to your best.',
      ], bullets: [
        'Latest video or post.',
        'Your channel or main platform.',
        'A “start here” link to your most popular piece.',
        'Brand and collaboration enquiries.',
        'A sign-up form for your email list.',
      ] },
      { heading: 'Ideas for musicians', paragraphs: [
        'Fans use different streaming services, so give each one its own button under the current release.',
      ], bullets: [
        'Listen to the new release, one link per service.',
        'Watch the music video.',
        'Upcoming shows and tickets.',
        'Merchandise.',
        'Mailing list sign-up for release news.',
      ] },
      { heading: 'Ideas for small businesses', paragraphs: [
        'Answer the questions customers ask most: what you offer, when you are open and how to reach you.',
      ], bullets: [
        'Order or book online.',
        'Menu, price list or catalogue.',
        'Directions, as a map link.',
        'Message us on WhatsApp or Messenger.',
        'Opening hours, as a short text block.',
      ] },
      { heading: 'Ideas for podcasters and writers', paragraphs: [
        'Send listeners to the latest episode first, then to the places they can subscribe.',
      ], bullets: [
        'Latest episode or article.',
        'Subscribe links for each podcast app.',
        'The archive or a “best of” list.',
        'Newsletter sign-up.',
        'Support or sponsorship link.',
      ] },
      { heading: 'Ideas for professionals', paragraphs: [
        'Treat the page as a compact introduction for people who have just met you.',
      ], bullets: [
        'Portfolio or selected work.',
        'CV or résumé.',
        'Book a call.',
        'LinkedIn profile.',
        'Email address.',
      ] },
      { heading: 'Use your numbers', paragraphs: [
        'Check your insights regularly. Page views tell you whether your posts are sending people to your profile. Link clicks tell you whether the page is doing its job once they arrive. Referrers show which platform your visitors come from, which helps you decide where to post more.',
        'When you want to know which specific post or campaign sent the traffic, use a short link with its own analytics for that campaign, or add UTM parameters to the destination.',
      ] },
      { heading: 'A monthly checklist', paragraphs: [
        'Five minutes a month keeps a page useful.',
      ], bullets: [
        'Is the top link still your main goal?',
        'Has anything expired or sold out?',
        'Does every link still open the right page?',
        'Do the most-clicked links sit near the top?',
        'Is the same page address used in every profile?',
      ] },
    ],
  },
  {
    slug: 'how-to-make-a-qr-code-for-your-links', category: 'Guides', date: 'Dec 21, 2026', readTime: '',
    title: 'How to make a QR code for your links',
    description: 'How QR codes work, how to make one for your link in bio page, how large to print it, and how to avoid the mistakes that stop codes scanning.',
    faqs: [
      ['Do QR codes expire?', 'A QR code itself never expires: it is only a printed web address. It stops working if the address it points to stops working, so point it at a page you control.'],
      ['How big should a printed QR code be?', 'At least 2 cm by 2 cm for something held in the hand. For signs, divide the scanning distance by ten: a code read from two metres should be about 20 cm wide.'],
      ['Can I change where a QR code goes after printing?', 'Not the code itself, but you can change what is at the address. A code that opens your link in bio page keeps working while you change the links on that page.'],
    ],
    sections: [
      { heading: 'What a QR code is', paragraphs: [
        'A QR code is a web address drawn as a pattern of squares. A phone camera reads the pattern and offers to open the address. Nothing else is stored in the code and nothing connects it to a service: once printed, it will always contain exactly the same address.',
        'That is why the choice of address matters more than the code. If the address stops working, so does every copy you have printed.',
      ] },
      { heading: 'Point the code at a page you can edit', paragraphs: [
        'The safest destination is a page whose address stays the same while its content changes. A link in bio page is ideal: the code opens your page, and you decide later what the page links to. This month it can lead with a seasonal offer; next month, with something else. The print run stays valid.',
        'A short link works the same way for a single destination. You can change where a 247.bd short link sends people without changing the link, so a code made from it can be redirected later.',
      ] },
      { heading: 'Make the code', paragraphs: [
        'On 247.bd, publish your page and open Share & QR. Download the QR code as an SVG file. It is included on the free plan.',
        'SVG is a vector format, which means it can be scaled to any size without blurring. Send the SVG to your printer or place it in your design tool rather than taking a screenshot.',
      ] },
      { heading: 'How large to print it', paragraphs: [
        'Size depends on how far away the phone will be.',
      ], bullets: [
        'Business cards, flyers and packaging: at least 2 cm by 2 cm.',
        'Table cards and menus: 3 to 4 cm.',
        'Posters and shop windows: divide the reading distance by ten. Two metres away needs about 20 cm.',
        'Leave a blank margin around the code, about four of its small squares wide. Scanners need that quiet zone to find the edges.',
      ] },
      { heading: 'Keep the contrast high', paragraphs: [
        'A dark code on a light background scans most reliably. Light codes on dark backgrounds, low-contrast brand colours and codes placed over photographs all fail more often. If you want colour, use a dark shade for the code and keep the background plain and pale.',
        'Avoid glossy laminate where reflections will fall across the code, and do not place it across a fold or a curve.',
      ] },
      { heading: 'Tell people what they will get', paragraphs: [
        'A code on its own gives no reason to scan it. Add a short line beside it: “Scan for the menu”, “Scan to book”, “Scan to follow us”. It also helps to print the address in text next to the code, for anyone who cannot scan.',
      ] },
      { heading: 'Test before you print', paragraphs: [
        'Print one copy at final size and scan it with at least two different phones, in the kind of light it will be used in. Check that it opens the page you intended. This takes a minute and prevents the most expensive mistake in print.',
      ] },
      { heading: 'Where QR codes work well', paragraphs: [
        'Codes suit any moment when someone has a phone in hand and a reason to act.',
      ], bullets: [
        'Business cards, linking to your contact details and portfolio.',
        'Menus and counter displays.',
        'Product packaging, for instructions or reordering.',
        'Event posters and tickets.',
        'Shop windows, so passers-by can find you after closing.',
      ] },
      { heading: 'Measuring scans', paragraphs: [
        'Scans of a code that opens your page are counted as page views in your insights. If you want to separate print traffic from social traffic, create a short link for the printed material and make the code from that. The short link has its own click count, so you can see what the print run achieved.',
      ] },
    ],
  },
  {
    slug: 'how-to-shorten-a-url', category: 'Guides', date: 'Dec 21, 2026', readTime: '',
    title: 'How to shorten a URL, and when you should',
    description: 'How to turn a long web address into a short link, choose a custom ending, change the destination later and track clicks, with advice on doing it safely.',
    faqs: [
      ['Is it free to shorten a URL?', 'On 247.bd, yes. Creating and managing short links with click analytics is included on the free plan.'],
      ['Can I choose what the short link says?', 'Yes. When you create a link from your dashboard you can choose your own ending, using letters, numbers, hyphens and underscores, provided nobody has taken it.'],
      ['Do short links expire?', 'Only if you set an expiry date. Without one the link keeps working.'],
    ],
    sections: [
      { heading: 'What shortening a URL does', paragraphs: [
        'A URL shortener gives a long web address a short one that redirects to it. When someone opens the short link, the shortener looks up the destination and sends the browser there. The visitor arrives at the same page they would have reached with the long address.',
        'The short link is a separate record, which is what makes it useful. It can be counted, renamed, redirected and switched off without touching the destination page.',
      ] },
      { heading: 'When a short link is worth using', paragraphs: [
        'Not every link needs shortening. It helps in specific situations.',
      ], bullets: [
        'The address will be read aloud, printed or typed by hand.',
        'The destination has long tracking parameters that look untidy.',
        'You want to know how many people clicked.',
        'You may need to change the destination later without reissuing the link.',
        'You want the link to stop working after a date.',
      ] },
      { heading: 'How to shorten a URL on 247.bd', paragraphs: [
        'Paste the long address into the form on the home page for a quick link, or sign in and use Create short link in your dashboard to keep it under your account. Links created in your dashboard can be edited and have their own analytics.',
      ], bullets: [
        'Paste the full destination address, beginning with https.',
        'Optionally choose a custom ending.',
        'Optionally set an expiry date.',
        'Copy the short link and use it.',
      ] },
      { heading: 'Choosing a custom ending', paragraphs: [
        'A generated ending is a short random code. A custom ending is one you choose, so the link reads as words: the name of a campaign, an event or a product. Custom endings are easier to say, easier to remember and tell the reader where they are going.',
        'Keep it short and lowercase, avoid characters that look alike, such as the letter l and the number 1, and check for accidental words when two terms run together.',
      ] },
      { heading: 'Changing the destination later', paragraphs: [
        'A managed short link can be pointed at a new destination at any time. The short address stays the same and starts sending people to the new page straight away. Anything already printed or posted keeps working.',
        'This is useful when a page moves, when a campaign page is replaced by a results page, or when a link was shared with a mistake in it.',
      ] },
      { heading: 'Tracking clicks', paragraphs: [
        'Each short link records how many times it was opened, with a daily history, the referring sites and a breakdown by device. Visitors are sent to the destination first and the click is recorded afterwards, so counting does not slow the redirect.',
        'For campaign reporting in your own analytics tool, add UTM parameters to the destination before you shorten it. The short link hides them and passes them through.',
      ] },
      { heading: 'Expiry dates', paragraphs: [
        'Set an expiry date when a link should stop working: a limited offer, an event registration, a document shared for a short time. After that date the link shows a “link unavailable” page instead of the destination.',
      ] },
      { heading: 'Using short links safely', paragraphs: [
        'A short link hides its destination, which is why people are sometimes cautious about them. A few habits keep your links trustworthy.',
      ], bullets: [
        'Use a custom ending that describes the destination.',
        'Say where the link goes in the text around it.',
        'Only shorten addresses you control or trust.',
        'Do not shorten links to sign-in pages for other services.',
        'Remove links you no longer need.',
      ] },
      { heading: 'Short links and link in bio pages together', paragraphs: [
        'The two tools complement each other. A link in bio page is the permanent address in your profiles. Short links are for individual campaigns: one for a poster, one for a newsletter, one for a video description. Each has its own click count, so you can compare where your traffic comes from.',
        'If you create links from your own software, the developer API on paid plans lets you make short links and read their analytics programmatically.',
      ] },
    ],
  },
]
