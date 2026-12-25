<?php

namespace Tests\Feature;

use App\Support\Arcade;
use App\Support\ArcadeScores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D494: the logic and memory games of the খেলাঘর built in group "logicB": seven on the shelf সংখ্যা ও বুদ্ধি and six on
 * স্মৃতি. Every game here is made in the browser from chance or a seed (no word list, no fact), so what is checked on
 * the server is the page, the texts, the level notes, the path and the score rule.
 */
class ArcadeLogicBTest extends TestCase
{
    use RefreshDatabase;

    /** slug => [group, kind, a path of stages] */
    private const GAMES = [
        'rong-dhalo' => ['logic', 'endless', true],
        'bol-sajao' => ['logic', 'endless', true],
        'rani-boshao' => ['logic', 'daily', true],
        'phul-khojo' => ['logic', 'endless', true],
        'tin-khunti' => ['logic', 'endless', true],
        'golokdhadha' => ['logic', 'daily', true],
        'mil-khojo' => ['logic', 'endless', true],
        'ek-theke-pochish' => ['memory', 'endless', false],
        'jora-melao' => ['memory', 'endless', false],
        'sur-mone-rakho' => ['memory', 'endless', false],
        'rong-na-naam' => ['memory', 'endless', false],
        'ki-bodlalo' => ['memory', 'endless', false],
        'poth-mone-rakho' => ['memory', 'endless', false],
    ];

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

    /** The games of this group that are switched on. @return array<string, array<string, mixed>> */
    private function ready(): array
    {
        return array_intersect_key(Arcade::playable(), self::GAMES);
    }

    public function test_the_detail_files_are_complete(): void
    {
        foreach (self::GAMES as $slug => [$group, $kind, $path]) {
            $this->assertFileExists(Arcade::detailPath($slug), $slug);
            $this->assertFileExists(Arcade::scriptPath($slug), $slug);
            $g = Arcade::all()[$slug];
            $d = Arcade::detail($slug);
            $this->assertSame($group, $g['group'], $slug);
            $this->assertSame($kind, $g['kind'], $slug);
            foreach (['ready', 'fun', 'since', 'how', 'levels', 'qa', 'score', 'pool'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark, not the author');
            $this->assertSame('generated', $d['pool'], $slug.': made from chance or a seed, no list');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug.': how to play');
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug.': questions');
            $this->assertLessThanOrEqual(3, count($d['qa']), $slug.': questions');
            foreach ($d['qa'] as $qa) {
                $this->assertCount(2, $qa, $slug);
                $this->assertStringEndsWith('?', $qa[0], $slug);
                $this->assertGreaterThan(40, mb_strlen($qa[1]), $slug.': a real answer');
            }
            // three honest levels, each saying what changes
            $this->assertSame(['sohoj', 'majhari', 'kothin'], array_keys($d['levels']), $slug);
            $this->assertCount(3, array_unique($d['levels']), $slug.': the levels differ');
            foreach ($d['levels'] as $level => $note) {
                $this->assertGreaterThan(20, mb_strlen($note), $slug.' '.$level);
                $this->assertMatchesRegularExpression('/[০-৯]|এক|দু|তিন|চার|ছ|সাত|বারো|ষোলো/u', $note, $slug.' '.$level.': the note names a number that changes');
            }
            // the score rule the server checks
            $this->assertContains($d['score']['dir'], ['high', 'low'], $slug);
            $this->assertCount(2, $d['score']['unit'], $slug);
            $this->assertGreaterThan(0, $d['score']['max'], $slug);
            $this->assertGreaterThanOrEqual(2, $d['score']['min_secs'], $slug);
            // the পথ: sixty stages a level for the puzzles, made in the browser from the stage's seed
            $this->assertSame($path ? 60 : null, $d['path'] ?? null, $slug);
            // an endless run that changes as it goes says how
            if (! $path && $slug !== 'ek-theke-pochish' && $slug !== 'jora-melao') {
                $this->assertNotEmpty($d['ramp'] ?? '', $slug.': the curve is published');
            }
            // every text is NFC Bengali with no placeholder
            foreach ([...$d['how'], ...array_values($d['levels']), ...array_merge(...$d['qa'])] as $text) {
                $this->assertSame(\Normalizer::normalize($text, \Normalizer::FORM_C), $text, $slug);
                $this->assertMatchesRegularExpression('/\p{Bengali}/u', $text, $slug);
                $this->assertDoesNotMatchRegularExpression('/\[|\]|TODO|lorem/i', $text, $slug);
            }
        }
    }

    public function test_every_ready_game_answers_with_its_how_to(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $r = $this->get('/khela/'.$slug.'/')->assertOk();
            $r->assertSee($g['bn']);
            $r->assertSee($g['how'][0]);
            $r->assertSee($g['qa'][0][0]);
            $r->assertSee('data-arcade=', false);
            foreach ($g['levels'] as $note) {
                $r->assertSee($note);
            }
            // without the trailing slash it goes to the address with one
            $this->get('/khela/'.$slug)->assertRedirect();
        }
        $this->assertNotEmpty($this->ready(), 'at least one game of the group is switched on');
    }

    public function test_the_page_config_carries_levels_seeds_and_the_path(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertSame(1, preg_match('/data-arcade="([^"]+)"/', $html, $m), $slug);
            $cfg = json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
            $this->assertSame($slug, $cfg['slug']);
            $this->assertSame(['sohoj', 'majhari', 'kothin'], array_column($cfg['levels'], 'key'), $slug);
            $this->assertSame(self::GAMES[$slug][2] ? 60 : 0, $cfg['path'], $slug);
            // the day's seed, one per level, differing between levels: the same puzzle for everyone that day
            $this->assertCount(3, array_unique($cfg['seeds']), $slug);
            $this->assertSame($cfg['seeds'], json_decode(html_entity_decode(preg_match('/data-arcade="([^"]+)"/', $this->get('/khela/'.$slug.'/')->getContent(), $again) ? $again[1] : '', ENT_QUOTES), true)['seeds'], $slug);
        }
    }

    public function test_only_the_two_daily_puzzles_feed_the_league(): void
    {
        foreach (self::GAMES as $slug => [, $kind]) {
            $g = Arcade::all()[$slug];
            foreach (['sohoj', 'majhari', 'kothin'] as $level) {
                $max = Arcade::leagueMax($g, $level);
                $kind === 'daily' ? $this->assertGreaterThan(0, $max, $slug) : $this->assertSame(0, $max, $slug.': an endless game never feeds the league');
            }
        }
        $this->assertSame([20, 30, 50], array_map(fn ($l) => Arcade::leagueMax(Arcade::all()['rani-boshao'], $l), ['sohoj', 'majhari', 'kothin']));
    }

    public function test_score_rules_pass_an_honest_best_and_refuse_an_impossible_one(): void
    {
        // [slug, an honest very good score, the seconds it takes, a score nobody can make, in how many seconds]
        $cases = [
            ['rong-dhalo', 160, 25, 2000, 60], ['bol-sajao', 200, 30, 201, 60], ['rani-boshao', 100, 40, 101, 60],
            ['phul-khojo', 270, 20, 431, 60], ['tin-khunti', 100, 20, 101, 60], ['golokdhadha', 100, 15, 101, 60],
            ['mil-khojo', 170, 6, 201, 60], ['jora-melao', 650, 90, 4001, 120], ['sur-mone-rakho', 12, 120, 40, 20],
            ['rong-na-naam', 150, 70, 600, 30], ['ki-bodlalo', 150, 70, 600, 30], ['poth-mone-rakho', 60, 90, 300, 30],
        ];
        foreach ($cases as [$slug, $good, $secs, $bad, $badSecs]) {
            $g = Arcade::all()[$slug];
            $this->assertNull(ArcadeScores::refuse($g, $good, $secs), $slug.': an honest best is taken');
            $this->assertNotNull(ArcadeScores::refuse($g, $bad, $badSecs), $slug.': an impossible score is refused');
            $this->assertNotNull(ArcadeScores::refuse($g, $good, 1), $slug.': sent too soon');
        }
        // ১ থেকে ২৫ is scored by its time: lower is better, and nobody is faster than the server's own clock
        $g = Arcade::all()['ek-theke-pochish'];
        $this->assertSame('low', $g['score']['dir']);
        $this->assertNull(ArcadeScores::refuse($g, 22, 23));
        $this->assertNotNull(ArcadeScores::refuse($g, 3, 4), 'twenty-five taps in three seconds');
        $this->assertNotNull(ArcadeScores::refuse($g, 20, 60), 'a time shorter than the round lasted');
        $this->assertNotNull(ArcadeScores::refuse($g, 601, 601));
    }

    /** What the play-test found and the rework changed: each fix has a line here so it cannot quietly come back. */
    public function test_the_play_test_fixes_stay(): void
    {
        $js = fn (string $slug) => file_get_contents(Arcade::scriptPath($slug));
        $how = fn (string $slug) => implode(' ', Arcade::detail($slug)['how']);

        // রং না নাম: no two inks that look alike (peach beside pink), and shapes for eyes that cannot tell colours
        $rn = $js('rong-na-naam');
        $this->assertSame(1, preg_match('/const INKS = (\[\[.*?\]\])/u', $rn, $m));
        $this->assertStringNotContainsString('পিচ', $m[1]);
        $this->assertStringNotContainsString('#EFC08D', $m[1]);
        $this->assertSame(4, preg_match_all('/#[0-9A-F]{6}/', $m[1], $inks));
        $this->assertSame(4, count(array_unique($inks[0])));
        $this->assertStringContainsString('চিহ্ন দেখাও', $rn);
        $this->assertStringContainsString('চিহ্ন দেখাও', $how('rong-na-naam'));
        $this->assertStringNotContainsString('পিচ', json_encode(Arcade::detail('rong-na-naam'), JSON_UNESCAPED_UNICODE));

        // ১ থেকে ২৫, hard: the wrong-tap line never names the hidden next number
        $this->assertStringContainsString("level === 'kothin' ? '' : t(' খুঁজুন '", $js('ek-theke-pochish'));

        // ফুল খোঁজো, hard: one slip is forgiven, and the page says so
        $this->assertStringContainsString('kothin: [7, 10, 16, 2, 240]', $js('phul-khojo'));
        $this->assertStringContainsString('এক বার ভুল মাফ', Arcade::detail('phul-khojo')['levels']['kothin']);

        // জোড়া মেলাও: a run of boards; every board deals whole sets and fills its rows
        $jm = $js('jora-melao');
        $this->assertSame(1, preg_match('/const BOARDS = \[(.*?)\];/', $jm, $m));
        $this->assertGreaterThanOrEqual(6, preg_match_all('/\[(\d+), (\d+), (\d+), (\d)\]/', $m[1], $boards, PREG_SET_ORDER));
        foreach ($boards as [, $cards, $of, $cols]) {
            $this->assertSame(0, $cards % $of, 'whole sets');
            $this->assertSame(0, $cards % $cols, 'full rows');
            $this->assertLessThanOrEqual(5, (int) $cols, 'cards stay finger-sized on a phone');
        }
        $this->assertContains('3', array_column($boards, 2), 'a board of threes');
        $this->assertContains('1', array_column($boards, 4), 'a board where the cards move');

        // hints where a player could only stare: bridges, pipes, pegs, the picture puzzle
        foreach (['setu-bandho' => 'একটা সেতু দেখাও', 'joler-nol' => 'একটা নল দেখাও', 'tin-khunti' => 'একটা চাল দেখাও'] as $slug => $label) {
            $this->assertMatchesRegularExpression('/ctx\.tools\(\{[^\n]*hint:/', $js($slug), $slug.': the game has a hint (was "'.$label.'")');
            // D507: the hint is the shell's button now, and the how-to says its word
            $this->assertStringContainsString('"ইশারা"', $how($slug), $slug.': the how-to names the hint');
        }
        $this->assertStringContainsString('hints', $js('sorao'));

        // ছবির ছক: the 9×9 grid has a big-cell view on a phone; the how-to says how
        $this->assertStringContainsString('is-zoom', $js('chhobi-chhok'));
        $this->assertStringContainsString('বড় ছক', $how('chhobi-chhok'));

        // the five redesigns: none of them is the old game under a new coat
        $this->assertStringContainsString('dark', $js('golokdhadha'));
        $this->assertGreaterThanOrEqual(4, preg_match_all('/^    \{ name:/m', $js('mil-khojo')) ?: substr_count($js('mil-khojo'), 'SCENES'));
        $this->assertStringNotContainsString('2 ** n - 1', $js('tin-khunti'));
        $this->assertSame('high', Arcade::detail('sorao')['score']['dir']);
        $this->assertSame(100, Arcade::detail('sorao')['score']['max']);

        // রং ঢালো: the computer's count looks ahead, so "as few as the computer" means something
        $this->assertStringContainsString('solve(grid, 3)', $js('rong-dhalo'));

        // এক টানে: the line says so as soon as the board is lost, not only at the dead end
        $this->assertStringContainsString('const lost = ()', $js('ek-tane'));
    }

    public function test_the_game_files_follow_the_contract(): void
    {
        foreach (array_keys(self::GAMES) as $slug) {
            $js = file_get_contents(Arcade::scriptPath($slug));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js, $slug);
            $this->assertStringContainsString('short', $js, $slug.': a short round for পাঁচমিশালি');
            $this->assertStringContainsString('ctx.finish(', $js, $slug);
            $this->assertMatchesRegularExpression("/ctx\.keys\(|'keydown'/", $js, $slug.': playable with a keyboard');
            $this->assertStringContainsString('aria-label', $js, $slug);
            $this->assertStringContainsString('prefers-reduced-motion', $js, $slug);
            // listeners and timers through the shell only, so everything stops with the round
            $this->assertDoesNotMatchRegularExpression('/\b(setInterval|setTimeout|requestAnimationFrame)\s*\(|\.addEventListener\s*\(/', $js, $slug);
            // nothing is fetched and nothing personal is kept by a game itself
            $this->assertDoesNotMatchRegularExpression('/\bfetch\s*\(|XMLHttpRequest|localStorage|document\.cookie|<img|url\(/', $js, $slug);
            // logo palette only: every colour written out is one of the palette's
            preg_match_all('/#[0-9A-Fa-f]{6}\b/', $js, $m);
            foreach (array_unique($m[0]) as $hex) {
                $this->assertContains(strtoupper($hex), ['#CB1B32', '#13212C', '#FFFBF4', '#F08D90', '#7CCBEE', '#EFC08D', '#1A86C2', '#E39A6A', '#12304A', '#DDF1FA', '#FBEBD8', '#2DAAE2', '#B0162B', '#7A1022'], $slug.' uses '.$hex);
            }
        }
    }
}
