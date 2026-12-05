# Engagement metrics and realistic benchmarks for a small free digital magazine

Scope note: research done 2026-12-03 with about 20 web searches and fetches. Almost every benchmark below is **vendor self-reported** (an analytics, email or push vendor describing its own customers) and **global** unless stated otherwise. Where I found India- or South Asia-specific data, it is marked **[India]**. Figures marked "secondary" came through an aggregator and not the vendor's own page.

## 1. On-site engagement: returning visitors, visit frequency, pages per visit, engaged time, scroll/read depth, bounce

### Takeaway
On news and magazine sites, the average engaged (attention) time per pageview is about **26 seconds** in Chartbeat's global network (2025–26) and about **45 seconds** in smartocto's sample of articles only (2025). Median page depth is **about 1.9 pages per session**, and readers get through only **about 44%** of an average article. Loyalty, meaning how often a reader comes back, is the metric experts rank highest. Chartbeat calls a reader "loyal" when they visit at least every other day, which is about 15 or more active days a month. I found no good public benchmark for returning-visitor share or visits per user per month at small publishers.

### Cited Findings
**Definitions**
- Chartbeat sorts visitors by how often they come in 30 days. "New" visitors come once per 30 days. "Returning" visitors come more than once but less often than every other day. "Loyal" visitors come back at least every other day. — [Press Gazette on Chartbeat data, Jul 2022](https://pressgazette.co.uk/data-readership-habits-across-670-subscription-news-websites-revealed/)
- Chartbeat's Average Engaged Time is total engaged time on a site divided by total pageviews. Video play time is not counted. — [Chartbeat Q4 2025 insights](https://chartbeat.com/resources/articles/global-audience-insights-from-the-fourth-quarter-of-2025/); [Chartbeat engagement tracking help](https://help.chartbeat.com/hc/en-us/articles/360045890913)
- smartocto defines its metrics as follows. **Attention time** is engaged reading time with idle time removed. **Page depth** is the number of articles opened in a session, counted from the first story clicked. **Read depth** is a compound of attention time, text length, scroll depth and average reading time. — [smartocto, "Metrics that matter in 2025", 17 Jul 2025](https://smartocto.com/blog/metrics-that-matter-in-2025-useful-editorial-analytics-benchmarks/)
- Mixpanel defines stickiness as average DAU over a month divided by that month's MAU. — [Mixpanel 2018 Media Benchmarks](https://mixpanel.com/wp-content/uploads/2018/04/2018-Mixpanel-Media-Benchmarks-Report.pdf)

**Engaged or attention time**
- Global Average Engaged Time by quarter (Chartbeat network, vendor):
  - Q2 2026: **26 s**. Highest was Central/Eastern Europe at 38.4 s, lowest was Latin America at 21.3 s.
  - Q1 2026: **26.5 s**. Range was 23.6 s (Central Asia) to 38.2 s (Central/Eastern Europe).
  - Q4 2025: **26 s**.
  - Sources: [Chartbeat Q2 2026](https://chartbeat.com/resources/research/global-audience-insights-from-the-second-quarter-of-2026/); [Chartbeat Q1 2026](https://chartbeat.com/resources/research/global-audience-insights-first-quarter-2026-13057/); [Chartbeat Q4 2025](https://chartbeat.com/resources/articles/global-audience-insights-from-the-fourth-quarter-of-2025/)
  - None of these reports breaks out South Asia or India.
- smartocto's 2025 median attention time is **45.04 s per article**. The sample was 343,167 articles from 231 brands published Mar–May 2025, with 3.35 bn reads (vendor). — [smartocto 2025](https://smartocto.com/blog/metrics-that-matter-in-2025-useful-editorial-analytics-benchmarks/)
- Older Parse.ly data: most of its publishers' audiences spend roughly **40–60 s** on an article. The figure is per article, so it cannot be compared directly with Chartbeat's site-wide average. — [Parse.ly Analyst's Corner](https://parse.ly/analysts-corner-benchmark-engaged-time/) (undated, older)
- Across about 670 subscription news sites (Chartbeat, Jan–May 2022), subscribers averaged **41 s** engaged time per pageview. Guests averaged 31 s and registered users 26 s. In North America, subscribers averaged 32 s and non-subscribers 20.2 s. — [Press Gazette, Jul 2022](https://pressgazette.co.uk/data-readership-habits-across-670-subscription-news-websites-revealed/)

**Loyalty and frequency**
- On subscription sites, **71%** of subscriber pageviews came from readers who visit at least every other day. Only **4%** came from first-time visitors that month, and 24% of pageviews came from "returning" (not loyal) users. — [Press Gazette on Chartbeat, Jul 2022](https://pressgazette.co.uk/data-readership-habits-across-670-subscription-news-websites-revealed/)
- In North America, **55%** of subscribers visit at least every other day, against **24%** of non-subscribers. — same source, via [search summary of Press Gazette](https://pressgazette.co.uk/data-readership-habits-across-670-subscription-news-websites-revealed/)
- Share of pageviews from loyal readers in Q2 2026: Northern Europe **58%** (up from 55% in Q1), Southern Europe **48%**. — [Chartbeat Q2 2026](https://chartbeat.com/resources/research/global-audience-insights-from-the-second-quarter-of-2026/)
- Medill Local News Initiative (Northwestern) found that the **frequency of visits (days per month)** predicts subscriber retention better than pageviews or time spent. In the largest newsroom tier, subscribers visited about **5.7 days a month**, with **95.4%** monthly retention. Smaller tiers showed more visit days. — [Medill, May 2022](https://localnewsinitiative.northwestern.edu/posts/2022/05/26/business-weekly-regular-readers/) (secondary via search summary; the page returned 503 when fetched); [Medill, May 2023](https://localnewsinitiative.northwestern.edu/posts/2023/05/04/medill-index-analysis-stresses-reader-regularity/)
- Mixpanel's 2026 State of Digital Analytics says APAC entertainment products reached **88% DAU/MAU**, and overall APAC DAU/MAU fell 6% year on year (vendor). Mixpanel also warns that stickiness can mislead, for example when a single user visits daily. — [Mixpanel 2026](https://mixpanel.com/content/benchmarks-2026); [Mixpanel MAU blog](https://mixpanel.com/blog/mau/)

**Page depth, scroll and read depth**
- smartocto 2025 medians: **page depth 1.92** articles per session and **read depth 44.06%**. In other words, the average reader reads less than half of the average article. — [smartocto 2025](https://smartocto.com/blog/metrics-that-matter-in-2025-useful-editorial-analytics-benchmarks/)
- Chartbeat (older): on article pages, about 50% of readers see 1,500 px down the page. On home and section pages, about 50% reach 1,000 px. — [Chartbeat resources](https://resources.chartbeat.com/?p=356) (undated; via search summary)
- Vendor-blog "healthy" scroll-depth ranges for long-form disagree. One gives **60–80%** for 2,000+ words, another **50–60% average with 75% as exceptional**. Neither discloses a sample. Marfeel claims 75% of readers never pass 10% scroll. — [Usermaven](https://usermaven.com/blog/value-of-scroll-depth); [Shorthand](https://shorthand.com/the-craft/measuring-longform-impact/index.html) (via search summary; low confidence)

**Bounce and engagement rate (GA4)**
- In GA4, bounce rate is the inverse of engagement rate. — [Orbit Media](https://www.orbitmedia.com/?p=10169)
- Medians and averages across all industries (not publisher-specific):
  - Siege Media: about **51%** median engagement rate over 500+ sites; it treats 50% as "good" and 55% or more as strong.
  - Databox: **56.21%** median for Sep 2024.
  - Portent: **62%** average from 65 sites in 2023.
  - These imply a GA4 bounce rate of roughly **40–50%**.
  - Sources: [Siege Media](https://www.siegemedia.com/?p=46485); [Databox](https://databox.com/content-marketing-benchmarks-by-industry); [Portent](https://www.portent.com/?p=64511)

**Device mix**
- Mobile is at least 60% of pageviews in every Chartbeat region in Q2 2026, and 82% in Africa and Central Asia. — [Chartbeat Q2 2026](https://chartbeat.com/resources/research/global-audience-insights-from-the-second-quarter-of-2026/)

### Inferences
- A small Bengali literary magazine should set its own baseline first and use these figures only as guard-rails. Reasonable early targets would be:
  - engaged time of 30–45 s per pageview, since literary long-form should beat the 26 s news average;
  - page depth of 1.5–2;
  - read depth of 40–50%.
- Literary pieces are long, so read-through or completion should be judged per piece against piece length, not against news averages.
- The frequency of returning readers (active days per month) is the best-supported "north star" for loyalty. Chartbeat's "every other day" bar suits a daily news site. For a monthly magazine with daily games, it is more realistic to track the share of readers active **2+ days and 4+ days a month**, and to aim to raise them.
- Under GA4 a bounce rate of about 40–50% is normal. Old Universal Analytics bounce rates (often 60–80% for content sites) are not comparable.

### Gaps
- I found no recent public benchmark for **returning-visitor share** or **visits per user per month** at small publishers. Similarweb pages were not checked.
- No India- or South Asia-specific engaged-time or loyalty figures. Chartbeat's quarterly reports skip the region.
- No credible, sample-disclosed benchmark for long-form read-through (the share who reach the end).

## 2. Newsletter benchmarks for media and publishing

### Takeaway
For media and publishing newsletters, **opens of about 34–43%** and **clicks of about 3–4.5%** are typical in 2024–25. Opens are inflated by Apple Mail Privacy Protection (MPP), so **click rate** is the reliable measure. Unsubscribe rates are around **0.1–0.2%** per send. Newsletter readers visit more pages than other visitors, but I found no figure for the share of newsletter readers who become regular site visitors.

### Cited Findings
**Mailchimp: media and publishing**
- **34.23%** open rate, **4.37%** click rate, **0.09%** unsubscribe rate. The data was last updated Dec 2023 and is mostly B2C.
- Sources: [Mailchimp benchmarks](https://mailchimp.com/resources/email-marketing-benchmarks/); figures via [NeverBounce 2025](https://www.neverbounce.com/blog/2025-email-benchmark-report) and [WeThrift](https://www.wethrift.com/p/email-marketing-statistics) (secondary)

**MailerLite: 2025 data**
- Media: **42.97%** open rate, **4.10%** click rate. Media also has one of the highest click-to-open rates (CTOR).
- Publishing: **34.24%** open rate, **2.82%** click rate.
- All industries: **43.46%** open rate, **6.81%** CTOR.
- Unsubscribe rate across all industries rose to **0.22%** in 2025 from 0.08% in 2024. MailerLite blames Gmail's one-click unsubscribe for the rise.
- MailerLite calls click rate "the most accurate indicator" because of MPP.
- Source: [MailerLite benchmarks](https://www.mailerlite.com/blog/compare-your-email-performance-metrics-industry-benchmarks)

**Beehiiv: State of Newsletters 2026 (2025 data)**
- Average open rate about **41.24%** (up from about 37.7–38% in 2024).
- Post click rate about **4.59%**; automation emails about 13.48%.
- Sources disagree on platform totals.
- Source: [beehiiv State of Newsletters 2026](https://www.beehiiv.com/blog/beehiiv-the-state-of-newsletters-2026) (via search summary; vendor)

**Apple Mail Privacy Protection**
- MPP pre-loads images, including tracking pixels, so an email counts as "opened" even when it is never read.
- Campaign Monitor's analysis of over 100 bn emails (2021 data) found opens up 3.5% year on year while CTOR fell 3.6%, and attributed both mainly to MPP.
- Source: [Benchmark Email on MPP](https://www.benchmarkemail.com/blog/mail-privacy-protection); [MarketingProfs on Campaign Monitor](https://marketingprofs.com/charts/2022/46838/email-marketing-benchmarks-key-trends-from-2021)
- Smart Insights notes that MPP distorts comparisons across sectors and countries, because the share of Apple Mail users differs. — [Smart Insights](https://www.smartinsights.com/email-marketing/email-communications-strategy/statistics-sources-for-email-marketing/)

**Niche newsletters**
- A niche monthly gardening newsletter (Crain's) reports opens above **70%**. This is anecdotal and comes from the American Press Institute, which runs the analytics product discussed. — [API](https://americanpressinstitute.org/access-actionable-accessible-newsroom-data-with-metrics-for-news/)

**Newsletter readers as site visitors**
- Google News Initiative: newsletter subscribers visit **twice as many pages** as non-subscribers and are **10x** more likely to become paid subscribers. Methodology is not disclosed. — [Google News Initiative, newsletters lesson](https://newsinitiative.withgoogle.com/resources/lessons/newsletters)
- Piano: newsletter readers generate **2–3x** more pageviews than visitors referred from social (vendor). — [Piano 2026](https://www.piano.io/ja/resources/3-tactics-leading-publishers-use-for-their-newsletter-strategy-in-2026)
- Both findings are correlation, not evidence that newsletters cause higher engagement.

### Inferences
- For Hatpakha, judge each send by click rate. Healthy is **3–5%** of recipients. Treat opens of **35–45%** as a rough health check only, and expect higher figures on iPhone-heavy lists.
- An unsubscribe rate above about **0.3%** per send suggests the newsletter is going out too often or is not relevant enough.
- Monthly list growth needs your own baseline. Any rate above monthly churn, roughly 1% a month from unsubscribes and bounces combined (my estimate, not a sourced figure), is net growth.
- An Indian or Bengali list is likely Android/Gmail-heavy (an assumption), so MPP inflation of opens may be smaller than in US benchmarks.

### Gaps
- I found no sourced benchmark for **monthly list growth rate** for media newsletters. Beehiiv's growth figures conflict between sources.
- No figure for the **share of newsletter readers who become regular site visitors**.
- No Substack, Revue (closed in 2023) or Campaign Monitor 2024 media-specific figures were retrieved.
- No India-specific email benchmarks found.

## 3. Push notifications and PWA installs

### Takeaway
Web push opt-in rates are low. They are about **2–7% of visitors** in vendor merchant data, and up to **10–15%** in vendor claims for well-placed prompts. Click rates are about **3–6%** per notification. I found no publisher-specific PWA install rate. A richer install prompt doubled installs for some PWAs.

### Cited Findings
**Web push opt-in**
- PushOwl's merchant data puts the average web-push opt-in at **2.7%**, with a range of 2.3–5%. The browser's native prompt converts at **6.6%**, against **1.57%** for a custom two-step prompt (vendor, e-commerce). — [PushOwl docs](https://docs.pushowl.com/en/articles/6361107-web-push-notification-benchmarks)
- Gravitec claims **10–15%** opt-in for well-placed prompts. Its 2022 data shows about 99% delivery and 35–60% view rates (vendor). — [Gravitec](https://gravitec.net/blog/15-must-know-web-push-notification-statistics/)

**Web push click rate**
- Web push click rate is **4–6%**, holding even above 25k subscribers. — [DigitalMarketer](https://www.digitalmarketer.com/blog/web-push-notification-metrics-to-optimize/)
- PushOwl measures **3.68%** click rate (range 2.3–4%). — [PushOwl](https://docs.pushowl.com/en/articles/6361107-web-push-notification-benchmarks)

**Native-app push**
- Airship's 2025 benchmarks cover mobile apps, not web push, so they do not transfer directly. — [Airship 2025 PDF](https://growth.airship.com/rs/313-QPJ-195/images/Airship-2025-Push-Notification-Benchmarks-EN.pdf?version=0)

**PWA installs**
- Chrome's richer install UI, with screenshots and a description, **doubled the install rate** for some PWAs. Desktop in-product help raised installs by more than 100%. — [Chrome Developers blog](https://developer.chrome.com/blog/pwa-install-features?hl=en)
- Case studies are e-commerce or travel, not publishers:
  - Rakuten 24: installed users showed a **450%** higher 1-month visitor retention.
  - Weekendesk promoted install on the 2nd page visited; installed users converted 2.5x.
  - None of these reports an install percentage.
  - Sources: [web.dev Rakuten 24](https://web.dev/case-studies/rakuten-24); [web.dev drive business success](https://web.dev/articles/drive-business-success)

### Inferences
- Reasonable targets for a small magazine:
  - push opt-in of **2–5% of unique visitors**, higher among repeat visitors and game players;
  - push click rate of **3–6%**.
- Tracking **opt-in among returning readers** is more meaningful than opt-in across all visitors.
- For PWA installs, count installs per 1,000 returning visitors and compare against your own baseline. No public publisher benchmark exists.
- iOS web push only works for installed home-screen web apps (iOS 16.4+, general knowledge, not sourced here). That will lower reach among iPhone users.

### Gaps
- I found no publisher- or media-specific web-push opt-in or click data (OneSignal and Airship media cuts were not accessible).
- No PWA install rates for news or magazine sites.
- No India-specific push data.

## 4. Games and habit metrics: DAU/MAU, streaks, D1/D7/D30 retention, NYT Games

### Takeaway
For mobile games in 2025, median retention is about **22% on day 1, 4% on day 7 and 0.7% on day 30**. The top 10% reach about 12% on day 7 and 4% on day 30. Puzzle and word games retain better than most genres. NYT Games shows that daily puzzles create a daily habit: **11.2 bn plays in 2025**, and subscribers who use both news and games are retained best. These are executive statements, not audited figures.

### Cited Findings
**Mobile game retention (GameAnalytics, 2025 calendar year)**
- Sample of 16,000+ mobile games across 9 regions, iOS and Android (vendor).
- Median retention: **D1 about 22%**, **D7 about 4%**, **D30 about 0.7%**.
- Top 10% of games: D7 about 12%, D30 about 4%.
- Sources: [GameAnalytics 2026 benchmarks (PDF)](https://investgame.net/wp-content/uploads/2026/01/2026-01-27-2026-mobile-pc-benchmarks_compressed.pdf); [GameDevReports summary](https://gamedevreports.substack.com/p/gameanalytics-mobile-and-pc-game)
- GameAnalytics' 2025 report (2024 data): Board, Card and Puzzle games show the highest short- and long-term retention. — [GameAnalytics 2025 (PDF)](https://investgame.net/wp-content/uploads/2025/02/2025-GameAnalytics-Mobile-Gaming-Benchmarks.pdf)
- Older GameAnalytics material says top Puzzle, Word and Trivia games reach **15–25% D7**, and hits pass **10% D28**. It is undated, so treat it as upper-end context. — via search summary of [GameAnalytics benchmarks](https://gamedevreports.substack.com/p/gameanalytics-mobile-gaming-benchmarks)
- AppAgent's 2026 tiers give an "average" of D1 25–30%, D7 10–15% and D30 3–6%. These are higher than GameAnalytics' medians. — [AppAgent](https://appagent.com/?p=61637)

**NYT Games**
- NYT puzzles were played **11.2 bn times in 2025** (11.1 bn in 2024).
  - Wordle: 4.2 bn (5.3 bn in 2024).
  - Connections: 1.6 bn. Fast Company gives a conflicting 3.3 bn with unclear scope.
  - Strands 1.5 bn, Mini 1.4 bn, Spelling Bee 667 m, Pips 612 m.
  - Sources: [NBC](https://www.nbcnewyork.com/entertainment/entertainment-news/hardest-wordle-connections-games-2025/6436464/); [AP via NY1, Jan 2026](https://ny1.com/nyc/all-boroughs/ap-top-news/2026/01/21/this-just-in-from-the-new-york-times-its-first-2-player-game-and-an-evolving-business-model); [Fast Company](https://www.fastcompany.com/91386818/pips-new-game-nyt-the-next-wordle)
- Jonathan Knight, head of NYT Games, said a subscriber who uses both news and games in a given week is much more likely to be retained long term than a news-only subscriber. Playing more games also tends to mean better retention. — [Digiday](https://digiday.com/media/the-next-level-for-us-the-new-york-times-eyes-longer-play-sessions-for-games-in-subscription-drive)
- Bundle and multi-product subscribers were **46%** of NYT subscribers in Q3 2024. Monthly ARPU was $13.40 for multi-product, $9.29 for news-only and $3.57 for other single products. — [Press Gazette](https://pressgazette.co.uk/paywalls/new-york-times-bundle-revenue-growth-strategy/)
- Wordle works as a funnel that brings in a younger, more international, more diverse audience. — [Press Gazette](https://pressgazette.co.uk/north-america/new-york-times-games-puzzles-wordle-subscriptions/)

**Stickiness**
- DAU/MAU: APAC entertainment apps reach **88%** (Mixpanel 2026, vendor; likely a top segment and not typical). — [Mixpanel 2026](https://mixpanel.com/content/benchmarks-2026)

### Inferences
- A daily game on a web magazine is closer to a daily-puzzle web habit than to an installed mobile game, so app-store retention benchmarks are only rough comparisons.
- Sensible targets: game D1 return of **20–30%**, D7 of **5–12%**, D30 of **2–4%**.
- For DAU/MAU, **15–25%** among game players is decent and above 30% is strong. These are my inference, using the commonly cited 20% "good app" heuristic, which I did not source here.
- Watch **players who also read a piece in the same week**. That is the NYT's retention insight.
- Streak retention, meaning the share of players with 7+ day streaks, should be tracked internally. No public benchmark was found.

### Gaps
- I found no public **streak-retention** benchmarks (Duolingo-style data was not checked).
- No **web-based** daily word-game D1/D7/D30 benchmarks.
- No audited NYT figure for the size of games' retention lift.
- No India or Bengali word-game data.

## 5. Comments and community participation

### Takeaway
The "90-9-1" rule from Nielsen (2006) is a rough heuristic: most readers lurk and a few produce most of the comments. Newer data shows heavy concentration, with the top 1% writing about 25% of comments on Reddit. Self-reported commenting is much higher in survey data, such as about **33%** of India's (English-speaking, online) news users saying they comment.

### Cited Findings
- Jakob Nielsen's 90-9-1 rule describes participation inequality: 90% lurk, 9% contribute occasionally and 1% account for most contributions. Nielsen frames it as a rough pattern, not a law. — [NN/g, 2006](https://www.nngroup.com/articles/participation-inequality/)
- Reddit data (Jan 2015): the top 1% of users wrote about **25%** of comments and the top 10% wrote **68%**. 27% of commenters posted only once. Participation follows a Zipf distribution, not a clean 90-9-1 split. — [eScholarship study](https://escholarship.org/content/qt69z1n0dv/qt69z1n0dv.pdf)
- A 2025 arXiv paper on news comments confirms that a small group of heavy commenters dominates and links this to hostile engagement. — [arXiv 2508.16040](https://arxiv.org/pdf/2508.16040)
- Community-management practitioners argue the rule underestimates participation in well-run communities. One figure cited is **55-25-20**. These are not peer-reviewed. — [Khoros community](https://community.khoros.com/blog/release-notes/the-90-9-1-rule-in-reality/5463); [Wikipedia: 1% rule](https://en.wikipedia.org/wiki/1%25_rule)
- **[India]** Reuters Institute India page: respondents say they **share (50%)** and/or **comment (33%)** on online news. The edition year was not confirmed in the snippet, and the sample is mainly English-speaking online news users. — [Reuters Institute DNR India 2025](https://reutersinstitute.politics.ox.ac.uk/digital-news-report/2025/india)
- **[India]** 44% share news via social, messaging or email, often WhatsApp (DNR 2025). 18% use AI chatbots for news weekly. — [ThePrint on DNR 2025](https://theprint.in/india/indians-biggest-consumers-of-ai-generated-news-most-comfortable-with-it-reuters-institute-report/2661648); [WION](https://www.wionews.com/technology/reuters-2025-digital-news-report-young-indians-prefer-ai-and-influencers-for-news-1750172305224/amp)

### Inferences
- On-site, expect **comments per 1,000 pageviews** in the low single digits, and **commenters as a share of monthly users** of about 0.5–2%. This is inferred from 90-9-1 and not a sourced benchmark.
- What people say in surveys (33% comment) mostly reflects commenting on social platforms, not on publisher sites.
- For a Bengali audience, **WhatsApp shares** are probably a more important participation metric than on-site comments, given the 44–50% sharing figures.

### Gaps
- I found no recent published measure of the **share of a news site's readers who comment**.
- No Bengali-language or literary-site community data.

## 6. A minimal dashboard for a small publisher (5–8 metrics)

### Takeaway
Practitioners agree on three points. Measure **reader regularity, meaning active days, over volume**. Keep the dashboard small, using blended scores where helpful. Track newsletter **clicks, not opens**. No single body has published a canonical "8 metrics" list. The list below synthesises the sources.

### Cited Findings
- Medill found that the frequency of reading (days per month) outweighs pageviews and intensity as a predictor of retention. — [Medill 2022](https://localnewsinitiative.northwestern.edu/posts/2022/05/26/business-weekly-regular-readers/); [Medill 2023, "wrong metrics"](https://localnewsinitiative.northwestern.edu/posts/2023/05/04/medill-index-analysis-stresses-reader-regularity/)
- Poynter: "there's no one single metric" for loyalty. It points small newsrooms to the Center for Cooperative Media's audience dashboard. — [Poynter 2019](https://poynter.org/?p=580358)
- American Press Institute (Metrics for News):
  - Too many metrics paralyse decisions, and blended scores simplify them.
  - Raw metrics such as pageviews and uniques are not insights.
  - Teams that moved off volume metrics focused on content that keeps readers coming back.
  - Source: [API Metrics for News](https://americanpressinstitute.org/?p=23377); [API, metrics-savvy newsroom](https://americanpressinstitute.org/how-to-build-a-metrics-savvy-newsroom/)
- smartocto's 2025 "metrics that matter" are **page depth, read depth and attention time**. — [smartocto 2025](https://smartocto.com/blog/metrics-that-matter-in-2025-useful-editorial-analytics-benchmarks/)
- MailerLite: newsletter **click rate** is the most reliable email metric. — [MailerLite](https://www.mailerlite.com/blog/compare-your-email-performance-metrics-industry-benchmarks)
- The NYT treats cross-product use (news plus games in the same week) as its retention signal. — [Digiday](https://digiday.com/media/the-next-level-for-us-the-new-york-times-eyes-longer-play-sessions-for-games-in-subscription-drive)

### Inferences
These are proposed for Hatpakha. Each rests on the sources above.

1. **Monthly active readers (unique users)**: the size of the audience.
2. **Loyalty mix by active days a month.** Show the share of readers active 1, 2–3, 4–9 and 10+ days. Track the 4+ group as the north star. *Source logic:* Chartbeat and Medill.
3. **Engaged time per pageview on pieces.** Target 30–45 s and above. *Benchmark:* 26 s (Chartbeat news) and 45 s (smartocto articles).
4. **Read depth or completion per piece.** *Benchmark:* 44% median (smartocto).
5. **Pages per session.** *Benchmark:* about 1.9 (smartocto).
6. **Newsletter:** subscriber count, net monthly growth and click rate. *Benchmark:* clicks 3–5% and unsubscribes at or below 0.2% per send.
7. **Game habit:** daily players, D7 return and the share of players who also read a piece the same week (the NYT logic).
8. **Reach channels:** push opt-ins (2–5% of visitors) and WhatsApp/social shares per piece. For an India/Bengali audience, shares are more meaningful than comments.

Bounce rate is optional under GA4, where it is simply the inverse of engagement rate. For literary long-form it is less telling than engaged time.

### Gaps
- No authoritative published "minimal dashboard" for small free magazines. The list above is a synthesis.
- No benchmarks specific to non-English, South Asian or literary sites for any of these metrics.
