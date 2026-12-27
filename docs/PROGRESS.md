# Progress

Update this file at the end of every work session. ✅ done · 🟡 in progress · ⬜ not started · ⛔ blocked (say on what).

## Phase 0: Access & audit ✅
- ✅ Site audit, plan, monetisation research (`PLAN.md`, `MONETIZATION.md`)
- ✅ Design canvas, 18 screens + 12 covers: https://claude.ai/artifact/4iCfy5Pt1DJqTyC2DNUUcG
- ✅ DB dump analysed (`docs/DB-AUDIT.md`)
- ⬜ Uploads folder copied to the server (outside the live `public_html`): **owner**
- ✅ Google Search Console connected: the site reads it every morning (owner checked /desk → এআই সহকারী on 2026-11-29)
- ⬜ SVG/high-res logo: **owner**

## Phase 1: Foundation 🟡
- ✅ Laravel 13 + Filament 5 scaffold (PHP platform pinned to 8.3 so the lock file works on 8.3 and 8.4)
- ✅ Data model: users (roles, legacy hash, 2FA), authors (incl. guest/desk), sections, tags, moods, issues, posts, comments, certificates, redirects, audit log
- ✅ `hatpakha:import-wp`: idempotent; tested on the real dump (1,393 published / 424 pending / 53 draft / 1,728 users / 2,278 tags / 307 comments)
- ✅ Public pages: home (fan hero, on-this-day, poem of the day, story pages, reader letters, travel stamps), post (poem and story modes), author (full/compact/guest/desk), section, tag, issue, certificate verification
- ✅ SEO: meta + canonical + JSON-LD (Periodical with ISSN), sitemaps, RSS, robots, URL policy with 301/410
- ✅ Security: CSP nonce, headers, sanitiser, legacy password re-hash, rate limiters, upload script blocking, legacy WP paths 410
- ✅ Admin `/desk`: branded, editor+ only, mandatory 2FA (authenticator app or email code, D20), admin-only user management
- ✅ Console: `hatpakha:role`, `hatpakha:password` (hidden prompt, audited)
- ✅ Staging/non-live sites are noindex (`SEO_INDEXABLE`, robots + `X-Robots-Tag`)
- ✅ Tests: 95 passing (SEO URL policy, meta, JSON-LD, sitemaps, headers, XSS, legacy login, roles)
- ✅ CI (tests + composer/npm audit) and SSH deploy workflows
- ✅ Old WordPress pages imported at their URLs; 7 rewritten as an editor (docs/PAGES-REVIEW.md, owner to confirm); plugin pages 301; /desk → পাতা
- ✅ Fixed: sanitizer was deleting text inside <span>/<div> (346 posts, 250 published); now unwrapped and kept, with regression tests
- ✅ WordPress shortcodes converted ([gallery], [caption], [embed] YouTube, page-builder); same-site links made relative
- ✅ Post polish (structure only, D23): 1,762 posts tidied; 441 poems turned from one-paragraph-per-line into stanzas; 109 repeated titles removed (prose only); 32 YouTube players restored; new reading typography for prose, poems, images, video, quotes, tables. Text verified identical against WordPress for every post
- ✅ Fonts self-hosted (`public/fonts/`, OFL): Anek Bangla (variable weight+width), Noto Serif Bengali, Galada; Bengali faces preloaded; site and /desk share one stylesheet; CSP no longer allows any font host
- ✅ Staging: WordPress imported (same counts as local), uploads copied (6.7 GB), owner promoted to admin
- ⬜ Uploads clean-up: remove plugin leftovers (e.g. `uploads/mailpoet` PHP cache) from the copy; review WordPress admin/editor accounts imported with panel access
- ✅ Image pipeline: `php artisan hatpakha:images` makes WebP copies (480/960/1440) of every image posts/pages use, next to the originals (never changed); pages serve <picture> + srcset, lazy-loaded; falls back to originals until the command has run. ✅ Run on staging: 3,824 WebP copies for 1,902 images, ~217 MB less to download; 13 images referenced by old posts are missing from uploads (list in the Phase 2 audit)
- ✅ Mobile polish (checked at 360px, no horizontal scroll): two-column card grids on phones; card titles scale with the card (container queries); no duplicate/missing card titles; two-column footer with 44px tap targets; 404/410 inside the site layout with Bengali poem/story suggestions; all off-palette colours replaced + palette guard test
- 🟡 Category merge: table ready for the owner in docs/CATEGORY-MAP.md (32 old categories → 10 sections; all old URLs 301)

## Phase 2: Migration ✅ (except the pre-launch URL re-check with a Search Console export)
- ✅ Re-import safety: posts saved in /desk get `edited_in_desk_at`; `hatpakha:import-wp` never overwrites them (`--overwrite-edited` = owner only). Delete buttons are admin-only
- ✅ Content audit (`php artisan hatpakha:audit`): SUGGESTIONS keep/improve/merge/noindex/remove with Bengali reasons for 1,393 published posts; admins apply or dismiss in /desk → লেখা (filters: অডিট সুপারিশ, অডিট সিদ্ধান্ত). Applying: noindex flag, or archive + 410, or archive + 301 to the original; every action logged and reversible. Local run: keep 1,311 · merge 9 · noindex 66 · remove 7
- ✅ Pending backlog tiers on the 424 pending posts: A recent 23 · B clean-up 41 · C old 360 (+ "review together" note on the 125-post account)
- ✅ Fixed: sanitizer blanked 5 long posts (regex limit); now impossible (fallback + regression test). **Staging needs a re-import.**
- ✅ `[pdf-embedder]` → link to the PDF; `[pageview]` iframes dropped
- ✅ URL inventory + redirect audit (`php artisan hatpakha:url-audit`): 8,040 old URLs (DB + live Yoast sitemaps) checked against staging; 8,023 OK, the 17 broken (nested `/category/a/b/`, two house-account author URLs, `/sitemap.html`) fixed. ⬜ Re-run before launch with a Search Console export (`--file=`)
- ✅ Owner approved the audit, page policies and category map (D30); submissions are form-only (D29): pages rewritten, `/submit/` holding page until Phase 3
- ✅ `hatpakha:audit --apply=… --by=<admin>` applies approved suggestions (logged, reversible); `hatpakha:import-wp --refresh-pages` updates pages from revised copy unless edited in /desk
- ✅ Archive issue শারদীয়া ১৪২৭ (`/sonkha/2020-10/`) from the 8 `puja-2020` posts; old category URL 301s to it
- ✅ Staging: pages refreshed, only the owner has /desk access, 82 approved audit decisions applied (7 × 410, 9 × 301, 66 noindex), old house-account author URLs 301 to the desk; re-import can no longer undo applied decisions
- ✅ Least privilege: the import never grants admin/editor; a re-import takes back panel roles that only came from WordPress (explicit grants via `hatpakha:role` or /desk are logged and kept). `php artisan hatpakha:role --list` shows who can open /desk. Found: 4 old WordPress admins incl. a vendor test account ("test test", @optimusedge.com)
- ✅ Spam flags (never deletes): 8 accounts (4 bot sign-ups on throwaway domains, 4 Facebook test accounts); real readers who never posted are not flagged
- ✅ Newsletter: 1,790 MailPoet addresses imported with source + status; 170 unsubscribed/bounced permanently suppressed; only 2 have confirmed consent (+26 unconfirmed form sign-ups). Nobody emailed. ⬜ Owner: approve a one-time re-consent email (Phase 5)

## Reader archive ✅
- `/archive/` (years with counts, issues, sections) and `/archive/{year}/` (grouped by month, year switcher); linked in header, footer and mobile bar; in the sitemap. Old WordPress date URLs (`/2016/03/`) 301 to the year (`/archive/2016/#m3`)

## Phase 3: Submissions + AI review 🟡
- ✅ 3a Writer accounts: `/register/`, `/login/` (old WordPress passwords work and are upgraded), `/forgot-password/` + reset (no account enumeration), `/account/` "আমার লেখা" (status of every piece, editor's note, name change, logout). Honeypot + minimum-time check on sign-up; throttles; email verification required only where real mail is configured; old accounts count as verified; Bengali emails (the /desk panel keeps its own)
- ✅ 3b Submission form `/submit/` (sign-in required): section, title, plain-text body (paste is clean; blank line = stanza/paragraph), word/line count, autosave every few seconds (first save turns the URL into the draft's own page), server-rendered preview identical to the site, originality declaration, 3 submissions/day, email verification where mail is real, edit & resubmit when changes are requested, status tracker on আমার লেখা. Typed HTML is shown as text, never executed. ✅ Cover image (3f, below)
- ✅ 3c Editor review queue in /desk → লেখা: tabs অপেক্ষায় (new form submissions, oldest first) · পুরনো জমা (WordPress backlog by tier) · বদল চাওয়া · প্রকাশিত · সব. Actions মনোনীত (publish now or schedule; readable Latin URL from the title, D14), বদল চাই, বাতিল, each with kind editable templates; the writer gets one Bengali email and sees the note on আমার লেখা. Scheduled posts go live on their date without cron. Every decision is in the audit log 

- ✅ 3d AI review (docs/AI.md): report after each submission (no cron), AI score + report in /desk, re-run button, editable rubric + monthly spend in /desk → AI সহকারী; cost guards (off by default, key required, min words, pause button (D37), usage log); prompt-injection-safe input; refusal fallback. Never decides anything
- ✅ 3e Blind test: `php artisan hatpakha:ai-blind-test` (estimate first, stops above $6) + /desk → AI পরীক্ষা (anonymous A/B scoring, reveal at the end). ✅ Run on staging (30 pieces); owner judged blind: **Claude won** (D38). `AI_PROVIDER=anthropic`
- ✅ No AI spending cap (D37); admin pause/resume button on এআই সহকারী and on আজকের কাজ, logged
- ✅ Blind test run on staging (30 pieces, est. $1.36). Scoring page redesigned: one piece at a time, reports A/B side by side, one question (A better / same / B better), progress bar, auto-next, reveal at the end. AI report view rebuilt with inline styles (utility classes don't exist in /desk)
- ✅ "চাবি যাচাই" button on এআই সহকারী: checks both keys and model names via the free model-lookup endpoints (no tokens)
- ✅ Owner added AI keys to the staging ENV_FILE

- ✅ Reader comments (D39): form under every post for guests (name only) and signed-in readers; guests always moderated, accounts trusted after 2 approved; "log in to comment" returns to the post; opt-out from পাঠকের চিঠি; honeypot, timing, rate limits, optional Turnstile (`TURNSTILE_SITE_KEY/SECRET`); আজকের কাজ shows অতিথি/অ্যাকাউন্ট. ⚠ If guest HTML is ever cached at Cloudflare, the form's CSRF token must be fetched fresh (note for the production cache rules)
- ✅ 3f Cover image on the submission form (optional): Bengali file button with instant preview; server sniffs the real type (JPG/PNG/WebP, ≤ 8 MB, ≥ 800 px wide), re-encodes with GD (EXIF/GPS and hidden payloads gone, phone rotation kept), random name under storage/app/public/covers (served at /storage/covers/, scripts blocked by .htaccess), WebP sizes; writer can replace/remove; editors see it in জমার তথ্য and can remove it (logged). Deploy runs `storage:link`

- ✅ Formatting editor on /submit/ (D40): toolbar in Bengali; poems keep line/stanza rules; paste from Word/Docs keeps bold/italic; server allows only the safe set. Preview (কেমন দেখাবে) now shows the cover and byline; submitted pieces show their cover

- ✅ Toolbar extended (D41): alignment, clear formatting, strikethrough, super/subscript; one scrollable row on phones; /desk editor gets the same options and keeps writers' alignment

## AI editor (D42/D43) 🟡
- ✅ Per piece: report + copy-edits (server-checked find → replace) + recommended decision + drafted note + teaser + tags + Google fields; approve dialog ticks safe fixes, fills metadata, suggests next slot (Mon/Wed/Fri 09:00 IST), starts from the AI's note; word changes → writer confirms on আমার লেখা
- ✅ Cover illustrations (Claude scene → OpenAI image, house style, re-encoded); new pieces: toggle in approve dialog; old pieces: ছবি অনুমোদন grid (tick, approve in batches, redraw, drop); credit line on the page
- ✅ Monthly issue proposal (from the 20th, automatic on the admin's dashboard; or on demand): lineup, theme from the calendar, title, cover lines; owner approves on the issue page (untick to drop pieces, release date); editorial drafted under the owner's name, published after the owner edits
- ✅ Comment pre-screen (ঠিক আছে / স্প্যাম / দেখে নিন) + "approve all AI-ok"
- ✅ আজকের কাজ redesigned: greeting, four numbers, "আপনার অনুমোদনের অপেক্ষায়" (issue, editorial, pictures, submissions with AI verdict, fixes, thumbnail), comments with AI verdicts, AI editor panel (status, spend, pause), next issue, two-week publishing calendar; desk shows India time
- ✅ Continuous shift (D44): scheduler routine (10 min / hourly / daily / 08:00 brief), heartbeat + last-24-hours activity on আজকের কাজ, warning when the clock isn't running
- 🟡 Owner: add the cron line in hPanel (docs/DEPLOYMENT.md) for staging (and later production)
- 🟡 Owner: set `OPENAI_IMAGE_MODEL` (+ `OPENAI_IMAGE_PRICE`) in ENV_FILE; then the batch makes pictures
- 🟡 Backlog batch on staging (`hatpakha:ai-editor --backlog --images`, started by a `[run-ai-editor]` deploy, runs in the background, log: storage/logs/ai-editor.log)

## Desk language ✅ (D45)
- বাংলা / English switch in the user menu (top right), per user; every desk label, page, button, filter, date and number follows it; `lang/en.json` + coverage test

## AI SEO expert ✅ (D46)
- After approval: Google title/description, focus phrase, tags (existing ones reused), picture alt text, WhatsApp/Facebook text, "read next" picks (used on the page); hourly fill-missing for the archive; undo + "ask me first" switch
- ✅ Fixed (D47): AI/writer pictures 404 on Hostinger → stored in public/media/covers

## More editor jobs ✅ (D48)
- Follow-ups, welcome notes, weekly picks (home page), Sunday newsletter draft (consented readers only, unsubscribe), monthly report, weekly site health; all on আজকের কাজ → "সম্পাদকের অন্য কাজ"
- ✅ Contests and the AI team (below)

## AI team ✅ (D49–D70) — /desk → প্রশাসন → এআই দল (pause any member)
- **Editor**: package per piece, issue + editorial, comments, picks, follow-ups, publication certificates (owner ticks, writers see them on their account page)
- **Proofreader** (D50): after each submission and hourly on old *unpublished* pieces (never published ones); house style; title typo fix in the approve dialog
- **Plagiarism checker** (D50): web search on a few lines of each new piece; report + task when found
- **SEO expert**: after approval; monthly refresh proposals for old pieces still found through search (D54)
- **Graphic designer** (D51): AI pictures, issue cover art + our Bengali masthead, share/quote cards → PNG
- **Marketing** (D51): ready-to-post Facebook/WhatsApp/Instagram text per piece, issue, contest; weekly plan; monthly writer spotlight; newsletter (/desk → মার্কেটিং; owner posts by hand)
- **Relationship manager** (D52): chat on /submissions/ and /submit/ only; guests get public answers, writers their own pieces' status; no tools
- **Contest manager** (D53): rules draft, shortlist, results draft + certificates on the owner's click; contest choice in the submit form
- **Archivist** (D55): monthly collection on /archive/ (after approval), yearly anthology list, tag tidy-up with 301s
- **Analyst** (D54): own privacy-friendly read counter; monthly reader insights
- **Editor-in-chief** (D49, D56): hourly checks + deadline watch (empty publishing days, next issue not approved by the 25th, ended contests), weekly quality review, monthly team review and cost forecast
- **Newsletters** (D58): public sign-up with double opt-in; /desk → চিঠি to readers, writers or both (AI drafts weekly + monthly, owner tests and sends, batched); needs real SMTP in the server .env to actually send
- **Accounts** (D59): verify-before-anything, no account probing, Turnstile on auth forms, breached-password check, optional 2FA (TOTP + recovery codes) with a nudge; redesigned /account/ (tabs) and author pages with the writer's own photo, cover, bio and links; all verified accounts get the newsletter unless they switch it off
- **Turnstile** finished (D60): action + hostname checks, fail-closed; **draw/redraw a cover** from any post or in bulk (D60)
- **Copywriter** for all letters; AI team page with the plan (D61); **shared knowledge + trend scout** for the team, and the editor's plan `docs/STRATEGY.md` (D62)
- ✅ **Strategist** + edit link on public pages + short AI wording in privacy/terms (D63)
- ✅ **Reader features** (D64): site search, likes, reading list ("পরে পড়ব"), follow a writer (with new-piece notices), new writer card under each post
- ✅ **Speed** (D65): guest pages cacheable at the edge (Cloudflare rule steps in DEPLOYMENT.md); ⬜ owner adds the Cloudflare cache rule
- ✅ **Honoured writers** (D66): মাসের লেখক proposal, badge + editor's praise on writer pages and home
- ✅ **Writers' audio readings** (D67): upload from the account page, owner approves; ⬜ check Hostinger's PHP upload limit is ≥ 25 MB
- ✅ **Issues as books** (D68): page-turning reader view, EPUB, print-ready PDF (6×9 in) and store listing text; Amazon KDP doesn't take Bengali → Google Play Books
- ✅ **Relaunch letter** draft + post, **online-only** campaigns, English filler options (D69); **undo** for covers and marketing, weekly plan pinned (D70)
- ✅ **Certificate template** (D71): design on the check page, PNG + PDF download, share; issue/open/withdraw from the post's শংসাপত্র menu; e-mail to the writer
- ✅ **Certificates finished** (D73): automatic issue, manual/bulk for old pieces, writer requests, four designs, QR code, signature settings, desk page with previews
- ✅ **Give the AI team work by hand** (D72): run now / redo per member, requests in your own words, results with links
- ⬜ Owner: set the signer's name and signature picture on /desk → আরও → শংসাপত্র
- ⬜ Owner: read and send the relaunch letter (চিঠি); decide the English filler piles (STRATEGY.md §6)
- ⬜ Later: serial fiction, reader tips (after payments are approved), volunteer editors (the editor role with 2FA already exists; add them from ব্যবহারকারী)
- ⬜ Later: automatic Facebook posting (owner turns on), anthology e-book file, Search Console data for the SEO expert, privacy-policy wording for the read counter (owner)

## Deploys
- ✅ Visitors see a Bengali "একটু পরেই ফিরছি" page (503, auto-retry every 30 s, noindex) for the whole deploy instead of 500s: maintenance mode now starts before any file is uploaded, and the page is pre-rendered so it works even while vendor/ is half uploaded. If a deploy fails, that page stays up until the next good deploy

## Desk UX (owner: "too many places to check") ✅
- /desk opens on **আজকের কাজ**: one inbox with every item waiting for a person (new submissions oldest first with "পড়ুন ও সিদ্ধান্ত নিন"; reader comments with প্রকাশ / স্প্যাম right there); an info box needing no action; admin box folded
- Side menu for editors: আজকের কাজ · লেখা · মন্তব্য, plus a folded "আরও" (সংখ্যা, লেখক, পাতা). Admins also get a folded "প্রশাসন" (বিভাগ, রিডাইরেক্ট, ব্যবহারকারী, কাজের খাতা, AI)
- Post page: মনোনীত / বদল চাই / বাতিল / AI রিপোর্ট buttons on top, "জমার তথ্য" box (writer, words, earlier pieces, originality, AI score, last note); after a decision it goes back to the list
- Whole desk in Bengali (Filament's own `bn` strings via `DeskLocale`), stock green/red replaced by palette colours
- Every screen rebuilt in Bengali: comments (moderation tabs, no fake "create"), authors (type, count, fixed URL), issues (12 cover themes, post count), sections and redirects (admin-only, URL can't change, paths validated, on-site targets only), users (role, 2FA, old WordPress role, spam flag, last login; new accounts get a password link; admins can't demote or delete themselves)
- Admin "লেখকের চোখে দেখুন" (D85): see the account and site exactly as a writer or reader does; look only, 30 minutes, logged. Replaces the test writer account.
- Helper chat (সহায়ক) on all account tabs, with a guide to the account pages (D86).
- Marketing: one-tap share to Facebook, WhatsApp, Instagram (D87).
- Share previews: 1200×630 picture for every piece, preview bots allowed on staging, clean title and description (D88).
- Contact and advertising forms with a /desk inbox (বার্তা) instead of an e-mail address (D89).
- Writers ask the editor ("বদল চাই") to change a submitted/published piece; live audio locked too (D94).
- New sections ঐতিহ্য ও উৎসব + রান্নাঘরের গল্প, English pieces in English, grouped menu with English in the top bar, desk drafts with fact-check gate (D95). Next: owner rewrites + checks the two example drafts; invite writers for these sections in the relaunch letter.
- Themed collections (/sonkolon/): 8 seeds, archivist proposes from the whole archive, owner arranges and publishes in /desk → সংকলন; শীতের লেখা queued first (D97). All 8 queued; monthly seasonal calendar prepares each a month ahead (D98). Next: owner reviews and publishes the 8 proposals in /desk → সংকলন.
- Renaming a published post's URL now leaves a 301 automatically (logged)
- Read-only audit log ("কাজের খাতা", admin)
- No English left in /desk: the 194 strings missing from Filament's Bengali pack are translated in `lang/vendor/*/bn/` (a test fails if a Filament update adds untranslated ones); Bengali month/day names in the date picker and Bengali digits on screen (`public/js/desk-bn.js`, display only); own labels de-Englished (ঠিকানা, গুগল, এআই, ইংরেজি…). Left as-is: names (Claude, OpenAI), example paths, typed values in inputs, and content titles
- Delete is admin-only everywhere
- Checked in a real browser as editor and admin, including 2FA login

## Launch blockers (must be done before cutover)
- After launch (D92): staging → main releases, nightly + pre-deploy backups, staging refresh + scrub; docs/DEPLOYMENT.md → After launch
- Launch plan (D90): copy staging to production, same APP_KEY, `hatpakha:move-host`; steps in docs/DEPLOYMENT.md → Cutover
- ~~Submission form (3b) and review queue (3c)~~ ✅
- Final URL audit with a Search Console export
- Cloudflare cache rules for production

## Next up (in order)
1. ✅ Owner: created the GitHub Environments (`staging`, `production`) and secrets (docs/DEPLOYMENT.md), create `new.hatpakha.com` and its database on Hostinger.
2. ✅ Staging live at new.hatpakha.com (app outside the web root via symlink; Cloudflare bypass rule for staging; DB imported; uploads copied).
3. 🟡 Owner: first admin login + 2FA on staging; uploads clean-up; list of imported admin/editor accounts.
4. Offer email 2FA only where real mail is configured (staging uses `log`, so authenticator only there).
5. Finish the Phase 1 leftovers above.
6. Before launch: Cloudflare cache rules for production (cache guest HTML; bypass `/desk*`, `/livewire*`, `/submit*`, `/account*` and requests with the session cookie).
7. ⚠️ Phase 2 must make the final re-import skip posts edited in /desk (today `hatpakha:import-wp` overwrites post bodies).
8. Content audit note: the newest published posts include English filler by the desk account (e.g. "10 Essential Python Concepts", Netflix, "Top 10…"): candidates for noindex/removal; owner decides.
9. Phase 2: full redirect inventory (crawl the old site + Search Console export) and redirect tests; content audit labels.

## Later phases (from PLAN.md §8)
- Phase 2 Migration · Phase 3 Submissions + AI review (+ blind provider test) · Phase 4 Launch · Phase 5 Issues, e-book/flipbook, contests, certificates, newsletter · Phase 6 Growth

## ছোটদের হাতপাখা (D101), 2026-11-07
- [x] D241: section under a piece rebuilt (response card first, ads spaced, writer in a row, cards in a line)
- [x] D242: home-page hero is a pop-up magazine with five rotating headlines (computer and phone)
- [x] D243: games: one scale of points (300 a day), মাসের সেরা / বছরের সেরা / শব্দ-সাধক / হাতপাখা-রত্ন, levels, two riddles a day, প্রবাদ পূরণ, a year of words, games home and new leaderboard, easy games for guests
- [x] D244: desk → ব্যবহারকারী shows how many sign in with Google and how many with a password
- [x] D245: winners of a games title get an e-mail and a phone notice; desk can keep a player off the boards (and put them back)
- [x] D246: home page lighter (small WebP covers in cards; Google scripts start after the page draws)
- [x] D247: "আবার লেখান" on the AI's editorial draft
- [x] D248: new submissions compared with every earlier piece (declined ones included) for copying
- [x] D249: how-to box, film and PDF redone with Google first, in plain words
- [x] D250: desk editor toolbar stays in view
- [x] D251: "কেমন দেখাবে" preview of an unpublished piece from the desk
- [x] D252: publication-day note with WhatsApp and picture card; guests react without an account; replies; comment and reply e-mails that open the comment
- [x] D253: last week's comments told once; "মতামত ও উত্তর" page in the account with replies (UX review applied: grouped by piece, unanswered note, failed reply keeps its text)
- [ ] Owner: run PageSpeed on hatpakha.com again after D246 is live, and compare AdSense earnings a week later
- [ ] Owner or a Bengali reader: read through the new word, riddle and proverb lists (database/content/*-2.php, riddles-hard.php, proverbs.php)
- [ ] 1 January 2027: check that December's মাসের সেরা were written to the সম্মান-ফলক by themselves
- [ ] Owner, about 3 December: compare AdSense earnings per page with the two weeks before D241; move the second ad back above the comments if they fell
- [x] D237: Word file import, 14-day promise + desk flag, reading run, support page (hidden until UPI set), ads under games; UX review applied
- [ ] Owner: to switch on support, put `SUPPORT_UPI_ID` and `SUPPORT_UPI_NAME` in ENV_FILE
- [ ] Owner: decide the free e-book (which pieces, writers' consent) and whether guests may answer "পড়ে কেমন লাগল?" without an account
- [ ] Owner: create the two missing AdSense units and put their ids in ENV_FILE
- [x] D235: Google sign-in built (button hidden until the key is set)
- [ ] Owner: create the Google OAuth client (Web application), redirect URIs `https://hatpakha.com/login/google/callback/` and `https://new.hatpakha.com/login/google/callback/`, put `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` in both ENV_FILEs, re-run Deploy
- [ ] After Google sign-in is live: re-record the how-to film and PDF (first steps change)
- [x] D234: how-to box (three steps, film, PDF) at the top of /submissions/
- [ ] When the sign-up or submission form changes: re-record public/guide/lekha-pathano.mp4 and the PDF
- [x] D231: "পড়ে কেমন লাগল?" five reader feelings under each piece; automatic monthly পাঠকের পছন্দ
- [x] D232: readers' choice on the home page and the writer's page; /pathoker-pochhondo/; reader counts for marketing and serial writers
- [x] D227: readers' comments under the owner's own and boosted Facebook posts are read and answered; a flag when Facebook refuses
- [x] D226: a detective episode with problems is rewritten by the AI writer (twice at most) before a flag reaches the owner
- [x] D225: the readers' letter as a small magazine (one leading piece with picture and a checked line from the writing, each serial once, riddle box, a reader's words)
- [ ] Owner: switch off Amazon SES open and click tracking (links in letters currently pass through awstrack.me), then send a test of the next letter
- [x] Section `chhotoder` + menu group ছোটদের + `/bornomala/` alphabet page (approved pictures/voices only, tap to hear)
- [x] Piece page: age badge, শব্দের মানে, bigger text, AI-voice label, no comments, no ads; section age filter; home box
- [x] AI agents শিক্ষক (age + glossary) and কথক (OpenAI TTS); designer draws the alphabet; /desk → ছোটদের হাতপাখা for approvals
- [x] 15 Wikisource classics imported as drafts (check against the source link, restore stanza breaks)
- [x] Voice picker (D102): samples in every voice, separate choice for the alphabet and for stories, redo old recordings
- [x] Google Bengali voices (D103), bn-IN-Standard-A by default
- [ ] Owner: add GOOGLE_TTS_KEY to the ENV_FILE secret (staging, later production)
- [ ] Owner: make voice samples, choose voices by ear, then run the four jobs in /desk → ছোটদের হাতপাখা and approve pictures/voices
- [ ] Owner: check and publish the classics; পিঁপড়ে আর পিঁপড়ীর কথা has a suspected caption line inside the text
- [ ] Later: invite parents and writers to send children's pieces; a native copy editor checks the alphabet words

## Relaunch (D104), 2026-11-07
- [x] Relaunch plan in docs/STRATEGY.md §3b
- [x] Old submissions: AI reads each once (worth asking / too weak); owner can change; never published without the writer's yes
- [x] Apology letters start by themselves on hatpakha.com after the owner approves the text; writer answers per piece from a signed link
- [ ] Owner: check the AI's list and the letter text (/desk → পুরনো লেখকদের চিঠি), then approve
- [x] D188: the regular writers (3+ pieces, or rated 8+, any year) get a personal letter written and sent by the team for the ফিরে আসা সংখ্যা (pieces by 7 Dec, issue 14 Dec); answers, one reminder and received pieces tracked in /desk → লেখকদের আমন্ত্রণ
- [ ] Owner: read the first letters in /desk → লেখকদের আমন্ত্রণ during their 12-hour wait (the wording could not be tried with the real AI before release); set the signer's name in /desk → শংসাপত্র if the letters should carry it
- [x] D265: chosen পাঠকের কলম writers (signed in) told by e-mail; the form offers it
- [x] D276: the serial box works on paper (words, address, QR code on the print page)
- [x] D275: a serial in an issue carries its month of episodes and ends with “চলবে… সব পর্ব” (magazine, e-book, issue page)
- [x] D274: an empty editorial (ফিরে আসা) can be written by the AI from the owner's words
- [x] D289: home shelves change per visit (pool in the page, order in the browser), "নতুন করে দেখান ↻"; serials fixed
- [x] D288: one home page for everyone; compact phone top; "আরও আজকের লেখা" grid
- [x] D283–D286: research items built (all of A and C; from B: declined letter, reply-time figure, opened step, লেখার ডাক, নতুন কলম, portfolio); reply time 2–3 weeks; passwords ≥8
- [ ] Owner: write the editor's wish list (desk → প্রতিযোগিতা → সম্পাদক যা খুঁজছেন); check pages you edited in /desk for the old reply time; confirm the shelf addresses /tak/panch-minute/ and /tak/mon-chhuyeche/ and leaving poems out of the 5-minute shelf
- [ ] Later from the research (docs/RESEARCH-2026-11.md): B5 কেন বেছেছি, B8 monthly writer e-mail, B9 reader words back, B11 craft notes, B12 anniversaries, section D ideas
- [x] D282: games leaderboard in the desk (numbers, board incl. hidden players, a player's games, titles)
- [x] D281: serial episodes: where you are, the way back to episode 1, all episodes on the page, read marks; dates in the desk serial page
- [x] D280: desk second round: reply to comments and contact messages from the desk, ten tabs on লেখা with one button per row, quiet dismiss, Bengali digits in the menu
- [x] D279: desk redesign: one inbox on আজকের কাজ, serials marked everywhere, menu in five groups, numbers with tooltips, next piece after a decision
- [x] D278: a serial is in one issue only, three episodes at most, then "read on at the site" with a link and a QR code
- [x] D277: new issue cover (পাখা for monthly, পূর্ণ ছবি for festival/special; changeable per issue), the same in magazine, issue page, lists, desk, print and e-book
- [ ] Owner: after release, check the ফিরে আসা and December covers in the desk (সংখ্যা → প্রচ্ছদ) and pick the other style if preferred
- [x] D273: AI spend audit fixes (no endless retries, no unwanted covers, staging spends nothing)
- [x] D272: publishing and flow audit fixes (issues public from their day, ফিরে আসা address, India-time dates, …)
- [x] D271: automatic e-mail audit fixes (co-writer loop, bounced followers, release-safe locks, …)
- [x] D270: editorial never overwritten by an AI redraft; scheduled shown as scheduled
- [x] D269: serial episodes Saturday only; desk date boxes in India time (owner to re-check times typed before)
- [x] D268: serial writers reminded of the next episode (Sat evening, Wed); first-episode approval carries the Saturday rhythm
- [x] D266: পাঠকের কলম redesign (two UX reviews) and shorter memory limits
- [ ] Maybe later: reactions on পাঠকের কলম picks; a picture card for chosen writers
- [x] D264: no database connection held during waits on outside services
- [ ] Owner's choice: `CACHE_STORE=file`, `SESSION_DRIVER=file` in ENV_FILE (D264)
- [x] D263: robots.txt keeps crawlers off sign-in pages; Cloudflare serves sw.js for 10 minutes
- [x] D262: পাঠকের কলম desk list readable (writing gets the room)
- [x] D261: writers' profile photos on the magazine and e-book "লেখকেরা" page
- [x] D260: desk row buttons stacked; লেখা → সম্মতির অপেক্ষায় tab
- [x] D257: /desk → লেখকদের প্রশ্ন, all chat questions answered from one place
- [x] D258: Amazon SES for all mail but account mail (Hostinger with SES behind it)
- [x] D259: writers give the serial's one-line story; episode count takes Bengali digits
- [x] D256: one reminder after 3 silent days to a writer asked to agree; objections first in আজকের কাজ
- [x] D255: moving a scheduled piece's date can tell the writer by e-mail (tick box on the desk)
- [x] D254: pieces marked for the ফিরে আসা সংখ্যা wait for 14 Dec (never auto-selected; মনোনীত fills in the issue day)
- [x] D428: the editor's pick dialog suggests up to five pieces with reasons (score, reads, date); one tap fills the piece and note
- [x] D429: every writer with a piece out gets their own share picture for the profile link (name, what they write, photo), not only those who chose a line
- [x] D430: the owner can e-mail any one writer or reader from the desk (users, writers, and পাঠানো চিঠি → নতুন চিঠি লিখুন); kept in পাঠানো চিঠি
- [x] D431: ready-to-copy message for the Facebook broadcast channel in /desk → মার্কেটিং (no way to post there automatically); button once FACEBOOK_CHANNEL_URL is set
- [x] D432: four tools from the Keyword Planner check: themed bingo (/bridal-shower-bingo/, /baby-shower-bingo/, /christmas-bingo/, /classroom-bingo/), /raffle-ticket-generator/, /seating-chart-maker/ (with name picker and group maker), and দরখাস্ত ও চিঠি /bangla-application-letter/ with 16 letter pages (BD and WB formats); linked from both hubs, the printables menu and footer, হাতপাখায় কী আছে and the sitemap
- [x] D433: tools and English section redesigned ("quiet bench, loud paper"): shared components/tool + tools.css, both hubs, all English printables, classics, GPA calculators, your-name page, all Bengali tools; printed products in the site fonts; listed in More menu, home জেনে রাখুন, footer
- [ ] D432 follow-up: a native Bengali copy editor reads the 16 sample letters (owner); check Search Console for the new pages after a month
- [x] D427: a failed letter is tried again on a fresh connection; a writer who missed the "piece is live" letter (14 Dec, SMTP timeout) gets it once
- [x] D426: a planned issue goes out on its day by itself (job "সংখ্যা প্রকাশ"), a "সংখ্যা প্রকাশ করুন" button on its page, and a desk warning when its day has passed
- [ ] ফিরে আসা সংখ্যা, next: the issue's cover and editorial draft in the first week of December; posts and reels for it; the letter to all readers on the day
- [ ] Later: automatic bounce handling for the "we're back" letter

## ধারাবাহিক (D108), 2026-11-08
- [x] Three AI serial writers (রহস্য, অলৌকিক, সম্পর্ক): story plan, weekly episode drafts with pictures, one week ahead
- [x] /dharabahik/ pages, "ক্রমশ…" and next/previous episode, follow a serial for new-episode e-mails, home shelf
- [x] Every AI-written piece gets a designer cover proposal
- [ ] Owner: read the three proposals in /desk → ধারাবাহিক, edit episode 1, approve its picture, publish (that starts the serial)
- [ ] Next: "আপনার বই" (book-making for writers), plan agreed first

## Phase 1 sections and human feedback (D112, D113), 2026-11-09
- [x] ফিরে পড়া, ফিরে দেখা · জনপদের গল্প · রহস্যময় বাংলা: sections, desk briefs, jobs, share pictures, 3 drafts each queued
- [x] "মানুষের মতামত" on AI pieces: rewrite this piece (owner accepts, can go back) and/or a standing rule; /desk → লেখার নির্দেশিকা
- [ ] Owner: edit and publish the first drafts (about one per section per week); give a few pieces to real readers and record their feedback
- [ ] After 8 weeks: keep the sections people read and share; consider Phase 2 (প্রবাসের কথা, শব্দের গল্প, মাঠের গল্প)

## Desk: delete everywhere and collapsible panels (D115), 2026-11-09
- [x] Every desk list: a red "মুছুন" on each row and "বেছে নেওয়াগুলো মুছুন" for bulk delete (pieces, writers, sections, issues, pages, newsletters, contests, collections, serials, comments, messages, redirects, users, writing rules); every edit page has the same button
- [x] Pieces go to the trash (filter "ট্র্যাশ"): bring back, or delete forever, one by one or in bulk; a trashed published piece answers 410
- [x] Marketing: delete a weekly plan or a post, clear the posted/skipped list; AI team: delete or cancel a job, clear finished jobs
- [x] Panels on the desk pages and edit forms can be folded (pages remember it per browser)

## Facebook and Instagram (D116), 2026-11-09
- [x] Kit: docs/SOCIAL.md + pictures in docs/social/ (profile, cover, two post pictures); site footer and structured data link both accounts
- [ ] Owner: Part A now (link the accounts, update fields, post and pin "নতুন রূপে ফিরছে")
- [ ] Owner, launch day: Part B (second pinned post, automatic reply, domain verification code in ENV_FILE, Sharing Debugger)

## E-mail: Hostinger + Amazon SES (D117), 2026-11-09
- [x] Separate sender for letters (SES over SMTP), daily limit, counted clicks per letter and per link in /desk, automatic bounce/complaint suppression via SNS, privacy policy updated
- [ ] Owner: follow docs/EMAIL.md (Hostinger mailbox, SES domain + DNS, production access, SNS topic, ENV_FILE), then send a test letter and check SPF/DKIM/DMARC pass

## Google Analytics + Search Console for the AI team (D119), 2026-11-09
- [x] GA4 tag (live site only, path only, consent mode for Europe, not on children's pages), daily snapshot, AI team reads it, /desk panel, privacy policy, letter utm labels
- [ ] Owner: docs/GOOGLE.md (GA4 property, Search Console, service account, access, ENV_FILE), then "এখনই আনুন" in /desk → এআই সেটিংস
- [x] D120: writers by pieces, every account on the letter list (except opted-out and spam), /desk → চিঠির তালিকা
- [x] D121: bot check (existing accounts + new sign-ups), manual review in /desk → চিঠির তালিকা → বট-যাচাই
- [ ] Owner: review the flagged accounts before the first big letter
- [x] D122: form receipts, confirmations that survive caches, old CSS builds kept, Cloudflare purge after deploys
- [x] D123: /desk → ই-মেলের নমুনা (every automatic email: preview, edit, back to the original); Bengali email frame
- [x] D126: agent-ready production: Content-Signal (search and answers yes, training no) + training crawlers shut out, /llms.txt, Markdown on `Accept: text/markdown`, Link header, sitemap index dates, contact point (form only)
- [ ] Later (owner said "not now"): a read-only MCP endpoint + Server Card + WebMCP search tool, once agents use them
- [x] D127: installable site (home screen, offline reading) + phone notifications for followed serials and writers (docs/APP.md)
- [ ] Owner: run `php artisan hatpakha:vapid` on the server, put the two lines in production ENV_FILE, redeploy, test on a phone (docs/APP.md)
- [x] D128: notifications without an account (🔔 on writer and serial pages, daily evening note), /app/ page + footer "যোগ করুন" buttons + menu link, one-time "ফোনে জানাব?" right after adding to the phone
- [x] Emails: the newsletter has the same logo header as every other e-mail; long links (unsubscribe, stop following) show as "এক চাপে বন্ধ করুন" and can never stretch the card wider than the header; web addresses typed in a letter become links
- [x] Newsletter sending: a batch where every letter fails pauses the letter; /desk shows "কেন যায়নি" (reasons in plain words) and "যেগুলো যায়নি, আবার পাঠান"
- [x] Newsletters: "কপি করুন" (duplicate) on the letter page and in the list: a new draft with the same words, pieces and audience
- [x] D129: newsletters through Amazon SES or Brevo, chosen in /desk → চিঠি → পাঠানোর পথ (each with its own daily limit)
- [x] Newsletter deliverability: the List-Unsubscribe one-click (POST, RFC 8058) now really works (was GET-only, which Gmail counts against the sender)
- [x] App icon badge: the number of waiting notifications shows on the home-screen icon; opening the app clears it
- [x] AI team requests: cut-off answers retried with 3× room; passing failures retried by themselves (3 tries); clear status (waiting/working/done/failed, try n/3, started X ago); errors in plain words with what to do; phone notification when done or failed
- [x] D130: AI team jobs show their steps (received → who → working → ready), auto-retry, plain errors, phone notice
- [x] D131: "write a story…" requests become a complete draft post (section, tags, SEO, cover request), opened from the request
- [x] AI team page: "তালিকা থেকে মুছুন…" lets the owner choose (opened finished / all finished / failed / both), each with a count; waiting or running jobs never
- [x] D132: install screenshots, offline reading list, /desk → ফোনে খবর (numbers + announcements), section choices, share to Hatpakha, morning fetch
- [x] D133: the editor-in-chief plans each request across members (writer, designer, marketing…), with new poster and piece-posts jobs; each step shown
- [x] D134: the editor-in-chief asks back when unsure (choices + reply box), then plans
- [x] D135: spelling-forgiving Bengali search (রবীন্দ্রনাথ = রবিন্দ্রনাথ), writer names, poem lines, did-you-mean
- [x] D136: issues as a real magazine (cover, contents, editorial, openers, writers, back) in a full-screen 3D flip-book; issue e-books built nightly, owner approves in /desk → ই-বুক
- [x] D137: writers' "আমার পাঠক" page (reads, places, sources, likes, saves, followers) + "আমার লেখা হাতপাখায়" share card
- [x] D138: /desk → সাইটের স্বাস্থ্য, weekly / monthly health report with reasons for every flag (no email)
- [x] UX review of all of the above; fixes applied (cover contrast, phone page size + bigger letters, page-turn hint, running heads, writer typo search, chart labels, Bengali city names, flag reasons, e-book button order)
- [x] Owner follow-up (2026-11-12): no e-book download for readers (read on the site only); writers see reads, likes, saves and followers only (places and sources move to /desk → সাইটের স্বাস্থ্য)
- [x] D139: the month's issue never misses its editorial or cover (IssueWatch: daily retries, reminders on the 25th and 28th and every day after the issue goes live); /desk → মাসের পত্রিকা checklist; every e-book has the editorial and a composed cover
- [x] D142: magazine page designer: piece pictures (feature / band / vignette), pictures inside the text with captions, name + ISSN on every page; page-break fixes (page number line, fonts loaded before measuring)
- [x] Owner: Cloudflare visitor location headers turned on (2026-11-12)
- [x] D143: the editorial as its own section (opener page, contents heading, issue page card), found even when not linked
- [x] D144: /desk → সম্পাদকীয় (every issue's editorial, write / AI draft / open), লেখা tab, issue form picker
- [x] D145: full check of site + desk (all pages, all roles, phone + laptop) and end-to-end flows; fixed guest-copy-after-login, search pictures, home + menu way into the month's issue
- [x] D146: no certificates for the desk's own pieces (classics, desk drafts, editorials); one-click withdrawal of those already given
- [x] D147: no empty drafts from a title alone; writers' unsent drafts in their own desk tab, labelled as drafts
- [x] D148: desk preview of an unpublished issue's magazine; issue cover paths fixed in the desk and the magazine
- [x] D149: approval warns if editorial/cover not ready; new-issue phone notification and writers' note on a click (once each); /sonkha/ → archive issues
- [x] D150: বর্ষসেরা (1 Dec proposal, fair scoring, designer cover, magazine view, news on a click); any collection as a magazine
- [x] D151: Facebook Page posting (now, timed, automatic mode switch); keys added by the owner 2026-11-12
- [ ] Owner: after deploy, /desk → মার্কেটিং: press “ফেসবুকে দিন” on one post to test, then turn on “নিজে থেকে পোস্ট” if wanted
- [x] D152: Instagram posting (card from the browser, or the piece's picture); keys added by the owner 2026-11-12
- [ ] Owner: after deploy, press “ইনস্টাগ্রামে দিন” on one post to test
- [ ] Owner: /desk → শংসাপত্র → "ডেস্কের লেখার শংসাপত্র সরান" once after deploy
- [x] D153/D154: Search Console 404 list (251 addresses): wp-json, double slashes, `/page/N/=1` share links, theme `{{…}}` placeholders, child-category pages, WordPress picture pages → their piece
- [x] D155: deploy warms the main pages after the Cloudflare purge (520 seen right after a deploy)
- [x] D159: Cloudflare may serve its last copy when the server is down; owner turned on Always Online
- [x] D162: archive redesign (issues, collections, year timeline, year page filters and most-read picks) and /sonkha/ as the all-issues page
- [x] D164: Brevo webhook: hard bounces and complaints suppress the address (like SES)
- [x] Owner (done 2026-11-12): copied the address from /desk → চিঠি → পাঠানোর পথ into Brevo → Transactional → Settings → Webhook (tick Hard bounce, Spam, Invalid email, Blocked, Unsubscribed)
- [x] D176: পাঠকের কলম publishes by itself on Sunday 08:00 (only AI-passed entries); switch in /desk → পাঠকের কলম
- [x] D177: ধাঁধা and শব্দজব্দ; leaderboard (today, week, all time); 1,002 words and 200 riddles (no repeat for 200 days)
- [x] D178: seven badges in three tiers on the profile and on writers' pages
- [x] D179: players report a wrong word, clue or riddle; the AI editor corrects or removes it from the next day; /desk → শব্দের অভিযোগ (with undo)
- [x] D182: marketing runs by itself: daily plan (riddle card, reel, piece card or poem slides), cards and reels drawn by a GitHub Actions job, posted to Facebook and Instagram in their own formats, answers as comments, numbers read back, weekly lessons, streak reminder, WhatsApp message of the day (docs/MARKETING.md)
- [x] D183: every posted link is tagged for Google Analytics; the Sunday review puts Analytics, Facebook, Instagram, newsletter, notification and site numbers on one card, moves the posting times and the reel mix by fixed rules, and writes a plain report, lessons and asks (marketing page → সপ্তাহের হিসাব)
- [ ] Owner, after the release: run "Marketing studio" once by hand in GitHub → Actions to see the first cards; check the Page token has permission to comment (for the riddle answers) and to read insights (for reach); open a WhatsApp Channel if there is none
- [x] D184: invite links and the বন্ধু medal, "আমার সপ্তাহ" share words, Friday top-three post (privacy page updated), weekly letter with come-back blocks (still sent only on the owner's click)
- [x] D185: marketing leaves out the children's section; an old story from the archive is shared every day
- [x] D186: stop / resume / delete on planned posts; per-network status with links and errors; reels checked with Facebook after sending; older posts go one an evening
- [x] D189: readers' comments on Facebook and Instagram answered by the team itself inside tight rules; touchy ones wait for the owner; replies can be deleted; one switch
- [x] D190: readers' letter every two weeks (1st and 3rd Sunday) with a weekly option in /desk → চিঠি; monthly e-mail allowance for Brevo
- [ ] Owner: in production ENV_FILE set MAIL_BREVO_DAILY_LIMIT=2000 and MAIL_BREVO_MONTHLY_LIMIT=4400, then redeploy
- [x] D191: errors kept and shown in /desk → সাইটের ত্রুটি and the morning note; awkward-pieces test over every desk dialog; previews that cannot break their dialog
- [x] D192: "সংশোধন বসান": the AI's small corrections applied to a piece at once, without sending it back
- [x] D193: writers can propose their own serial on the submission form and send its episodes; the AI never writes a writer's serial
- [x] D195-D197: hand-drawn pen-and-ink covers for new pictures; /desk → লেখার হিসাব (opens, likes, comments, saves per piece)
- [ ] Marketing, next: "আমার সপ্তাহ" as a picture card; share buttons inside the writers' published e-mail (touches an owner-edited template: ask first); day-early serial episode for inviters
- [x] D181: medals redrawn after a UX review: a large emblem per badge, tier by colour + edge + stars, name on a banner at large sizes
- [x] D180: medal badges with the logo's fan; share card for earned badges; privacy page updated for games, leaderboard, badges, পাঠকের কলম
- [x] D172: serial writers' instructions rewritten for hooks and curiosity; "পরের পর্বে" teaser line under the newest episode
- [x] D173: readers select a line → "এই লাইন শেয়ার করুন" → quote card (canvas; share, download, WhatsApp)
- [x] D174: শব্দ-খেলা at /khela/ (daily word jumble, streak, share)
- [x] D212: own detective series "পাকড়াশীর প্রুফ" (Casebook; fair-play plans); later: readers send their guess before a case's last episode
- [x] D208: six desk jobs handed to the AI team (Handover): fixes, covers, comments, the letter, monthly items, strong pieces
- [x] D201: শব্দজব্দ in three levels (সহজ, মাঝারি, কঠিন), each with its own points, and a "শব্দজব্দ" medal
- [x] D175: পাঠকের কলম at /kolom/ (weekly theme; agents open, invite, screen and propose; owner publishes)
- [ ] Later (owner): আমার পাড়া (reader memories of places), readers' vote for বর্ষসেরা; a second game (ধাঁধা or শব্দজব্দ) once শব্দ-খেলা has a few weeks of numbers
- [x] D171: writer's note when sending back ("আবার পাঠান"); desk sees +/− words, the note and the changes; "বদলের ইতিহাস" on every piece
- [x] D170: marketing: every card (incl. quote cards) can go to Facebook or Instagram; "আরও উদ্ধৃতি কার্ড"; posting to Facebook keeps the post ready for Instagram
- [x] D169: account, sign-in and menus in plain Bengali (সাইন ইন, লাইব্রেরি, প্রোফাইল, সেটিংস…) with an English button; choice kept per person
- [ ] Later (if wanted): English versions of the account e-mails; English names for sections in the English menus
- [x] D168: human reviewers: "যাচাইকারী" switch on users, "যাচাইয়ে পাঠান" on any piece, reviewer reads blind in their account, own view first then the AI's, /desk → যাচাইকারীর মতামত
- [x] D167: more ad spots: mid-story ad in long prose, archive years and all issues, margin ad from 1280px, lists every 10 (UX-checked: no sideways scroll, never the first screens, never poems)
- [ ] Owner (optional): create a separate AdSense unit for the mid-story ad and put its id in ENV_FILE as `ADSENSE_SLOT_ARTICLE_MID` to see its earnings on their own (without it, the article unit is used)
- [x] D166: account redesign (UX review, scenarios with three non-technical readers): header "আমার"/"ঢুকুন"; phone bar "আরও" opens one sheet with everything (account first, লগ-আউট, issue, search, archive, sections); readers land on আমার পড়া (যেখানে থেমেছিলেন, আপনার জন্য নতুন, পরে পড়ব, যাঁদের অনুসরণ করেন); writers on আমার লেখা (আপনার কাজ আছে, drafts, with the editor, published with reads/WhatsApp/certificate, own page link); আমার পাতা; ই-মেল ও পাসওয়ার্ড with plain on/off switches; reading history (on by default, switch off, clear, kept 1 year; privacy page updated); "write for us" line for readers
- [x] D166: browser walk-through (visitor, reader, writer, laptop: 45 checks) and accessibility pass (axe WCAG 2.2 AA: 0 issues; 320px and 200% zoom; keyboard; 44px tap targets). Found and fixed on the way: rate limits shared between routes, post-page progress clash, link colour contrast, white text on light blue badges
- [ ] Owner: try it on staging with 2-3 readers (script in the release note); a same-e-mail sign-up gets "account already exists, log in / forgot password" by e-mail (D59)
- [x] D163: writers shown by an old login get the name from their own profile (or keep it); runs once on deploy
- [x] D161: /desk → পাঠানো চিঠি: a copy of every letter to a writer, exactly as sent
- [x] D160: the writer's e-mail and edit page list the small corrections (ভুল → ঠিক)
- [x] D158: the writer's e-mail shown in full inside each decision dialog before sending
- [x] D157: AI note to the writer written as a literary editor's letter; "resubmit as it is" in the changes e-mail and page
- [ ] Owner: if “বদল চাওয়া” was edited in /desk → ই-মেলের নমুনা, add the "resubmit as it is" line there too (an edited template keeps the owner's text)
- [x] D156: review flow: "what to do" panel on a waiting piece, AI report → decision buttons, full AI advice and small fixes in "বদল চাই"
- [ ] Owner: after deploy, Search Console → Pages → Not found (404) → "Validate fix"; send the old `/books/*.pdf` files if they still exist
- [x] Owner report (2026-11-12): issue page cover read as a broken red line and the button shadow looked broken: cover redesigned (cream edge, fan in its corner, name on a navy panel), clean পত্রিকা খুলুন + সূচি দেখুন; the magazine crashed phone browsers on long issues: only the leaves around the open page are drawn (427-page test issue: 2–4 drawn), pictures load lazily, "পাতা সাজানো হচ্ছে…" while laying out
 → turn on "Add visitor location headers" (for city names in the desk health report)
- [ ] Listen with an AI voice: not now (owner, 2026-11-12: Bengali voices not good enough yet)

## Search findability (D290), 2026-11-25 ✅
- [x] Home title and description in Bengali and English; English line in the footer; section titles in search words; structured data (founding year, English names); `/about/` fixed (SearchFindabilityTest).
- [ ] Owner: Search Console query report (Performance → Queries) for "Bengali magazine", "বাংলা অনলাইন পত্রিকা" etc., before and 4–8 weeks after.
- [x] Owner: Wikidata entry Q142281102 (linked from the site).
- [x] Pirated PDFs gone (410), old title endings dropped, four top pieces retitled (D291).
- [x] Section introductions for eight sections (D292).
- [ ] Owner: Search Console → Removals → the Feluda PDF address, so Google drops it fast.
- [ ] Owner: writers' bio links; press for নতুন কলম ১০; Kavya Kishor list. (w3newspapers already lists Hatpakha.)

## বইমেলার অনলাইন স্টল: on hold (owner, 2026-11-25: "will discuss later")
- Mock-ups made: daytime illustrated walk (gate, lane, stall, map), dusk "more real" version, open fair with prices.
- Owner so far: anyone can take a stall (writers, publishers, shops), prices and buy link shown, WhatsApp buying, runs by itself.
- Open: the safeguards (phone check, AI hold for doubtful stalls, reports hide a stall), a legal check of India's marketplace rules, daytime or dusk look.

## Topic pages (D293), 2026-11-25
- [x] `/bishoy/` and 15 topic pages, desk field, archivist sorter, links from sections, pieces and footer, sitemap; English spellings in section titles; কবিতা কাকে বলে; Bengali Durga names (TopicPagesTest).
- [ ] Owner, after deploy: /desk → এআই দল → সংগ্রাহক → "লেখাগুলো বিষয়ের পাতায় সাজান" (about $0.30 in all; then 100 an hour by itself, roughly a day for the archive).
- [ ] Next: check the topic pages after the sort (move wrong ones in the desk); in 6–8 weeks compare Search Console for "ভূতের গল্প", "প্রেমের কবিতা" and the others.

## Literary calendar and off-topic pieces (D294), 2026-11-25
- [x] Calendar pieces and weekly readings written, fact-checked and published by themselves (LiteraryCalendarTest); 55 off-topic house pieces out of Google.
- [ ] Watch the first pieces (Begum Rokeya, 6 December; the first Wednesday reading) and the audit log for held ones; nothing for the owner to do.
- [ ] Later (owner decides): writers' own off-topic pieces (health tips, relationship advice) are left as they are.

## Sharing and certificates on Facebook (D295), 2026-11-25
- [x] Fixed comment answer for "how do I share"; certificate share box with picture, copied words and tag tip; proper preview; e-mails point to it; piece share icon fixed on computers.
- [x] Owner: Facebook offers the page as "@Hatpakha"; the tip says so everywhere.
- [ ] Owner: if "certificate ready" or "piece live" were edited in /desk → ই-মেলের নমুনা, the new lines are not in the edited copy; add them there.

## Lower AI cost (D296), 2026-11-25
- [x] Overnight jobs (old-piece proofreading, old-submission screening, SEO details, topic sorting) go to the half-price batch; cost table per job on /desk → এআই দল (AiBatchTest).
- [ ] Owner: after a week, send a screenshot of "খরচ কোথায় (গত ৩০ দিন)" so the costliest live jobs can be trimmed next.
- [ ] Possible next savings (only if the table shows them high): serial and desk writers on the mid model or lower effort; the weekly strategist/scout searches less often.

## জেনে রাখুন (D301), 2026-11-26
- [x] `/janun/` hub, three parts, page template (list with search and letter bar; guide with facts, steps, mantras with Roman reading and English meaning; study with summary), JSON-LD, sitemap once live, AI writer + fact check + two-source mantra check + thin-page hold + Mon/Wed/Fri 10am schedule (JanunPagesTest).
- [x] 39 pages planned (6 added after the US/UK diaspora research, 10 after the SEO review), published three a week: about 13 weeks.
- [x] UX review applied (search finds য়/ড় typed either way, no ads during a search or beside steps/mantras, sticky search, bigger tap targets). SEO review applied (links from footer/llms.txt/game/topic page once live, dateModified fix, every list entry fact-checked, mantra pages opened by the server, cannibalisation fixed, related pages, descriptions cut between words, একুশে moved before February).
- [ ] Nothing for the owner: after deploy the desk drafts about one page an hour and schedules them; the first goes live on the next Monday/Wednesday/Friday. Held pages appear in the audit log (janun.held).
- [ ] Later, from the US/UK research (owner decides): Durga Puja and Saraswati Puja times in US/UK time each year; Tagore/Nazrul/Sukumar poems for children with our own English translation; a free printable puja booklet for Bengali associations abroad; বাংলা শিখি pack with English notes for parents (paid, needs a payment gateway).

## Puja times worldwide, children's poems, puja booklet (D302), 2026-11-26
- [x] Festival times found and checked on two pages by the desk; `/janun/puja/pujor-somoy/` and a box on each puja page in the reader's time zone (any zone in the world); 13 children's poems with our English translation (`/janun/chhora/`); free A5 booklet per puja page (FestivalTimesTest).
- [ ] Owner, when the Saraswati page is live (about two weeks after deploy): send the booklet link to Bengali associations abroad (a ready message is in the conversation of 2026-11-26).
- [ ] Watch the audit log (festival.found) in the first days: if pages rarely confirm the times (sites blocking the server), times stay hidden and the check needs another source.

## বাংলা ক্যালেন্ডার (D303), 2026-11-26
- [x] Today, month and year pages for both Bengals; Bangladesh by arithmetic, West Bengal calculated and checked against two published calendars; home-page line, /janun/ card, footer, sitemap (BanglaCalendarTest).
- [ ] After deploy: within a few hours the desk checks 1433 and 1434; watch the audit log (calendar.checked). Months that stay held show the "being checked" note.
- [ ] Later, if the calendar draws visitors: the tithi of the day (checked the same way).

## First round of জেনে রাখুন at once, 2026-11-26
- [x] `php artisan hatpakha:janun-run --pages=3`: the West Bengal months, every festival's times, and the first three pages drafted, checked and given their dates, in one go (same checks; nothing goes live early). The deploy runs it when the release PR's title has the run-janun tag in square brackets (JanunRunTest). Festival searches skip the current year from November.
- [x] First run on the live site confirmed nothing (calendar sites show dates with scripts): checks changed to one readable page (D304); run again with the release.

## Calendar and জেনে রাখুন: UX review fixes, 2026-11-27
- [x] Previous/next month on every calendar page; a tapped day shows its details (both calendars, weekday, season, festivals); home line names whose date it is on phones; year-page and breadcrumb tap targets; no double month nav (owner: "dont have option to go next or previous month", "not able to click different dates"; two UX reviews).
- [x] জেনে রাখুন: search stays in view when typed far down a list; India shows as ভারত (Chromium's Asia/Calcutta); city search in English only with a "not found" note; booklet fits a phone; search and print buttons hidden without JavaScript; summaries, contents and trust-line links ≥ 44px.
- [x] Festival pages per year and year lists, made by themselves from checked times (D308, FestivalPagesTest).
- [x] Desk list for জেনে রাখুন (D309); tithi of the day on the calendar, published source checked by our own calculation (D310, TithiTest).
- [x] জেনে রাখুন in the menus (D311); share pictures, IndexNow, date in the evening note (D312).
- [x] Home-page জেনে রাখুন strip (owner approved the mock-up).

## More reference pages, 2026-11-27 (D313–D319)
- [x] পূর্ণিমা / অমাবস্যা / একাদশী lists per year (D313); government holiday lists, West Bengal and Bangladesh (D314).
- [x] Festival greetings with share pictures drawn on the phone, 16 occasions (D315); baby names by letter, each meaning in two dictionaries (D316).
- [x] বাংলা শিখি starter: four lessons after the বর্ণমালা, worksheets, no ads (D317). Admin off the game boards (D318).
- [x] Review round: UX, SEO, strategy/business, research; fixes (D319).
- [x] বাংলা শিখি phases 1–3: 72 lessons, player, map, parents' page, worksheets as PDF, certificate, desk recordings (D321); English mode and guide (D322).
- [ ] **Owner:** record the letters and words at /desk → বাংলা শিখি: রেকর্ডিং (start with unit 1).
- [x] Full joined-letter list (171), worksheet pictures, course share card (D324); stroke order as drafts with a desk page (D325); review leftovers (D326).
- [x] Staging deploy fix: MySQL treated ড় as ড and stopped the stroke-order migration; Bengali letter columns now compare exactly (D327).
- [x] Four more games (বানান-যাচাই, এক শব্দে প্রকাশ, অক্ষরজাল, weekly পত্রিকা-কুইজ) and two ways to play with others (সাপ্তাহিক লড়াই, পাড়ার দল); points unchanged, a day stays 300 (D328).
- [x] সপ্তাহের সেরা: a title every week, Sunday to Saturday, best six days, three days to qualify; told by a phone notice (D329).
- [x] Games run themselves and were reworked with a UX panel and game designers: automatic checked quiz, no admin, today's three, a finish line, the week's dots, a line from the magazine after each answer, অক্ষরজাল learns words, লড়াই and দল improvements (D330).
- [x] The research list built (D331): softer streak, day links and family lines in shares, private circles and neighbours, festival weeks with keepsakes, bigger Sunday crossword, practice pages, your month, আজকের আড্ডা, পাঠকের ধাঁধা, জায়গার লড়াই, longer lists from 6 December.
- [ ] A native Bengali copy editor reads festival-games.php, spelling-2.php (716) and one-word-2.php (636); a reserve of 556 more checked spellings exists from the writing pass if wanted.
- [ ] A native Bengali copy editor reads database/content/spelling.php, one-word.php and akshorjal-words.php (players' reports fix the rest, D179).
- [ ] **Owner:** check and approve the stroke-order drafts at /desk → বাংলা শিখি: লেখার ক্রম (ideally with someone who teaches writing).
- [ ] Premium (phase 4) when the owner decides price and payment.
- [x] 49 greeting occasions; names with Arabic and Persian, four sources (D320).
- [ ] **Owner:** Golam Mostofa among the poets (out of copyright since 2025)?
- [ ] After release: read the first three greeting sets and the first two name pages within 48 hours (spot check), then one in five.

## Search words (D332), 2026-11-28
- [x] Hub titles carry the words people search for (games, ধারাবাহিক, লেখক, সংকলন, সংখ্যা), Bengali and Latin letters.
- [x] New page /golpo-kobita-likhun/ for "golpo lekhar website" and similar searches; in the sitemap and menu.
- [x] **Owner:** in Search Console, submit the sitemap if not done, then "Request indexing" for the home page, /khela/aaj/, /golpo-kobita-likhun/, /dharabahik/, /category/poetry/, /category/short-stories/.
- [ ] **Owner:** links from other sites: Facebook page "About" link, Bengali writing groups, a Wikipedia mention if one is fair, the ISSN record.
- [ ] Four weeks after: read Search Console's "Queries" and give the pages that show but are not clicked better titles.
- [x] Weekly Google search report on আজকের কাজ every Monday, with drafted titles for pieces that are almost on Google's first page (D333). Starts by itself once Search Console is connected.
- [x] Desk: long serial episodes save again (Livewire size limit 1 MB → 6 MB, D334).
- [x] Desk pieces list: sort by title, status, AI score, audit and tier, and sorting now works inside every tab (D335).
- [x] /hatpakhay-ki-ache/: everything Hatpakha offers, for writers, readers, players and families, reviewed by UX, marketing and SEO (D336).
- [x] The about page shows a "হাতপাখায় কী কী আছে, এক পাতায় দেখুন →" button under its text, added in code, so the owner does not edit the page (D336).
- [x] Desk editor: "লাইনের ফাঁক সরান" joins one-line paragraphs into stanzas with a preview; invisible spaces are removed on save (D338).

## লেখকের ঘর, Phase 1 (D337), 2026-11-29
- [x] Writer page redesigned as the writer's own little website: own line, timeline, books, pieces elsewhere, publication list with ISSN, day/night, Bengali date, share pictures, visiting card, link preview.
- [x] Short address `/@name/` (301 to the writer page).
- [x] Desk light check for books and pieces elsewhere, with an inbox line.
- [x] Writer's edit page made very simple: six numbered steps, one open at a time, each saves itself (owner request); UX checked on a phone.
- [ ] **Owner:** after release, open your own writer page, then "ঘর সাজান", and try the steps once.
- [ ] Phase 2 (later, ask the owner): a writer's own domain name, more looks, readers' notes.
- [x] Visible limits on text boxes: letters-left note everywhere; নিজের কথা 500, own line 200 (D339).
- [x] Each writer page shapes itself: line set as verse, story opening or quotation by what they write most; stamps for years, founding writers, first piece's Bengali year (D340).
- [ ] Later, if the owner wants: one colour choice (red, sky, orange) for the writer's page (mockup shown 2026-11-29).
- [x] LinkedIn page linked from the footer and Organization sameAs (D341).
- [x] Automatic LinkedIn posting built: one admin sign-in, one post a weekday, switch in মার্কেটিং (D342).
- [ ] **Owner:** create the LinkedIn developer app, get "Community Management API" approved, add the three keys to ENV_FILE, sign in once from /desk → মার্কেটিং, then switch automatic posting on.
- [x] Writer page redesign for phone and computer (D343); checked on four real writers' pages locally.
- [x] Writers whose pieces were scheduled are counted once the pieces are live; short address and visiting card fixed (D344).
- [x] SEO: pictures described, shorter home title, searched words in titles (D345, D346); fixes from a full crawl (D347); plan in docs/SEO-PLAN.md.
- [ ] **Owner:** Cloudflare redirect rule www → hatpakha.com (one hop); Wikidata and ISSN record checks; backlink weeks 1–4 (docs/SEO-PLAN.md).
- [x] Cloudflare serves its copy while refreshing; serial episode markup; picture-only pieces out of Google; সংকলন ↔ বিষয় links (D348).
- [ ] Later: Cloudflare purge on publish (needs an API token); editor-written intros for topic hubs.
- [x] Sharp header logo, drawn from the original 2013 Illustrator file (same size and name, 4× detail); the vector kept in resources/brand/hatpakha-logo.svg.

- [x] "জনপ্রিয় · ৫০০+ বার পড়া" on a piece from 500 reads, rounded down, never the exact number (D351).
- [x] A long piece (4,000+ characters) gets a second ad in the wide-screen margin, lower down (D352).
- [x] Margin ad accepts any fitting size, to raise AdSense coverage (D353). [ ] Check coverage again mid-December; at ~60% consider in-text ads in more stories.
- [x] Filament 5.11 → 5.12.3 for the security advisories of 2026-11-28 (CI audit); five new desk strings in Bengali.
- [x] Phone-first ads and a bot filter (D354): programs get no Analytics/ads/read count; empty ad spots hidden; in-text ad from 4,000 characters; first ad right after the response card.
- [ ] Owner, about 2 weeks after release: Analytics → Tech: desktop share and the square screen sizes should drop; AdSense: impressions per page view and coverage.
- [x] Scheduler waits while a release copies files (D355), after a one-off crash during the Filament update.
- [x] Response card right under the last line; feeling → one correct sentence (counts from 5) → comment box with a fitting question (D356).
- [ ] Two weeks after release (about 17 Dec): compare taps and comments per 100 reads with the two weeks before.
- [x] X profile in the footer, Organization sameAs and twitter:site (D357). [ ] Owner decides on paid automatic X posting (about $6 a month for one linked post a day).
- [x] Automatic posting to X and LinkedIn through Buffer's free plan, a switch each in মার্কেটিং (D358).
- [ ] **Owner:** Buffer → Settings → API → create a key; add `BUFFER_API_KEY=…` to production ENV_FILE; after the release press "পরেরটা এখনই দিন" once for X and once for LinkedIn in মার্কেটিং → Buffer, check both posts, then switch automatic posting on. When LinkedIn approves the direct app: connect it (D342), then remove LinkedIn from Buffer.
- [x] English pages for readers anywhere (D359): "Your name in Bengali" with a share card, Bengali festivals in English (twins of the Bengali pages), numbers 1–100 and everyday phrases.
- [ ] A native copy editor checks the numbers and phrases pages and the name list in app/Support/NameScript.php and BengaliBasics.php; recordings for numbers and phrases could follow the letter recordings.
- [ ] In 6–8 weeks: Search Console for "your name in Bengali", "Bengali numbers", "Saraswati Puja 2027 date" etc.; AdSense by country.
- [x] বাংলা টাইপিং (D360): English letters → Bengali, all in the browser, invitation to send a piece.
- [x] Bijoy ↔ Unicode converter tabs on বাংলা টাইপিং (MIT package unicode2ascii, owner's choice, D360). [ ] Owner: try it once on a real old Bijoy file.
- [x] Ad plan from the three reviews (D361): off the first screen, 48px from anything tappable, empty spots hidden only off screen, home 3rd ad, game ad in the result card, ads on pages that had none, 2nd ads on long lists, margin ads on typing/English pages, own ad units.
- [x] A PDF of any piece for anyone (D362): "PDF হিসেবে রাখুন বা ছাপুন" under each piece opens an A4 sheet with logo, ISSN, the piece, writer card with QR to their page, the piece's QR and address, citation and page numbers; saved with the browser's "Save as PDF".
- [x] Mantra pages (D363): never published without a checked mantra; the check also tries the sources' own spelling; failed mantras are searched again weekly; a page with doubt waits in /desk → জেনে রাখুন with "খসড়া দেখুন" and "প্রকাশ করুন"; the live সরস্বতী পুজোর মন্ত্র page is taken off until its mantra passes or the owner publishes it.
- [x] Deploy: SSH keep-alive, backup progress lines, backup tried twice (D364).
- [x] Ads on পাঠকের কলম (D365): after the picks, before past weeks, mid-list on a week's own page.
- [x] Outside-review fixes (D366): /amp/ and /faq/ and AMP copies of list pages 301; a comment sent twice kept once and shown once; no reader counts in the মাসের লেখক note; "লেখা বদলান" on an honoured writer's card; /submit/ straight to /login/.
- [x] D367: first-visit check (no pop-ups; home 17.6 screens: simpler home proposed to the owner); Analytics content groups and events (share, read_complete, game_complete, sign_up, submit_piece, newsletter_signup); /khela/dhadha/uttor/ riddles with answers.
- 🟡 Owner: in Google Analytics → Admin → Events, mark `sign_up`, `submit_piece` and `newsletter_signup` as key events; reports can be split by "Content group".
- [ ] **Owner:** in AdSense create 5 display units (Home 3, Games, Reference, Typing, English), add ADSENSE_SLOT_HOME_3 / _GAMES / _REFERENCE / _TYPING / _ENGLISH to production ENV_FILE. Undecided from the review: cap of 3 phone ads site-wide (A-1), children's course pages (D), fixed ad heights (A-6).
- [x] Home page lower half with pictures (D368): pick card, আজকের লেখা with নতুন কলম pills, serial cards to swipe, কী পড়বেন আজ? tiles and chips, সংকলন panel, লেখকদের কথা, two letters, জেনে রাখুন list; three ads as before. [ ] Owner: look at the home page on a phone after the release (tile pictures come from the newest cover in each section/topic).
- [x] Phone navigation and reading (D369): bar হোম · পড়ুন · লিখুন · খেলা · আরও with three sheets (পড়ুন, লিখুন with the writer's draft first, a calmer আরও with আমার হাতপাখা), back link on pieces, reading toolbar inside the text, guest resume on the device, back and share buttons in the installed app.
- [ ] Owner: try D369 on a phone (back after opening a piece from home and from a shared link; the installed app on iPhone).
- [x] Computer view (D370): one navigation with the phone (পড়ুন · লিখুন · খেলা · আরও menus, search, আমার হাতপাখা, slim bar on scroll up), editorial home grid with the first screen above the fold, reading at ~55 letters a line, poems with hanging indents, "শুধু লেখা" mode, compact ending; spam kept out of readers' letters; footer regrouped.
- [ ] Owner: look at the computer view on staging at your usual screen width (home, a story, a poem, a serial episode); try the menus with the keyboard.
- [ ] Later: the phone header still says "অ্যাকাউন্ট" (kept so the phone stays as approved); the লিখুন menu and the phone sheet each look up the draft (could share one query).
- [x] Under a piece (D371): writer before পরের লেখা; no ad between the reactions and the next piece; second ad after the comments.
- [x] WCAG 2.2 AA across the site (D372): axe audit of public pages, signed-in pages, menus, games and /desk; contrast, roles, reflow at 320px, focus not obscured, keyboard play in অক্ষরজাল, desk greys. AccessibilityTest guards it.
- [x] Menu back when scrolling stops (D373): the phone reading toolbar and progress line never showed (CSS translate/scale vs inline transform); now both work, and the bars return when the reader stops.
- [ ] Owner: on a phone, open a piece on staging, scroll down and stop: the reading toolbar should stay at the bottom. A screen-reader pass (TalkBack/VoiceOver) by a person is still worth doing before launch; automated checks cover about a third of WCAG.
- [x] Writer's share kit (D374): the go-live e-mail carries the kit (picture card, WhatsApp, Facebook, Instagram, three sizes, words to copy); counted links /l/{post}/{w|f|i|l}/ with daily totals; /chhobi/{post}/ in four sizes; “আমার পাঠক” shows readers the writer's shares brought; privacy line.
- [ ] Owner: in /desk → ই-মেলের নমুনা, open “লেখা প্রকাশিত” → দেখুন to see the new e-mail. If you had reworded it before, the kit is added after your button; add the line [শেয়ার-কিট] where you want it. On a phone, open /chhobi/{a piece}/ on staging and try “ছবিটি শেয়ার করুন” with Instagram.
- [ ] Later (D374): a picture of the counted visits per place (WhatsApp / Facebook / Instagram / copied) for the writer; the same kit for পাঠকের কলম winners.
- [x] Shorter footer (D375): four groups matching the header menus, folding on phones, social icons, legal line with the year; phone footer 1581px → 891px.
- [x] বাংলা টুলস (D376): /tools/ hub; /bijoy-converter/ (text and whole Word files, layout kept, nothing uploaded); /bangla-number-to-words/; /bangla-word-counter/; /bangla-date-converter/; typing page joined; UX + SEO reviews applied
- [x] More tools (D377): Bangladesh dates from 1988 (1987 rule); /bangla-age-calculator/; /bangla-typing-test/ (any keyboard, Bijoy ANSI, English letters; result picture); /bangla-text-on-photo/; a share picture per tool. Next: watch Search Console for which tools people find, then build more of what they ask for.
- [x] Tools round 3 (D378): /bangla-handwriting-sheet/ (any words, printable, PDF), /bangla-text-fixer/ (Bengali copied from PDFs), /bangla-biodata/ (job CV and marriage biodata, PDF); share pictures.
- [x] Tools review round (D379): SEO titles and links, share bar, next steps, Word CV/biodata, age limit, typing target, own ad units, tool_use events, phone UX fixes.
- [x] Six new tool pages (D380): Unicode → Bijoy, printable calendar PDF, photo/signature resizer, land measure converter, GPA calculator, invitation card. Tool marketing posts dropped by the owner.
- [x] Biodata / CV maker removed by the owner (D381); `/bangla-biodata/` 301s to `/tools/`.
- [x] US readers, items 1–3 (D385): printable alphabet chart and flashcards, US festival times (/festivals/usa/, /festivals/puja-time/), English baby names (/bengali-baby-names/).
- [x] Photo and signature resizer made generic (D386): any size and KB limit, a few common sizes to start from, no source note or job wording.
- [x] Invitation card redesign (D387): eight designs drawn in code (টোপর, লাল-সোনা, আলপনা, তোরণ, মেহরাব, জলরঙা ফুল, বেলুন, সরল আধুনিক), one per occasion to start with, shown as small pictures of the reader's own card; small hatpakha.com line on the card.
- [x] Eight more West Bengal invitation designs (D390): জোড়া মাছ, শাঁখা-পলা, বেনারসি, পটচিত্র, টেরাকোটা, কাঁথা, মঙ্গলঘট, কলকাতা; উপনয়ন and সাধভক্ষণ added; the occasion's suiting designs come first in the row.
- [ ] Owner: open /bangla-invitation-card/ on a phone, try each occasion and swipe the designs; say which look you want more of (more designs per occasion are easy to add).
- [x] Printable Bengali calendar redesigned (D388): a cover and a designed page per month (alpana header, both dates, weekly holiday in red, festivals at the foot, neighbouring months in the empty cells) or two year-at-a-glance sheets; Hatpakha's logo, hatpakha.com and a QR code to the daily calendar on every sheet; A4 and US Letter checked in Chrome's PDF.
- [x] Calendar PDF: West Bengal by default, Bangladesh for readers on Bangladesh time or who chose it (D389).
- [x] Telegram (D391): footer link, share button on pieces, automatic posts to t.me/hatpakhaonline. **Owner:** make a bot with @BotFather, add it as an admin of the channel (Post messages), put `TELEGRAM_BOT_TOKEN=` and `TELEGRAM_CHANNEL=@hatpakhaonline` in ENV_FILE.
- [x] Mantras checked against one well-known page instead of two (D392); held mantra pages are tried again, one a day.
- [x] English printables for the USA (D393): /free-printables/ hub; 2027 printable calendar with US holidays (year page and monthly pages, Letter/A4, Sunday/Monday) and /federal-holidays-{year}/; high school, college and final grade calculators; name tracing worksheets; 2x2 passport photo with a 4x6 print; bingo cards; word search; ten classic poem and story study pages with quizzes and worksheets.
- [x] Tools review (D393): UX designers used every Bengali and English tool on a phone and a computer (typing test crash when time ran out fixed; number-to-words answer kept in sight; resizer crop frame scrolls into view; land boxes aligned; GPA sticky bar no longer covers fields; tools hub shortcut row; holiday tables on phones; passport empty state; bingo print spacing); SEO review (sitemap lists canonical pages only, classics titles and H1s, whole descriptions, own questions per year page). Home page links the US calendar in November and December.
- [ ] Owner (D393): read the ten classics pages on staging before they go live (AI-written notes); check Search Console for these pages 6–8 weeks after launch before building more (chore charts, reading logs, math worksheets by July).
- [x] Pinterest (D394): one printable pin a day to free-printable, pieces pinned on weekdays to a second board, footer link and sameAs, site-claim tag.
- [x] Owner (D394): boards made: bengali-poems-stories (pieces), free-printable (printables), hatpakha (general, not used by the auto pins).
- [x] Owner (D394): hatpakha.com claimed on Pinterest with a DNS TXT record (2026-12-06), so the PINTEREST_DOMAIN_VERIFY tag is not needed.
- [x] Reels have music (D395): owner's tracks uploaded in /desk → মার্কেটিং → রিলের গান, kept private; the studio's own tune when there is none; riddle ticks kept.
- [x] Language switch nofollow + noindex (D396).
- [x] Writers' serials show their episode's picture; no stray dot when a serial has no type (D397).
- [x] Privacy policy and terms: "ছবি ও কপিরাইট" (D398).
- [x] Sign-up tick box kept with its time; a new Google account ticks it on a "one last step" page; existing accounts marked yes (D399).
- [x] Privacy policy in 16 sections, live with the terms update and the clean-ups it promises (D400).
- [x] Social posts tag the writers on Instagram, X and Telegram; Facebook tag reminder in the desk (D401).
- [ ] Owner (D396): Search Console → Removals → New request → "Remove all URLs with this prefix": https://hatpakha.com/language/
- [ ] Owner (D395): upload the reel tracks in /desk (Indian Temple first; 5–10 tracks gives variety).
- [ ] US readers plan items 4–9 (docs/US-READERS-PLAN.md): owner to choose; open decisions there (automatic English pages, own translations, calligraphy font).
- [ ] Copy editor: names hub spelling notes, US festival notes, flashcard words for ঞ (বিজ্ঞান) and ষ (কৃষক).
- [x] English pages (D384): Bengali words by topic (16 lists, 422 words) and Tagore's Gitanjali study pages (12 poems).
- [ ] Copy editor: check the West Bengal/Bangladesh word notes in `App\Support\BengaliWords` (Thursday, খিদা, ডালিম, রাঙা আলু, বটি, উঠান, ঝিঙা, কয়টা, বাসা/বাড়ি, খিরা).
- [x] AdSense plan for $200/month (D383, docs/ADSENSE-PLAN.md): date-aware জেনে রাখুন queue, two seasonal essays, 2027 in titles, sitemap and footer links, ads on নতুন লেখা.
- [ ] Owner (D383): publish the Saraswati mantra page before 10 January; create the missing AdSense units; check Googlebot crawl stats for 403; decide overlay ads, Multiplex, second in-text ad, two more poets.
- [x] নতুন লেখা page `/notun-lekha/` (D382): the last five days by day, 20 a page; the home page's "সব" now goes there, not the archive.
- [ ] Owner: decide the font weight (CLS) item from D379; create AdSense units ADSENSE_SLOT_TOOL and ADSENSE_SLOT_TOOL_FAQ.
- [ ] Tools next: check Search Console for tool queries a month after launch (pre-2019 dates, share pictures and the typing test: done, D377)
- [x] Footer refinements (D375b): খুঁজে পড়ুন its own column; প্রতিদিন and হাতপাখা সম্পর্কে headings; one install button per device; English in the bottom line.

## Printed monthly issue (D402), 2026-12-10
- [x] /desk "ছাপার PDF": A5, black-and-white inside, colour cover as its own file, padded to a multiple of 4, 48-page warning
- [x] Issue planner keeps an issue within 48 printed pages
- [x] Static print fonts in public/fonts/print/
- [x] Magazine print design built for issues from December 2026 (title page, imprint, one-page contents, section rules, flowing pieces, justified text, drop caps, end marks, outer folios, mirrored margins, static fonts)
- [x] From December: issues hold real writers' pieces and the desk's editorial only; planner offers real writers only, with quality scores
- [x] "লেখা বদলান" in /desk: change single pieces of an issue
- [x] Print review by magazine designer, editor, publisher and graphic designer; fixes made; cover as one spread with 3 mm bleed
- [x] Print details (price, editor, publisher, printer, contact) in /desk → issue → বই → ছাপার তথ্য; contact editor@hatpakha.com
- [x] Desk: "ছাপা" menu on proposed and published issues; price per issue
- [x] /hatpakhay-ki-ache/ updated (2026-12-11): tools, calendar and tithi, জেনে রাখুন, English, games together, writer's own page, piece PDF
- [ ] Owner: fill each issue's price, and the editor, publisher (name, address) and printer (after ordering) in ছাপা → দাম ও ছাপার তথ্য
- [x] Files to Pothi's specification (cover 12.06 × 8.67 in with 0.2 in bleed; inside margins ≥ 0.5 in, +0.25 in stapled side)
- [ ] Pothi wants grayscale/CMYK PDFs; the browser makes RGB: ask Pothi, or build a converting job
- [ ] Owner: PRGI registration for the paper edition; ask ISSN India whether 2321-3035 covers print; confirm the printer's cover format (spread 302 × 216 mm) and colour (RGB or CMYK)
- [ ] Fix the November/December editorial placeholders "[পর্ব-তালিকার লিংক]" (the print page lists them)
- [ ] Later: baseline grid, "next issue" line on the back cover
- [ ] November editorial has "[পর্ব-তালিকার লিংক]" placeholders on the live site: owner to fix in /desk (or ask Claude)

## Publishing planner (D403)
- [x] Four publishing slots a day, every day (09:00, 12:30, 16:00, 19:30)
- [x] Desk page প্রকাশের পরিকল্পনা (/desk/planner, D404): week and month calendar, phone agenda, drag or "সময় বদলান" to move, waiting list with "বসান" into the approve dialog
- [ ] Later (owner to decide): tell the writer by e-mail when their piece's time is moved

## Facebook reach (D405), 2026-12-11
- [x] One piece post and one other post a day on Facebook by itself; news always; no Facebook reels (Instagram keeps them)
- [x] Link in our first comment, not in the post; piece posts with a picture go up as the picture
- [x] Desk → মার্কেটিং: "কোন পোস্ট কেমন চলছে (২৮ দিন)" numbers table
- [ ] Owner: share one post a day into 2–3 Bengali literature groups; ask writers to share their own piece; decide on a small weekly boost
- [ ] Check in two weeks: compare the desk table with the 2026-11-11 → 12-10 export (typical post seen by 2)

## SEO audit follow-up (D406), 2026-12-11
- [x] Home <h1> = বাংলা অনলাইন সাহিত্য পত্রিকা; archive title; writers' page "লেখা পাঠানোর ঠিকানা" question
- [ ] Owner: decide on "লিটল ম্যাগাজিন" wording; pick 2–3 guide articles from the audit to commission; check the Monday search report in আজকের কাজ

## Guide pages from searches (D407), 2026-12-11
- [x] Research from Google suggestions (docs/SEO-GUIDES.md); 27 pages planned in জেনে রাখুন → সাহিত্যের পাঠ
- [ ] Owner: Search Console export (Queries, Pages; 3 months) for the page-2 searches
- [ ] Owner: decide the জেনে রাখুন pace (now 3 a week)
- [x] জেনে রাখুন hub redesigned with a UX panel: search, counts, five rows a part, today card (D412, JanunHubTest)
- [x] Site search (/search/) includes জেনে রাখুন pages; home ভাষার ভাণ্ডার row links /janun/bhasha/ (D413)
- [x] এআই দলের অফিস: live 3D office of the AI team in /desk → সেটিং ও এআই (D414, AiOfficeTest, three.js)
- [x] Office: English for the labels inside the 3D room (D415)
- [x] Web lookups (mantras, poems, poet lines, festival times, calendar, holidays) on the small model; judgments stay on Sonnet (D416, LookupModelTest)
- [ ] After a week: read মৌলিকতা যাচাইকারী's cost in the office again; if the copy check is still the large part, decide with the owner (fewer searches, or the small model there too)
- [ ] Office: one-finger page scrolling over the room on phones; owner's view on a real phone
- [x] 26 সাহিত্যের পাঠ guides written and fact-checked in the session, loaded by migration, live on the next run (D411, JanunSahityoTest)
- [ ] Owner: confirm whether a Bangladesh ISBN is free (lekha-prokash page says to check the official site)
- [x] Short meta descriptions lengthened (D409, Bing report); Durga 108 names search title and description in Bengali too (D410)
- [x] Search Console read (D408): Feluda PDF was 62% of clicks (gone, 410); "কবিতা কাকে বলে" guide kept (owner)
- [ ] Owner: export the 466 "Not found (404)" addresses from Search Console → Pages
- [ ] Durga 108 names page: lift from position 8–10 (owner to decide on adding Bengali names)

## YouTube channel (D417), 2026-12-12
- [x] Reels go to youtube.com/@Hatpakha by themselves as Shorts: six a day at most, newest first, then the older ones (YouTubeChannelTest)
- [x] Desk → মার্কেটিং → "YouTube চ্যানেলে রিল": sign-in, switch, "send the next now", reels left; channel link in the footer
- [ ] **Owner:** Google Cloud → the project of "Google দিয়ে ঢুকুন": enable "YouTube Data API v3"; add the return address https://hatpakha.com/desk/youtube-connect to the OAuth client; set the consent screen to "In production" (in "Testing" the sign-in lapses after 7 days); then /desk → মার্কেটিং → "Google-এ সাইন ইন করুন" with the channel's account and press "পরেরটা এখনই দিন" once
- [ ] After the first upload: check it shows under Shorts and is public; watch for music claims on reels with a track
- [ ] Later: writers' audio readings as videos when they are ready; YouTube numbers in the marketing table
- [x] Marketing studio job: retries when the server does not pick up; an unreachable server is a warning, not a failure (D418)
- [x] Bing notes (D419): static pages go through IndexNow daily; one-word old descriptions filled out; serial and festival descriptions longer
- [x] Desk → খেলা: কুইজ ও দল: the weekly duels listed (D419)
- [x] লেখকের আড্ডা, the writers-only room at /adda/ (D420): posts and replies, AI screening with the owner's switch, reports, the desk page, the reply e-mail with its off switch
- [x] জেনে রাখুন pages can be edited in /desk (D421): every written page has "সম্পাদনা করুন"; held mantra pages can be given a mantra by hand and published; the weekly mantra search leaves edited pages alone
- [x] লেখকের পাতা / Author profile page (D422): /lekhoker-pata/ and /author-profile/, what the writer's page is, free, how to get it, how it looks; reviewed by UX
- [x] A reported festival word or harder word in the word game is looked at like any other (D423)
- [x] Held mantras: compare the AI's wording with what websites print, differences marked, choose one in the page editor (D424)
- [x] A writer's serial proposal can be declined or taken as a single piece from its desk page (D425)
- [ ] পাঠচক্র, small reading circles (Part 2 of the owner's plan): waiting list by form, circles of five or six, one draft a month, notes on two others' drafts
- [ ] Owner: read লেখকের আড্ডা on a real phone; tell the regular writers the room is open (an invitation is a bulk e-mail: ask first)
- [ ] Owner: YouTube channel profile: upload the picture, banner and watermark, paste the description and links (files and text given 2026-12-12)
- [ ] Owner: the short descriptions left are your own pages in /desk → পাতা (terms-conditions, advertise): add a sentence to each if you wish


## Serials: daily, genres, sign-in from episode 4, five long serials (D434–D437), 2026-12-16
- [x] D434: desk serials daily (cadence, wording, /desk switch); 30–35-episode plans from the next serial; the handed-over job "ডেস্কের ধারাবাহিক" (write ahead, check, publish, hold, finish, propose the next); poster + a picture every 5th episode; social and section-notice cap; romance writer (DailySerialsTest)
- [x] D435: five genre pages, sitemap, reserved slugs, links from /dharabahik/, serial and episode pages, footer, phone menu (GenrePagesTest)
- [x] D436: episodes 1–3 open, then a free sign-in box; proved Google/Bing crawlers get the whole text; paywall structured data; episode titles and descriptions of their own; series and list structured data (SerialGateTest, SerialSeoTest)
- [x] D437: loader for ready-written serials (`hatpakha:serials-load`), tested with a fixture
- [x] D437: the five 50-episode serials written and each read through by a continuity editor: সুতোর টান (প্রেম), তাঁতঘরের চাবি (সম্পর্ক), নিরানব্বইয়ের পর (অলৌকিক), মৃতের খাতায় নাম (রহস্য), মাপের খাতা (গোয়েন্দা); loaded by the migration, one episode a morning
- [x] D437: all five loaded on staging and live (deploy log, 2026-12-16: 50 episodes each, episode 1 on 2026-12-17); `database/serials/` deleted from the repo (owner's request). The files stay in git history; the nightly database backup is now their copy. The loader and its command stay for any later ready-written serial
- [ ] After release: Search Console → URL inspection on an episode 4+ (Google should see the whole text and the paywall markup); Rich Results test on a serial page; watch the server's response time on episodes 4+ (they are no longer served from the shared cache)
- [ ] After release: each genre page shows its serial; the "এক বসায় পড়ার …" block holds the right pieces (সামাজিক গল্প has no topic of its own)
- [ ] Owner: should `/bishoy/bhuter-golpo/`, `/bishoy/premer-golpo/`, `/bishoy/rohosyo-golpo/` point to the new genre pages?
- [ ] Owner: watch the first week's AI cost of the daily serials (/desk → নিজে থেকে চলা কাজ has the switch "ডেস্কের ধারাবাহিক")
- [ ] A native Bengali reader samples the five serials (a few episodes of each)

## Feedback from readers without a form (D438), 2026-12-17
- [x] The sign-in box: seen / pressed counts, and the one-tap "why not" question for a guest who stays without signing in
- [x] Searches that found nothing (words and a count)
- [x] Writers: "লেখা পাঠাতে কেমন লাগল?" at the end of the receipt e-mail; saved on the page's button
- [x] Reading behaviour: how far readers get in a piece; serials episode by episode with the biggest drop
- [x] /desk → হিসাব ও খাতা → "পাঠক কী বলছেন" (owner only); privacy policy updated; ReaderSignalsTest
- [x] D439: pages that are not pieces (জেনে রাখুন, tools, calendar, lists, home): visits per address, depth on long reference pages, "এই পাতা কাজে লাগল?" on reference pages and tools, two more lists on the desk page; children's pages a plain total only
- [x] 2026-12-17 fix: the reading counters (D438, D439) failed on the live database because `reads` is a reserved word on MariaDB; raw SQL now quotes it and ReaderSignalsTest checks every statement
- [x] Security patches for nine libraries (composer audit clean, 2026-12-17)
- [ ] Owner: look at the page after a week of numbers; the question wording in the box and the e-mail can change
- [ ] Maybe later (owner asked for advice only): a short survey for readers (end of a piece or on a later visit, not on leaving)

## Notices, the morning page, the editor's note, the family page (D440–D444), 2026-12-18
- [x] D444: a refused database connection is tried again, then a 503 "back in a moment"; crawlers off /print/; the জাল game no longer stops on a missing word
- [x] D440: phone notices with a picture and "পড়ুন / পরে পড়ব", timed announcements, groups, and the question asked while reading
- [x] D441: /aaj/ আজকের হাতপাখা (in the "আরও" sheet, footer, sitemap)
- [x] D442: সম্পাদকের টীকা: drafts in /desk, shown only after the owner approves; machine-like drafts refused
- [x] D443: /poribar/ পরিবারের হাতপাখা
- [ ] Owner: read the first note drafts in /desk → সম্পাদকের টীকা and rewrite them freely (the next drafts follow your words)
- [ ] Owner to decide: move the evening phone notice to the morning and point it at /aaj/
- [ ] Check on a real phone: the picture and the two buttons on a notice (cannot be seen from the build machine)
- [ ] Watch /desk → সাইটের ত্রুটি for a week: the "Operation not permitted" bursts should stop or become rare
- [x] D445 (2026-12-19): greetings pages grow by themselves (two sets a day), have a group of longer messages, and point to the নিমন্ত্রণপত্র and ছবিতে লেখা tools
- [ ] Owner: look at a greetings page in a week or two (e.g. অন্নপ্রাশন) to see the new lines and the "একটু বড় বার্তা" group
- [x] D446 (2026-12-19): desk accounts are left out of Google Analytics and the site's own counters; the browser remembers it
- [x] D447 (2026-12-19): twin pieces in two languages link to each other; a past festival page points to next year's and names more US cities; word-page titles reworded
- [x] D448 (2026-12-19): hatpakha.com/@আপনার-নাম and /@your-name open a sample page instead of "not found"
- [x] D449 (2026-12-19): the home page পাঠকের কলম slot is filled between Saturday evening and Monday morning
- [x] D450 (2026-12-20): games: riddle under each piece, play counts for guests and members (desk), newcomers' list, share links credit the player, first-day account offer
- [x] D451 (2026-12-20): ™ beside the header logo and a trademark line in the footer (applied for, not registered: no ®)
- [x] D452 (2026-12-20): music, Diwali and Durga Puja bingo; five bank letters (passbook, branch transfer, ATM card, KYC, loan NOC); a printable page for each month of 2026–2028
- [x] D453 (2026-12-21): হাতপাখা আড্ডা at /adda/ (open room, writers' room at /adda/lekhok/, পাঠকের কলম as its weekly question with Friday close and Saturday results, entry pages and share cards, desk jobs with switches, menus, welcome card and "নতুন" marks)
- [x] D454 (2026-12-22): /advertise/ shows the offer (live counts, five sponsor places, steps, rules); "পাশে থাকুন" at the end of a piece and in the phone menu
- [x] D455 (2026-12-22): tools get English pages (16), pages for one need (28: invitation cards, land units, GPA) and 12 more bingo themes; all in the sitemap
- [x] D456 (2026-12-22): month pages answer "কত দিনে" in the title and first line; typing test and land titles follow the searches
- [x] D457 (2026-12-22): 52 more bingo themes (71), large print, on-screen caller, 22 more letter pages (44), themed bingo pins
- [x] D458 (2026-12-22): First Lines, a daily English book game (129 checked puzzles); 16 printable activity packs and their hub
- [x] D459 (2026-12-22): printable mazes, color by number (28 pictures), word scramble maker; pins and share pictures for the 16 packs; menu links; US spelling
- [ ] First Lines, next: owner posts it by hand (drafts given); append puzzles before day 129; pins and share pictures for the packs; an "Activity packs" item in the English menu bar; ready puzzle PDFs and reading passages
- [x] D460 (2026-12-22): one English look: 7-item English menu, footer on the main footer's structure, English chrome on every English page (changes D169, D455), "More" overlap fix, hub filter
- [x] D461 (2026-12-22): children's section: `/kids/` and 12 hubs, tracing and script sheets (43), makers (13), maths sheets and staff forms (23), dot to dot and the two India day kits
- [x] D462 (2026-12-22): coloring pages as our own line art (`resources/coloring/art`), published by the release; image-service path kept but off
- [x] D463 (2026-12-22): print fits the browser's paper (the Safari calendar fault), print check of all children's sheets, site search finds printables, preview pictures for image search, pins for the new pages; 274 coloring pictures drawn
- [x] D464 (2026-12-22): a guest gets the last saved copy of a page when the host's database refuses connections; an outage is one line in the desk's error list
- [ ] Owner: if database outages keep coming, ask Hostinger for the connection limits of the plan (the server log of the outage hour would show who opened the connections)
- [x] D465 (2026-12-22): doors between the Bengali magazine, English pages and kids section (three UX reviews); English home at /english/ with Poems, Stories, Essays; Z is a zebra
- [ ] Owner: file the existing English pieces into Poems, Stories or Essays in /desk (until then the three blocks stay hidden and "Latest" shows them)
- [x] D466 (2026-12-23): editor's notes no longer share one pattern; desk button to rewrite the worn ones
- [ ] Owner: in /desk → সম্পাদকের টীকা press "একই ছাঁচের টীকা নতুন করে লিখুন", read the new drafts and approve them
- [x] D468 (2026-12-23): site-wide print guard against lines Google adds
- [ ] Owner: print the bear coloring sheet once more after release (US ad line must be gone)
- [x] D469 (2026-12-23): printables e-mail list for parents and teachers (apart from the magazine's), full coloring packs by e-mail link (print all / ZIP), printables library, the card after a print, first-party print/download counter, /desk → ছাপার পাতার তালিকা, letter audiences pl_all / pl_en / pl_bn
- [ ] Owner: add `MAIL_POSTAL_ADDRESS="…"` to ENV_FILE (double quotes, it has spaces) before the first marketing letter to US readers; until then the address line is left out
- [ ] Owner: after release, ask for one pack with your own address, open the link, press "Print all" and "Download all (ZIP)"; then look at /desk → ছাপার পাতার তালিকা
- [x] D471 (2026-12-23): full packs by e-mail for tracing (7), worksheets and teachers' forms (13) and puzzles (dot to dot, mazes, color by number: 3), on the D469 list and gate; `/printables/pack/{pack}/`; the library grouped by family with a filter; "Did this page help?" on every pack page and the library; packs by family in /desk. Pages that make one sheet from the visitor's own words, or already print their whole set, keep the join card only.
- [ ] D469 next: UX review of the pack block, the pack page, the library and the card; a native reading of the Bengali wording; first letter to the list is written and sent by the owner in চিঠি
- [ ] D471 next: UX review of the pack pages, the line under the tools and the grouped library on a phone; a native reading of the Bengali pack wording; sideways teachers' forms print smaller on upright paper inside the pack (whole, not cut).
- [x] D472 (2026-12-23): a signed-in sender sees their own পাঠকের কলম entries
- [ ] Owner: print the 2027 calendar once from the same iPhone/Mac Safari after release to confirm the fix
- [ ] Children's section, next: India holiday homework packs (by mid-April 2027); Valentine's and Holi refresh of the packs; saved picture copies of sheets for Google Images and Pinterest; US back-to-school set (by June 2027); more coloring art; a native read of the Hindi and Bengali sheet text; a cursive font and a Devanagari font if the owner agrees
- [ ] Waiting for the owner's word: the children's daily page and any e-mail to parents (not built)
- [ ] US growth, next: read Search Console weekly (US filter); owner confirms Bing Webmaster Tools is verified; festival dates for US cities (needs per-zone calculation and a check); name tracing and back-to-school set by April; notices (শোক সংবাদ, হারানো বিজ্ঞপ্তি) need the letter view's print label first; owner's read of the Ramadan, Navratri, haldi, Bible and Lunar New Year bingo pages
- [ ] Tools, next: read Search Console for the new pages after four weeks; make /bangla-typing/en/ fully English; `inLanguage` on English tool pages; native copy-edit of the new Bengali text; owner's read of the Eid, Holi and desi baby shower bingo pages
- [ ] Owner: decide the sponsor prices; when a first sponsor agrees, build the "সৌজন্যে" slot for that place
- [ ] Adda, next: name the complaint contact; lawyer's reading of /adda/niyom/; after a month, look at how the writers' room and the open room are used; books and writing rooms only once the open room is busy
- [ ] Owner: check in Google Keyword Planner (India): "wb da calculator", "ropa 2019 pay fixation calculator", "ডিএ ক্যালকুলেটর"; then decide between the DA calculator and the land-unit converter
- [ ] Look at Search Console in a month for the new bingo, bank-letter and month pages
- [ ] Owner: after publishing the Bengali Vidyasagar piece, open it in /desk and choose the English piece under "অন্য ভাষায় এই লেখা"
- [ ] Look at Search Console again in mid-January: Saraswati Puja 2027 pages, the word pages, and USA clicks
- [x] D478 (2026-12-24): a selected piece taken back by its writer and sent again is known as such: first on আজকের কাজ with the earlier day and the word count, one button to keep the earlier decision (the owner's click), its own letter to the writer, the account's words, and a tick before a selected piece is taken back; pieces sent again before this are recognised from their history
- [ ] Owner: after release, open the piece that was sent again on 16 December from আজকের কাজ (first line) and press "আগের সিদ্ধান্ত বহাল রাখুন" (its day has passed, so the next free time is offered), or "মনোনীত" to choose another day; read the new letter in /desk → ই-মেলের নমুনা ("বাছাই হওয়া লেখা আবার জমা পড়ার প্রাপ্তি")
- [ ] D478 next: a native reading of the new Bengali wording (the letter, the take-back box, the desk line); UX look at the take-back box on a phone
- [x] Editor's notes: "আবার লিখুন" on each note, waiting or shown (D479).
- [x] D480 (2026-12-24): the e-mail box before a print or download on printable pages, with "No thanks, just print"; totals in /desk.
- [ ] D480 next: after two weeks, read the box's totals in /desk (shown, e-mail given) and the prints per page against the weeks before. (D511: "passed" no longer happens; its old total stays on the page.)
- [x] D481 (2026-12-24): LinkedIn gets the day's riddle on Monday and the day's word on Wednesday (direct or through Buffer); Buffer no longer stands aside while the direct switch is off; a sign-in that cannot be renewed is logged and shown in /desk → মার্কেটিং.
- [ ] D481 next (owner): /desk → মার্কেটিং: check that one LinkedIn switch is on (the direct one, or LinkedIn under Buffer), and look at the page on the next Monday and Wednesday after release.
- [x] D482 (2026-12-24): SEO audit mended: cached menus keep no host, one font preloaded per language, titles within 60 where the words allow (314 → 112 over, none English), descriptions end on a sentence, the home page in the sitemap, ItemList and breadcrumbs on hubs and games, canonical calendar links, English name and locale on English pages, x-default and twitter tags, nofollow on PDF links, an English missing-page page.
- [ ] D482 left for the menu and list redesign that follows (audit defects 3, 4, 5, 12, 17, 18, 19): page weight and the Bengali menu on English pages, JS/CSS splitting, unique words for coloring pictures, home links to coloring, image licence and sitemap, WebP for kids previews, past month calendars.
- [ ] D482 left, with reasons: 112 Bengali titles are still over 60 (application letters, land pairs, invitation occasions, calendar months, Learn Bengali lessons, reference pages): they have no English page to carry the English words, or put English first on purpose; shortening them needs the owner's wording. No ItemList on /lekhok/ (hundreds of writers, paged), /hatpakhay-ki-ache/ (a page about features, not a list), /color-by-number/ (its pictures are on the page, not pages of their own), /khela/purono/ (its pages are noindex) and /janun/learn-bengali/ (the Course data already names its units). No visible breadcrumb was added to the game pages (only the structured data). /sitemap.xml/ with a slash and /index.php were not touched (server settings).
- [ ] Owner: decide on a trusted-hosts list (hatpakha.com, www, new.hatpakha.com) so a request under any other host is refused; not added now because a wrong list would take the site down on Hostinger. Decide whether the 30 Bengali tool sub-pages should lose their English words from the title (shorter) or keep them (found by English searches). Check on the live site: /submissions/, /about-hatpakha/, /contact-us/ open (they are missing only in the local seed), and images are sent with a long cache lifetime.
- [x] D484 (2026-12-24): menus and lists rebuilt after the UX review: English pages have their own phone bar and More sheet (no Bengali menu in their HTML), Kids/Coloring in the English bar, a kids column in আরও, one picture card and one filter bar (find box, age/type/skill chips, state after "#") on /kids/, its hubs, /free-printables/, /printable-activities/, /coloring-pages/, /tools/ and the library, one find index, 101 preview pictures (1.3 MB), "More for {occasion}" rows, a Print bar in reach on a phone, kids links on the Bengali home strip.
- [ ] D484 next: after a sheet's design changes or a new printable page is added, run `node scripts/make-list-previews.cjs` (dev server up) and commit the pictures; 24 pages (bingo makers, calculators, calendar, First Lines, passport photo) have no sheet preview and keep their drawing.
- [ ] D484 next: the 24 pages without a preview need a selector of their own in the script; a native reading of the new Bengali labels (ছোটদের ও ছাপার পাতা, রং করার পাতা, বাছুন, দেখুন); read the find boxes' use after two weeks if Analytics events are wanted for them (none are sent now).
- [x] D483 (2026-12-24): nine new printable formats for children, each its own page: roll and cover, one-sheet mini-book, count-and-clip cards, dot marker pages, report template, I spy, paper fortune teller, hundred-chart mystery pictures, print-and-play board game (KidsPlay; KidsPlayTest, tests/js/kids-play.check.mjs).
- [ ] D483 next: life-cycle booklet, three-part picture cards, cut-and-paste sequencing (need drawings and checked facts); a person to fold one mini-book and one fortune teller from a real print; place the nine pages in the new Kids menu and list pages when that redesign lands.
- [x] 2026-12-24: security update of a library that comes with the desk panel (eloquent-power-joins 4.3.6 → 4.4.1, advisory published the same day; a patch release within the range Filament already allows, no new package).
- [x] D485 (2026-12-25): the plain faults from the check of the live site: no Bengali cards on English pages or over a print bar; English pieces, the English section and English search read English; page links keep the slash; one number-stepper rule (`.tl-seq` for link rows); one পাঠকের কলম deadline and result day everywhere; fitting e-mail-box words on four Bengali tools; a true /kids/ FAQ; find box (empty card under the count, sticky button, misspellings); home games card, guest serial cards, readers' letters; search destinations; both 404 pages (LiveCheckFixesTest, tests/js/find-words.check.mjs).
- [x] D486 (2026-12-25): faults from the read of the whole live sitemap: template code on a lesson print page, old plugin tags, the serials chip, `&amp;` in bios, broken-letter descriptions, next-piece picks, four sitemap pages, hreflang back-link, staging robots tag, favicon, manifest type (`SitemapCrawlFixesTest`).
- [ ] D486 next (owner): edit the November editorial (three "[পর্ব-তালিকার লিংক]" brackets); re-upload ten old pictures with Bengali file names; decide on paid-style links in six old pieces and on the empty অনুবাদ menu entry.
- [x] D487 (2026-12-25): the platform: six doors in every menu (`Doors`, `DoorsMenu`), language links, `/explore/`, the red band above the footer, the new home page (five-turn banner, আজ হাতপাখায়, হাতপাখায় যা আছে), cross-link boxes, empty ad places close.
- [x] D488 (2026-12-25): the kids' door: English kids pages stay on the English side, trust line and `/about-these-printables/`, ছোটদের tiles, the kids hub by skill, season and for teachers, LearningResource data, sitemap images, `/llms.txt`, seasonal count-and-clip cards, the daycare incident report form.
- [x] D489 (2026-12-25): writers and readers: one end-of-piece block, "আপনি শেষ আসার পর", `/protisruti/`, `/lekhok/somman/`, আমার বছর and আমার সপ্তাহ, one-tap thanks, invite credit, return numbers in the health report; four automatic notes built and switched off.
- [x] D490 (2026-12-25): four reviews mended: whole-letter trims (no broken or empty descriptions), the write door's live link, English hubs in English with "(in Bengali)" on links to Bengali pages, hub rows that keep each door's word, the doors in `/llms.txt`, the kids band line and "Also on Hatpakha", US spelling, two phone layouts, one "আজকের লেখা" on the home page, the share card clear of the fan, questions on `/protisruti/`, no unclaimed bylines on the wall (`ReviewFixesTest`).
- [x] D491 (2026-12-25): the saved বাংলা শিখি PDFs no longer carry the screen toolbar (the PDF maker prints in print media and stops on a visible `.no-print`); the e-mail box before a বাংলা শিখি PDF or print (worksheets, unit, chart and flashcard pages, and the print pages), never on a child's page; "সাইন-আপ নেই" off the Bengali tools page (`LearnPdfGateTest`).
- [ ] D491 next (owner): after the release, open one PDF from the worksheets page and look at its first page; decide on the other "no sign-up" lines on pages that now show the box (list in the report); a native reading of the English box line "the page prints either way" when the button is a download.
- [x] D492 (2026-12-25): the owner's menu wording everywhere (door names লেখা ও আড্ডা, টুলস ও ছাপার পাতা, ছোটদের জন্য; every panel and sheet label; each panel's own last line; "English Pages"); the menu's live card always in Bengali digits; the computer header in two rows (logo, search field, account / the six doors from 1024px); the banner's picture inside the page's column on wide screens.
- [x] D493 (2026-12-25): the UX review of the two-row header, mended: the banner's fan always finishes opening (only the endless motion rests on pause); the account menu opens under its button; the home page's banner, today cards, doors and older sections share the header's and footer's edges from 768px; one menu name per page from `Doors::NAV` in the header panels, the phone's sheets and the footer (`NavLabelsTest`).
- [ ] D493 next (owner): decide whether the pages' own names follow the menu (game titles and chips শব্দ-খেলা, বানান-যাচাই, পত্রিকা-কুইজ, পুরোনো খেলা; the /tools/ cards; /hatpakhay-ki-ache/; the phone bar's লিখুন and its sheet title); on a phone the home cards sit 16px from the edge and the header and banner 20px (as before); review's smaller notes not done: Tab order into an open panel, the tall পড়ুন panel on a 768px-high screen, "English" twice for members, 40px targets in the small bar.
- [ ] D492 next: a native Bengali copy editor reads the new menu words with the rest before launch; look at the two-row header in Safari and on a real 1024px tablet in landscape after the release (checked here in headless Chromium only).
- [ ] D490 next (owner): the banner's sticker and button words; coloring and tracing titles; a sheet picture on a phone's first screen of tracing, dot-marker and clip-card pages; fewer look-alike pills under a piece; old guest bylines of living writers are off the wall until they sign in and claim their name (say if they should stay); the designer notes in the two UX reports.
- [ ] D487–D489 next (owner): read all new Bengali wording (banner, doors, promise page, thanks phrases, the four letters); decide on the four switches in /desk → নিজে থেকে চলা কাজ (reads, welcome, guest follow, followers); decide whether out-of-copyright writers appear on the wall; check on a real phone (banner swipe, share card), with a screen reader, and one printed sheet; the membership (হাতপাখা পরিবার) is still to build.
- [ ] D488 next: Read Across America and 100th-day sheets, a two-per-page daily report, medication, allergy and emergency forms, seasonal dot-marker shapes that print well.
- [ ] D485 next: owner's decision on labelling the desk's own serials and on the words of /author/hatpakha-desk/ (they sit in `author.blade.php`, not in the database); a native reading of the new English words on English pieces and the new Bengali lines (e-mail box, "প্রথম পর্ব থেকে পড়ুন", the 404 links); serial-only lines on an English piece are still Bengali (no English serial exists); after the release, look at the live English piece, the phone filter sheet and the home page at 1280 with the real issue.
- [x] D494 (2026-12-25): the খেলাঘর's foundation: registry of 100 planned tiles (13 playable: 10 older, 3 new), game page `/khela/{slug}/` on a shared shell with levels, পথ and stars, signed scores, weekly per-game boards, share card, no-repeat ledger, the games home as খেলাঘর with the older games first, welcome strip for returning players, the `arcade_daily` switch (off), size budget in CI, docs/ARCADE.md for game authors.
- [x] D494 next (build, done in D496 except বাঘবন্দি): the other 87 games, each one JS file + one detail file (docs/ARCADE.md), live only after a play-test mark of 4+; সেরাদের মঞ্চ (podium, per-game tabs, roll of honour) and the winner's page `/khela/bijoyi/{token}/`; "আমার খেলা" on the account page with medals and the first-day badge; the weekly rank e-mail and its switch; আজকের বিশেষ, আজকের তিন কাজ with the stamp card, পাঁচমিশালি (the `short()` contract is written, the mode is not); monthly season of per-game boards; the desk warning when a pool has under 60 days left and word reports for the new games; one SVG sprite for tiles when there are many; the older games' names in the site search checked; the help page's games section.
- [x] D495 (2026-12-25): the খেলাঘর's platform: সেরাদের মঞ্চ at `/khela/board/` (podium, per-game weekly boards, winners' pages `/khela/bijoyi/{token}/`), "আমার খেলা" on the account page (collection, সংগ্রাহক badge, calendar, bests, places, প্রথম দিনের খেলোয়াড়), আজকের বিশেষ + আজকের তিন কাজ + stamp card, taste-aware next game, the games home's search box, chips and compact grid (tested with all 100 ready), site search for every ready game, report control for word/quiz games, the desk line for lists under 60 days, "your row" JSON for cached pages, CLS fixes. Tests: ArcadeStageTest, ArcadeMineTest, ArcadePlatformTest.
- [x] D495 next (build, done in D496: 62 games, five shelves): পাঁচমিশালি is live (eight games export `short()`, all on one shelf so far); play each game's short round to its end by hand once, and give games on other shelves a `short()` so the five differ more. Not built: a monthly season board per game (boards are weekly; the account page only marks the months played). The stage's CLS on a slow connection is 0.067 (the podium's names re-wrap when the hand font arrives).
- [ ] D495 next (owner): (a) should equal league points be decided by time? Today the time is only shown (D330 order kept; changing it changes who gets a title). (b) the weekly result letter is ready and OFF: /desk → নিজে থেকে চলা কাজ → "খেলাঘরের সাপ্তাহিক ফলের চিঠি". (c) reports from the new games wait in /desk → শব্দের অভিযোগ for a person.
- [x] D496 (2026-12-25): the খেলাঘর put together: 99 games ready (98 on a database with too few pieces for কার লেখা?), 100 planned; tiles match the games; পার্বণ কুইজ and মানচিত্র replaced by ঘড়ি মেলাও and রঙের ধারা; পাঁচমিশালি runs 62 real short rounds (cap 75 s, "skip"); বাক্য সাজাও accepts every right word order (302 sentences); `hatpakha:arcade-warm` after each release; hub and board hold still on a slow line (CLS ≤ 0.014 measured); every game page has its own title and description (test).
- [ ] D496 next (owner): (a) and (b) settled in D501 and D502 (বাঘবন্দি replaced; green and yellow allowed in রং চেনো); (c) seven reflex games paint their sky `#0C161E`, a darker navy that is not in the palette: keep, or repaint? (d) ইট সাজাও's Bengali name with its English name "Brick Letters": fine?
- [ ] D496 next (build): the result sheet of each of the 98 games was not re-read one by one in this pass (the short rounds and the first screen of every game were); the shell wishes still open: the report link on পথ rounds, a kinder result line for children's games, scrolling the stage into view on "next stage"; ছবি-ছক's cells are about 30px on a phone (drag-to-fill helps; a zoom would be better); এক অক্ষর বদল is filed as `endless` though it plays as five ladders and a পথ.
- [x] D497 (2026-12-25): the shell after the play-tests: stage first on a phone (stage top 108px at 390 and 360; was 249-440), the site's header and bottom bar step aside on a phone's game page as in the mockup; result sheet wording (first score, "close" only with proof, singular counts, links apart, a lost পথ stage capped at two stars on replay); the digits switch turns the whole page; report link on পথ rounds; `ctx.plural/onDigits/clock/tone/palette/retry`; the testers' marks in `Arcade::FUN`, `hatpakha:arcade-status`, `ARCADE_FUN_GATE` (off); the games home's older dailies inside a screen and a half at 390; সেরাদের মঞ্চ no longer 711px wide at 390; /desk আজকের কাজ, নিজে থেকে চলা কাজ (both খেলাঘর switches OFF, Bengali labels) and শব্দের অভিযোগ opened in a browser with a local admin.
- [x] D497 next (game owners; done in D498, see below): `#0c161e` → `ctx.palette.night` in belun-phatao, dhaker-taal, it-sajao, laphao, okkhor-brishti, saper-khabar, thik-somoye; lokkho-songkhya passes `miss` and `close` instead of its own "খুব কাছে" headline; `ctx.plural` for "N more points/rungs" (anagram-sprint, word-ladder and others); hand-written digits in tips (khoper-onko, dosh-melao, dhape-dhape, chobbish-banao's aria-label); stages taller than a phone screen (pashar-dour, sholo-guti at 360×740; see the build report); five-tries may take `variants: true`.
- [x] D498 (2026-12-25): the খেলাঘর after the rework: tiles of the reworked games say what they are; `Arcade::FUN` keeps the first testers' marks (22 reworked games wait for the blind re-test); "এই শব্দটা যোগ করতে বলুন" in six free-entry word games → /desk শব্দের অভিযোগ; accept lists documented (ENABLE, public domain, server only); `FanWords` removed; বাক্য সাজাও's hand-read sentences in `SentenceOrder`; seven proper names out of `words-bn.php`; the owners' list of D497 closed (palette, `miss`/`close`, digits, redraw, toast over a canvas, kids' sheet language and তুমি voice, sholo-guti at 360); hub's older dailies at 1.43 screens at 360×740; সেরাদের মঞ্চ CLS 0.01. Whole-arcade run: 98/98 open without errors, 88/88 new games show a result sheet, 63/63 short rounds end inside পাঁচমিশালি.
- [ ] D498 next (owner): (a) and (b) settled in D501 and D502; (c) the alphabet's য word "যাদুকর": choose another য word (যন্ত্র?), since জাদুকর begins with জ; (d) read the new Bengali lines ("এই শব্দটা যোগ করতে বলুন", "তালিকায় নেই: শব্দটা যোগ করতে বলা হয়েছে", the children's "খেলো / কীভাবে খেলবে").
- [ ] D498 next (build): write the blind re-testers' marks into `Arcade::FUN`, then set `ARCADE_FUN_GATE=on` in ENV_FILE; কী বদলাল (medium) cuts its start button by 5px at 360×740; the games home at 320×640 still ends its older dailies at 1.8 screens; Anagram Sprint offers the ask link for any wrong order (the desk will see non-words); the 10 older games were opened only, not played, in the scripted run.
- [ ] D497 next (lead): after the reworked games are played again, change their marks in `Arcade::FUN` and set `ARCADE_FUN_GATE=on` in ENV_FILE; 22 games are marked under 4 today (`hatpakha:arcade-status --held`); ঘড়ি মেলাও and রঙের ধারা have no report yet. At 360×740 the older dailies end at 1.7 screens (1.5 at 390×844); a signed-in player's own strip adds about 170px above them.
- [ ] D494 next (owner): set `ARCADE_OPENED=YYYY-MM-DD` in ENV_FILE to the real release day (no spaces, so no quotes needed; it starts the 14-day welcome strip); decide league ties by seconds (PLAN 2 A5 changes D330's rule, not done); read the new Bengali words (hub, result sheet, three games, welcome strip); decide when to turn on the evening reminder.
- [x] D499 (2026-12-25): the games home rebuilt: shelf chips that stay on top, old dailies in two columns, "আপনার খেলা" / "নতুন? এখান থেকে শুরু", one sideways row per shelf, "সব খেলা" last (390 × 844: dailies end 851px, was 1486; first shelf 1734, was 3860; দু'জনে 3076, was 6217; page 7037, was 9637); `/khela/` keeps শব্দ-খেলা with a banner to the home; game faults of blind re-test B put right (অক্ষর বৃষ্টি cannot be played blind, with a bot test; মিল খোঁজো hard; জোড়া মেলাও waits for a tap; ইট সাজাও; ষোলো গুটি levels by simulation and its 320 × 640 fit; গোলকধাঁধা bump; per-level tally said plainly; কী বদলাল button; রং চেনো word in navy).
- [ ] D499 next (owner): the alphabet's য word: choose it (যন্ত্র is what the games use; যাঁতা is another), then in /desk → ছোটদের remove that letter's picture and voice so they are made again with the new word; until then "যাদুকর" stays on /bornomala/ and the tracing sheets.
- [ ] D499 next (build): the home above "সব খেলা" is 4.2 phone screens at 390 and 4.9 at 360 (goal: about 4); the today box (special, mix, three tasks) is the next part to shorten. মিল খোঁজো at 1280 × 800 leaves empty stage under the two pictures. Re-test A's report was not read in this pass (lead).
- [x] D500 (2026-12-25): the blind re-test's marks are in `Arcade::FUN` (19 games at 4, six at 3). শব্দ-শিকল held back (no page); বাক্য সাজাও asks for 362 checked sayings; শব্দ-ছক and পাখা-শব্দ never fine a word and score extra words in full; Odd Word Out's English sets audited again (336 / 393 / 313), no repeats in a run; বেশি না কম never repeats a thing in a run, Neptune's year rounded and cited; small fixes in Letter Fan, টাকা গোনো, ঘড়ি মেলাও, রঙের ধারা. 97 games shown.
- [x] D501, D502 (2026-12-27): বাঘবন্দি removed from the registry; **ভেলাডুবি** (`bhela-dubi`, our own rules: hop to a neighbouring raft, the raft you leave sinks, stuck loses) built in its place on the দু'জনে shelf, levels set by play (beginner wins 65 / 37 / 0 in 100), rules checked over 600 games against a second writing of them; রং চেনো has seven colours with a true green `#3FA34D` and yellow `#F7D038` (this game only, guarded by a test), নীল is the deeper logo blue, each swatch carries an everyday thing of its colour. This closes D496/D498 next (owner) items (a) and (b).
- [ ] D501 next (testers): ভেলাডুবি has no mark yet (`hatpakha:arcade-status --held`): someone other than the developer plays ten games on a phone and the lead writes the mark; a strict gate would keep it back until then. A native reader should pass over its how-to and রং চেনো's new line about the small pictures.
- [ ] D501 next (build): the tally number beside a name in every দু'জনে game does not follow the digits switch until the next game (the shared kit, all nine games); a ভেলাডুবি game lasts 1-2 minutes, not the 3-5 first aimed at (a taller pond does not fit a 360 × 740 screen).
- [x] D503 (2026-12-27, server share of the three UX reviews): a signed-in score with a `detail` is saved again (the rule `scalar` does not exist in Laravel 13: `App\Rules\GameDetail`; a test posts every ready game's own detail, hostile ones get 422; a test walks every validation rule name in `app/`); the welcome is one slim line under an older game (never above it), only for someone who played before the opening day, ধাঁধা and the choice games counted; a guest's older games tick the ছাপের কাজ; the games home's search words and folding (`Arcade::searchText`, `FOLD_JS`) and the site search for "খেলাঘর"; one word per thing (docs/ARCADE.md §14) with a test; shelves "বুদ্ধির খেলা" and "অঙ্কের খেলা"; lines under seven games; the winner's page wording; `hatpakha:arcade-status` warns about the opening day.
- [ ] **D503 RELEASE STEP (owner, on the day the খেলাঘর goes live):** add `ARCADE_OPENED=YYYY-MM-DD` (that day; no spaces, so no quotes) to ENV_FILE, deploy, then run `php artisan hatpakha:arcade-status` on the server: its last lines must NOT say "ARCADE_OPENED is not set". Without it the opening day is the default 2026-12-26: the 14-day welcome line is cut short (or already over) and the first-day badge's line is drawn on the wrong day.
- [ ] D503 next (owner): the proposed renames in docs/ARCADE.md §14 (মিল খোঁজো → অমিল খোঁজো, ইট সাজাও → ইট ভাঙো, বাক্য সাজাও → প্রবাদ সাজাও, গুটি কাটাকাটি, শব্দ-ছক, the menu's "শব্দের খেলা", ধাপে ধাপে); whether the board's page keeps "সেরাদের মঞ্চ" as its heading (the link and the menu say সেরাদের তালিকা).
- [x] D500 next (testers): the five changed games at 3 were played again (re-test C, D506): four are at 4, Odd Word Out stays at 3 and is held. Still the owner's: `ARCADE_FUN_GATE=on` in ENV_FILE (no spaces, no quotes needed) if the gate should also guard games added later.
- [ ] D500 next (build): শব্দ-শিকল as a new game (the player types the next word, the partner answers from the same list) or drop it from the registry; বাক্য সাজাও's longest tier has 33 sayings (more only from a checked list); a native reader should pass over the `loose` list of sayings.
- [x] D504 (2026-12-26): the খেলাঘর's home redrawn after the UX reviews: 97 drawn tiles (`scripts/arcade-tiles.mjs`, `ArcadeTilesTest`), the sign beside today's games from 1024px, the chip row pinned under the site header with faded edges, one page grid for hub, board and winner pages, "এ সপ্তাহে এগিয়ে" redrawn, the খেলুন panel names the shelves, names per the glossary. Measured in a browser at 320 to 1440: no sideways scroll, all 12 chips reachable, guest hub at 390 is 6654px (was 7037), CLS 0.03 at 390 and 0.02 at 1440 for a guest.
- [x] (done in D506) D504 next: the footer's and the phone bar's own lists still say only "আজকের খেলা" (layout files); the English header has no "Games" entry; a member's first screen on a phone is mostly the welcome strip (it also moves the page as it comes: CLS 0.17 at 390 for a member); every game still carries "নতুন" (the registry marks all 89 new games), so the stamp says nothing until that list is cut to the newest few; the old hub rules in arcade.css are unused and can go.
- [x] D505 (2026-12-25): the game page after the UX reviews (shell): result sheet with six tones (coin, ribbon, stars, confetti for a win; calm for a loss; gentle for children), streak / best / place boxes, the day's result kept and shown again, a dark share card with the player's name and a challenge that fails loudly offline, two columns from 1024px, stages fitted to a laptop's height, focus kept through redraws in every game, the Tab trap in three maths games removed, readable faded keys, Five Tries' keyboard in sight at 320×640. Checked in a browser: all 87 new games at 390×844 and 1280×800 (and 320, 360, 768, 1440 wide). Tests: `ArcadeUxShellTest`.
- [x] (done in D506) D503 next (build, at the merge of the three UX-fix branches): add `name` to the `arcade.place` answer (the share card's name on a cached page); renumber D503 if needed; delete the hub rules in arcade.css that the new hub no longer uses; run the full suite on the joined branch.
- [x] D503 next (build, done in D507): move the games' own undo / hint / stop / restart buttons to `ctx.tools` together with the how-to texts that name them. Not done in D506; the games whose labels are not yet the shell's words are listed in docs/ARCADE.md §17 ("The helper buttons").
- [x] D506 (2026-12-25): the খেলাঘর made whole after the three UX-fix branches were joined. Odd Word Out held (97 games ready; 96 where কার লেখা? has too few pieces); "নতুন" only for a game added after the opening day; on a phone the home starts with the tabs, the sign and all eight daily games (welcome and festival lines under them; the cards one fixed height); each tile's drawing written once (home HTML on the same data: 400,879 bytes, was 433,839 before the three branches; gzipped 59.8 KB, was 51.1); the footer, the phone's আরও sheet and the English "Play" door name the খেলাঘর and its shelves, an English game's header has "Games"; `arcade.place` answers `name`; re-test C's fixes (Uranus's year with both NASA figures cited, give-away pairs out of the hard tier, the no-letter drop and the third stars of অক্ষর-বৃষ্টি, six two-order sayings out of বাক্য সাজাও and its third star at 900, শব্দ-ছক and পাখা-শব্দ open for বাড়তি শব্দ after the last list word, their notes off the count); app.css and app.js are the files of before the খেলাঘর, to the byte; the first hub's unused rules left arcade.css (10.6 KB gzipped, was 12.5); a test parses every script written into the arcade's pages (the joined home had a dead "আপনার খেলা" script). Checked in a browser: all 87 shell games at 390×844 and 1280×800 signed in (opened clean, a round ended, the new result sheet, the score post 200 for all 70 games with a board); five games played to their own end by taps as a member and two as a guest; layout shift on the home 0.02 on a phone and 0.02 to 0.04 at 1440 for guest and member. Tests: `ArcadeWholeTest`, `ArcadeUxFixTest`.
- [ ] **D506 RELEASE STEP (owner, the day the খেলাঘর goes live; the same step as D503 above, said once more because "নতুন" now depends on it):** add `ARCADE_OPENED=YYYY-MM-DD` (that day; no spaces, so no quotes needed) to ENV_FILE and deploy; then `php artisan hatpakha:arcade-status` on the server must not say "ARCADE_OPENED is not set". With the default (2026-12-26) the welcome line runs on the wrong days, and a game dated after it would wear "নতুন" from the first day.
- [ ] D506 next (owner's open list): (1) the proposed game renames in docs/ARCADE.md §14 (মিল খোঁজো → অমিল খোঁজো, ইট সাজাও → ইট ভাঙো, বাক্য সাজাও → প্রবাদ সাজাও, গুটি কাটাকাটি → গুটি কাটা, শব্দ-ছক, the menu's "শব্দের খেলা", ধাপে ধাপে → সংখ্যার পথ) and whether the board's page keeps "সেরাদের মঞ্চ" as its sub-heading; (2) the alphabet's য word (D499 next, above): "যাদুকর" still stands on /bornomala/ and the tracing sheets though জাদুকর begins with জ; the games use যন্ত্র; choose the word, then in /desk → ছোটদের remove that letter's picture and voice so they are made again; (3) the sounds have never been heard by a person: every game's sound was only checked to run, so listen once on a phone with the sound on; (4) real phones: everything was checked in a desktop browser at phone sizes, never on a handset (touch, the keyboard over a game, a slow line); (5) a native editor's read of the word lists and of the sayings of বাক্য সাজাও (the `$loose` list of sayings left out, and the 356 that are played).
- [ ] D506 next (build): Odd Word Out needs a new shape before it comes back (a run that ends, a third star that is earned, a hard level that is more than a dozen distinctions); a member who has finished an older daily game and opens it in another browser sees the first question again (the day's state lives in the browser; the score is kept once): show the result there too; "এক শব্দে প্রকাশ" and one or two other daily cards lose the end of their line on a 360px phone.
- [x] D507 (2026-12-25): the খেলাঘর's known issues: a finished daily game shown as finished on another device (older games and the shell's), daily cards' short lines, result words per state, one set of helper buttons (`ctx.tools`, 23 games), nine stages fitted to 320×640, two-part digits switch, level dots, অক্ষরবৃষ্টি's third star (700), the arcade's own 404, sign-in back to the game, ভেলাডুবি as a match of three ponds, the UX re-check's points (one name for the games home, wide grid for older pages, Games in the English phone bar, three tiles redrawn, and smaller ones). Tests: `ArcadeKnownTest`.
- [x] D508 (2026-12-25, owner): 37 games renamed (addresses unchanged; `Arcade::WAS`; the old name finds the game; "(আগে: …)" for 30 days on অক্ষর সাজাও and এক কথায় প্রকাশ), card lines made true, "আজকের তিন" (শব্দপাখা, এক টানে, one by the date) with ticks and the league's rule, "হঠাৎ খেলা". Tests: `ArcadeRenameTest`.
- [ ] D507/D508 next (owner): (1) the menu's shelf name "শব্দের খেলা" beside the game "অক্ষর সাজাও": fine as it is? (2) the review's other name ideas not taken: কে আগে? → সংখ্যার লড়াই, সাপের খিদে; (3) English game pages carry no Bengali hint line (the cards on Bengali pages do): say if the page should too; (4) e-mails and notices already sent keep the old names; titles won before the renames keep the name they were given; (5) a native reader for the new card lines and "হঠাৎ খেলা", "আজকের সব খেলা".
- [x] D509 (2026-12-26, owner: "fix everything and check all in browser"): all 207 game-levels end above the fold at 320×640, 360×740, 390×844 and 1280×720 (measured in a browser); English game pages carry the card's Bengali line; the kept result sheet and the failed-save line corrected; ভেলাডুবি: mark 4 recorded, running match kept, "নতুন দান" asks, pips and a labelled tally, no level tabs in দু'জনে mode, সহজ and কঠিন retuned (65% / 22% by simulation); two how-to lines and the weekly quiz's kept card corrected. docs/ARCADE.md §19.
- [ ] D509 next (owner or a tester): real phones; a native reader for the new lines; targets still under 40px at 320 wide (list in docs/ARCADE.md §19) are as they were.
- [x] D510 (2026-12-26): a refused score (422) is said on the result sheet: a round left open too long in its own words, any other refusal in one neutral line; a score sent twice stays silent. Not seen in a browser (covered by a test of the server's answer and the script's lines).
- [ ] D507 next (build): the hub above "সব খেলা" is still long on a phone (D499 next).
- [x] D511 (2026-12-26, owner: "make those mandatory", "everywhere the box shows"): the e-mail box before a print or download has no "No thanks"; the press goes on only after an address is taken (or when the form fails through our fault); words in English and Bengali; "no sign-up"-type promises removed from every page with the box, the pins redrawn, the terms page, /llms.txt and the privacy row updated; /desk keeps the old "passed" total under a new label. Seen in a browser at 390 and 1280 (calendar, invitation card, a বাংলা শিখি PDF link).
- [ ] D511 next (owner): (1) read the new words (list in the report), a native reader for the Bengali lines; (2) pins already saved on Pinterest and posts already sent still say "no sign-up"; (3) the English versions of the Bengali tools (`/bangla-handwriting-sheet/en/` and the like) print without the box: say if they should ask too; (4) the privacy policy's date line still reads 9 December 2026; (5) watch prints per page in /desk against the weeks before: a needed address may lower them.
- [x] D512 (2026-12-26, owner: "Build all the desk fixes and features and new menu as proposed"): the desk's new menu (seven groups, renames, folded groups that open themselves), "সংরক্ষণ" on every form, "এবার নয়", honest AI-off buttons, no dead ends for an editor, the letter's send confirmation (list, count, test, the e-mail), questions before a role, a publish or an unpublish by the status drop-down and the adda switches, messages after one-click actions with the menu's numbers following, alarms at the top of আজকের কাজ with "back up now", "stuck jobs" and a 2-step reset, খেলাঘর and growth numbers, the স্পনসর ও আয় record, ডেস্ক সহায়িকা, phone lists, visible keyboard focus. Seen in a browser at 1440 and 390 as admin (Bengali and English) and as editor: every menu address opens with no script error.
- [x] D513 (2026-12-26): Carbon 3.17.0 for two security advisories that stopped CI; no code change.
- [x] D514 (2026-12-26, owner: Search Console "Image Metadata" report): the coloring pictures' image data names its licence page (`license`, `acquireLicensePage` → /about-these-printables/).
- [ ] D512 RELEASE STEP: the release runs one new migration (`sponsors`, a new empty table; nothing existing is changed).
- [ ] D512 next (owner decides): (1) what an editor may edit: site pages, reading every sent letter, the marketing switches; (2) the "প্রধান সম্পাদক" role, which today can do exactly what an editor can; (3) a native reader for the new Bengali lines (the guide, the alarms, the questions).
- [x] D512 next (done in D515): lists still wider than a phone (পাঠকের কলম, লেখকদের প্রশ্ন, লেখক, সংখ্যা and others scroll inside their box); the decision buttons of a piece are only at the top of its long page; মার্কেটিং still opens with set-up before the posts; "অডিট" and "স্তর" columns stay on the waiting tab; no CSV beyond the printables list; the two month-end AI cost estimates; a real backup made from the desk and a real retry on MySQL were tested only on SQLite (the backup button there says it cannot run).
- [x] D515 (2026-12-26, owner: "Fix the thirteen lists for phone and the skipped polish items"): no desk list is wider than a phone (120 pages, both languages, every tab); marketing page reordered; real switches and the list of switches kept elsewhere; decision buttons under the text; planner "+ আরও"; one AI estimate; one button order in questions; CSV files for the weekly report, লেখার হিসাব and the magazine's letter list (admin, logged); four new reader counts; plain sentence before server words (`Tech::fold`); tests in `DeskRoundTwoTest`.
- [ ] D515 next (owner decides): the offered publishing slot may be the same afternoon (at least an hour ahead): keep, or always the next morning?
- [ ] D515 next (not built): Bengali digits inside the date-time picker of "মনোনীত" (Filament's own widget; would need our own picker).
- [ ] D512 next (build, not done): lists still wider than a phone (পাঠকের কলম, লেখকদের প্রশ্ন, লেখক, সংখ্যা and others scroll inside their box); the decision buttons of a piece are only at the top of its long page; মার্কেটিং still opens with set-up before the posts; "অডিট" and "স্তর" columns stay on the waiting tab; no CSV beyond the printables list; the two month-end AI cost estimates; a real backup made from the desk and a real retry on MySQL were tested only on SQLite (the backup button there says it cannot run).
- [x] D520 (2026-12-26): every share from the site ends with `#hatpakha #hatpakhamagazine` and up to three fitting tags, decided in one place (`App\Support\ShareTags`; scripts ask `window.hpTag`); the site's own social posts always carry the two tags. `ShareTagsTest` (unit and feature).
- [x] D521 (2026-12-26, owner: "build step 2 for the PDF visitors from Google"): a বাংলা শিখি PDF opened from outside the site goes to its page, where the e-mail box hands it over; seen in a browser at 390 and 1280 on a local copy.
- [ ] D521 next: watch Search Console for the PDF addresses over the next weeks (they will move to the pages or drop); the desk's download counter now counts handed-over downloads only.
- [x] D522 (2026-12-26): every print and download output carries `hatpakha.com`: one shared print line in the site layout (`<x-print-credit />`), the address in the margin of every sheet of the multi-sheet print documents (`.hp-credit-pages`), the teacher's answer sheet, the application letter and the coloring SVG file. `PrintLabelTest` (examples of every kind, and two guards). The saved বাংলা শিখি PDFs pick it up at the next deploy. Left for the owner: the writer's certificate prints three identical sheets in Chrome (found, not changed here); a coloring SVG saved with "Save image as" has no line.
- [x] D523 (2026-12-27): issues, the owner's five points. The cover lines, plan panel, preview, print and e-book follow the pieces an issue holds now (`IssuePlanner::chosen`, `IssueCover::of`); "নতুন সম্পাদকীয় খসড়া" on the issue's page drafts a new editorial from them on a click (never published by itself; a live editorial is never touched); "যোগ করুন" searches all pieces that are in no issue, desk pieces too; one house page "হাতপাখায় আরও যা আছে" in every issue (site, magazine, print, e-book); the logo with ™ on covers of issues not yet out (`issues.cover_logo`; published covers unchanged). `IssueChangesTest`.
- [ ] D523 next: the store listing text saved on an issue (`book_description`) is not refreshed by a swap; a printed issue that was exactly 48 pages now shows one page over.
- [x] D524 (2026-12-27): the issue's e-book names its publisher, Hatpakha Publications (EPUB data and title page, the store listing pack, the book view; the magazine's imprint while the desk field is empty).
- [x] D525 (2026-12-27): /republic-day-drawing/ teaches five drawings step by step on the page, with picture files for image search; /tables-2-to-20/ has the whole chart, a trick for each hard table and a ten-question test.
- [x] D526 (2026-12-27): shelves and answers on /category/short-stories/ and the story topics; the season line for US visitors on calendars, printables and study pages.
- [x] D527 (2026-12-27): 98 printable pages show their sheets as pictures (425 of them), named in the image sitemap; the packs have a print button for each sheet.
- [x] D528 (2026-12-27): Pinterest check in /desk → মার্কেটিং: Buffer's answer on each pin, with the reason for a failure.
- [ ] D528 next (owner): after the release press "এখনই পরীক্ষা করুন" and act on what it says; the reason the two boards are empty is not known until then.
- [x] D529 (2026-12-27): বাংলা শিখি downloads counted without programs; the old number is shown apart in /desk → পাঠক কী বলছেন.
- [x] D530 (2026-12-27): the issue's EPUB without WebP pictures (Google Play Books); a third print file with cover and inside together.
- [x] D533 (2026-12-28): PDFs and e-books say "Online ISSN".
- [ ] Owner (D533): keep or remove the barcode on the printed cover; apply for a print ISSN.
- [x] D532 (2026-12-28): pins go to our boards by number when Buffer's list leaves one out; the message says which boards Buffer sees.
- [ ] After release (D532): send one printable pin from /desk → মার্কেটিং and see it on the board.
- [x] D531 (2026-12-28): the magazine's cover in Send2Print's size; a print file for every certificate; the public certificate prints on one sheet.
- [ ] Owner (D531): register at Send2Print, order one sample magazine and one certificate, ask them the open questions, before any API work.
- [ ] D526 next: pages at position 7 to 10 with many views (/janun/learn-bengali/words/months/, decimal-to-acre, /bangla-application-letter/); US pages need links from outside (Pinterest, teachers' sites) more than new pages. Compare a new Search Console export after two to three weeks.
