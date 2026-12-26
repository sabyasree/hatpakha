# The খেলাঘর (arcade): how to add a game (D494)

The arcade is the games home at `/khela/aaj/` plus one page per game at `/khela/{slug}/`. The plan is exactly
**100 tiles** (`Arcade::PLANNED`): the 10 older games (kind `classic`, on their own pages and addresses, untouched)
and 90 new ones. A new game is **one JS file + one detail file**; its registry line is already in
`App\Support\Arcade::NEW`. Pages count only the games that are **ready**: a planned game has no page (404), no tile,
no sitemap line.

Three finished games to copy from: `lokkho-songkhya` (daily, server-made puzzle, levels, পথ of stages),
`pakha-shobdo` (daily, real word list kept on the server), `aam-kuro` (endless, canvas, loop).

**The home's order (D499):** hero, the chip row (`Arcade::HUB`, sticky), the old dailies (two columns, old names),
"আপনার খেলা" or "নতুন? এখান থেকে শুরু" (`Arcade::STARTERS`), today's box, one sideways row per shelf
(`Arcade::hubShelves()`), then "সব খেলা" with the search. `/khela/` is still শব্দ-খেলা, with a banner to the home.
A new shelf needs a line in `Arcade::HUB`; `ArcadeHubTest` checks the order.

## 1. What you write

| File | What |
|---|---|
| `resources/js/arcade/games/{slug}.js` | the play; calls `hpArcade.mount('{slug}', { … })` |
| `database/arcade/{slug}.php` | the detail file: texts, score rule, levels, data; returns an array |
| `app/Arcade/{Name}.php` (only if needed) | a server-side generator or word source, with a PHP test |

Nothing else: no route, no Blade, no controller, no migration, no CSS file, no npm or Composer package.
Run `npm run build && node scripts/arcade-size.mjs && php artisan test --filter=Arcade`.

### The registry line (already there; change only with the lead)
`slug => [bn, en, group, lang, kind, tier, kids, pitch, pitch_en, colour, tile, minutes]`
- `group`: word, english, math, logic, memory, quiz, reflex, kids, duo. `lang`: bn | en | both.
- `kind`: `daily` (one puzzle a day per level, the same for everyone, feeds the league), `endless` (a run; best score),
  `versus` (two players or the computer; no board, no league).
- `tier` free | member is provisional and **shows nothing** while `config('arcade.locks')` is false.
- `kids`: no board, no ads, no league, easy only. `colour`: a key of `Arcade::COLOURS` (logo palette).
- Pitches must stay true at every level (do not name a count that a level changes).

### The detail file
```php
return [
    'ready' => true,            // the page exists; set only after the play-test (below)
    'fun' => null,              // the play-tester's mark lives in the registry (`Arcade::FUN`), which stands over this
    'since' => '2026-12-25',    // "নতুন" for 30 days
    'how' => ['…', '…'],        // কীভাবে খেলবেন: real steps, in the page's language
    'levels' => ['sohoj' => 'what is different at this level', 'majhari' => '…', 'kothin' => '…'],
    'qa' => [['প্রশ্ন', 'উত্তর'], …],          // also the FAQ structured data: true answers only
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 400, 'min_secs' => 5, 'per_sec' => 6, 'base' => 20],
    'pool' => fn (string $level) => 2072,    // how many different days/items this level has ('generated' for seeded puzzles)
    'pool_kind' => 'word',                   // word | riddle | fact | item: what the ledger shares across games
    'data' => fn (string $day, string $level) => […],   // today's puzzle only (JSON, small)
    'stages' => fn (string $level) => […],              // optional: the পথ, made on the server (60 or more a level)
    'path' => 60,                                       // or: a পথ the JS makes from ctx.rng(), this many stages a level
    'close' => 10,                                      // optional: a lost round within this of the goal may be called "close" (see finish)
];
```
- **Score rule = the server's plausibility check.** A score above `max`, or above `base + per_sec × seconds played`,
  or sent sooner than `min_secs`, is refused. `dir` `low` means a smaller score is better (time, moves).
- **`levels`**: a game with no levels leaves it out. Each level must say, in a sentence a player can read, what
  changes (grid size, numbers, time, hints); a test checks the note exists. Kids' games: `sohoj` only.
- **Real content only.** Words come from the site's own lists (`Akshorjal::dictionary()`, `WordGame`), facts from
  the site's own checked pages. Never invent a word, a proverb or a fact, never ship a whole list to the browser
  (at most today's slice; nothing over 30 KB gzipped).

## 2. The JS contract

```js
hpArcade.mount('my-game', {
    replay: false,              // optional: hide "আবার খেলুন" (a daily with nothing to practise)
    variants: true,             // optional: a lost stage of the পথ is dealt differently on a replay (ctx.retry, ctx.rng)
    init(stage, ctx) {          // draw into `stage` (an empty element); called for every new round
        ctx.css(`.mg-board { … }`);              // the game's own styles, once; prefix classes with the game's letters
        stage.append(ctx.el('div', { class: 'mg-board' }, […]));
        // at the player's first move: ctx.start(); as they score: ctx.score(n); at the end: ctx.finish({…})
        return { redraw() {}, destroy() {} };    // both optional (redraw: the digits switch was used; or ctx.onDigits)
    },
    short(stage, ctx) {}        // optional: a 45-60 second round for পাঁচমিশালি (mix mode); same ctx; opt in by exporting it
});
```
The shell owns everything around the play: the level switch, the score in the bar, sound and digits switches, the
start card, the result sheet, bests, the streak line, sharing, the board, reminders, ads, the next game. A game never
draws those and never talks to the server.

### `ctx`
| | |
|---|---|
| `slug, lang, kids, kind, level, day, dayLabel, reduced` | what is being played; `reduced` = the player asked for less motion |
| `mode, stage` | `daily` \| `path` \| `short`; the stage number in the পথ (else 0) |
| `retry` | how often this stage of the পথ was lost in the last day (0 on a first go). With `variants: true` beside `init`, `ctx.rng()` deals differently each time; a game with server `stages` picks its own variant from `ctx.retry`. Without `variants` the shell gives a replay of a lost stage two stars at most |
| `data` | today's puzzle for this level (detail file `data`), or the stage's (`stages`) |
| `shared` | the game's own day data by level (`{ level: data }`), also on a পথ stage, where `data` is the stage's (D496) |
| `test` | `true` only when a test page set `window.hpArcadeTest` before the shell: hang a debug handle on it (`if (ctx.test) cv.hp = S;`), never unguarded (a test checks) |
| `rng(seed?)` | seeded chance: `.next()`, `.int(n)`, `.pick(list)`, `.shuffle(list)`. Without a seed: the day's (or the stage's) seed, the same for everyone |
| `random()` | unseeded chance for an endless run |
| `t(bn, en)`, `digits(n)` | the page's language; Bengali or Latin digits as the player chose |
| `plural(n, one, many?)` | a count with its word: `ctx.plural(1, 'point')` → "1 point", `ctx.plural(2, 'point')` → "2 points", `ctx.plural(3, 'try')` → "3 tries"; a Bengali word is left as it is. Never write `n + ' points'` |
| `onDigits(fn)` | the digits switch was used: `fn(bengali)` is called, draw your numbers again (the same as returning `redraw()`) |
| `palette` | the logo palette as hex for a canvas: `navy night sky skyLight skyDeep skyTint red redDeep redDark pink peach peachLight peachDeep paper ink2 rule white`. No other colour on a stage |
| `clusters(word)` | a Bengali word as its letters-with-signs (never split by code point) |
| `el(tag, attrs, children)`, `css(text)` | DOM helper (`text`, `class`, `onclick`, any attribute); the game's style, **added once per game** (the first call wins: put what differs by level in inline CSS variables, not in a second `ctx.css`) |
| `on(target, type, fn)`, `keys(map)`, `drag(el, move, end)` | listeners that are removed with the round |
| `loop(tick)`, `timer(secs, tick, end)`, `later(fn, ms)`, `elapsed()` | frame loop (stops when hidden or finished), countdown, timeout: all cleared with the round |
| `clock(tick)` | a clock that counts up: `tick(secs)` every second → `{ stop(), secs() }` |
| `start()`, `score(n)`, `finish(result)` | the round's clock, the score in the bar, the end |
| `best()`, `played()`, `store.get/set` | best at this level; today's finished daily result here; the game's own small notes |
| `bag(name, count)` | a shuffled bag for endless games: `const next = ctx.bag('words', 300)` → an index; no item twice until the bag is empty, the last 20 cannot open the new bag |
| `milestones([50, 100, 250])` | returns `hit(score)`: a short cheer as each mark is passed |
| `near(text)`, `toast(text, kind, where?)` | a near-miss or a note over the stage (`where` `'bottom'`: at the foot, for a game whose top row must stay readable). **Only what is true** ("আর ২ পয়েন্ট!" when it is 2). `ctx.near(2, { within: 5, unit: ['পয়েন্ট', 'point'] })` writes the line itself and says nothing when the number is over `within` |
| `announce(text)`, `haptic(ms)`, `sound(name)`, `tone(hz, secs)` | screen-reader line; a buzz; `tap good bad win tick`; a note of the game's own pitch (all silent until the player's switch is on) |
| `adBreak()`, `reward()` | ad hooks. Both resolve `false` today (config off); call `adBreak()` only between rounds |
| `redraw(fn)` | D503: run a redraw and keep the keyboard's focus. **The shell does this for every stage anyway** (a watcher: when the focused control is removed, hidden or switched off, focus goes to the control with the same `data-key`/label, else the one at the same place in the same box, else it waits on the stage until controls come back). Call it only to say so in the code |
| `tools({ undo, hint, restart, stop })`, `word(name)` | D503: the shared row of helper buttons with the one wording (undo "এক চাল পিছোন", hint "ইশারা", restart "গোড়া থেকে", stop "এখানেই থামি", start "শুরু"): `const bar = ctx.tools({ undo: back, stop: end }); stage.append(bar.el); bar.set('undo', { disabled: true })`. `ctx.word('undo')` is the word alone, for a game with its own button |

### `ctx.finish({ score, won, quality, stars, detail, title, text, share, miss, close })`
- `score`: the number for the board. `won`: did they complete it. `quality` 0-1: how well (league points).
- `stars` 0-3 (optional; default: finished 1, quality ≥ .75 → 2, perfect → 3). Say in `how` what earns each.
- `title`, `text`: the result sheet's headline and one true line. `share`: a spoiler-free line for the share text.
- `detail`: small JSON kept with the score (moves, steps). Never the answer.
- `miss`, `close`: on a lost round, how far from the goal it ended and how near counts as close (`close` may also sit in
  the detail file). Only then does the sheet say "খুব কাছে গিয়েছিলেন" and "লক্ষ্য থেকে মাত্র N দূরে"; a `title` that
  claims closeness (কাছে, "so close", "almost"…) without that proof is replaced by the plain "এবার হল না".
- The sheet's own lines: a first score says "প্রথম বার খেললেন: এটাই এখন আপনার সেরা" (never "beat your best of 0");
- The sheet's own lines: a first score says "প্রথম বার: এটাই এখন সেরা" in its "আপনার সেরা" box (never "beat your best of 0");
  counts are singular at one ("1 point"); a children's game says "তোমার".

### Building blocks (in `resources/css/arcade.css`)
`.hp-arc-k` (a key/tile, 44px or more; `.is-red`, `.is-soft`, `.is-on`), `.hp-arc-row`, `.hp-arc-msg`, `.hp-arc-big`,
animations `hp-arc-pop`, `hp-arc-shake`, `hp-arc-rise` (switched off under reduced motion).
**Look (owner, D494): sky pages, dark games.** The stage and the result sheet are navy; the hub, lists and boards
are sky/paper. On the stage write for a dark ground: light text, tiles with their own ground and navy text.
Logo palette only (`var(--color-…)`), white text only on red or navy.

## 3. Levels, the league and boards
- Levels: `sohoj` সহজ, `majhari` মাঝারি, `kothin` কঠিন (`Arcade::LEVELS`), one segmented control; a daily game has
  one puzzle per level per day; the level chosen is remembered. The sheet suggests moving up after 3 wins in a row
  and down after 2 fails.
- **League (the points behind সেরাদের তালিকা), unchanged for players:** best three games a day, 300 at most, titles and messages as before.
  A new **daily** game gives points on the same scale as the older ones, by number of levels (`Arcade::LEAGUE`):
  one level 100; two 40/60; three 20/30/50, each times `quality`, at most 100 a day per game. Endless and versus
  games, kids' games and পথ stages never give league points.
- **Per-game weekly board** for every game with a board (the older ones too, from their own scores): the day's
  results weighted by level (1, 1.5, 2.5), then seconds. Signed-in players who did not hide themselves; a guest's
  best stays in their browser. No message is sent for a per-game place.

## 4. No repeats (`App\Support\ArcadeDeal`)
- Daily content is dealt through the ledger: `ArcadeDeal::daily($slug, $level, $day, $kind, $pool, $n)` gives items
  not used by **any** game of that `kind` in the last 180 days; generated puzzles go through
  `ArcadeDeal::puzzle($slug, $level, $day, fn (int $seed) => [$puzzle, $signature])`, which refuses a signature
  seen in the last 365 days. The scheduler deals the day just after midnight (`ArcadeDeal::nightly()`).
- Pool-size rule (tested): a daily level needs 365 days of content, an endless level 300 items.
  `ArcadeDeal::daysLeft()` is what the desk warning (under 60 days) will read.
- Endless games use `ctx.bag()`.

## 5. Never boring (PLAN 3)
- **পথ (stages):** a puzzle game offers 60 or more numbered stages per level besides the daily one, with 1-3 stars
  each, kept in the browser (`stages` or `path` in the detail file). The shell draws the map,
  "পরের ধাপ", and the star count.
- **Mastery ring** on the tile: the share of the game's stars (or, without a পথ, best stars and plays).
- **A visible curve:** an endless game must bring something new as it goes on (say it in `how`), and cheer at
  marks with `ctx.milestones()`. A round should end with the player wanting one more: short, with a true near-miss.
- **Looks:** share-card looks open with stars (free). **A break:** after 20 minutes the sheet says "একটু বিরতি?" once.
- No fake scarcity, no invented player counts, no dark patterns; kids' games have none of the above pulls.
- **Play-test gate:** `ready` goes true only when someone other than the author has played ten rounds on a phone
  and marked `fun` 4 or 5 (`Arcade::FUN_MIN`).

### The day's extras (D495, `App\Support\ArcadeDaily`)
- **আজকের বিশেষ**: one ready game a day by date rotation (never a children's or two-player game). Its page gets
  `cfg.special`; the shell doubles the stars gained that day. Nothing for a game to do.
- **ছাপের কাজ** (the three tasks; called "আজকের তিন কাজ" until D503) and the stamp card: the shell writes what was finished today in this browser (`hp.arc` → `log`)
  and which shelves the player finishes (`taste`); the games home ticks the tasks from that. Children's games are
  never written there.
- **পাঁচমিশালি** (`/khela/panchmishali/`): opt in by exporting `short(stage, ctx)` beside `init`. A short round lasts
  45-60 seconds, uses the same `ctx` (`ctx.mode === 'short'`, `ctx.data` is the day's data of the game's easiest
  level, `ctx.rng()` is seeded for the day) and **must end with `ctx.finish({ score })` where score is 0 to 100**.
  The mix shows by itself once five ready games export it.
  D496: the shell calls a game with itself as `this` (so `short(stage, ctx) { return this.init(stage, ctx); }` works);
  a daily puzzle that has `stages` is given one of its stages in the mix, never the day's own puzzle; a game whose
  short round would still show the day's answers says `'short' => false` in its detail file (age-pore, kar-lekha).
  A round that has not ended 75 seconds after its first move is ended with 0 (a warning at 65), and "এই দানটা ছাড়ুন"
  under the stage leaves a round at any time. Every short round was played in a browser by a script (62 games).
- **Report a word or question**: games on the word, English and quiz shelves get the control under the result by
  themselves (`cfg.report`); reports wait in /desk → শব্দের অভিযোগ.
- **The desk's warning**: a daily game that deals from a list names its size in the detail file,
  `'pool' => fn (string $level) => <how many items>` (and `'per_day' => n` if it deals more than one a day);
  `ArcadeDeal::low()` then tells /desk when under 60 days are left.

## 6. Speed (PLAN 5; `scripts/arcade-size.mjs` fails CI over budget)
| | gzipped |
|---|---|
| a game's file | 15 KB (25 KB for a board game with a computer opponent) |
| the shell | 20 KB · arcade stylesheet 20 KB · other shell parts 10 KB each |
| `app.css` / `app.js` | no arcade code at all (test: `ArcadeTest`, against the recorded pre-arcade sizes) |

- `php artisan hatpakha:arcade-warm` makes every game's stage list and the day's data ahead (after each release and
  in the nightly run), so no visitor waits for a generator. A day's data is cached under the detail file's own time.
- First interaction within a second: draw the board in `init`, never wait for a font, an image or the server.
- No images and no new fonts: draw with CSS, inline SVG or canvas. Animate `transform` and `opacity` only.
- Use `ctx.loop`/`ctx.timer`/`ctx.on` (never bare `requestAnimationFrame`, `setInterval`, `addEventListener`), so
  everything stops when the round ends or the tab is hidden.
- A guest's page is the same for everyone (it is cached): anything personal comes from `localStorage`.

## 7. Everyone can play
Touch targets 44px or more; works at 320px wide and with a keyboard (`ctx.keys`); every control has a name
(`aria-label`); state is never colour alone; `ctx.announce` for what a sighted player sees happen; respect
`ctx.reduced`; text in the page's language via `ctx.t`.

## 8. Checklist before `ready`
1. Detail file complete (`how`, `levels`, `qa`, `score`, `pool`); `php artisan test --filter=Arcade` green.
2. Played to the end at 390×844, 320 wide and 1280 wide; no console errors; result sheet, share card, practice round.
3. Score ceiling tried: an honest best run passes, an impossible one is refused.
4. `node scripts/arcade-size.mjs` within budget.
5. Play-tester's `fun` mark is 4 or 5.

## 9. What changed at integration (D496)
- **The count is the ready count.** 100 tiles are planned (`Arcade::PLANNED`); every number a visitor sees comes from
  `count(Arcade::ready())`. Today (D506): 97 with enough published pieces for কার লেখা?, 96 without (শব্দ-শিকল and
  Odd Word Out are held back). বাঘবন্দি is no longer in the registry (D501, section 13): ভেলাডুবি has its place.
- **পার্বণ কুইজ and মানচিত্র are gone** (their facts could not be vouched for). In their place, two games that need
  no outside fact: **ঘড়ি মেলাও** (`ghori-melao`, math: read a clock, set its hands) and **রঙের ধারা**
  (`ronger-dhara`, logic: which tile carries the pattern on). Both are generated and checked by brute force in
  `ArcadeNewTest`.
- **বাক্য সাজাও never marks a correct order wrong.** `App\Arcade\SentenceOrder` reads a sentence as its parts; the
  parts before the closing one may stand in any order. A sentence the rule cannot serve (a question, two clauses, a
  joining word, something after the verb) is left out: 301 of the 403 are played. A new sentence in
  `sentences-bn.php` is picked up by itself; if the rules read it wrongly, put its parts (or `null`) in
  `SentenceOrder::OVERRIDES` (D498: the 91 sentences read by hand are there too, not in the detail file).
  **D500: the game no longer plays these sentences** (see section 12); the class and the list stay, tested, unused.
- **কার লেখা?** leaves out a writer who switched off being tagged (`authors.social_tag_opt_out`, D401): the only
  switch a writer has. First Lines and the weekly quiz have no such rule; featured comments use the reader's own
  `comments.feature_opt_out`.
- **Five Tries** still sends its 8,467 accepted guesses packed in the page: checking a guess on the server would
  need a request per guess (slow on a phone line, and the game would stop offline). Left as it is.
- **Cells under 44px at 390px**: ছবি-ছক (9 columns and the clues), উল্টে দখল (8×8, 41px), গুটি কাটাকাটি (43px). A
  grid of that many cells cannot give 44px on a phone; ছবি-ছক has drag-to-fill and a fill/cross switch, ঘর দখল picks
  the nearest line to a tap.
- **Not palette colours**: none since D498. The seven reflex games that painted `#0C161E` behind their canvas now
  use `ctx.palette.night`.


## 10. After the play-tests (D497): the phone screen, the digits switch, the gate
- **Stage first on a phone.** A game page starts with one slim bar (back to the খেলাঘর, the name, the score or the
  best, ১২৩/123, sound) and one row (level | আজ · পথ ★); the stage begins within 110px of the top at 390 and 360 wide
  (56px for a game with no levels and no পথ). The site's header steps aside on a phone (a style in the page's head);
  the phone's bottom bar steps aside while a round is on the screen (`html[data-playing]`, set by the shell's
  `navAside()`) and returns with the result, on the map of the পথ and when the page is scrolled past the stage. How to
  play, the board, questions and the next games are under the stage. **A game's own stage must fit under that:**
  at most 736px tall at 390×844 and 632px at 360×740, controls included (measured for every game in the build report).
- **The digits switch turns everything at once.** The shell writes its own parts again (the best, the score, the map of
  the পথ), then turns every digit in the page's text in place (how to play, the board, the result sheet), but for names
  (`data-arc-keep`) and the stage. On the stage the game draws its own numbers: return `redraw()` from `init`, or call
  `ctx.onDigits(fn)`; while nobody has moved the round is simply begun again. A number written by hand in a game
  ("১ থেকে 4") will not follow: always `ctx.digits()`. Other scripts can listen for `hp-arcade:digits` on `document`
  (`event.detail.bengali`).
- **A lost stage is not a free three stars.** A stage of the পথ lost in the last day and played again gets two stars at
  most, and the sheet says why; a game that says `variants: true` gets a different deal instead (`ctx.retry`).
- **Dark grounds are palette colours.** `.hp-arc-night` (#12304A) and `.hp-arc-deep` (#13212C) for an element,
  `ctx.palette.night` / `ctx.palette.navy` for a canvas. `ArcadeShellTest::OFF_PALETTE` is empty since
  D498: every colour in a game file is a palette colour, and the list must stay empty.
- **Small helpers:** `ctx.plural`, `ctx.clock`, `ctx.tone`, `ctx.toast(…, 'bottom')`, `.hp-arc-k.is-tight` (a key 36px
  wide, only where a row of six would overflow at 320). `hp-arc-pop` and `hp-arc-shake` animate `transform`: do not put
  them on an element that is itself placed with `transform`. The sheet's number carries `data-score` (the count-up
  shows a smaller number for a moment). After "আবার খেলুন" or "পরের ধাপ" the stage is scrolled back to the top.
- **The play-test gate.** The testers' marks are in `Arcade::FUN` (the lead's record; it stands over a detail file's
  `fun`). `php artisan hatpakha:arcade-status` prints every new game: built, shown, mark, gate (ok / under / no mark),
  levels, kind, script size, days of content left (`--held`: only the weak or unmarked; `--json`). The switch is
  `ARCADE_FUN_GATE` in ENV_FILE (`config('arcade.fun_gate')`): `off` (now) shows every built game; `on` keeps back a
  game marked under `Arcade::FUN_MIN` (no page, no tile, no sitemap line, like a planned game); `strict` also keeps
  back a game with no mark yet. Turn it on only when the reworked games have their new marks.


## 11. After the rework (D498): accept lists, asking for a word, the lead's record
- **Two lists per free-entry word game: what it may ask for, and what it accepts.** A player who makes a real word is
  not told "not a word" because a list was short.
  - Bengali: `database/content/arcade/accept-bn.php` gives `target` (what a puzzle may ask for: common dictionary
    words, never a verb ending), `accept` (every word that counts) and `verbs` (accepted, never asked for). Source:
    the repo's own checked lists (`words-bn.php`, the word-game and spelling lists, synonyms, antonyms, rhymes,
    conjunct examples, the Bengali side of `bn-en-pairs.php`) plus two hand-written lists in the file itself, and verb
    forms made by rule from stems written there. Nothing is copied from a dictionary or another site, so there is no
    outside licence. No personal or place names, nothing rude.
  - English: `database/content/arcade/english/accept-en.txt`, one word a line, about 104,000 words: the
    **public-domain ENABLE word list** with rude words taken out. The file stays on the server: a detail file reads
    it and sends a page only the words its game needs that day (Five Tries: the five-letter words; Letter Fan: the
    words its seven letters can make; Anagram Sprint: twins of a deal; Word Chain: its accept set). It is never
    offered for download and is not in the build.
  - `words-bn.php` holds no proper names (seven were removed in D498) and no inflected forms.
- **"এই শব্দটা যোগ করতে বলুন" / "Ask us to add this word".** When a free-entry game refuses a word it calls
  `ctx.refused(word)`; the shell puts one small link under the stage, and a touch sends the word to the desk's
  শব্দের অভিযোগ list (`POST /khela/arcade/report` with `reason: 'add'`; the same table, sender hash and throttle as
  a word report, guests included). `App\Support\WordReports::ASK_GAMES` names the games that may ask (pakha-shobdo,
  shobdo-chhok, letter-fan, word-chain, five-tries, anagram-sprint); `askable()` lets through one plain word in the
  game's own script only. The link goes away when the next round begins. A game whose words are
  picked from tiles does not offer it. A person at the desk decides; nothing is added by itself.
- **`per_day`** in a detail file's pool says how many items a day's deal uses up (pakha-shobdo: 2); the desk's
  days-left line divides by it.
- **The shell:** a toast with no place given sits above the stage (`.hp-arc-toast.is-over`) when the stage begins
  with a canvas, so it does not cover the game's own top line. A children's game whose grown-up chose English
  instructions (`kv.en`) gets the shell's lines on the result sheet in English with Latin digits; children's pages
  speak in the তুমি voice ("খেলো", "কীভাবে খেলবে", "আবার খেলো"). An English unit of several words is singular at one
  ("1 pair first time"). On a test page (`window.hpArcadeTest`) the running round is at `window.hpArcadeLive`.
- **The day's data is cached under the newest content file.** `ArcadeController::data` keys the day's deal by the
  newest change time among `database/content/arcade/` and the game's detail file, so a change to a shared list
  (pictures, words) is not served stale to a game whose own file did not change.
- **`Arcade::FUN` is the testers' record, not the developers'.** The 22 reworked games keep their first tester's mark
  until the blind re-test reports; a developer's estimate is never written there. `App\Arcade\FanWords` is gone
  (nothing used it).
- **Whole-arcade run (2026-12-25, 390×844, headless Chromium, a random-touch bot on a fake clock):** 98 of 98 pages
  opened with no console or page error; of the 88 new games 64 reached the result sheet by the bot's play alone and
  24 through the test handle (puzzles a random hand cannot finish); 88 of 88 showed a result sheet. All 63 `short()`
  rounds were played inside পাঁচমিশালি to their end, none by the 75-second cap. The stage of every game at every
  level fits at 390×844; at 360×740 কী বদলাল (medium) cuts its own start button by 5px.

## 12. After the blind re-test (D500): what a second 3 means
- **The marks.** `Arcade::FUN` now holds the two blind re-testers' marks for the 25 games they played, as given.
  Nineteen are at 4. Six are at 3: shobdo-chhok, bakyo-sajao, shobdo-shikol, odd-word-out, beshi-na-kom,
  okkhor-brishti. All six were changed after that mark, so `Arcade::REPLAY` names them: a 3 that describes an older
  version. A developer never raises a mark; a tester plays the game again and the lead writes the new mark.
  (D506: the five live ones were played again, section 17; `REPLAY` is empty and Odd Word Out is held.)
  `php artisan hatpakha:arcade-status --held` lists every game under the mark, held back, or waiting to be played again.
- **Held back by the lead: `'held' => 'why'` in the detail file, and no `'ready'` key.** The game stays in the
  registry with its files, has no page and no tile whatever the gate says, and `Arcade::all()[slug]['held']` is true.
  (A game that simply omits `ready`, like কার লেখা? without enough pieces, is waiting, not held.) **শব্দ-শিকল is held**:
  picking the next word from tiles shows no word knowledge, and two reworks of marking and scoring did not change
  that. It needs free entry of a word and a partner that answers from the same list; that is a new game, not a patch.
- **বাক্য সাজাও asks for sayings, not free sentences.** A Bengali sentence has many right orders, so a tester's
  correct sentence was still judged against one. A saying has one order because it is known. The lines are the
  checked sayings of `database/content/proverbs.php` (the list প্রবাদ পূরণ plays) with three words or more: 362 of
  them, in four lengths (3 words: 82, 4: 152, 5-6: 95, 7 and more: 33). The saying's meaning is shown as the clue.
  Left out by hand (`loose` in the detail file): sayings whose two halves are said either way round, ones with a
  word that moves freely, the "X যার Y তার" kind, and farming verses few people know. From the ninth saying one tile
  is a word from another saying. A wrong try keeps the words that are in place and costs 3 seconds.
- **No word is "refused" in শব্দ-ছক and পাখা-শব্দ.** A word outside the list gets the plain line
  '"…" আমাদের তালিকায় নেই · নিচে "যোগ করতে বলুন"': no buzz, no shake, no fine, no broken run. A বাড়তি শব্দ (in
  `accept`, not among the day's asked words) scores by its length exactly like an asked one and counts toward the
  target; only the rank word and the "N / M" count are about the asked words. পাখা-শব্দ on hard: three stars at 60%
  of the full score counted without the root word's +10.
- **Odd Word Out is English only.** The Bengali sets of `odd-one-out.php` are not played as odd-one-out by any game
  (চার-ঘর reads their kinds). The English sets were audited again by one rule: exactly one member breaks ONE stated,
  checkable property and no other reading gives another odd one (the file's docblock lists what went). Counts
  336 / 393 / 313. A run never shows an odd word twice, a kind twice in three sets, or a word again within four;
  sets come from a per-player bag per level; Easy mixes in Medium sets from the fourth set on.
- **বেশি না কম: no thing twice in a run.** A pair is taken only if both its things are new to the run, pairs the
  player has not seen come first (kept in `ctx.store`), and the run ends with "আজকের সব জোড়া শেষ!" when the day has
  no such pair left (about 45 to 53 questions). The day's slice is 90 / 70 / 40 pairs and 40 "double?" pairs. Two
  areas of one pair are written the same way. No tier is called "close": measured pairs are 10% or more apart.
  Neptune's year is the round 60,000 days (NASA gives 59,800 tropical and 60,189 sidereal; cited in the file) and
  every pair with it is at least 1.9 times apart.
- **Small things:** Letter Fan's "Finish for today" asks once more; টাকা গোনো keeps one price per thing in a run;
  ঘড়ি মেলাও's minute buttons and drag carry the hour, reading and setting take turns; রঙের ধারা's easy level takes its
  kinds of rule by turns after two plain repeats, and its reason lines use the page's digits.


## 13. A game of our own in place of বাঘবন্দি, and two teaching colours (D501, D502)
- **বাঘবন্দি is left out** (owner, 2026-12-27). The recorded game has no stated winning number for the tigers, and
  played by the computer it is endless or one-sided; a fix would be an invented rule under a traditional name.
- **ভেলাডুবি (`bhela-dubi`, Sinking Rafts) has its place** on the দু'জনে shelf: kind versus, computer at three
  strengths or two people on one phone, no `short()`. **The rules are ours and the page says so** (first question
  on the page); no old name or tradition is claimed for them, and a test keeps such words out of its texts.
  - A pond of rafts, 6 across and 7 down; each game 4 are missing and 4 are strong (marked ২), placed by chance,
    never beside a starting raft, all rafts joined, and neither side better placed at the start.
  - A turn is one hop to a raft next to yours (eight directions). The raft you leave sinks; a strong raft sinks the
    second time it is left. You cannot hop onto or over the other piece.
  - The side that must hop and cannot has lost. A level game is impossible, and a game is over in 42 hops at most.
  - Why chance and not a fixed pond: on a pond that mirrors itself the second player wins by copying.
  - The computer: সহজ looks one hop ahead at the rafts right around it and makes four hops in five anywhere at all;
    মাঝারি looks three hops ahead the same way and makes one hop in three without looking; কঠিন counts which rafts
    each side reaches first, as deep as 900 ms allows, and once the two are cut apart counts each side's longest walk.
  - **Measured** (`node tests/js/bhela-dubi.check.mjs --say`, seeded; the test `ArcadeDuoTest` runs it): a beginner
    who takes a win that is there and otherwise steps where the most rafts lie around wins 65 in 100 on সহজ, 37 on
    মাঝারি, 0 of 30 on কঠিন; a player who counts the water two hops ahead wins 35 in 100 on কঠিন (searched 6 deep
    in the test; on the page it searches deeper). The side that hops first wins 48 in 100 of games played by chance.
    The same script plays 600 whole games against a second writing of the rules: no hop allowed that they forbid,
    none refused that they allow, the loser is always the side that cannot move.
  - A game takes one to two minutes (20 to 30 hops), shorter than the 3-5 minutes first aimed at. Cells are 50px at
    390 wide and 45px at 360 and 320; the stage is 562px tall at 390 × 844 and 600px at 360 × 740.
- **রং চেনো has seven colours**, each with the name a parent would say for that very swatch, judged from a screenshot:
  লাল `#CB1B32`, নীল `#1A86C2` (the deeper logo blue; the lighter `#2DAAE2` is nearer আকাশি), সবুজ `#3FA34D`,
  হলুদ `#F7D038`, সাদা `#FFFFFF`, গোলাপি `#F08D90`, কালো `#13212C` (the navy: the palette has no darker ink, and beside
  the other paints it is black to the eye). No কমলা: the darker peach `#E39A6A` looks tan, not orange.
  - **Green and yellow are the one exception to the logo palette (D502)**, for this game only. They are written
    once, in `rong-cheno.js`; `ArcadeKidsTest::TEACHING` names them and a test fails if either appears in any other
    game, the shell, a stylesheet, an arcade view or a detail file. Do not use them anywhere else, and do not add a
    third colour without the owner.
  - **Colour is never the only cue:** every swatch (paint pot, coloured picture, painted picture) carries a small
    everyday thing of that colour: apple, water drop, leaf, sun, cloud, flower, umbrella. The colour word itself
    stays in navy ink on paper and carries no mark.
## 14. After the UX reviews (D503): scores with a detail, words, search, the welcome line

### A score's `detail`
`ctx.finish({ detail })` is sent to the server with a signed-in player's score and kept beside it. It must be a
**flat object of at most 12 named values**: each name letters, digits or `_` (24 at most, a letter first), each value a
number, `true`/`false`, `null` or a word of 60 letters at most (`App\Rules\GameDetail`). A list or an object inside
it, a longer word or a thirteenth value is refused with 422 and the score is not saved, so write
`detail: { right, asked: i }`, never `detail: { rounds: [...] }`. Write the object out after `detail:` (not a
variable): `ArcadeScoreDetailTest` reads the names from each game's script and posts a result shaped like it for every
ready game. (Until D503 the rule was `scalar`, which Laravel 13 does not have: every signed-in score with a detail
answered 500 and no test sent one. `ValidationRulesExistTest` now checks every rule name written in `app/`.)

### Words: one word per thing
| Thing | The word | Never |
|---|---|---|
| the board: the page, a link to it, the result sheet's line | **সেরাদের তালিকা** | সেরা ফলক, লিডারবোর্ড (kept only in the page's search title and the search words) |
| the top three on that page | সেরাদের মঞ্চ (that block only) | as a name for the page or a link |
| the roll of past winners | সম্মান-ফলক | |
| a game that changes every day | **আজকের খেলা** (a "দৈনিক খেলা") | আজকের ধাঁধা, দৈনিক ধাঁধা, নতুন ধাঁধা |
| ধাঁধা | the older game of that name, and nothing else | "puzzle" in general: say ছক, অঙ্ক, সিঁড়ি, পিরামিড, বর্গ |
| the three ★ games that make a full day | **আজকের তিন** | |
| the three small tasks that give the day's stamp | **ছাপের কাজ** | আজকের তিন কাজ; "আজকের কাজ" (the desk's page) |
| easy, medium, hard | **স্তর** | ধাপ |
| a numbered stage on the পথ | **ধাপ** | স্তর |
| shelf `logic` / `math` / `reflex` | **বুদ্ধির খেলা** / **অঙ্কের খেলা** / ঝটপট | সংখ্যা ও বুদ্ধি, অঙ্কের ধাঁধা |
| what a round gave | ফল, পয়েন্ট, নিজের সেরা | স্কোর; "পুরো নম্বর" (say পুরো পয়েন্ট) |
| the sound switch | আওয়াজ | শব্দ (it means "word" on these pages) |
| "not this time" | এবার হল না | এ বার |
| where a guest's marks are kept | এই ফোন বা কম্পিউটারেই | এই ফোনেই |

`ArcadeUxFixTest` fails on a retired word in the registry, a detail file, a task, a reminder, a game's script, the
report form or the welcome line. "ধাপ" for a step of a solution ("সবচেয়ে কম ধাপে") and "ধাপে ধাপে" stay ordinary
Bengali; in সুর মনে রাখো a "ধাপ" is a round of the tune (its board's unit).

### Search
- The games home: `Arcade::searchText($g)` is a tile's `data-q`: names, slug, both lines, the shelf's names, the
  rhythm, and the other names in `Arcade::SEARCH_GAMES` (শব্দছক, ক্রসওয়ার্ড, sudoku, ludo…) and
  `Arcade::SEARCH_SHELVES` (kids, math, puzzle, দুজন…), folded by `Arcade::fold()` and joined by `|`. What is typed
  is folded by the same steps in the browser (`Arcade::FOLD_JS`) and looked for inside it: spaces, hyphens and
  apostrophes do not matter, ঁ is ignored, ঙ্ = ং. `Arcade::search('অংক')` gives the same answer on the server.
  A new game needs nothing; a nickname is one entry in `SEARCH_GAMES`.
- The site's box (`PageSearch`): "খেলাঘর", "খেলা", "games", "arcade" find the games home (shown as
  "খেলাঘর (আজকের খেলা)"); each game is found by its two names and its `SEARCH_GAMES` words.

### The welcome line and a guest's older games
- `arcade.marks` (in `partials.game-nav`, so on every games page) reads the older games' own marks in the browser
  once (`Arcade::OLD_KEYS`: every older game, ধাঁধা and the choice games too) into `window.hpArc`:
  `old` (really played an older game here; a page only opened does not count), `before` (played before
  `config('arcade.opened')`, or the account did; remembered in `hp.arc.before`), `done` (older games finished today).
  The finished ones are also written into `hp.arc` → `log`, so a guest's older games tick the day's ছাপের কাজ.
- `arcade.welcome` is one line with a close mark (56px at most at 390), for `Arcade::WELCOME_DAYS` (14) days from the
  opening day, only when `hpArc.before`; on an older game's page it stands under the game, never above it; its link
  goes to `/khela/aaj/#notun`. Closed once, it is gone (browser, and the account's `arcade_welcomed_at`).
- **Release step:** set `ARCADE_OPENED=YYYY-MM-DD` (the real day) in ENV_FILE; `php artisan hatpakha:arcade-status`
  warns while it is the default.

### Proposed renames (the owner decides; slugs and addresses would not change)
Only the lines under the names were changed in D503, so that each says what the game does.
| Now | Proposed | Why |
|---|---|---|
| মিল খোঁজো | অমিল খোঁজো | the player finds differences, not matches |
| ইট সাজাও | ইট ভাঙো | the bricks are broken, not arranged |
| বাক্য সাজাও | প্রবাদ সাজাও | since D500 it is sayings only |
| গুটি কাটাকাটি (beside কাটাকুটি) | গুটি কাটা | one vowel apart on the same shelf |
| শব্দ-ছক (beside শব্দজব্দ, once "শব্দছক") | অক্ষর-ছক, or keep (শব্দজব্দ's line no longer says শব্দছক) | two letter-grid games a hyphen apart |
| the site menu's "শব্দের খেলা" (opens শব্দ-খেলা) | শব্দ-খেলা | the shelf of 21 games is also called শব্দের খেলা |
| ধাপে ধাপে | সংখ্যার পথ | "ধাপ" is the shell's word for a stage |

## 15. The home after the UX reviews (D504): tiles, the page grid, the chip row

- **Tiles.** Every ready game has a drawing: `public/images/arcade/tiles/{slug}.svg`, made by `node scripts/arcade-tiles.mjs`
  (the drawings are in that file, one short function a game; run it after adding one, commit the files and
  `resources/arcade/tiles.php`). Rules: logo palette only, the shelf's ground and pattern, thick navy outlines, one tilted
  piece, readable at 64px, at most 1.4 KB, viewBox 180×120 with the picture in the middle 120 (a square tile crops the
  sides). `node scripts/arcade-tiles.mjs --sheet 64 > sheet.html` prints a contact sheet. A game without a drawing falls
  back to the old letter tile and `ArcadeTilesTest` fails.
- **How a tile reaches the page (D506: each drawing is written once).** By default `arcade.tile` prints only a
  coloured square, `<span class="hp-arc-tile is-art" data-art="slug">`; a small script (once a page) puts
  `<svg><use href="/images/arcade/tiles/slug.svg?v=…#t">` into it when the tile comes near the screen. `'inline' =>
  true` writes the drawing into the page as `<g id="t-slug">` (the eight daily games of the first screen);
  `'ref' => true` points at such a drawing with `<use href="#t-slug">` (the hero's three flying tiles) and fetches
  nothing; `'eager' => true` fetches the file at once. The address is root-relative on purpose: an outside `<use>`
  must be the same site. `ArcadeTilesTest` fails if a drawing stands twice in the home.
- **A held game has no tile file**: its slug is in `HELD` at the foot of `scripts/arcade-tiles.mjs` (its drawing stays
  in the script for the day it comes back).
- **CSS.** The hub, the board and the winner page use `resources/css/arcade-hub.css` (classes `hp-kg-*`), imported by the
  first line of arcade.css. The page grid is the header's: `.hp-kg` / `.hp-kg-page`, 1320px with 20px at the sides.
- **The chip row** (`[data-arc-jumpbar]`) is a direct child of `.hp-kg` so it stays pinned for the whole page; `--kg-top`
  follows the site's small header (`[data-dnav-compact][data-shown]`). A new shelf gets its chip from `Arcade::HUB`.
- **Menus.** `Doors::arcade()` names the খেলাঘর and its shelves for every menu; the খেলুন panel lists them.

## 16. After the three UX reviews (D505): the result moment, the share card, the wide page, focus

**The result sheet** (`finish()` → `drawSheet()` in shell.js; styles `.hp-arc-sheet*`, `.hp-arc-coin`, `.hp-arc-boxes`,
`.hp-arc-acts`). One model, six tones (`data-tone` on the sheet):

| tone | when | what it shows |
|---|---|---|
| `big` | a new best, or three stars | ribbon, struck coin with the score counting up, stars, 90 pieces of confetti |
| `win` | any other won round | the same with 40 pieces |
| `kid` | a children's game | stars and praise, 24 pieces; no boxes, no rank, no streak, no share |
| `calm` | a lost round, or a score of 0 where more is better | no confetti, no ray pattern, a quiet coin; "আবার খেলুন" is the red button |
| `plain` | two players | the headline and the game's line; no coin |
| `kept` | a finished daily game opened again that day | "আজকের খেলা হয়ে গেছে", the kept score and stars, Share, "অনুশীলন করুন" |

- Boxes (never for children or two players): **টানা খেলা** (days in a row, seven dots for the week), **আপনার সেরা**
  (or the পথ's stars), and the place: a member gets "এ সপ্তাহে আপনি N নম্বরে · M জনের মধ্যে · সেরাদের তালিকায় +P পয়েন্ট"
  from the score post's own answer (`rank`, `count`, `league`, `today`, `streak`); a guest gets a kind line with the
  way in. A post that failed is said ("ফলটা জমা পড়ল না…"); one the server refused (422) or saw twice (409) is silent.
- Confetti is `resources/js/arcade/cheer.js`: fetched only when a won sheet is drawn, palette colours, 1.9 seconds,
  never under reduced motion (then the score is also shown at once, not counted up).
- A score of 0 where more is better is never a win: no star, the calm sheet.
- **The day's result is kept in the browser** (`hp.arc.<slug>` → `day.levels[level]`: score, stars, headline, the
  game's `text`, `share`, `card`). A game needs nothing for it. A game that draws its own finished board
  (`replay: false`) gets the quiet sheet under its board.

**The share card** (`share.js`): dark, with the player's name (a member's display name from `config.me`, or what a
guest typed; an empty name is simply left out: never an invented one), the game, the score in the coin, stars, the
day, "আমাকে হারাতে পারবেন?" and the game's short address. Four looks, all from the palette. The panel shows the card
before anything is sent. Offline, or when the phone's share sheet fails, it says so in words and offers the link to
copy; if share.js itself cannot be fetched the shell does the same. The card sends nothing anywhere by itself.

**The wide page** (≥ 1024px): two columns on the header's content width (1320px): `.hp-arc-main` (bar, level row,
stage, sheet, ad) and `.hp-arc-side` (how to play, "আপনার সেরা" with the way to আমার খেলা, the board); the questions and
the next games run across both. Under 1024px it is one column in the same order as before.

**The stage fits the screen** (`fit()`): on a wide screen (or a phone on its side) a stage taller than the room under
the bar is first narrowed, then drawn smaller with `zoom`, never under 70%. So: read pointer positions as ratios of
`getBoundingClientRect()` (as `ctx.drag` does), never as raw pixels of `clientWidth`; and give a tall board a
`max-width` in `rem`, not `vh`.

**Keys.** `'*'` in `ctx.keys` is "any other key": a handler there must `return false` for a key it does not use, or
Tab is swallowed and the keyboard is trapped (three maths games did this with their multiply key; a test guards it).

**Faded states.** A switched-off `.hp-arc-k` is 62% with a dashed border (still readable on navy); no game sets a
lower opacity on `[disabled]` (a test checks every game file).

**Words** (one per thing; the full table is in the UX-fix contract): সেরাদের তালিকা (the league and its page), আজকের
খেলা (a daily game; ধাঁধা is one game's name), স্তর (easy/medium/hard), ধাপ (a numbered stage of the পথ), ফল / পয়েন্ট /
নিজের সেরা (never স্কোর in Bengali), আওয়াজ (the sound switch). On an English game's page every shell line is English.

## 17. The three branches joined (D506)

- **Odd Word Out is held** (`'held'` in its detail file, no `'ready'`; no page, no tile, not counted). Three play-tests
  gave it 3: after two reworks three stars still fall on the first run at every level, a run has no end unless it is
  thrown away, and the hard level is a dozen distinctions. It needs a new shape, not a fourth patch.
  `Arcade::REPLAY` is empty: every mark in `Arcade::FUN` now describes the game as it is (re-test C: bakyo-sajao 4,
  shobdo-chhok 4, beshi-na-kom 4, okkhor-brishti 4, odd-word-out 3).
- **"নতুন" is earned.** `Arcade::isNew()` is true only for a game whose `since` is AFTER the opening day
  (`ARCADE_OPENED`) and within `NEW_DAYS` (30). The games the খেলাঘর opens with never wear it (all of them did, so it
  said nothing). In the browser the stamp is taken off a game this browser has played (`window.hpArc.done` and the
  shell's `hp.arc.*` marks) and a shelf shows six at most. A game added later: give it a `since` of its release day.
- **`window.hpArc`** (`arcade/marks.blade.php`) is `{ old, before, done, played }`: `played` maps the slugs of the
  older daily games this browser has ever finished; the home's "আপনার খেলা" reads it. Do not print PHP maps into a
  script as if they were lists: `ArcadeUxFixTest` now parses every inline script of the arcade's pages with node
  (`tests/js/inline-scripts.check.mjs`).
- **The home on a phone.** Under the tabs: the sign as one slim band, "আজকের খেলা" with all eight daily cards, then
  the day's line, the welcome line and the festival line (`.hp-kg-daynotes`). Nothing stands between the tabs and the
  day's games, so a member and a guest see the same first screen. The eight cards are one fixed height on a phone
  (`grid-auto-rows`), and the notes keep their room, so the Bengali font moves nothing when it comes.
- **Search words** are split: `Arcade::searchOwn($g)` is written on each card (name, English name, its own nicknames);
  the shelf's and the rhythm's words are sent once (`Arcade::searchShared()`) and matched by `data-group` /
  `data-rhythm`. `Arcade::searchText()` is still the whole text of one game (the site search uses it).
- **Menus.** The footer has "খেলাঘর: সব খেলা" in প্রতিদিন and a line "খেলাঘরের তাক"; the phone's আরও sheet has a group
  "খেলুন" with the same; all from `Doors::arcade()`. In English, the "Play" door opens the English shelf
  (`/khela/aaj/#tak-english`), the list under it names "English word games" first, and the header of an English
  game's page (and First Lines) carries "Games".
- **`arcade.place`** also answers `name` (the member's board name; never on a children's game): the share card of a
  page that came from the shared cache carries the member's own name.
- **Word games stay open after the last list word** (shobdo-chhok, pakha-shobdo): the quiet "finish" link becomes a red
  "ফল দেখুন" button and the round closes by itself after twenty quiet seconds, so বাড়তি শব্দ can still be entered.
  Their notes sit on the word line, not on the meter and the count.
- **beshi-na-kom:** a close pair with a give-away side (the largest of its kind in the list, K2, or a plain unit
  beside a figure written in it) is asked in the middle tier, never as "কঠিন". Uranus's year is written as a round
  30,600 days, as Neptune's is 60,000: NASA's table gives the tropical period (30,589) and its Uranus sheet the
  sidereal one (30,685); both are cited in the data file.
- **okkhor-brishti:** a letter with a sign is "a letter, then one of KARS"; "ড়" is a plain letter (it had been read
  as a letter with a sign and gave drops that are no letter). Third stars: 1,100 / 1,000 / 800 (easy and medium lowered; a test keeps every third star at 800 or more).
- **bakyo-sajao:** six more sayings left out because a second order is in use or defensible (`$loose`); three stars at 900.
- **The helper buttons.** No game uses `ctx.tools` yet; each has its own buttons, and its how-to quotes its own labels,
  so text and button agree inside every game. Most already use the shell's words (ইশারা, গোড়া থেকে, এক চাল পিছোন,
  এখানেই থামি). Not yet the shell's words: "এক ধাপ পিছোন" (dhape-dhape, ek-tane, lokkho-songkhya), "ফেরাও"
  (chobbish-banao), "শেষটা ফেরান" (age-pore), "হাল ছাড়ি" (bol-sajao, tin-khunti), and the "একটা … দেখাও" hints
  (setu-bandho, sorao, tin-khunti, joler-nol, rani-boshao). Moving them is one change per game: button to `ctx.tools`,
  the how-to line with it, and a look at the game on a phone.
- **arcade.css** lost the first hub's rules (`.hp-arc-hero`, `-jump`, `-old`, `-shelf`, `-run`, `-own`, `-champ` …):
  nothing used them since D504.
- **The site's stylesheet is the same file as before the খেলাঘর** (app.css and app.js, to the byte, built from a clean
  checkout). A note at the top of `game-board.blade.php` names three classes only the old pages used, so the build
  keeps them; drop the note the next time app.css changes for another reason.

## 18. The known issues and the new names (D507, D508)

**Helper buttons: `ctx.tools`.** A game never draws its own undo, hint, restart or stop button. It calls
`ctx.tools({ undo: fn, hint: fn, restart: fn, stop: fn }, { confirm: ['stop'] })` and gets back
`{ el, btn, set(key, { disabled, hidden, note }) }`. The shell draws the row as the stage's last child (it keeps it
last when the game redraws), in one order, with one icon and one word each:

| key | Bengali | children | English | notes |
|---|---|---|---|---|
| `undo` | ফেরান | ফেরাও | Undo | takes back one move |
| `hint` | ইশারা | ইশারা | Hint | a `note` says its cost ("−১০", "+১৫ সে.") |
| `restart` | গোড়া থেকে | গোড়া থেকে | Restart | the same puzzle from its start |
| `stop` | থামুন | থামো | Stop | ends the round; with `confirm` the first tap only asks ("আবার টিপুন") |

"সূত্র" is a crossword clue here and nothing else; "ধাপ" is a stage of the পথ and nothing else (a day's game is
"খেলা"). `ctx.word('undo')` gives the word for a message. `ArcadeKnownTest` fails when a game file makes a button with
one of the old labels (কাঁটা থামাও's own "থামান" is the play itself and is let through by name).

**A finished day.** `finish()` knows three cases: a daily game with a পথ offers "পথে খেলুন"; a daily game without one
offers "অনুশীলন করুন" (পয়েন্ট ছাড়া); a game kept as it was left (`replay: false`) offers nothing. The line is the
game's own `'tomorrow' => [bn, en]` from its detail file, else "আজকের খেলা এখানেই শেষ। কাল নতুন খেলা।". A member's
finished levels come as `cfg.doneToday` (page) or `done` (`/khela/arcade/place/`), so another device shows the kept
result. The older games do the same with `partials/game-kept` and `game_scores`.

**Small phones.** `@media (max-width: 380px) and (max-height: 680px)` is the compact layout (shell: tool row 42px,
the two-player kit; games: চার ঘর, ছোট সুডোকু, ঘর দখল, পাশার দৌড় up to 760px high). Measured at 320×640 on the
default level: all 87 new games end above the fold. Still under it on their HARD level at 320×640: বল সাজাও +17,
ছবির ছক +44, ছোট সুডোকু +29, গোলকধাঁধা +37, জাদুবর্গ +32, জলের নল +8, ফুল খোঁজো +60, রং ঢালো +20 (their boards
already use the full width; smaller squares would go under 36px).

**Names (D508).** `Arcade::WAS` is the table of old names; `Arcade::wasNote($slug)` gives the "(আগে: …)" note while
it is due. A name is changed in the registry (`app/Support/Arcade.php`), never the slug. When a name changes again:
add the old one to `WAS`, run the tests (`ArcadeRenameTest` reads the public pages for the old names), and keep
everyday words in mind (এলোমেলো, ধাপে ধাপে, সরাও are also plain Bengali: a blind replace breaks sentences).

**আজকের তিন.** `Arcade::three($day)`: `Arcade::THREE` (শব্দপাখা, এক টানে) and one more free new daily game in
Bengali, by the day number through the sorted list. `Arcade::surprise($day)` is the no-JavaScript target of "হঠাৎ খেলা".

## 19. Every level above the fold, the Bengali line on English pages, ভেলাডুবি's levels (D509)

**Every level fits.** Measured in a browser on 2026-12-26, all 207 game-levels of the 87 shell games (level picked by
its tab, round started): 320×640 (twice, for the deals that change), 360×740, 390×844 and 1280×720: no stage ends
under the fold at any of them (§18's list of eight is closed). The rules that do it are in the game files, each under
a `D509` comment, inside `@media (max-width: 380px) and (max-height: 680px)` (ছবির ছক and ফুল খোঁজো up to 760px
high): smaller gaps and help lines, never a hidden control. What each gives up:

| game | at 320×640 |
|---|---|
| বল সাজাও | lower tubes, closer rows |
| ছোট সুডোকু 6×6 | the board keeps the stage's width (squares 41px, were 37), the number keys in one row |
| ফুল খোঁজো 7×10 | the bed runs edge to edge (tiles 40px, were 38); on that bed the line under it is for screen readers only |
| জলের নল 7×7 | the board runs edge to edge under 360px (cells 40px, were 39) |
| ছবির ছক, গোলকধাঁধা, জাদুবর্গ, রং ঢালো, তিন খুঁটি, কে আগে?, টাকা গোনো | smaller gaps, shorter help line, keys 42 to 46px |

Targets still under 40px at 320 wide, none made smaller here: অমিল খোঁজো's spots (24 to 35px, the picture's own
scale), Five Tries and Word Ladder keys (37px wide, 48 high), 8×8 boards (36px), ষোলো গুটি (39px), রানি বসাও hard
(37px), শব্দ খোঁজো hard (38px), সেতু বাঁধো's bridges (38px), চার সারি's columns (37px wide, full height).

**The Bengali line on an English game's page.** `arcade/play.blade.php` prints the card's Bengali line
(`Arcade::hintBn`) under the English `<h1>` as `<p class="hp-arc-bnhint" lang="bn" data-arc-bnhint>`: one line,
12px, cut with an ellipsis if it ever runs long; the page stays `lang="en"`. Bengali games' pages have no such line.
First Lines (its own page) carries it as `.fl-bn`.

**The sheet of a finished day.** (1) The sheet kept for the rest of the day offers what the first one offered: "পথে
খেলুন" where the game has a পথ, else practice; its line says "ততক্ষণ পথের ধাপগুলো খেলুন". (2) A round stopped
before its first move asks for no token, so nothing is sent and nothing "could not be saved". (3) A daily result
that did not reach the server says so without "play once more" (the day's one go is used; the result stays in the
browser). (4) A game's lost-day line must be true on a later visit too: no "above", no "the board shows".

**`ctx.levelRow(on)`** shows or hides the level tabs. The two-player kit calls it: no level tabs in দু'জনে mode.
**The kit's new-game guard.** A game may set `v.guard = { on: () => bool, clear: () => void }`; while `on()` is
true, "নতুন দান" asks first ("আবার টিপুন", four seconds). All nine files carry the same kit text.

**ভেলাডুবি.** A running match is kept in the browser per level (and for দু'জনে), so a reload, a level tab or
leaving the page loses nothing; "নতুন দান" asks before it throws a running match away. Ponds won in this match are
three pips on each player's chip; matches won are a labelled line ("এ পর্যন্ত জেতা দান: আপনি N · কম্পিউটার N").
Levels, by seeded simulation (`tests/js/bhela-dubi.check.mjs`, which fails outside these bands):

| level | computer | a beginner wins | random taps win | a careful player wins |
|---|---|---|---|---|
| সহজ | one hop ahead, mostly blind to the other raft; in its first six hops of a pond it never takes a hop into a dead end when another is open | 65% of matches (was 72%) | 36% (was 43%) | |
| মাঝারি | unchanged | 37% | 15% | 99% |
| কঠিন | six hops ahead, with a small slip (6%) | 0% | | 22% of matches, about one in four or five (was about one in ten) |

Its mark is 4 (independent play-test, 2026-12-26), in `Arcade::FUN`. `Arcade::$funUsing` lets a test give a game a
weaker mark; nothing else sets it.

**How-to texts.** Every label a how-to puts in quotes was checked against the game's script and the shell (a test
keeps it so). Corrected: চার ঘর named a button that is now the shell's "ইশারা"; বেশি না কম? described its heading
instead of quoting it. The weekly quiz's "played on another device" card said "দিনে একবারই": now "সপ্তাহে".

