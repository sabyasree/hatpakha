# The খেলাঘর (arcade): how to add a game (D494)

The arcade is the games home at `/khela/aaj/` plus one page per game at `/khela/{slug}/`. The plan is exactly
**100 tiles** (`Arcade::PLANNED`): the 10 older games (kind `classic`, on their own pages and addresses, untouched)
and 90 new ones. A new game is **one JS file + one detail file**; its registry line is already in
`App\Support\Arcade::NEW`. Pages count only the games that are **ready**: a planned game has no page (404), no tile,
no sitemap line.

Three finished games to copy from: `lokkho-songkhya` (daily, server-made puzzle, levels, পথ of stages),
`pakha-shobdo` (daily, real word list kept on the server), `aam-kuro` (endless, canvas, loop).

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
    'fun' => 4,                 // the play-tester's mark 1-5, by someone who did not write the game; never shown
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
    init(stage, ctx) {          // draw into `stage` (an empty element); called for every new round
        ctx.css(`.mg-board { … }`);              // the game's own styles, once; prefix classes with the game's letters
        stage.append(ctx.el('div', { class: 'mg-board' }, […]));
        // at the player's first move: ctx.start(); as they score: ctx.score(n); at the end: ctx.finish({…})
        return { redraw() {}, destroy() {} };    // both optional (redraw: the digits switch was used)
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
| `data` | today's puzzle for this level (detail file `data`), or the stage's (`stages`) |
| `shared` | the game's own day data by level (`{ level: data }`), also on a পথ stage, where `data` is the stage's (D496) |
| `test` | `true` only when a test page set `window.hpArcadeTest` before the shell: hang a debug handle on it (`if (ctx.test) cv.hp = S;`), never unguarded (a test checks) |
| `rng(seed?)` | seeded chance: `.next()`, `.int(n)`, `.pick(list)`, `.shuffle(list)`. Without a seed: the day's (or the stage's) seed, the same for everyone |
| `random()` | unseeded chance for an endless run |
| `t(bn, en)`, `digits(n)` | the page's language; Bengali or Latin digits as the player chose |
| `clusters(word)` | a Bengali word as its letters-with-signs (never split by code point) |
| `el(tag, attrs, children)`, `css(text)` | DOM helper (`text`, `class`, `onclick`, any attribute); scoped style |
| `on(target, type, fn)`, `keys(map)`, `drag(el, move, end)` | listeners that are removed with the round |
| `loop(tick)`, `timer(secs, tick, end)`, `later(fn, ms)`, `elapsed()` | frame loop (stops when hidden or finished), countdown, timeout: all cleared with the round |
| `start()`, `score(n)`, `finish(result)` | the round's clock, the score in the bar, the end |
| `best()`, `played()`, `store.get/set` | best at this level; today's finished daily result here; the game's own small notes |
| `bag(name, count)` | a shuffled bag for endless games: `const next = ctx.bag('words', 300)` → an index; no item twice until the bag is empty, the last 20 cannot open the new bag |
| `milestones([50, 100, 250])` | returns `hit(score)`: a short cheer as each mark is passed |
| `near(text)`, `toast(text, kind)` | a near-miss or a note over the stage. **Only what is true** ("আর ২ পয়েন্ট!" when it is 2) |
| `announce(text)`, `haptic(ms)`, `sound(name)` | screen-reader line; a buzz; `tap good bad win tick` (off by default, the player's switch) |
| `adBreak()`, `reward()` | ad hooks. Both resolve `false` today (config off); call `adBreak()` only between rounds |

### `ctx.finish({ score, won, quality, stars, detail, title, text, share })`
- `score`: the number for the board. `won`: did they complete it. `quality` 0-1: how well (league points).
- `stars` 0-3 (optional; default: finished 1, quality ≥ .75 → 2, perfect → 3). Say in `how` what earns each.
- `title`, `text`: the result sheet's headline and one true line. `share`: a spoiler-free line for the share text.
- `detail`: small JSON kept with the score (moves, steps). Never the answer.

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
- **League (সেরা ফলক), unchanged for players:** best three games a day, 300 at most, titles and messages as before.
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
- **আজকের তিন কাজ** and the stamp card: the shell writes what was finished today in this browser (`hp.arc` → `log`)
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
  `count(Arcade::ready())`. Today: 99 with enough published pieces for কার লেখা?, 98 without. বাঘবন্দি stays in the
  registry, not ready and without files, until the owner settles its winning rule.
- **পার্বণ কুইজ and মানচিত্র are gone** (their facts could not be vouched for). In their place, two games that need
  no outside fact: **ঘড়ি মেলাও** (`ghori-melao`, math: read a clock, set its hands) and **রঙের ধারা**
  (`ronger-dhara`, logic: which tile carries the pattern on). Both are generated and checked by brute force in
  `ArcadeNewTest`.
- **বাক্য সাজাও never marks a correct order wrong.** `App\Arcade\SentenceOrder` reads a sentence as its parts; the
  parts before the closing one may stand in any order. A sentence the rule cannot serve (a question, two clauses, a
  joining word, something after the verb) is left out: 302 of the 403 are played. A new sentence in
  `sentences-bn.php` is picked up by itself; if the rules read it wrongly, put its parts (or `null`) in
  `SentenceOrder::OVERRIDES`.
- **কার লেখা?** leaves out a writer who switched off being tagged (`authors.social_tag_opt_out`, D401): the only
  switch a writer has. First Lines and the weekly quiz have no such rule; featured comments use the reader's own
  `comments.feature_opt_out`.
- **Five Tries** still sends its 8,467 accepted guesses packed in the page: checking a guess on the server would
  need a request per guess (slow on a phone line, and the game would stop offline). Left as it is.
- **Cells under 44px at 390px**: ছবি-ছক (9 columns and the clues), উল্টে দখল (8×8, 41px), গুটি কাটাকাটি (43px). A
  grid of that many cells cannot give 44px on a phone; ছবি-ছক has drag-to-fill and a fill/cross switch, ঘর দখল picks
  the nearest line to a tap.
- **Not palette colours**: `#0C161E` (a darker navy behind the canvas of seven reflex games: laphao, belun-phatao,
  it-sajao, okkhor-brishti, dhaker-taal, thik-somoye, saper-khabar). Open, see PROGRESS.

