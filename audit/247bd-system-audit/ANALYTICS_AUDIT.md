# Analytics audit

## Short links

1. On Hostinger the Nuxt short-code middleware emits a non-cacheable 302 to the API hostname. The Nginx template can route eligible codes directly to Laravel.
2. `RedirectController` delegates to `RedirectService`. `ShortLinkCache` stores metadata and negative lookups. The service checks active and expiry status on each request. A missing link returns 404 and a disabled or expired link returns 410.
3. A successfully resolved request queues `RecordLinkClick` on `analytics` with a UUID, original timestamp, visitor HMAC, user agent, bounded referrer, optional geography, and the destination context. The query is appended ahead of any destination fragment. A queue dispatch failure is reported while the redirect remains available.
4. `RecordLinkClick::handle` uses a single transaction for raw `link_clicks`, `links.clicks_count`, `link_daily_visitors`, and `link_daily_stats`. The raw event UUID is unique. The visitor table keys a hash to a single link and date. Jobs retry three times with backoff 5, 30, and 120 seconds. Retries of a committed UUID do not increment counts again while its raw record remains.
5. Customer endpoints read persisted data. `/dashboard` shows current owned links, active links, stored lifetime total, summed daily uniques, today and month totals, links ordered by creation time and clicks. `/analytics` and `/links/{link}/analytics` provide rolling 7, 30, or 90 day series with UTC buckets and zero-filled dates. Account average divides period clicks by all currently owned links. Referrers, countries, devices, browsers and operating systems query retained raw events. Most dimensions return the top 10.

The click metric counts processed successful redirect requests, including HEAD and recognized bot requests. A visitor identifier approximates IP and user-agent per UTC day, scoped to each link when deduplicated. The range and dashboard sums are counts of visitor/link/days. Shared networks can merge visitors, while changes to IP or user agent can split them. Device and browser assignment is heuristic. Country depends on configured and trusted edge headers.

Reporting periods are presets without custom dates. Effects of raw retention include gaps between historical raw dimensions and retained aggregate totals. The daily pruning job removes raw events and daily visitor keys while retaining statistics. Hard deletion cascades to raw and daily data, so account and admin totals represent surviving links. Application-level throughput, late retries beyond retention, query plans and production data drift remain unmeasured.

`ClickTrackingFlowTest` produced three valid requests and zero events for disabled, expired and missing links. It observed queue depth 3 and stored count 0 before draining. Three real database-worker iterations yielded depth 0, raw rows 3, lifetime count 3, daily total 3 and failed jobs 0. Per-link API and link list both returned 3. `AnalyticsTest` covered event deduplication, repeat visitor behavior, ownership, and UTM capture.

In the browser and database reconciliation, one browser identity generated three eligible requests to link A, including HEAD, and one GET to link B. The queue initially contained four analytics jobs. After worker drain, the raw and daily counts were 3 and 1. Each link had one daily unique. The dashboard API and browser cards displayed four clicks and two unique visitors. This establishes the behavior behind F03 and F05.

Hostinger config shows the every-minute worker targets database queues `analytics,default` with timeout 45 seconds and max time 50 seconds. The repository retry-after default is 90 seconds. Latest scheduler output shows `queue:monitor database:analytics --max=1000` completed. A blank latest worker output leaves completed event counts, live retry-after, backlog, failed-job count and latency unverified. Historical 3 November release evidence records successful processing. The release gate needs recent queue/DB reconciliation.

## Link-in-Bio

Bio `views` and tracked outbound requests are distinct from short redirects. `BioAnalytics` filters private/owner, bot and ineligible traffic, hashes identifiers with a dedicated key and uses explicit Asia/Dhaka buckets with UTC timestamps. `RecordBioEvent` writes separate raw, daily, visitor and per-block tables. Period summaries expose visitor-days, recognized views, outbound clicks, top links, referrers, devices, conditional countries and engaged visitor-days over visitor-days. Private preview exclusion and retention are exercised in `BioPageTest`. Public published revisions determine outbound attribution. Services and jobs use separate tables from the shortener. Advertising conversions and Stripe purchase events are additional streams governed by settings and consent.

The local browser/worker fixture processed one public view and one outbound click. The authenticated Bio analytics API returned 1/1, the expected block title, and Asia/Dhaka. A current production read-only database match remains open.

See [findings](FINDINGS.md) F03–F05 and F14, and [test results](TEST_RESULTS.md) for runtime scope.
