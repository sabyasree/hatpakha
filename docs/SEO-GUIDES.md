# Guide pages: what people search (D407, 2026-12-11)

Owner: "whatever people want and search, people should find Hatpakha."

## Method
Google's own search suggestions (autocomplete, India, Bengali and English), read for about 60 starting phrases on
writing, publishing, literary terms and Bengali literature. A suggestion appears only when many people type it, so it
is real demand, but it gives no numbers. Raw lists were kept out of git; rerun by asking Claude.

## What people search (examples, as Google suggests them)
- **Writing:** কবিতা লেখার নিয়ম / ছন্দ / পদ্ধতি / সাইট; গল্প লেখার নিয়ম / টপিক / কৌশল / ওয়েবসাইট / বিষয়;
  ছোটগল্প লেখার নিয়ম; অণুগল্প কি / লেখার নিয়ম / বৈশিষ্ট্য; উপন্যাস লেখার নিয়ম; প্রবন্ধ লেখার নিয়ম; ছড়া লেখার নিয়ম;
  হাইকু কবিতা লেখার নিয়ম; golpo lekhar niyom / tips / idea.
- **Publishing:** পত্রিকায় লেখা পাঠানোর নিয়ম / ঠিকানা / ইমেইল; পত্রিকায় লেখা পাঠালে কি টাকা পাওয়া যায়;
  কবিতা প্রকাশ করবো কিভাবে; কবিতা প্রকাশ করতে চাই; কবিতা প্রকাশের ওয়েবসাইট; বই প্রকাশ করতে চাই; লেখা আহ্বান ২০২৬.
- **Literary terms (students):** ছন্দ কাকে বলে, কত প্রকার ও কি কি উদাহরণ; স্বরবৃত্ত / মাত্রাবৃত্ত / অক্ষরবৃত্ত ছন্দ কাকে বলে
  উদাহরণ সহ বৈশিষ্ট্য; অলংকার কাকে বলে কত প্রকার; কবিতা / ছোটগল্প / উপন্যাস / নাটক / প্রবন্ধ / সাহিত্য কাকে বলে; সনেট কাকে বলে.
- **Literary history:** বাংলা সাহিত্যের যুগ বিভাগ; চর্যাপদ কে আবিষ্কার করেন; মঙ্গলকাব্য কয়টি ও কি কি;
  লিটল ম্যাগাজিন কি / আন্দোলন / ইতিহাস / মেলা; বাংলা গোয়েন্দা চরিত্র.

## What was planned
27 pages in a new জেনে রাখুন group, **সাহিত্যের পাঠ** (`/janun/sahityo/`), written, fact-checked and scheduled by
the existing জেনে রাখুন job (D301). Writers' guides lead; the metre and অলংকার pages are timed for the February exams.
Every example line is our own (no quoting poets: copyright and misquotes). Each writer's guide ends with how to send
writing to Hatpakha.

## Not done, and why
- **Other magazines' addresses** ("দেশ পত্রিকায় লেখা পাঠানোর নিয়ম", "সমকালে…"): they change and cannot be checked, and the
  page would send writers elsewhere.
- **Famous poems in full** (আবৃত্তির কবিতা, প্রেমের কবিতা by living or recent poets): copyright. Out-of-copyright poems go
  through ছোটদের কবিতা (D302).
- **Captions** ("বাংলা কবিতা ক্যাপশন"): large demand, but quotes of other poets; a page of our own lines is possible later.

## Needs the owner (data only Google gives the site's owner)
Search Console export, see the steps in the reply of 2026-12-11. With it: the searches where Hatpakha is already on
page 2 (positions 11–20), to fix first.

## Search Console, 3 months to 2026-12-11 (owner's export)
- 6,325 clicks, 452,560 showings. **3,896 clicks (62%) went to a pirated "Feluda Samagra" PDF** in the old WordPress
  uploads, and more to two old Feluda pages. The new site already answers 410 (gone) for all of them: right, since the
  books are in copyright. Clicks will fall by that much; the rest is the real base (about 2,400 in 3 months).
- Showings are rising (about 1,700 a day in September, 6,000 a day in early December) while clicks fall: the PDF left.
- **Page 2 / bottom of page 1 (position 8–11), worth lifting:** "durga 108 names" and its many forms (about 25,000
  showings, position 8.5–10; also "in bengali", "in english", "pdf", Hindi "sati ke 108 naam"); "কবিতা কাকে বলে" (1,077,
  position 7.5, the piece /কবিতা-কী/; the guide was dropped for this, then kept by the owner); সমার্থক শব্দ questions (জেনে রাখুন page planned);
  "ফাল্গুন / শ্রাবণ মাস কত দিনে" (Bengali calendar); "পোস্টমাস্টার গল্প" (9–11).
- **Position 1 but almost no clicks:** "ishwar chandra vidyasagar" (85,000 showings, 0.14%): Wikipedia and Google's own
  panel take the clicks; little to gain.
- Coverage: 4,492 pages indexed, 13,317 not; 466 "Not found (404)" with failed validation (list read 2026-12-11: 121 are broken old-theme links with `{{post_url}}`-style
  placeholders, most of the rest are WordPress picture-attachment pages, ?amp/?noamp copies, /page/N and tag feeds; about 34
  look like old post addresses not in our records; nothing urgent),
  1,964 redirects, 3,997 "alternate page with proper canonical" (AMP copies: expected), 2,383 noindex (expected).

## Written in the session (D411, 2026-12-11)
The owner asked for the guides to be written here, not by the AI desk. The pages are JSON files in
`database/data/janun-sahityo/` (one per plan key); `JanunSahityoTest` checks each against the house rules (plain text,
no links, the hatpakha.com/submit ending where the brief asks, every planned page present). To change a page later, edit it
in the desk, or edit the file and write a new migration (the loading migration never overwrites a live page).

