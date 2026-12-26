<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Normalizer;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D494: the eight children's games of the খেলাঘর (shelf "ছোটদের"): their pages, their detail files, and the rule that
 * every word they show is one the site already teaches (the alphabet list, the বাংলা শিখি lists, the checked word lists).
 */
class ArcadeKidsTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['borno-cheno', 'chhobi-shobdo', 'gunte-shikhi', 'ki-diye-shuru', 'rong-cheno', 'akar-melao', 'chhaya-melao', 'bindu-joro'];

    /** The logo palette (docs/DESIGN.md): the only colours a drawing may use. */
    /**
     * D502: the one exception to the logo palette. রং চেনো may paint a true green and a true yellow, as a teaching
     * set needs them; no other arcade file or stylesheet may hold these two (test below).
     */
    public const TEACHING = ['#3FA34D', '#F7D038'];

    private const PALETTE = ['#13212C', '#2DAAE2', '#7CCBEE', '#1A86C2', '#12304A', '#CB1B32', '#B0162B', '#7A1022', '#F08D90', '#EFC08D', '#FBEBD8', '#E39A6A', '#FFFBF4', '#DDF1FA', '#FFFFFF'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function js(string $slug): string
    {
        return file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
    }

    /** Every word (every string) in the site's own content lists, as a set. */
    private function listed(): array
    {
        $words = [];
        foreach (['bornomala', 'learn-bengali', 'learn-course', 'one-word', 'one-word-2', 'word-game', 'akshorjal-words', 'proverbs'] as $file) {
            $rows = require database_path('content/'.$file.'.php');
            array_walk_recursive($rows, function ($w) use (&$words) {
                if (is_string($w)) {
                    $words[trim(preg_replace('/\s*[০-৯]+$/u', '', $w))] = true;      // "এক ১" → "এক"
                }
            });
        }

        return $words;
    }

    public function test_each_ready_game_has_its_page_with_how_to_play_and_nothing_a_child_should_not_see(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = Arcade::all()[$slug];
            $this->assertTrue($g['kids'], $slug);
            $this->assertSame('kids', $g['group'], $slug);
            if (! $g['ready']) {
                $this->get('/khela/'.$slug.'/')->assertNotFound();

                continue;
            }
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString(e($g['how'][0]), $html, $slug.': the first how-to step is on the page');
            $this->assertStringContainsString('কীভাবে খেলবে</h2>', $html, $slug.': a child is spoken to as তুমি');
            $this->assertStringNotContainsString('কীভাবে খেলবেন', $html, $slug);
            $this->assertStringContainsString('>খেলো</button>', $html, $slug);
            $this->assertStringNotContainsString('data-arc-ad', $html, $slug.': never an ad on a children\'s game');
            $this->assertStringNotContainsString('data-arc-remind', $html, $slug.': no reminder');
            $this->assertStringNotContainsString('data-arc-board', $html, $slug.': no board');
            $this->assertFalse(Arcade::hasBoard($g), $slug);
            $this->assertFalse(Arcade::hasAds($g), $slug);
            $this->assertSame(0, Arcade::leagueMax($g, 'sohoj'), $slug.': no league points');
        }
    }

    public function test_the_detail_files_are_complete_and_declare_the_one_level(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = require database_path('arcade/'.$slug.'.php');
            foreach (['ready', 'fun', 'since', 'how', 'levels', 'qa', 'score', 'pool', 'data'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertSame(['sohoj'], array_keys($d['levels']), $slug.': children play one easy level');
            $this->assertGreaterThan(20, mb_strlen($d['levels']['sohoj']), $slug);
            $this->assertSame('high', $d['score']['dir'], $slug);
            $this->assertGreaterThan(0, $d['score']['max'], $slug);
            foreach ([...$d['how'], $d['levels']['sohoj'], ...array_merge(...$d['qa'])] as $text) {
                $this->assertSame($text, Normalizer::normalize($text, Normalizer::FORM_C), $slug.': NFC');
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|lorem/i', $text, $slug.': real text only');
            }
            // every answer in the questions is said as a sentence, and nobody is timed
            $this->assertStringContainsString('সময়ের তাড়া নেই', implode(' ', $d['how']).$d['levels']['sohoj'], $slug.': says there is no clock');
            $data = ($d['data'])('2026-12-28', 'sohoj');
            $this->assertNotEmpty($data, $slug);
            $this->assertLessThan(8000, strlen(json_encode($data, JSON_UNESCAPED_UNICODE)), $slug.': a small slice for the page');

            $js = $this->js($slug);
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js);
            $this->assertStringContainsString('short:', $js, $slug.': a short round for mix mode');
            $this->assertStringContainsString('kd-lang', $js, $slug.': the EN/বাংলা instruction switch');
            $this->assertDoesNotMatchRegularExpression('/setInterval|requestAnimationFrame|addEventListener|ctx\.timer\(/', $js, $slug.': no clock, and listeners only through the shell');
            preg_match_all('/#[0-9A-Fa-f]{6}\b/', $js, $m);
            foreach (array_unique($m[0]) as $hex) {
                $this->assertContains(strtoupper($hex), $slug === 'rong-cheno' ? [...self::PALETTE, ...self::TEACHING] : self::PALETTE, $slug.': '.$hex.' is not a logo colour');
            }
        }
    }

    /** D502: green and yellow live in রং চেনো's own file and nowhere else in the arcade, its stylesheets or its pages. */
    public function test_the_teaching_green_and_yellow_do_not_leak_out_of_rong_cheno(): void
    {
        $own = $this->js('rong-cheno');
        foreach (self::TEACHING as $hex) {
            $this->assertSame(1, substr_count(strtoupper($own), $hex), $hex.' is written once, in the game\'s colour table');
        }
        $this->assertStringContainsString("sobuj: '#3FA34D', holud: '#F7D038'", $own);
        $files = [
            ...(glob(resource_path('js/arcade/games/*.js')) ?: []), ...(glob(resource_path('js/arcade/*.js')) ?: []), ...(glob(resource_path('css/*.css')) ?: []),
            ...(glob(resource_path('views/arcade/*.blade.php')) ?: []), ...(glob(resource_path('views/components/arcade/*.blade.php')) ?: []),
            ...(glob(database_path('arcade/*.php')) ?: []), ...(glob(database_path('content/arcade/*.php')) ?: []),
            app_path('Support/Arcade.php'), resource_path('views/game-hub.blade.php'),
        ];
        $this->assertGreaterThan(150, count($files));
        foreach ($files as $file) {
            if (realpath($file) === realpath(resource_path('js/arcade/games/rong-cheno.js'))) {
                continue;
            }
            $text = strtoupper((string) file_get_contents($file));
            foreach ([...self::TEACHING, '3FA34D', 'F7D038', 'RGB(63, 163, 77)', 'RGB(63,163,77)', 'RGB(247, 208, 56)', 'RGB(247,208,56)'] as $colour) {
                $this->assertStringNotContainsString($colour, $text, basename($file).' holds the teaching colour '.$colour);
            }
        }
        // the colour word is printed in navy on paper, never in the colour it names
        $this->assertMatchesRegularExpression('/\.rc-word \{[^}]*background: var\(--color-paper\);[^}]*color: var\(--color-navy\);/', $own);
        // colour is never the only cue: every colour has its everyday thing, drawn on each swatch
        foreach (array_column((require database_path('content/arcade/kids-words.php'))['colours'], 0) as $id) {
            $this->assertMatchesRegularExpression('/\b'.$id.": 'x:/", $own, $id.': a mark for this colour');
        }
        $this->assertSame([2, 1, 1], [substr_count($own, 'mark(x)'), substr_count($own, 'mark(d.c)'), substr_count($own, 'mark(c)')], 'the mark is on the paint pots, the coloured pictures and the painted picture');
        $how = implode(' ', (require database_path('arcade/rong-cheno.php'))['how']);
        foreach (['সবুজে পাতা', 'হলুদে সূর্য', 'লালে আপেল', 'কালোয় ছাতা'] as $pair) {
            $this->assertStringContainsString($pair, $how);
        }
        $this->assertStringContainsString('D502', (string) file_get_contents(base_path('docs/DESIGN.md')));
    }

    public function test_every_picture_word_is_one_the_site_teaches(): void
    {
        $pics = require database_path('content/arcade/kids-pictures.php');
        $this->assertCount(32, $pics);
        $taught = array_fill_keys(array_column(require database_path('content/bornomala.php'), 1), true);
        $learn = file_get_contents(database_path('content/learn-bengali.php')).file_get_contents(database_path('content/learn-course.php'));
        $game = file_get_contents(database_path('content/word-game.php'));
        // play-test: a pencil was labelled কলম (the drawing is now a pen), and দীপ, হৃদয় are not words a small child uses
        $this->assertSame('প্রদীপ', $pics['lamp'][0]);
        $this->assertSame('কলম', $pics['pen'][0]);
        $this->assertStringContainsString('M27 61L39 73L11 89Z', $this->js('chhobi-shobdo'), 'the pen has a nib, not a pencil\'s wooden point');
        foreach ($pics as [$word]) {
            $this->assertNotContains($word, ['দীপ', 'হৃদয়', 'যাদুকর'], 'an everyday word, in today\'s spelling');
        }
        $seen = [];
        foreach ($pics as $key => [$word, $english, $roman]) {
            $this->assertMatchesRegularExpression('/^[a-z]+$/', $key);
            $this->assertSame($word, Normalizer::normalize($word, Normalizer::FORM_C), $key.': NFC');
            $this->assertTrue(isset($taught[$word]) || str_contains($learn, "['".$word."', '") || str_contains($game, "['".$word."', '"), $key.': '.$word.' is not in the alphabet list, the বাংলা শিখি lists or the word game\'s checked list');
            $this->assertNotContains($word, $seen, $key.': a word twice');
            $seen[] = $word;
            $this->assertNotSame('', $english, $key);
            if ($roman !== '') {
                $this->assertStringContainsString("['".$word."', '".$roman."'", $learn, $key.': the Roman reading is the list\'s own');
            }
        }
        // every drawing a game uses has its word, and the games draw only what is named here
        foreach (['chhobi-shobdo', 'ki-diye-shuru', 'gunte-shikhi', 'chhaya-melao', 'bindu-joro'] as $slug) {
            $js = $this->js($slug);
            $art = substr($js, (int) strpos($js, 'const ART = {'), (int) strpos($js, "\n};", (int) strpos($js, 'const ART = {')) - (int) strpos($js, 'const ART = {'));
            preg_match_all('/^    ([a-z]+): \'/m', $art, $m);
            $this->assertNotEmpty($m[1], $slug);
            foreach ($m[1] as $key) {
                $this->assertArrayHasKey($key, $pics, $slug.': the drawing "'.$key.'" has no word');
            }
        }
    }

    /** বিন্দু জোড়ো (play-test: tiny dots, too short, a how-to that counted wrong): the dots, the bands, and what the page says. */
    public function test_join_the_dots_has_room_for_large_dots_and_its_page_counts_right(): void
    {
        $pics = require database_path('content/arcade/kids-pictures.php');
        $got = $this->node('kids');
        $dots = $got['out']['dots'];
        $bands = $got['out']['bands'];
        $this->assertCount(17, $dots);
        $this->assertCount(5, $bands, 'five pictures a round');
        $this->assertEqualsCanonicalizing(array_keys($dots), array_merge(...$bands), 'every drawing is in one band');
        $counts = [];
        foreach ($dots as $key => $list) {
            $this->assertArrayHasKey($key, $pics, $key.': a drawing with a word');
            $points = array_values(array_filter($list, 'is_array'));
            $counts[$key] = count($points);
            $this->assertGreaterThanOrEqual(5, count($points), $key);
            $this->assertLessThanOrEqual(14, count($points), $key);
            foreach ($points as $a => $p) {
                foreach (array_slice($points, $a + 1) as $q) {
                    // a dot is drawn 38px wide on a sheet whose 100 units are about 270px: 16 units keep two dots apart
                    $this->assertGreaterThanOrEqual(16, hypot($p[0] - $q[0], $p[1] - $q[1]), $key.': two dots too close for large dots');
                }
            }
        }
        // each band is longer than the one before, so every picture of a round has more dots than the last
        $last = 0;
        foreach ($bands as $band) {
            $n = array_map(fn ($key) => $counts[$key], $band);
            $this->assertGreaterThan($last, min($n), implode(', ', $band));
            $last = max(array_diff($n, [14]) ?: $n);
        }
        $this->assertSame([5, 6], [min(array_map(fn ($k) => $counts[$k], $bands[0])), max(array_map(fn ($k) => $counts[$k], $bands[0]))]);
        $this->assertSame([7], array_values(array_unique(array_map(fn ($k) => $counts[$k], $bands[1]))));
        $this->assertSame([8], array_values(array_unique(array_map(fn ($k) => $counts[$k], $bands[2]))));
        $this->assertSame([9], array_values(array_unique(array_map(fn ($k) => $counts[$k], $bands[3]))));
        $this->assertEqualsCanonicalizing([10, 14], array_values(array_unique(array_map(fn ($k) => $counts[$k], $bands[4]))));
        // the page says exactly that
        $d = require database_path('arcade/bindu-joro.php');
        $this->assertStringContainsString('এক বারে পাঁচটা ছবি', $d['how'][2]);
        $this->assertStringContainsString('প্রথমটায় পাঁচ বা ছ\'টা বিন্দু, তারপর সাত, আট, নয়, আর শেষেরটায় দশ বা চোদ্দো', $d['how'][2]);
        $this->assertStringContainsString('সতেরোটা', $d['qa'][0][1]);
        $this->assertSame(5, $d['score']['max']);
        $this->assertStringContainsString('min(38px, 10.5vw)', $this->js('bindu-joro'), 'the dots are drawn large');
    }

    /**
     * Play-test MUST-FIX: প্রথম বর্ণ কোনটি? printed the word "null" after every revealed word. A stand-in for the page
     * plays every children's game (Bengali, Bengali with 1 2 3, English) by tapping what can be tapped, and reads
     * every text and label the game shows: none may read null, undefined or NaN, and every game must reach its end.
     */
    public function test_no_text_of_a_childrens_game_can_read_null_or_undefined(): void
    {
        $got = $this->node('kids');
        $this->assertSame([], $got['bad']);
        foreach (self::SLUGS as $slug) {
            $this->assertGreaterThanOrEqual(6, $got['games'][$slug] ?? 0, $slug.': rounds played to the end');
            // new children go in through the kit's fill(), which leaves an empty place out
            $this->assertDoesNotMatchRegularExpression('/(?<!node)\.replaceChildren\(\.\.\./', $this->js($slug), $slug.': replaceChildren(...list) prints a null in the list as the word "null"');
        }
    }

    /** @return array{games: array<string, int>, bad: list<string>, out: array<string, mixed>} */
    private function node(string $shelf): array
    {
        static $seen = [];
        if (isset($seen[$shelf])) {
            return $seen[$shelf];
        }
        $data = [];
        foreach (self::SLUGS as $slug) {
            $data[$slug] = ((require database_path('arcade/'.$slug.'.php'))['data'])('2026-12-28', 'sohoj');
        }
        // what the page gets holds no empty value a game could print
        $this->assertStringNotContainsString('null', json_encode($data, JSON_UNESCAPED_UNICODE));

        return $seen[$shelf] = self::play($this, $shelf, $data);
    }

    /**
     * Runs the stand-in page (node) over the games of a shelf ("kids" or "duo"); also used by ArcadeDuoTest.
     *
     * @return array{games: array<string, int>, bad: list<string>, out: array<string, mixed>}
     */
    public static function play(TestCase $test, string $shelf, array $data = []): array
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $test->markTestSkipped('node is not installed here');
        }
        $script = <<<'JS'
        // A small stand-in for the page (no browser): mounts a game file, taps what can be tapped, lets the game's own timers
        // run, and reads every text and label the game shows. usage: node <this> <games dir> <kids|duo> [data.json]
        import fs from 'node:fs';
        const [dir, shelf, dataFile] = process.argv.slice(2);
        const DATA = dataFile ? JSON.parse(fs.readFileSync(dataFile, 'utf8')) : {};
        const G = {};
        const seeded = (seed) => { let a = seed >>> 0; const next = () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; }; next.next = next; next.int = (n) => Math.floor(next() * n); next.pick = (l) => l[next.int(l.length)]; next.shuffle = (list) => { const out = [...list]; for (let i = out.length - 1; i > 0; i--) { const j = next.int(i + 1); [out[i], out[j]] = [out[j], out[i]]; } return out; }; return next; };
        const chance = seeded(20261225);
        Math.random = chance;
        class Node {
            constructor(tag) { this.tag = tag; this.kids = []; this.attrs = {}; this.on = {}; this.parentNode = null; this.html = ''; this.style = { setProperty() {} }; const self = this;
                this.classList = { add: (...c) => self.cls(c, 1), remove: (...c) => self.cls(c, 0), toggle: (c, f) => { const has = self.classes().includes(c), want = f === undefined ? !has : Boolean(f); self.cls([c], want); return want; }, contains: (c) => self.classes().includes(c) }; }
            classes() { return (this.attrs.class || '').split(/\s+/).filter(Boolean); }
            cls(list, addIt) { let c = this.classes(); for (const x of list) { c = c.filter((y) => y !== x); if (addIt) c.push(x); } this.attrs.class = c.join(' '); }
            get className() { return this.attrs.class || ''; } set className(v) { this.attrs.class = String(v); }
            get disabled() { return 'disabled' in this.attrs; } set disabled(v) { if (v) this.attrs.disabled = ''; else delete this.attrs.disabled; }
            get hidden() { return 'hidden' in this.attrs; } set hidden(v) { if (v) this.attrs.hidden = ''; else delete this.attrs.hidden; }
            get dataset() { const o = {}; for (const [k, v] of Object.entries(this.attrs)) if (k.startsWith('data-')) o[k.slice(5)] = v; return o; }
            get offsetWidth() { return 0; }
            get children() { return this.kids.filter((k) => k instanceof Node); }
            get firstChild() { return this.kids[0] ?? null; } get lastChild() { return this.kids[this.kids.length - 1] ?? null; }
            get textContent() { return this.kids.map((k) => (k instanceof Node ? k.textContent : k)).join(''); }
            set textContent(v) { this.kids.forEach((k) => { if (k instanceof Node) k.parentNode = null; }); this.kids = [String(v)]; }      // as a browser does: null becomes the word "null"
            set innerHTML(v) { this.kids = []; this.html = String(v); }
            setAttribute(k, v) { this.attrs[k] = String(v); } getAttribute(k) { return k in this.attrs ? this.attrs[k] : null; } removeAttribute(k) { delete this.attrs[k]; }
            take(items) { return items.map((k) => { if (k instanceof Node) { if (k.parentNode) k.parentNode.kids = k.parentNode.kids.filter((x) => x !== k); k.parentNode = this; return k; } return String(k); }); }
            append(...items) { this.kids.push(...this.take(items)); }
            replaceChildren(...items) { this.kids.forEach((k) => { if (k instanceof Node) k.parentNode = null; }); this.kids = []; this.append(...items); }
            replaceWith(node) { const p = this.parentNode, i = p.kids.indexOf(this); const [n] = p.take([node]); p.kids[i] = n; this.parentNode = null; }
            all(out = []) { for (const k of this.kids) if (k instanceof Node) { out.push(k); k.all(out); } return out; }
            is(sel) { const m = sel.match(/^([a-z]+)?((?:\.[\w-]+)*)(:not\(\[(\w+)\]\))?$/); if (!m) throw new Error('selector ' + sel); return (!m[1] || this.tag === m[1]) && m[2].split('.').filter(Boolean).every((c) => this.classes().includes(c)) && (!m[4] || !(m[4] in this.attrs)); }
            querySelectorAll(sel) { return this.all().filter((n) => n.is(sel)); } querySelector(sel) { return this.querySelectorAll(sel)[0] ?? null; }
            closest(sel) { for (let n = this; n; n = n.parentNode) if (n.is(sel)) return n; return null; }
            contains(n) { for (; n; n = n.parentNode) if (n === this) return true; return false; }
            focus() { document.activeElement = this; }
            getBoundingClientRect() { return { left: 0, top: 0, x: 0, y: 0, width: 300, height: 300 }; }
            fire(type, extra = {}) { const e = { type, target: this, detail: 0, key: '', clientX: 150, clientY: 150, preventDefault() {}, ...extra }; for (let n = this; n; n = n.parentNode) for (const fn of n.on[type] || []) { e.currentTarget = n; fn(e); } }
            click() { if (!this.disabled) this.fire('click'); }
        }
        let tick = 0;
        Object.defineProperty(globalThis, 'performance', { value: { now: () => (tick += 3) }, configurable: true });      // the computer's thinking time is counted in steps, not seconds: the same on every machine
        globalThis.document = { activeElement: null };
        globalThis.window = { speechSynthesis: undefined };
        globalThis.hpArcade = { mount: (s, d) => { G[s] = d; } };
        const el = (tag, attrs = {}, kids = []) => {                      // the shell's own helper (resources/js/arcade/shell.js)
            const node = new Node(tag);
            for (const [k, v] of Object.entries(attrs)) {
                if (k === 'svg' || v === null || v === undefined || v === false) continue;
                if (k === 'text') node.textContent = v; else if (k === 'html') node.innerHTML = v; else if (k.startsWith('on')) (node.on[k.slice(2)] ??= []).push(v); else node.setAttribute(k, v === true ? '' : v);
            }
            [].concat(kids).forEach((kid) => kid !== null && kid !== undefined && node.append(kid));
            return node;
        };
        const BN = '০১২৩৪৫৬৭৮৯', seg = new Intl.Segmenter('bn', { granularity: 'grapheme' });
        const BAD = /null|undefined|NaN|\[object|Infinity/;
        const report = { games: {}, bad: [], out: {} };
        const fail = (...a) => { if (report.bad.length < 25) report.bad.push(a.join(' ')); };
        const round = (slug, level, lang, latin, mode, taps) => {
            const stage = new Node('div'), timers = [], said = [], store = { m: mode };
            let now = 0, result = null, ended = 0;
            const read = (where) => {
                const texts = [...said.splice(0)];
                for (const n of [stage, ...stage.all()]) { for (const k of n.kids) if (!(k instanceof Node)) texts.push(k); for (const [k, v] of Object.entries(n.attrs)) if (k !== 'class' && k !== 'style') texts.push(v); if (n.html) texts.push(n.html.replace(/<[^>]*>/g, ' ')); }
                for (const t of texts) if (BAD.test(t)) fail(slug, level, lang, where + ':', JSON.stringify(t.slice(0, 80)));
            };
            const ctx = {
                slug, lang, level, kids: Boolean(DATA[slug]), kind: 'x', mode: 'daily', stage: 0, day: '2026-12-28', reduced: false, test: true, data: DATA[slug] || null, shared: {},
                rng: () => seeded(7), random: () => chance, t: (bn, en) => (lang === 'en' ? en : bn), digits: (n) => (latin ? String(n) : String(n).replace(/[0-9]/g, (c) => BN[c])),
                clusters: (w) => [...seg.segment(w)].map((s) => s.segment), el, css() {}, on: (t, type, fn) => { (t.on[type] ??= []).push(fn); }, keys() {}, drag() {}, loop() {},
                later: (fn, ms = 0) => { timers.push({ at: now + ms, fn }); }, elapsed: () => now / 1000, start() {}, score(n) { said.push(String(n)); },
                finish: (r) => { result = r; ended++; said.push(String(r.title ?? ''), String(r.text ?? ''), String(r.share ?? '')); if (r.score !== undefined && !Number.isFinite(r.score)) fail(slug, 'score', r.score); },
                best: () => null, played: () => null, store: { get: (k, d) => (k in store ? store[k] : d), set: (k, v) => { store[k] = v; } },
                bag: (name, count) => { let left = []; return () => { if (!left.length) left = chance.shuffle([...Array(count).keys()]); return left.pop(); }; },
                milestones: () => () => {}, near: (t) => said.push(String(t)), toast: (t) => said.push(String(t)), announce: (t) => said.push(String(t)), haptic() {}, sound() {}, adBreak: async () => false, reward: async () => false,
            };
            const game = G[slug], handle = game.init.call(game, stage, ctx);
            read('start');
            let games = 0, guard = 0;
            while (taps > 0 && guard++ < 20000) {
                const can = stage.all().filter((n) => ((n.tag === 'button' && !n.disabled && !n.hidden) || n.attrs.role === 'button'));
                const play = can.filter((n) => (n.closest('.dv-body') || n.closest('.kd-body')) && !('aria-pressed' in n.attrs)), other = can.filter((n) => !play.includes(n));
                const due = timers.length && (!play.length || chance() < .8);
                const lit = play.filter((n) => /\bis-(to|can|ok)\b/.test(n.attrs.class || ''));          // what the board marks as playable, as a person would see it
                if (result) { games++; result = null; timers.length = 0; if (games >= 3) break; stage.replaceChildren(); game.init.call(game, stage, ctx); read('again'); continue; }
                if (due) { timers.sort((a, b) => a.at - b.at); const t = timers.shift(); now = Math.max(now, t.at); t.fn(); }
                else if (!play.length && !timers.length) { if (!other.length) break; chance.pick(other).click(); taps--; }
                else { const n = other.length && chance() < .02 ? chance.pick(other) : chance.pick(lit.length && chance() < .9 ? lit : play); if (n.attrs.role === 'button') n.fire('pointerdown'); else n.click(); taps--; if (handle && handle.redraw && chance() < .02) handle.redraw(); }
                read('play');
            }
            return { ended: games, guard };
        };
        const load = (slug) => { (0, eval)(fs.readFileSync(dir + '/' + slug + '.js', 'utf8')); return G[slug]; };
        if (shelf === 'kids') {
            for (const slug of Object.keys(DATA)) { load(slug); report.games[slug] = 0; for (const [lang, latin] of [['bn', false], ['bn', true], ['en', true]]) for (let k = 0; k < 2; k++) report.games[slug] += round(slug, 'sohoj', lang, latin, 'ai', 1200).ended; }
            // বিন্দু জোড়ো: the dots of every drawing, and the bands a round takes them from
            report.out.dots = G['bindu-joro'].dots; report.out.bands = G['bindu-joro'].bands;
        }
        if (shelf === 'duo') {
            const DUO = ['katakuti', 'ghor-dokhol', 'ke-age', 'char-sari', 'bhela-dubi', 'sholo-guti', 'guti-katakati', 'ulte-dokhol', 'pashar-dour'];
            for (const slug of DUO) {
                load(slug); report.games[slug] = 0;
                const slow = ['sholo-guti', 'guti-katakati', 'ulte-dokhol'].includes(slug);          // their computer thinks for real: fewer games against it
                for (const [level, mode, latin, n] of [['sohoj', 'ai', false, slow ? 1 : 2], ['sohoj', '2p', true, 1], ['majhari', 'ai', false, slow ? 1 : 2], ['kothin', '2p', false, 1]]) for (let k = 0; k < n; k++) report.games[slug] += round(slug, level, 'bn', latin, mode, 900).ended;
            }
            const any = (l) => l[Math.floor(chance() * l.length)];
            const sign = (R, s, side) => { const e = R.end(s); return e === null ? null : e === 0 ? 0 : (e > 0) === (side === 0) ? 1 : -1; };
            const bot = (lab, R, s, lv) => { let m; lab.think(lv.greedy ? R.greedy : R, s, { ...lv, ms: 1e12, wait: 0 }, (fn) => fn(), (x) => { m = x; }); return m; };
            // a beginner: takes a win that is there, sees the other side's win-in-one `block` of the time, else plays `pick`
            const novice = (block, pick = any) => (R, s) => {
                const ms = R.moves(s), me = s.t, win = ms.find((m) => sign(R, R.play(s, m), me) === 1);
                if (win !== undefined) return win;
                if (chance() < block) { const safe = ms.filter((m) => { const n = R.play(s, m); return sign(R, n, me) !== null || !R.moves(n).some((o) => sign(R, R.play(n, o), me) === -1); }); if (safe.length) return pick(safe, R, s); }
                return pick(ms, R, s);
            };
            const taker = (l) => { const x = Math.max(...l.map((m) => m.x.length)); return any(l.filter((m) => m.x.length === x)); };
            const greedy = (l, R, s) => { let best = [], top = -99; for (const m of l) { let c = 0; for (const q of R.play(s, m).b) if (q === s.t) c++; if (c > top) { top = c; best = [m]; } else if (c === top) best.push(m); } return any(best); };
            /* n games of a beginner against the computer at a level: [won, level, lost] in hundredths, and the longest game */
            const series = (lab, R, lv, human, n) => {
                let w = 0, d = 0, longest = 0;
                for (let g = 0; g < n; g++) {
                    const me = g % 2; let s = R.start((g >> 1) % 2), plies = 0;
                    while (R.end(s) === null) { s = R.play(s, s.t === me ? human(R, s) : bot(lab, R, s, lv)); plies++; }
                    const r = sign(R, s, me); if (r === 1) w++; else if (r === 0) d++;
                    longest = Math.max(longest, plies);
                }
                return [Math.round(100 * w / n), Math.round(100 * d / n), Math.round(100 * (n - w - d) / n), longest];
            };
            const easy = report.out.easy = {};
            let lab = G.katakuti.lab;
            easy['katakuti 3'] = series(lab, lab.rules(3, 3, false), lab.levels[3].sohoj, novice(.5), 120);
            easy['katakuti m'] = series(lab, lab.rules(3, 3, true), lab.levels.m.sohoj, novice(.5), 120);
            easy['katakuti 5'] = series(lab, lab.rules(5, 4, false), lab.levels[5].sohoj, novice(.5), 60);
            report.out.hard3 = series(lab, lab.rules(3, 3, false), lab.levels[3].kothin, novice(1), 30);
            lab = G['char-sari'].lab; easy['char-sari'] = series(lab, lab.rules(), lab.levels.sohoj, novice(.5), 80);
            lab = G['ulte-dokhol'].lab; easy['ulte-dokhol'] = series(lab, lab.rules(), lab.levels.sohoj, (R, s) => greedy(R.moves(s), R, s), 30);
            lab = G['sholo-guti'].lab; easy['sholo-guti 16'] = series(lab, lab.rules(false), lab.levels.sohoj, (R, s) => taker(R.moves(s)), 12); easy['sholo-guti 12'] = series(lab, lab.rules(true), lab.levels.sohoj, (R, s) => taker(R.moves(s)), 16);
            lab = G['guti-katakati'].lab; easy['guti-katakati'] = series(lab, lab.rules(), lab.levels.sohoj, novice(1, taker), 16);

            // ষোলো গুটি: who has won when the moves are used up, on both boards
            report.out.sholo = [false, true].map((small) => {
                const R = G['sholo-guti'].lab.rules(small), s0 = R.start(0), mine = [], yours = [];
                s0.b.forEach((q, i) => { if (q === 0) mine.push(i); else if (q === 1) yours.push(i); });
                const at = (keep0, keep1, n) => { const b = s0.b.slice(); mine.slice(keep0).forEach((i) => { b[i] = -1; }); yours.slice(keep1).forEach((i) => { b[i] = -1; }); return R.end({ b, c: [keep0, keep1], t: 0, n, hot: false }); };
                return { points: R.N, cap: R.CAP, start: s0.c, oneVsTwelve: Math.sign(at(1, 12, R.CAP)), twelveVsOne: Math.sign(at(12, 1, R.CAP)), equal: at(5, 5, R.CAP), before: at(1, 12, R.CAP - 1), none: Math.sign(at(0, 3, 10)) };
            });
            // গুটি কাটাকাটি: the quiet-moves rule gives the game to the side with more pieces
            { const R = G['guti-katakati'].lab.rules(), s0 = R.start(0), b = s0.b.slice(); let dropped = 0; for (let i = 0; i < 64 && dropped < 5; i++) if (b[i] < 0) { b[i] = 0; dropped++; }
              report.out.guti = { quiet: R.QUIET, more: Math.sign(R.end({ b, t: 0, q: R.QUIET, hot: false })), equal: R.end({ b: s0.b, t: 0, q: R.QUIET, hot: false }), before: R.end({ b, t: 0, q: R.QUIET - 1, hot: false }) }; }
            // কাটাকুটি: in তিন গুটি a side never has more than three marks, and a full classic board with no line is level
            { const R = G.katakuti.lab.rules(3, 3, true); let s = R.start(0), most = 0; for (let i = 0; i < 400 && R.end(s) === null; i++) { s = R.play(s, any(R.moves(s))); most = Math.max(most, s.b.filter((q) => q === 0).length, s.b.filter((q) => q === 1).length); } report.out.three = { most, cap: R.CAP }; }
            // কে আগে: the table agrees with the known answers, and every card of every level has a fair target for either opener
            { const { rules, cards } = G['ke-age'].lab, plain = rules([1, 2, 3], 0, 0), flip = rules([1, 2, 3], 1, 0), two = rules([1, 2, 3], 0, 0);
              for (let t = 1; t <= 40; t++) { if (plain.wins([t], 0) !== (t % 4 !== 0)) fail('ke-age: 1-2-3 to', t); if (flip.wins([t], 0) !== (t % 4 !== 1)) fail('ke-age: the upside-down rule to', t); }
              for (let a = 1; a <= 9; a++) for (let b = 1; b <= 9; b++) if (two.wins([a, b], 0) !== ((a % 4) !== (b % 4))) fail('ke-age: two rows', a, b);
              report.out.cards = {};
              for (const [level, L] of Object.entries(cards)) { report.out.cards[level] = L.cards.length; for (const c of L.cards) { const R = rules(c.S, c.misere, c.ban), r = c.two ? L.two : L.T; let win = 0, lose = 0;
                  for (let a = r[0]; a <= r[1]; a++) for (let b = c.two ? r[0] : 0; b <= (c.two ? r[1] : 0); b++) { const T = c.two ? [a, b] : [a]; if (R.wins(T, 0)) win++; else lose++;
                      // whatever the position, a move the table calls good leaves the other side lost
                      for (const m of R.good(T, 0)) { const left = R.after(T, m); if (!R.full(left) && R.wins(left, m[1])) fail('ke-age: a good move that is not', level, JSON.stringify(c), T); } }
                  if (!win || !lose) fail('ke-age: no fair target for one of the openers', level, JSON.stringify(c)); if (c.misere && (c.ban || c.S[0] !== 1)) fail('ke-age: the upside-down rule needs +1 and no bar', level); } } }
            // ঘর দখল: a touch on a line that is drawn draws nothing; a touch beside a free line draws that line
            { const stage = new Node('div');
              G['ghor-dokhol'].init(stage, { slug: 'ghor-dokhol', lang: 'bn', level: 'sohoj', test: true, reduced: false, random: () => chance, digits: String, t: (bn) => bn, el, css() {}, on: (t, type, fn) => { (t.on[type] ??= []).push(fn); }, keys() {}, later() {}, start() {}, score() {}, finish() {}, store: { get: (k, d) => (k === 'm' ? '2p' : d), set() {} }, bag: () => () => 0, announce() {}, haptic() {}, sound() {}, toast() {} });
              const hp = stage.querySelector('.gd').hp, [mx, my] = hp.mid[0];
              const free = hp.lineAt(mx, my + .1, 90); hp.on[0] = 1;
              report.out.line = { free, onDrawn: hp.lineAt(mx, my, 90), nearDrawn: hp.lineAt(mx + .2, my + .08, 90), besideFree: hp.lineAt(mx - .45, my + .5, 90), nowhere: hp.lineAt(mx, my - 2, 90) }; }
        }
        console.log(JSON.stringify(report));
        JS;
        $file = tempnam(sys_get_temp_dir(), 'arcplay');
        $json = $file.'.json';
        file_put_contents($file.'.mjs', preg_replace('/^        /m', '', $script));
        file_put_contents($json, json_encode($data, JSON_UNESCAPED_UNICODE));
        try {
            $run = new Process([$node, $file.'.mjs', base_path('resources/js/arcade/games'), $shelf, ...($data ? [$json] : [])]);
            $run->setTimeout(240);
            $run->run();
            $test->assertTrue($run->isSuccessful(), $run->getErrorOutput());

            return json_decode(trim($run->getOutput()), true);
        } finally {
            @unlink($file);
            @unlink($file.'.mjs');
            @unlink($json);
        }
    }

    public function test_letters_numbers_colours_and_shapes_come_from_the_sites_lists(): void
    {
        $w = require database_path('content/arcade/kids-words.php');
        $listed = $this->listed();

        $this->assertCount(47, $w['letters'], '11 vowels and 36 consonants; the three signs that cannot stand alone are left out');
        $alphabet = [];
        foreach (require database_path('content/bornomala.php') as $row) {
            $alphabet[$row[0]] = $row[1];
        }
        $letters = array_column($w['letters'], 0);
        $this->assertSame($letters, array_values(array_unique($letters)), 'no letter twice');
        foreach ($w['letters'] as [$letter, $word, , $sound]) {
            if ($letter === 'য') {
                // play-test: the alphabet page's যাদুকর is an older spelling (জাদুকর today, which no longer begins with য)
                $this->assertSame('যন্ত্র', $word);
                $this->assertStringContainsString("['যন্ত্র', '", file_get_contents(database_path('content/learn-course.php')).file_get_contents(database_path('content/learn-bengali.php')));
            } else {
                $this->assertSame($alphabet[$letter], $word, $letter.': the alphabet page\'s own word');
            }
            $this->assertStringContainsString($letter, $word, $letter.': the word shows the letter');
            $this->assertNotSame('', $sound, $letter.': a sound from the course');
            $this->assertSame($letter, Normalizer::normalize($letter, Normalizer::FORM_C));
        }
        // the look-alike table of বর্ণ চেনো names only letters of the list
        preg_match("/nfc\('([^']+)'\)/u", $this->js('borno-cheno'), $m);
        foreach (explode('|', $m[1]) as $row) {
            [$k, $v] = explode(':', $row);
            foreach ([$k, ...explode(' ', $v)] as $letter) {
                $this->assertContains(Normalizer::normalize($letter, Normalizer::FORM_C), $letters, 'look-alike '.$letter);
            }
            $this->assertNotContains($k, explode(' ', $v), $k.' is not its own look-alike');
        }

        $this->assertSame(['এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়', 'দশ'], array_column($w['numbers'], 0));
        $this->assertSame(['one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'], array_column($w['numbers'], 1));

        // play-test: the logo's peach was called সোনালি. Each colour has the name a parent would say for that swatch.
        // D502 (owner): a true green and yellow are added in this game alone; নীল is the deeper logo blue; কালো is the
        // navy, the darkest ink there is; no কমলা, because the darker peach is not honestly orange
        $this->assertSame(['lal' => 'লাল', 'nil' => 'নীল', 'sobuj' => 'সবুজ', 'holud' => 'হলুদ', 'shada' => 'সাদা', 'golapi' => 'গোলাপি', 'kalo' => 'কালো'], array_column($w['colours'], 1, 0));
        $this->assertSame(['green', 'yellow'], [$w['colours'][2][2], $w['colours'][3][2]]);
        $this->assertSame(1, preg_match("/const HEX = \{ lal: '#CB1B32', nil: '#1A86C2', sobuj: '#3FA34D', holud: '#F7D038', shada: '#FFFFFF', golapi: '#F08D90', kalo: '#13212C' \};/", $this->js('rong-cheno')));
        $this->assertStringNotContainsString('কমলা', implode(' ', (require database_path('arcade/rong-cheno.php'))['how']));
        $this->assertStringNotContainsString('সোনালি', implode(' ', (require database_path('arcade/rong-cheno.php'))['how']));
        foreach ($w['colours'] as [$id, $word]) {
            $this->assertArrayHasKey($word, $listed, $word.' is not in the site\'s lists');
            $this->assertStringContainsString($id.": '#", $this->js('rong-cheno'), $id.': the game has this colour');
        }

        $this->assertCount(10, $w['shapes']);
        $this->assertNotContains('হৃদয়', array_column($w['shapes'], 0), 'everyday words');
        foreach ($w['shapes'] as $key => [$name, $english]) {
            foreach (explode(' ', $name) as $part) {
                $this->assertArrayHasKey($part, $listed, $part.' is not in the site\'s lists');
            }
            $this->assertSame($name, Normalizer::normalize($name, Normalizer::FORM_C));
            $this->assertNotSame('', $english);
            $this->assertMatchesRegularExpression('/\b'.$key.': \'/', $this->js('akar-melao'), $key.': the game draws this shape');
        }
    }
}
