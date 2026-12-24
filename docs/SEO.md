# SEO specification (binding)

Every page and feature must meet this checklist. The CI tests in `tests/Feature/Seo*` enforce the items marked ✅test.

## 0. Only the live site is indexable
Unless `SEO_INDEXABLE=true` (production, from cutover), every response carries `X-Robots-Tag: noindex, nofollow` and `robots.txt` is `Disallow: /`. Staging and local must never be indexed. ✅test

## 1. URLs: never lose an old URL
| Content | URL pattern | Notes |
|---|---|---|
| Post (old and new) | `/{slug}/` | Old posts keep their **exact** WordPress slug, including percent-encoded Bengali slugs. New posts get a **Latin transliterated** slug (e.g. `/kon-jon-tumi/`). ✅test |
| Section | `/category/{slug}/` | Same as WordPress, so no redirect is needed |
| Author | `/author/{nicename}/` | Same as WordPress. The short `/@{nicename}/` (D337) is only a 301 to it, for writers with published pieces; never a second canonical ✅test |
| Issue | `/sonkha/{yyyy-mm}/` and `/sonkha/{yyyy-mm}/read/` (flipbook) | New |
| Archive | `/archive/` and `/archive/{yyyy}/` | New (D31). Old date archives `/yyyy/`, `/yyyy/mm/`, `/yyyy/mm/dd/` 301 here ✅test |
| Topic | `/bishoy/` and `/bishoy/{slug}/` | New (D293). The topics are fixed in `App\Support\Topics` (owner-approved names, titles, introductions); a topic appears in menus, sitemap and Google only with 8 or more pieces |
| Genre pages (D435) | `/premer-golpo/`, `/samajik-golpo/`, `/bhuter-golpo/`, `/rahasya-golpo/`, `/goyenda-golpo/` (`App\Support\Genres`) | Indexed and in `sitemap-sections.xml` (lastmod = newest episode) only while the genre has a live serial or a story; otherwise `noindex, follow` and unlinked. `CollectionPage` + `ItemList` + `BreadcrumbList` + `FAQPage`. No piece may take the slug. ✅test |
| Serials (D436) | `/dharabahik/`, `/dharabahik/{slug}/`, episodes at `/{slug}/` | Serial page: `CreativeWorkSeries` with its episodes; list: `ItemList`. Each episode has its own title and description (`App\Support\SerialSeo`). Episodes after the third need a free sign-in: guests get the opening, proved Google/Bing crawlers the whole text, with `isAccessibleForFree: false` + `hasPart` `.gated`; never in a shared cache. ✅test |
| Reference (জেনে রাখুন) | `/janun/`, `/janun/{bhasha\|puja\|pathshala}/`, `/janun/{part}/{slug}/` | New (D301). Pages in `App\Support\JanunPlan`; a page, its part and the hub exist (and enter the sitemap) only once a page is published; at most three new pages a week |
| Bengali calendar (D303) | `/janun/bangla-calendar/`, `/janun/bangla-calendar/{1433…}/`, `/janun/bangla-calendar/{year}/{boishakh…choitro}/` | Years from 1433 (launch) to next year; never removed once offered |
| Festival pages (D308) | `/janun/puja/{festival}-{year}/`, `/janun/puja/{year}/` | Built from checked times only; exist once half a festival's events are checked; never removed once shown; no per-city pages |
| Puja times (D302) | `/janun/puja/pujor-somoy/`; booklets `/janun/puja/{slug}/chhapun/` | The times page is indexed once two festivals have checked times; booklets are `noindex, follow` with the canonical on their page |
| Tag | `/tag/{slug}/` | Only the ~150 controlled tags. Merged or removed tags → 301 to the section |
| Writer's page guide (D422) | `/lekhoker-pata/`, `/author-profile/` | Indexed; Bengali ⇄ English hreflang pair; English page `lang="en"`; both in the pages sitemap and reserved against piece slugs. ✅test |
| US readers (D385) | `/janun/learn-bengali/alphabet-chart/`, `/janun/learn-bengali/flashcards/`; `/festivals/usa/`, `/festivals/puja-time/`; `/bengali-baby-names/`, `/bengali-baby-names/{boy|girl}-names-{a-z}/` | Indexed, `lang="en"`. A name page exists only with 25+ checked names (else 404, not in the sitemap); the festival hub and puja-time page only while a festival page is live; print pages are noindex. Bengali ⇄ English hreflang on names and puja times. ✅test |
| English learning and Tagore (D384) | `/janun/learn-bengali/words/` and `/janun/learn-bengali/words/{topic}/`; `/tagore/gitanjali/` and `/tagore/gitanjali/{slug}/` | Indexed, `lang="en"`, in sitemap-pages. `/tagore` cannot be taken by a piece. ✅test |
| নতুন লেখা (D382) | `/notun-lekha/` | Indexed. `?din=` (one day) is `noindex, follow` with the canonical on `/notun-lekha/`; page 2 on is `noindex, follow`, canonical to itself. ✅test |
| Tools (D376) | `/tools/` (hub) and one root page per tool: `/bijoy-converter/`, `/bangla-typing/`, `/bangla-number-to-words/`, `/bangla-word-counter/`, `/bangla-date-converter/`, and (D377) `/bangla-age-calculator/`, `/bangla-typing-test/`, `/bangla-text-on-photo/`, and (D378) `/bangla-text-fixer/`, `/bangla-handwriting-sheet/` (`/bangla-biodata/` was removed in D381 and 301s to `/tools/`), and (D380) `/unicode-to-bijoy/`, `/bangla-calendar-pdf/`, `/photo-signature-resizer/`, `/land-measurement-converter/`, `/gpa-calculator/`, `/bangla-invitation-card/` (`App\Support\Tools`) | Indexed. A page carrying an answer (`?n=`, `?date=`, `?sal=`…) is `noindex, follow` with the canonical on the clean URL; tracking parameters (`?fbclid=`, `?utm_…`) are not answers and stay indexable. No piece may take a tool's slug (`Tools::reservedSlugs()`, a piece gets `-2`). ✅test |
- **Trailing slash, always** (as on WordPress). A URL without the slash → 301 to the slashed version. ✅test
- A cached menu or list of links keeps paths, never whole addresses (`Url::path()` in, `Url::here()` out): the host is the one of each request (D482). ✅test
- `?p=123`, `/amp/`, `/feed/`, date archives, `/wp-content/plugins/...` and other legacy paths → 301 through the `redirects` table. Removed spam → **410**. ✅test
- Each **slug is unique** and **Unicode NFC-normalised** before saving (Bengali has visually identical forms that differ in bytes).
- A slug never changes after publishing. If an editor edits it, a 301 from the old slug is written automatically.

## 2. Every HTML page has
- A unique `<title>` (≤ 60 chars where possible) and `<meta name="description">` (≤ 155 chars). Taken from Yoast data for old posts; AI-drafted and editor-approved for new posts. ✅test
  - D482 (`App\Seo\Seo`): the site's name follows the page's own words; on an English page it is "Hatpakha" and is left off when the whole would pass 60. A description over 155 is cut at the last whole sentence that fits, else the last clause, never on a dangling word. ✅test
- `<link rel="canonical">` (absolute, https, trailing slash). ✅test
- `<html lang="bn">` or `lang="en"` per article; `hreflang` pairs where a translation exists, with `x-default` on the Bengali page (D482). ✅test
- Open Graph + Twitter cards. `og:image` is the auto-generated 1200×630 share card under 300 KB (`App\Support\ShareImage`, D88): a cover at least 600px wide (Facebook's minimum for a large preview), cropped and scaled to 1200×630, with the logo + section badge; otherwise the section's card (owner, 2026-11-07: covers were missing on many pieces; was 1200px). og:title for a piece is "title | writer". Staging's robots.txt lets link-preview bots (Facebook, WhatsApp, X, Telegram…) in so shared links show a picture; pages stay noindex.
- `<meta name="robots" content="max-image-preview:large">` on articles (eligible for Google Discover).
- Breadcrumbs (visible + `BreadcrumbList`).

## 3. Structured data (JSON-LD)
| Page | Types |
|---|---|
| Home | `WebSite` (+ `SearchAction`), `Organization` (logo, sameAs), `Periodical` with **`issn: 2321-3035`** |
| Post | `Article` (stories, essays, travel) or `CreativeWork` with `genre` (poems); `author` → `Person` (guest authors included), `isPartOf` → `PublicationIssue` when the post is in an issue |
| Author | `ProfilePage` (`dateCreated`, `dateModified`) + `Person` (`alternateName` = the English name the writer typed, `knowsAbout` = their sections, `award` = honours) + `BreadcrumbList`; `Book` for each of their books only after an editor's light check, no `offers` (D337) |
| Issue | `PublicationIssue` (`issueNumber`, `datePublished`, `isPartOf` Periodical) |
| জেনে রাখুন page | `Article` (publisher and author `#org`, `dateModified` = the later of going live and the last check) + `DefinedTermSet` on list pages + `BreadcrumbList`; no `FAQPage` (D301) |
| Tool page (D376) | `WebApplication` (free, `#app`), `FAQPage` built from the same questions the page shows word for word (`Tools::faq`), `BreadcrumbList` through `/tools/`; the hub has an `ItemList`. FAQ rich results are not expected from Google (limited to government and health sites since 2023); kept for Bing and AI search. Never `aggregateRating` (no invented ratings). |
- A hub or list page names the pages it lists in an `ItemList`, in the order shown; a game page (`/khela/…`) is a free `WebApplication` of category `GameApplication` with a `BreadcrumbList` through `/khela/aaj/` (D482). ✅test
- Generated by one PHP class (`App\Seo\JsonLd`), never hand-written in templates. ✅test (valid JSON, required keys).

## 4. Indexing rules
- **Indexed:** posts, sections, issues, author pages with **3 or more** published pieces, topic pages (`/bishoy/…`) with **8 or more** pieces.
- **noindex, follow:** author pages with fewer than 3 pieces, tag pages with fewer than 5 posts, search results, paginated pages after page 1 (they canonical to themselves, not page 1).
- **Disallowed in robots.txt:** `/admin`, `/desk`, `/submit`, `/account`, `/search`, and (D263) the sign-in pages (`/login`, `/register`, `/forgot-password`, `/reset-password`, `/email/`), the language switch `/language/` and `/csrf-token`. **CSS and JS are never blocked** (the old site blocked them).
- Sitemap index `/sitemap.xml` → `sitemap-posts-{n}.xml` (≤ 5,000 URLs each, with `lastmod`; the index lists each file's `lastmod` too), `sitemap-sections.xml`, `sitemap-authors.xml`, `sitemap-issues.xml`, plus image entries. Regenerated on publish. ✅test
- **AI agents (D126):** robots.txt says `Content-Signal: search=yes, ai-input=yes, ai-train=no` and shuts out training-only crawlers by name; `/llms.txt` describes the site; any public page comes as Markdown for `Accept: text/markdown` (never cached, canonical Link header); every public page sends `Link: </llms.txt>; rel="describedby"`. Never mark the Markdown response noindex (it shares the page's URL). ✅test
- **IndexNow** ping (Bing, Yandex) on publish and update. Google is discovered through the sitemap and Search Console.
- RSS: `/feed/` (site), `/category/{slug}/feed/`, `/author/{nicename}/feed/`.

## 5. Speed (Core Web Vitals), checked in CI with Lighthouse
- Budget: **LCP < 1.8 s on mobile, CLS < 0.05, INP < 200 ms, JS < 50 KB per page**.
- Images: WebP/AVIF, `width`/`height` always set, `loading="lazy"` below the fold, `fetchpriority="high"` on the LCP image.
- Fonts: self-hosted and subset, `font-display: swap`, preload only the headline font (its Bengali file on a Bengali page, its Latin file on an English page, D482). ✅test
- Ads: fixed-size reserved slots (no layout shift), loaded after the main content.
- Full-page cache: LiteSpeed + Cloudflare. Cache purged per URL on publish.

## 6. Content and E-E-A-T
- Real author names and bios; an About / Editorial board / Submission policy / ISSN page.
- **AI never writes a writer's article.** For writers' pieces AI only drafts metadata (title variants, description, tags), and the editor approves it. Exceptions the owner chose: the desk's calendar and reading pieces (D294) and the জেনে রাখুন reference pages (D301), written under হাতপাখা ডেস্ক, fact-checked on the web, held when a check fails, with the check date shown.
- Internal links: section, author, issue, related posts (by tags and moods), "আর্কাইভ থেকে".
- Thin and old content handled by the content audit (keep, improve, merge, noindex or 410), never silently deleted.

## 7. Launch and monitoring
- Search Console + Bing Webmaster verified before DNS cutover. Submit the sitemap on launch day.
- A 404 log in the admin panel, plus a weekly report of new 404s with suggested redirects.
- Daily Search Console check for 4 weeks after launch (coverage, CWV, traffic by page type).
