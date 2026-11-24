# 247.bd — Linktree Competitor Research & Product Audit (v2)

Nov 2, 2026 · @ZonHack

## 1. Executive Summary

**247.bd is not yet a link-in-bio product — it is "247URL", a URL shortener.** It has a solid base (short links, QR codes, privacy-conscious click analytics, API tokens, Google/Apple sign-in), but it has no public profile page, which is the core of Linktree. That page is the main thing to build.

**Linktree** gives every user one mobile page (`linktr.ee/name`) that holds links, social icons, embedded content, email/SMS sign-ups and things to sell. It earns from four plans (Free, Starter $7, Pro $14, Premium $30 per month, billed annually) plus a cut of sales on lower tiers. Its feature table lists **100 features**, and the dashboard's Add dialog offers **69 block types** (Link Apps). The complete list is in the **Complete feature list** tab.

**What changed in v2 (2 Nov 2026):** I reviewed Linktree's logged-in dashboard, editor, analytics, settings and integrations in a live account. Section 2 now describes them first-hand, and the comparison and roadmap reflect what the product actually does after sign-up.

**Three openings where 247.bd can beat Linktree (still valid):**

- **Custom domains.** Linktree's help center says it does not support them on any plan, and the live settings page has no domain option. 247.bd's architecture already supports a separate short domain.
- **Selling from Bangladesh.** Linktree's paid selling is limited to about 40 countries (Stripe-based); Bangladesh is not one. 247.bd can offer bKash, Nagad and SSLCommerz.
- **Shortener + bio page in one.** 247.bd's shortener and analytics are more developed than Linktree's basic `tr.ee` shortener, so the combined product starts ahead on link control.

**Recommendation:** keep the current Nuxt + Laravel stack and add a "Bio Page" module on top of the existing link, QR and analytics services. No rewrite is needed.

**Still not inspected:** the 247.bd dashboard, source code and database (no access was given). Section 9 lists what I need.

## 2. Linktree Feature List

Verified on Linktree's [pricing and feature table](https://linktr.ee/s/pricing), [Marketplace](https://linktr.ee/marketplace), help center (1 Nov 2026) and a live Free-plan account (2 Nov 2026). Every feature, with the plan that includes it, is in the **Complete feature list** tab.

**Plans (USD per month, annual billing / monthly billing)**

| Plan | Price | Headline features |
| --- | --- | --- |
| Free | $0 | Unlimited basic links, email and phone sign-ups, 4 free themes, QR code, 1 featured link, 28 days of analytics, 1k Instagram auto-replies/month |
| Starter | $7 / $9 (7-day trial) | Unlimited featured links, animated links, redirect, scheduling, collection layouts, verification badge, custom QR, custom short links, 90 days of analytics |
| Pro | $14 / $17 (7-day trial) | Remove branding, advanced themes, buttons and fonts, video backgrounds, header layouts, paid products with 0% Linktree fee, mailing-list sync, GA4, Meta Pixel + CAPI, SEO settings, 365 days of analytics, AI insights |
| Premium | $30 / $35 | Link rules (location/referrer), CSV data export, all-time analytics, unlimited Instagram auto-replies, social scheduling, 4-hour support |
| Agency / Enterprise | Custom | Team seats, dedicated support, custom contracts |

**Account and onboarding**

- Sign-up runs through a hosted universal login (email, Google or Apple). Continuing with email also accepts the privacy notice, T&Cs and marketing emails in one click.
- New accounts get a 6-step onboarding (verified from screenshots of a real account):
  1. **What brings you to Linktree?** Discover or Create.
  2. **Goal:** Creator, Business or Personal. A progress bar starts here.
  3. **Which platforms are you on?** Icon grid: Instagram, WhatsApp, TikTok, YouTube, Website, Spotify, Threads, Facebook, X and more.
  4. **Add your links:** one URL field per platform picked, plus 3 extra fields.
  5. **Profile details:** photo, display name, bio up to 160 characters.
  6. **Choose a theme:** live phone preview above 6 theme cards.
- **After onboarding, a setup checklist does the work (verified in the live account).** It sits bottom-left on every page with a progress ring ("3 of 6 complete"): add name and bio, add profile image, add socials, add 3 links, customize design, share your Linktree. Each item expands inline with one action button and a Skip option.
- **Every empty feature opens on its own welcome screen** with one action: Messaging (sample chat + "Next"), Media kit ("Get started"), Link shortener, Instagram auto-reply ("Connect Instagram"), Post ideas ("Generate ideas"). Social planner opens straight into a 7-day trial popup ($10/month add-on).
- Username is changeable; the `linktr.ee/` part is not. MFA, iOS/Android app and archive links are included on every plan.

**Dashboard layout (live account)**

- Left navigation: My Linktree (home), Earn (Products, Orders, Discounts, Earnings wallet), Media kit, Audience, Insights, Messaging; then Tools: Business cards, Social planner, Instagram auto-reply, Link shortener, Post ideas.
- **Home:** greeting, a card of your page with Edit and Share, last-7-days visitors, and a follower-growth prompt.
- **Ask Linktree:** an AI chat button on every page, with goal-based starter prompts (drive more link clicks, make my profile stand out, drive more visits).
- A rotating upgrade banner shows on every page ("Try Pro for free", "Elevate your design…", "Unlock more tools…").

**Page editor (live account)**

- Split screen: settings on the left, a live phone preview on the right. Four tabs on the rail: **Content, Header, Design, Enhance**. Share and Preview buttons sit in the top bar.
- **Content:** profile name, bio and social-icon row; Links and Shop sub-tabs; "Add collection" and "Add"; drag-ordered links with click counts; Linktree-footer toggle (removal is Pro).
- **Add dialog:** one "Paste a link or search" box that detects the app from a pasted URL (a YouTube URL became "YouTube Channel"). Four quick types (Collection, Link, Product, Form), then 69 Link Apps by category.
- **Per-link settings:** Details (title up to 255 characters, URL, Classic or Featured layout, thumbnail), **Power-ups** (Schedule, Animate, Prioritize, Rules, Lock) and Insights. The menu offers Move to collection and Archive.
- **Header:** 5 layouts (Classic free; Hero, Banner, Cutout, Shape on Pro), profile image, title (30 characters), bio (160), title style text or logo, title font and colour.
- **Design:** Theme, then Wallpaper, Buttons, Text (font), Colors, Stickers, Footer. Undo/redo plus Cancel and Save. 20 preset themes plus Custom: Air, Blocks, Lake and Mineral are free; 16 are Pro (Agate, Astrid, Aura, Bliss, Bloom, Breeze, Encore, Grid, Groove, Haven, Nourish, Rise, Sweat, Tress, Twilight, Vox).
- **Enhance:** AI design refresh. It previews a restyled page live with a toggle per tip. Saving the appearance tip needs a trial ("Start a free trial to save changes").

**Analytics, audience and messaging (live account)**

- **Insights:** views, clicks and new contacts for a chosen range; Linktree activity chart; top links; social follower growth; most engaging posts; traffic sources; lifetime totals (views, clicks, click rate, contacts). Empty Pro panels show sample data marked "\*Sample data", and each panel has an AI question beside it.
- **Audience:** contacts table (email, subscriber, added on, added from; country, city and traffic source on Pro), filter, column picker and Integrations tab.
- **Messaging:** visitor-to-creator inbox, off until "Allow visitors to message me" is on; tips and pay-to-unlock files in the inbox.
- **Earn:** products, orders, discount codes and an earnings wallet.

**Tools (live account)**

- **Business cards:** digital card for Google/Apple Wallet with QR, optional "share your details back" form and "Save contact" button.
- **Link shortener:** `tr.ee` short links with a free QR per link and click stats.
- **Social planner (Plann):** cross-post scheduling, Instagram-to-Linktree sync, mobile app, AI caption ideas.
- **Instagram auto-reply**, **Post ideas** (AI) and **Media kit** (stats page for brand deals).

**Design and sharing**

- Profile QR code (custom colours, logo and frame on Starter+). SEO title and meta description (Pro). Public pages ship Open Graph tags, a `ProfilePage` schema.org block and auto-generated social previews (checked on [linktr.ee/hbo](https://linktr.ee/hbo)).
- **No custom domains on any plan** ([help article](https://linktr.ee/help/en/articles/6571689-can-i-change-the-linktree-url-to-a-custom-domain)); the live settings page has no domain option.

**Monetization**

- Digital products, courses, bookings and bundles (paid items need Pro), inbox tips and pay-to-unlock (12% fee on Free, 0% on paid), affiliate links, Amazon Associates app (Pro), shops powered by Shopify, Spring, Bonfire, Fourthwall, SendOwl.
- Payouts go through Stripe; direct selling is limited to listed countries and Bangladesh is not one ([eligibility](https://linktr.ee/help/articles/11126119-who-can-use-linktree-s-earn-features)). Stripe processing is 2.9% + $0.30 per purchase on every plan ([fees](https://linktr.ee/help/en/articles/11410206-understanding-transaction-and-processing-fees-on-linktree)).

## 3. 247.bd Existing Platform Audit

247.bd runs as **"247URL"**, a URL shortener with QR codes and click analytics. Everything below comes from the public site, its FAQ and resource articles, and its public `/plans` API, checked on 1 Nov 2026. I did not log in or see the code. (Unchanged from v1.)

**Technology (verified from the live site and its own docs)**

- Frontend: Nuxt (Vue), server-rendered marketing pages.
- Backend: Laravel API at `api.247.bd/api/v1`, versioned.
- Data: MySQL as source of truth, Redis cache for redirects, a queue for analytics events.
- Auth: email + password (12+ characters, complexity rules), Google and Apple sign-in, "keep me signed in 30 days".
- Billing: plan records exist in the database; Stripe is wired but not enabled (`checkout_monthly: false` on every plan).

**What exists today**

| Area | Current state |
| --- | --- |
| Short links | Anonymous and account-based creation, custom aliases (letters, numbers, `-`, `_`), case-sensitive codes, 302 redirects, query strings preserved |
| Link control | Edit destination without changing the short URL, expiry date, enable/disable, cache cleared on edit |
| QR codes | One QR per short link, shown in the dashboard |
| Analytics | Clicks, approximate unique visitors (daily hashed, no raw IPs stored), referrers, devices, browsers, optional country; 7 / 30 / 90-day views |
| API | Scoped Bearer tokens (links + analytics), 90-day default expiry, shown once; standard error codes |
| Security | HTTP/HTTPS-only destinations, block lists, no server-side fetch of targets, owner-scoped policies, separate rate limits per action, abuse reporting |
| Plans | Free ($0), Pro ($12/mo or $115.20/yr, "contact us"), Business (custom). All USD |
| Content | 6 resource articles, FAQ, About, Privacy, Terms |

**What is missing compared to Linktree**

- No public profile / bio page, no themes, no page editor, no social icons, no embeds.
- No email/SMS capture, no selling, no payment gateway live.
- No pixel or Google Analytics integration for users.
- No profile-level SEO settings or social preview images.
- QR codes are not customizable; custom domains need a self-service verification flow (FAQ says it is not built yet).
- No guided setup: nothing like Linktree's onboarding wizard, setup checklist or per-feature welcome screens.

**Issues found**

- **Placeholder contact details are live:** the Contact page shows `support@example.com` and `abuse@example.com` with a note that they must be replaced before launch. Fix this first.
- **Pro cannot be bought.** The Pro card says "Contact us"; there is no checkout.
- **USD-only pricing** with no BDT or local payment method, which limits uptake in Bangladesh.
- **Positioning mismatch:** the site, title and tagline sell a shortener; the brand will need new messaging for link-in-bio.
- **Dashboard not reviewed:** I could not check the logged-in workflows, so UX issues inside the app are not covered yet.

**Reusable as-is**

Auth and social login, link records and redirect engine, Redis cache layer, queued analytics pipeline, QR generation, plan/subscription tables, API token system, rate limiting and URL validation. These cover roughly the "links, QR, analytics, accounts" half of a Linktree-style product.

## 4. Integration Research

Linktree's integrations fall into three technical types, and 247.bd can build all three. **Embed apps** paste a public URL and render a player or card. **Tracking IDs** are pasted into settings and the page loads the vendor's script. **Account connections** use OAuth or an API key so data syncs both ways.

**In-app integrations page (Settings → Integrations, live account, 2 Nov 2026):** Agent access via an MCP server (Claude, ChatGPT, Cursor; Pro) · Social: Instagram, TikTok, YouTube, Facebook, Twitch, Snapchat, plus "Show total followers" · Mailing list: Mailchimp, Klaviyo, Kit, Google Sheets, beehiiv, Flodesk · Design: Canva · Analytics: Facebook Pixel ID + Conversions API token, Google Measurement ID, auto UTM parameters.

"Verified" = confirmed on Linktree's Marketplace, feature table, help center or the live dashboard. "Not found" = no official Linktree source.

| Integration | What it does on Linktree | How the user connects | Type | Status | 247.bd can do it? |
| --- | --- | --- | --- | --- | --- |
| Instagram | Shows up to 6 posts/reels; Instagram grid; DM auto-replies | Connect Instagram account | OAuth (Meta Graph API); auto-replies need Meta app review | Verified (in app) | Yes. Embed: easy. Auto-replies: needs Meta business verification |
| Facebook | Embeds videos/streams; follower stats | Paste URL or connect | Embed / OAuth | Verified (in app) | Yes, easy |
| TikTok | Profile with up to 6 videos, or a single video | Connect account or paste URL | OAuth (TikTok Display API) or embed | Verified (in app) | Yes |
| YouTube | Embeds any video; auto-shows latest upload | Paste URL or connect channel | Embed + public API/RSS | Verified (in app) | Yes, easy |
| Twitch, Snapchat | Stream embeds, profile link, follower count | Connect account | OAuth | Verified (in app) | Later phase |
| WhatsApp | Community Channels app (WhatsApp, Slack, Discord groups) | Paste invite link | Link / deep link | Verified (link only, no API) | Yes, easy. Click-to-chat `wa.me` button is simple |
| Spotify, Apple Music, SoundCloud, Audiomack | Music players, pre-save (60+ platforms), streaming-service click stats | Paste URL; pre-save via partner | Embed (+ partner API) | Verified | Embeds: yes. Pre-save: later phase |
| Mailchimp, Klaviyo, Kit, beehiiv, Flodesk | New sign-ups auto-sync to a list | Connect account (Pro) | OAuth / API | Verified (in app) | Yes; start with Mailchimp |
| Google Sheets | Sign-up sync to a sheet | Connect account (Pro) | OAuth | Verified (in app) | Yes; with CSV export first |
| Canva | Design profile images and wallpapers | Connect account | OAuth | Verified (in app) | Not needed for MVP |
| Google Analytics 4 | Sends page views and clicks to the user's GA | Paste Measurement ID (`G-…`) in Settings → Analytics (Pro) | Tracking script | Verified (in app, [help](https://linktr.ee/help/en/articles/5434201-google-analytics-integration)) | Yes, easy |
| Meta Pixel + Conversions API | PageView and linkClick events for ads and audiences | Paste Pixel ID; optionally a CAPI access token (Pro) | Tracking script + server-to-server API | Verified (in app, [help](https://linktr.ee/help/en/articles/5434194-facebook-pixel-integration)) | Yes. Pixel: easy. CAPI: send events from the existing analytics queue |
| UTM parameters | Tags outbound clicks so GA counts them as "social"; campaign = link title | Toggle in settings (Pro) | Link rewriting | Verified (in app) | Yes, easy (reuse short-link redirect) |
| Agent access (MCP) | Lets AI tools edit links, bio, appearance and read analytics | Settings → Agent integrations (Pro) | MCP server | Verified (in app) | Yes; extend the existing public API |
| Google Tag Manager | — | — | — | Not found | Optional: let users paste a GTM container ID |
| TikTok Pixel | — | — | — | Not found | Yes; a gap 247.bd can fill |
| Payments (Stripe) | Checkout for products, courses, bookings; payouts | Stripe Express onboarding in Earn | Connect onboarding | Verified; listed countries only, not BD | Use bKash / Nagad / SSLCommerz instead |
| Shopify, Spring, Bonfire, Fourthwall, Amaze | Store products on the page | Connect store | OAuth / API | Verified | Shopify/WooCommerce/Daraz-style product cards later |
| Calendly, Typeform, Gleam, GoFundMe, Cameo, Bandsintown, Seated, Laylo | Booking, forms, giveaways, donations, events | Paste URL or connect | Mostly embed | Verified | Yes; a generic embed block covers most |
| Google Maps, Google reviews, Pinterest, X, Threads, Reddit, Twitch, Vimeo, RSS | Cards, feeds and embeds | Paste URL | Embed / public feed | Verified | Yes |

**Local integrations Linktree does not offer that matter for Bangladesh**

- **bKash, Nagad, SSLCommerz** for selling and for 247.bd's own subscriptions (needs merchant accounts and the providers' APIs).
- **Facebook Page and Messenger links**, since many BD businesses sell through Facebook.
- **Daraz / local shop links** as product cards (link + image; no official API assumed).

## 5. Feature Comparison Table

247.bd covers links, QR and analytics today; the whole public-page layer and the guided setup are missing.

| Feature | Linktree | 247.bd current | Required for 247.bd |
| --- | --- | --- | --- |
| Profile / bio pages | Yes, `linktr.ee/name` | No | Yes, `247.bd/@name` or `name.247.bd` |
| Onboarding | 6-step wizard, then a 6-item setup checklist and per-feature welcome screens | No | Wizard + checklist in MVP |
| Page editor | Split screen with live phone preview; Content / Header / Design / Enhance tabs | No | Yes, with live preview |
| Add-block flow | One search box that auto-detects pasted URLs; 69 Link Apps | No | Paste-to-detect for the MVP block types |
| Link management | Unlimited links, featured, scheduled, animated, prioritized, collections, archive | Short links with alias, edit, expiry, disable | Add ordering, featured, scheduling, collections on the bio page |
| Short links | Basic `tr.ee` shortener, custom back-half, direct links | Yes, stronger (cache, expiry, API) | Keep; link each bio button to a tracked short link |
| Themes | 4 free + 16 Pro presets + Custom; fonts, buttons, stickers, video backgrounds | No | 8–12 themes + custom colours/fonts |
| Customization | 5 header layouts, hero, video avatar, logo, remove branding | No | Yes; branding removal as a paid feature |
| AI features | Enhance (design refresh), Ask Linktree chat, AI insights, post ideas, MCP agent access | No | AI page assistant later; MCP via existing API |
| Analytics | Views, clicks, CTR, referrer, location, device, export, AI insights; sample data on empty panels | Clicks, unique visitors, referrer, device, browser, country, 90 days | Add page views and CTR per page; CSV export |
| Custom domains | **No** | Architecture supports it; no self-service | Yes — headline differentiator |
| Social integrations | Social icons, Instagram/TikTok/YouTube/X feeds, follower counts | No | Social icons + embeds in MVP; feeds later |
| QR codes | Profile QR, custom colours/logo/frame, Wallet business card | Per-link QR, not customizable | Profile QR + customization |
| SEO | Title, meta description, OG image, schema.org, noindex option | Site-level meta only | Per-page SEO, auto OG images, sitemap |
| Tracking pixels | GA4, Meta Pixel + CAPI, auto UTMs | No | GA4, Meta Pixel, TikTok Pixel, GTM |
| Email / SMS capture | Yes + Mailchimp, Sheets, Kit, Klaviyo, beehiiv, Flodesk | No | Email/phone form + CSV; Mailchimp, Sheets later |
| Messaging | Visitor inbox with tips and pay-to-unlock | No | Not in MVP; WhatsApp button instead |
| Payment integrations | Stripe; selling not available in Bangladesh | Stripe wired, disabled | bKash, Nagad, SSLCommerz |
| Monetization | Digital products, courses, bookings, tips, affiliate, shops | No | Digital products + payment links first |
| Link gating | Age gate, sensitive flag, password/code lock, whole-page lock | No | Password lock (Phase 2) |
| Link rules | Show/hide by location or referrer (Premium) | No | Phase 3 |
| Contact tools | Contact form, contact card, maps, Calendly, business cards | No | Contact card + WhatsApp button in MVP |
| Teams | Agency/Enterprise seats | "Teams" listed on site, not confirmed | Workspaces with roles (Phase 3) |
| Mobile app | iOS + Android | No (responsive web) | Not needed for MVP |
| Developer API | Closed program; MCP server on Pro | Public, scoped tokens | Extend to bio pages |
| Local pricing | USD only | USD only | BDT pricing |
| Language | English, Portuguese (Brazil) | English | Bangla + English |

## 6. Recommended Feature Roadmap

The MVP turns 247.bd into a working link-in-bio product; Phase 2 adds what makes people pay; Phase 3 adds what Linktree cannot offer in Bangladesh.

**Dashboard patterns worth copying (from the live review)**

- **Live preview everywhere.** Every editor screen keeps the phone preview beside the settings.
- **Paste-to-detect.** One input that turns a pasted URL into the right block type.
- **Setup checklist.** A persistent progress ring with one-click actions and Skip.
- **No empty dead ends.** Every empty section shows a welcome screen, sample data or one action.
- **Show before you charge.** Locked features are previewed (sample analytics, Enhance result) before the paywall.

Avoid copying the upsell density: a rotating upgrade banner on every page plus Pro badges on most options reads as pushy.

**MVP / Essential**

| Feature | What it does | Priority |
| --- | --- | --- |
| Bio page + username | One public page per user at `247.bd/@name` | High |
| Page editor + live preview | Add, edit, reorder, hide links beside a live mobile preview | High |
| Paste-to-detect add flow | Pasting a URL picks the block type (link, YouTube, Facebook, WhatsApp…) | High |
| Profile basics | Photo, title, bio text | High |
| Social icons | Row of icons for Facebook, Instagram, TikTok, YouTube, WhatsApp, etc. | High |
| Themes (8–12) | Pre-made looks plus colour, font and button choices | High |
| Tracked bio links | Each button uses the existing short-link + analytics engine | High |
| Page analytics | Page views, clicks, CTR, referrer, device, country | High |
| Profile QR code | QR for the bio page, downloadable PNG/SVG | High |
| Basic SEO + share preview | Page title, description, auto OG image | High |
| Onboarding wizard + setup checklist | 6 steps (purpose, goal, platforms, links, profile, theme) with live preview, then a checklist with progress ring | High |
| Fix launch blockers | Real support emails, working Pro checkout | High |
| Embeds: YouTube, Facebook, TikTok, Spotify | Paste a URL, show a player | Medium |
| WhatsApp / contact card | Click-to-chat button and contact details | Medium |

**Phase 2 / Advanced**

| Feature | What it does | Priority |
| --- | --- | --- |
| Custom domains | Use your own domain with self-service DNS check and auto SSL | High |
| Tracking pixels + UTMs | GA4, Meta Pixel, TikTok Pixel, GTM IDs per page; auto UTM tags | High |
| Local payments for plans | bKash / Nagad / SSLCommerz checkout in BDT | High |
| Email / phone capture | Sign-up form, list in dashboard, CSV export | High |
| Link power-ups | Schedule, feature/animate, prioritize one link | Medium |
| Remove 247.bd branding | Paid feature | Medium |
| Link collections | Group links with grid or carousel layouts | Medium |
| Custom QR + wallet card | Colours, logo, frame; Google/Apple Wallet card | Medium |
| Password lock / age gate | Gate individual links or the whole page | Low |
| Bangla interface | Full UI in Bangla | Medium |
| Mailchimp + Google Sheets sync | Auto-send new sign-ups | Medium |

**Phase 3 / Premium**

| Feature | What it does | Priority |
| --- | --- | --- |
| Sell on your page | Digital products and payment links paid via bKash/Nagad/SSLCommerz | High |
| Meta Conversions API | Server-side ad events from the analytics queue | Medium |
| Link rules | Show or hide links by country or referrer | Medium |
| Teams / workspaces | Several members manage pages with roles | Medium |
| Instagram / TikTok feeds | Auto-show latest posts via account connection | Medium |
| Analytics export + long history | CSV and 365-day/all-time history by plan | Medium |
| AI page assistant | Suggests layout and link copy (Linktree's Enhance + Ask Linktree) | Low |
| MCP / agent access | Let AI tools manage pages through the existing API | Low |
| Bookings | Paid or free appointment slots | Low |
| Agency plan | Manage many client pages from one account | Low |

## 7. Technical Implementation Plan

Keep Nuxt + Laravel + MySQL + Redis + queue. Add a Bio Page module beside the link module, and render public pages server-side in Nuxt for speed and SEO. This plan is based on the public architecture notes; it must be confirmed against the source code before work starts.

**Retain as-is**

- Auth (email, Google, Apple), password rules, sessions.
- Link model, redirect resolver, Redis cache, 302 behaviour.
- Queued analytics pipeline with hashed daily visitor IDs.
- QR generation, API tokens with scopes, rate limiting, URL validation and block lists.

**Improve**

- **Analytics:** add event types (`page_view`, `link_click`, `form_submit`) and a `page_id`; add CTR and CSV export.
- **QR:** accept a target type (link or page) and style options.
- **Billing:** enable Stripe for cards and add a payment-provider interface for bKash / Nagad / SSLCommerz; add BDT prices to plans.
- **Plans:** add feature flags per plan (e.g. `remove_branding`, `custom_domain`, `pixels`, `analytics_days`).
- **Custom domains:** build the self-service flow (add domain → DNS TXT/CNAME check → auto SSL → route by `Host` header).

**New modules**

- Bio pages (CRUD, username reservation, publish/unpublish).
- Blocks (link, header, text, social row, embed, contact, form, product) with ordering, plus a URL-pattern detector that maps a pasted URL to a block type.
- Themes (presets + per-page overrides), with draft state so Cancel/Save and undo work like Linktree's Design tab.
- Onboarding state (wizard answers + checklist progress per user).
- Public renderer (Nuxt SSR route, cached HTML, OG image generator).
- Integrations (pixels and connected accounts).
- Audience (sign-up submissions, export, later sync).
- Payments and orders (Phase 3).

**Database changes (proposed)**

| Table | Key fields |
| --- | --- |
| `bio_pages` | id, user\_id, username (unique), title, bio, avatar, theme\_id, theme\_overrides (JSON), seo\_title, seo\_description, is\_published, custom\_domain\_id |
| `bio_blocks` | id, page\_id, type, position, data (JSON), link\_id (FK to existing links), starts\_at, ends\_at, is\_visible, is\_featured, is\_archived |
| `themes` | id, name, settings (JSON), is\_premium |
| `onboarding_progress` | user\_id, answers (JSON), checklist (JSON), completed\_at |
| `custom_domains` | id, user\_id, hostname, verification\_token, verified\_at, ssl\_status |
| `page_integrations` | id, page\_id, provider (ga4, meta\_pixel, tiktok\_pixel, gtm, mailchimp), public\_id, encrypted\_secret |
| `audience_contacts` | id, page\_id, email, phone, name, consent, created\_at |
| `analytics_events` (extend) | add page\_id, event\_type, block\_id |
| `orders`, `products` | Phase 3 |
| `plans` (extend) | features JSON, price\_bdt |

**APIs and third-party services**

- Meta Graph API (Instagram embeds, later auto-replies), TikTok Display API, YouTube Data API or RSS, oEmbed for most players.
- Mailchimp API, Google Sheets API (OAuth).
- Payment: Stripe (cards), bKash Tokenized Checkout, Nagad, SSLCommerz (each needs a merchant account).
- Cloudflare for SaaS or Caddy on-demand TLS for custom domains.
- Object storage + image resizing (S3-compatible) for avatars and backgrounds.

**Integration architecture**

- One `Integration` interface in Laravel with drivers per provider (`connect`, `refresh`, `disconnect`).
- OAuth tokens encrypted at rest; refresh through queued jobs.
- Tracking IDs are validated (format check) and injected by the Nuxt renderer only on the public page — never raw user HTML/JS, to avoid script injection.
- Embeds go through an allow-list of oEmbed providers.

**Analytics and tracking architecture**

- Public page fires a lightweight beacon (`page_view`); button clicks go through the existing short-link redirect, so click tracking reuses what already works.
- Events land on the existing queue, are stored raw for a configurable period, and rolled up into daily aggregates per page and per block.
- Optional fan-out from the queue to Meta CAPI (server-side) in Phase 3.
- Third-party pixels load only after the visitor's consent where required.

**Security and performance**

- Reserved-username list (admin, api, login, brand names) and impersonation reporting.
- Sanitize all user text; no custom HTML in MVP.
- Cache public pages in Redis/CDN and purge on publish; target under 1 second load on 4G.
- Keep the redirect path free of analytics blocking (already the case).
- Rate-limit form submissions; add bot protection on public forms.
- Domain verification before routing; SSL issued per verified domain only.
- Payment webhooks verified by signature; idempotent order updates.
- Render dashboard skeletons immediately: Linktree's Earn and Messaging pages sat blank for several seconds, and the checklist briefly showed 0% before correcting to 50%.

## 8. Estimated Development Complexity

Most MVP modules are Medium because they reuse the existing link, analytics and auth services; the High items are the editor, custom domains, local payments and selling.

| Module | Phase | Complexity | Why |
| --- | --- | --- | --- |
| Launch blockers (contact emails, Pro checkout) | MVP | Low | Content fix + enable existing Stripe |
| Bio page + username | MVP | Medium | New model, routing, reserved names |
| Page editor with live preview | MVP | High | Drag-and-drop, many block types, mobile preview, draft/save |
| Paste-to-detect add flow | MVP | Low–Medium | URL pattern table per provider |
| Themes | MVP | Medium | Preset JSON + renderer styles |
| Public page renderer + SEO + OG images | MVP | Medium | Nuxt SSR route, caching, image generation |
| Page analytics | MVP | Low–Medium | Extends the existing queue and tables |
| Profile QR | MVP | Low | Existing QR service, new target type |
| Embeds (oEmbed allow-list) | MVP | Low–Medium | Mostly public URLs |
| Onboarding wizard + setup checklist | MVP | Low–Medium | Front-end flow + a progress record |
| Custom domains | Phase 2 | High | DNS checks, TLS automation, host routing |
| Tracking pixels (GA4, Meta, TikTok, GTM) + UTMs | Phase 2 | Low | ID fields + safe script injection |
| bKash / Nagad / SSLCommerz for plans | Phase 2 | High | Merchant onboarding, webhooks, renewals (bKash has no simple card-style recurring billing) |
| Email / phone capture + export | Phase 2 | Low–Medium | Form, storage, consent, CSV |
| Mailchimp / Google Sheets sync | Phase 2 | Medium | OAuth, token refresh, retries |
| Link power-ups (schedule, feature, collections) | Phase 2 | Low–Medium | Fields on blocks + renderer |
| Custom QR + wallet card | Phase 2 | Low–Medium | Styling options; Wallet pass signing |
| Bangla interface | Phase 2 | Medium | i18n across Nuxt and emails |
| Selling (products, orders, payouts) | Phase 3 | High | Payments, delivery, refunds, payouts, compliance |
| Meta Conversions API | Phase 3 | Medium | Server events, dedup with pixel |
| Link rules by country/referrer | Phase 3 | Medium | Rule engine in renderer |
| Teams / workspaces | Phase 3 | Medium–High | Roles and permissions across all models |
| Instagram / TikTok feeds + auto-replies | Phase 3 | High | Platform app review, rate limits |
| AI page assistant | Phase 3 | Medium | LLM API + prompts |
| MCP / agent access | Phase 3 | Low–Medium | Wrap the existing public API |

## 9. Verified vs Assumed, Open Questions, Next Steps

**Verified first-hand:**

- 1 Nov 2026: Linktree pricing, feature table, Marketplace, help articles on custom domains, GA4, Meta Pixel/CAPI, payouts, fees and selling countries; a public Linktree profile's SEO markup. 247.bd's public pages, FAQ, resources, `/plans` API response and frontend stack.
- 2 Nov 2026: Linktree's logged-in dashboard in a live Free-plan account — home, setup checklist, editor (Content, Header, Design, Enhance), Add dialog and Link Apps catalog, per-link power-ups, themes, Insights, Audience, Messaging, Earn, Media kit, all Tools and the full Settings/Integrations page; the pricing page's 100-row feature table, plan by plan. No changes were saved to the account (the Enhance preview was cancelled).

**Assumed or not yet checked:**

- Linktree's first-run onboarding screens in the browser (the reviewed account already existed; the 6 steps come from your screenshots).
- Paid-plan screens behind the paywall (Pro/Premium analytics, link rules, data export) — described from the feature table, not used.
- 247.bd's dashboard, database schema and code (inferred from its own architecture articles).
- Payment gateway terms for bKash, Nagad and SSLCommerz (need merchant conversations).

**Open questions**

- [ ] Can I get read access to the 247.bd repository and a database schema dump (or a staging copy)?
- [ ] Can I get a test account on 247.bd to review the dashboard?
- [ ] Should bio pages live at `247.bd/@name`, `name.247.bd`, or both? (It must not clash with existing short codes.)
- [ ] Should the brand stay "247URL" or move to a link-in-bio name?
- [ ] Which payment providers already have merchant accounts?

**Next step:** review and approve this report, then I will turn the MVP into a development plan with tickets. No code, packages or database changes have been made.

**Sources**

- [Linktree pricing and feature table](https://linktr.ee/s/pricing)
- [Linktree Marketplace](https://linktr.ee/marketplace)
- [Linktree: custom domains](https://linktr.ee/help/en/articles/6571689-can-i-change-the-linktree-url-to-a-custom-domain)
- [Linktree: Google Analytics](https://linktr.ee/help/en/articles/5434201-google-analytics-integration)
- [Linktree: Meta Pixel](https://linktr.ee/help/en/articles/5434194-facebook-pixel-integration)
- [Linktree: who can earn](https://linktr.ee/help/articles/11126119-who-can-use-linktree-s-earn-features)
- [Linktree: fees](https://linktr.ee/help/en/articles/11410206-understanding-transaction-and-processing-fees-on-linktree)
- [Linktree: Shops payouts](https://linktr.ee/help/en/articles/9329455-linktree-shops-how-to-get-paid)
- Linktree admin dashboard (linktr.ee/admin), live account, 2 Nov 2026
- [247.bd home](https://247.bd/), [pricing](https://247.bd/pricing), [FAQ](https://247.bd/faq), [About](https://247.bd/about), [Resources](https://247.bd/resources), [Contact](https://247.bd/contact)
