# SEO plan: keywords, competitors, backlinks (2026-11-30)

Research by the AI team for the owner ("make sure site SEO is very high; create backlinks; keyword research; compare with
other magazines"). Demand and ranking figures are estimates from public searches (no paid tools); Search Console's own
queries (weekly report, D333) are the real check.

## Where Hatpakha stands against other Bengali literary sites
- Ahead: the only literary webzine checked with correct `lang="bn"`, full structured data (Periodical with ISSN, Person,
  CreativeWork, ProfilePage), a sitemap index, a canonical on every page; edited pieces, certificates, games, app.
- Behind: scale (bangla-kobita.com, Pratilipi hold 100–1000× the pages); domain authority (newspapers, 25-year-old
  webzines); keyword-rich piece titles (fixed by D346); uncached page speed (~1.2 s; cached 0.13 s).
- Winnable within ~3 months: the brand, writers' names, piece titles, "bangla web magazine / online sahitya patrika",
  "golpo kobita lekhar website", themed long tail (ভূতের গল্প ছোটদের, বর্ষার কবিতা), Bengali word games.
- Dominated by big players: "bangla kobita", "bangla golpo", "dharabahik upanyas", "kobita abritti" (long-tail only).

## Done in code (D345, D346)
- Picture descriptions everywhere; shorter home title; "বাংলা অনলাইন সাহিত্য পত্রিকা" visible on the home page.
- Piece titles say kind and writer ("ঢেউ — কবিতা, সন্দীপ মিত্র"); writer titles say what they write.
- Section titles and headings with the words people type (গল্প ও ছোটগল্প, অণুগল্প, ছোটদের গল্প ও ছড়া, রহস্যময়,
  ঐতিহ্য, রান্নাঘর, শায়েরি); games: Bangla Crossword, বাংলা কুইজ; বাংলা বর্ণমালা.

## Also done (D347, D348)
- Crawl fixes: paginated canonicals, 404 past the last page, content dates, sitemap sections, issue descriptions,
  publisher data, one-hop /@name.
- Cloudflare serves its copy while refreshing (a day for pieces); serial episodes marked as a series; picture-only pieces
  out of Google until they get text; সংকলন and বিষয় pages of the same name link to each other.
- Seasonal pages already run by themselves (শুভ বিজয়া and পয়লা বৈশাখ greetings, ক্যালেন্ডার ১৪৩৪).

## Later, if wanted
- A Cloudflare purge on publish (needs a Cloudflare API token from the owner) to cache pages even longer.
- Topic hubs with editor-written introductions of 150–250 words.
- Avoid: "choti" spellings (adult content), "… pdf" (piracy intent), a page per tithi date.

## Backlinks (white-hat only; the owner or editor does these; nothing paid, no link swaps or spam)
Week 1 (owner)
1. Wikidata Q142281102: add Facebook (P2013), Instagram (P2003), LinkedIn (P4264), logo; check the title reads হাতপাখা.
2. ISSN Portal record portal.issn.org/resource/ISSN/2321-3035: check the URL is https://hatpakha.com/; if not, write to
   ISSN India (NSL-NIScPR).
3. Cross-link LinkedIn, Facebook, Instagram and a Google Business profile with the site.
Week 2
4. Writers link their own pages: ask writers (owner approves the e-mail first, it is a bulk e-mail) to put
   "হাতপাখা-য় প্রকাশিত আমার লেখা: hatpakha.com/@নাম/ (ISSN 2321-3035)" in Facebook/Instagram bios and to add pieces
   to LinkedIn → Publications (publisher "Hatpakha, Bengali literary web magazine (ISSN 2321-3035)"). The biggest
   natural source of links.
5. Poets & Writers literary magazine database (pw.org) and NewPages: list the magazine (ask about Bengali first).
6. Wordles of the World (gitlab.com/rwmpelstilzchen/wordles) and Wordle lists: add the Bengali word games.
Week 3
7. Learning resource lists for the free read-Bengali course: freelanguage.org, university Bengali pages, diaspora
   Bangla schools (Akkhor Inc and others), Bengali student associations.
8. Kolkata Little Magazine Library (College Street): give bound issues; directory listings (w3newspapers).
Week 4
9. Press, one angle each: Daily Star (Literature), Telegraph My Kolkata, Bangla Tribune ছোটকাগজ, Prothom Alo, Scroll,
   Global Voices ("Bengali word games beyond Wordle"). Angles: 14 years online; a page and certificates for every
   writer; a free course for diaspora children to read Bengali.
10. Wikipedia only after independent press articles exist (a 2024 draft was declined for lack of them); never a
    self-written article; disclose the connection.
Never: paid guest posts, directory farms, link exchanges, comment spam.
