<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D494: the ঝটপট shelf (reflex games): each ready game has its page and texts, an honest curve, and a score ceiling that fits its play. */
class ArcadeReflexTest extends TestCase
{
    use RefreshDatabase;

    /** slug => [an honest strong run: points, seconds], taken from play-testing (a careful player, not the best possible). */
    private const GAMES = [
        'ghuri-orao' => [135, 100],
        'saper-khabar' => [107, 150],
        'it-sajao' => [1609, 150],          // after the rework: three balls and crackers make about ten a second
        'okkhor-brishti' => [2318, 215],    // easy level, a steady player; and see the early-burst check below
        'belun-phatao' => [250, 130],
        'laphao' => [156, 150],
        'dhaker-taal' => [2180, 140],
        'thik-somoye' => [150, 90],
        'nouka-bao' => [172, 101],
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

    /** @return array<string, array<string, mixed>> */
    private function ready(): array
    {
        return array_filter(array_map(fn (string $slug) => Arcade::find($slug), array_combine(array_keys(self::GAMES), array_keys(self::GAMES))));
    }

    public function test_every_reflex_game_has_its_files_and_its_registry_line(): void
    {
        foreach (array_keys(self::GAMES) as $slug) {
            $g = Arcade::all()[$slug] ?? null;
            $this->assertNotNull($g, $slug.': in the registry');
            $this->assertSame('reflex', $g['group'], $slug);
            $this->assertSame('endless', $g['kind'], $slug);
            $this->assertFalse($g['kids'], $slug);
            $this->assertFileExists(database_path('arcade/'.$slug.'.php'), $slug);
            $js = file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js, $slug);
            // the shell's own loop, timers and listeners only: everything stops with the round and while the tab is hidden
            foreach (['requestAnimationFrame', 'setInterval(', 'setTimeout(', '.addEventListener('] as $bare) {
                $this->assertStringNotContainsString($bare, $js, $slug.': use ctx.loop / ctx.later / ctx.on, not '.$bare);
            }
            $this->assertStringContainsString('ctx.loop(', $js, $slug);
            $this->assertStringContainsString('short:', $js, $slug.': a short round for mix mode');
            $this->assertStringContainsString('ctx.milestones(', $js, $slug);
            $this->assertStringContainsString('ctx.reduced', $js.($slug === 'okkhor-brishti' || $slug === 'belun-phatao' ? 'ctx.reduced (these two cut their motion in CSS: prefers-reduced-motion)' : ''), $slug);
        }
    }

    public function test_each_ready_reflex_game_answers_with_its_how_to_text(): void
    {
        $ready = $this->ready();
        $this->assertNotEmpty($ready);
        foreach ($ready as $slug => $g) {
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('কীভাবে খেলবেন', $html, $slug);
            $this->assertStringContainsString(e($g['how'][0]), $html, $slug.': the first step is on the page');
            $this->assertStringContainsString(e($g['qa'][0][0]), $html, $slug.': the first question is on the page');
            $this->assertStringContainsString('"VideoGame"', $html, $slug);
            $this->assertStringNotContainsString('সদস্য', $html, $slug);
        }
    }

    public function test_the_detail_files_are_complete_and_say_how_the_run_gets_harder(): void
    {
        foreach (array_keys(self::GAMES) as $slug) {
            $d = require database_path('arcade/'.$slug.'.php');
            foreach (['ready', 'fun', 'since', 'how', 'qa', 'score', 'ramp'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the mark is the play-tester\'s to give');
            if ($slug === 'okkhor-brishti') {
                $this->assertSame(['sohoj', 'majhari', 'kothin'], array_keys($d['levels']), $slug.': three levels, each with its own curve and star marks');
            } else {
                $this->assertArrayNotHasKey('levels', $d, $slug.': an endless run has no level menu; its curve is in `ramp` and in `how`');
            }
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertLessThanOrEqual(3, count($d['qa']), $slug);
            $this->assertGreaterThan(20, mb_strlen($d['ramp']), $slug);
            // the curve is said to the player: the steps name what comes later, and what earns each star
            $how = implode(' ', $d['how']);
            $this->assertMatchesRegularExpression('/মিনিট|সেকেন্ড/u', $how, $slug.': says when new things come');
            $this->assertStringContainsString('তারা', $how, $slug.': says what earns the stars');
            foreach ([...$d['how'], $d['ramp'], ...array_merge(...$d['qa'])] as $text) {
                $this->assertSame($text, \Normalizer::normalize($text, \Normalizer::FORM_C), $slug.': NFC');
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|lorem/i', $text, $slug.': no placeholder');
                $this->assertStringNotContainsString('—', $text, $slug);
            }
            $s = $d['score'];
            $this->assertSame('high', $s['dir'], $slug);
            $this->assertSame(['পয়েন্ট', 'points'], $s['unit'], $slug);
            foreach (['max', 'min_secs', 'per_sec', 'base'] as $key) {
                $this->assertGreaterThan(0, $s[$key], $slug.': '.$key);
            }
        }
    }

    public function test_an_honest_run_passes_and_an_impossible_one_is_refused(): void
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        foreach ($this->ready() as $slug => $g) {
            [$points, $secs] = self::GAMES[$slug];
            $s = $g['score'];
            $this->assertLessThanOrEqual($s['base'] + $s['per_sec'] * $secs, $points, $slug.': a strong honest run fits under the ceiling');
            // ...and the ceiling is not so loose that it means nothing (the server allows two seconds of grace on the clock)
            $this->assertLessThanOrEqual(30, $s['per_sec'], $slug);
            $send = function (int $score, int $after) use ($u, $slug) {
                $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => $slug, 'level' => Arcade::levels(Arcade::find($slug))[0]])->assertOk()->json('token');
                Carbon::setTestNow(now()->addSeconds($after));

                return $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true]);
            };
            $send($points, $secs)->assertOk();
            $this->assertSame('rate', $send($s['base'] + $s['per_sec'] * 22 + 1, 20)->assertStatus(422)->json('why'), $slug);
            $this->assertSame('too-fast', $send(1, 1)->assertStatus(422)->json('why'), $slug);
            Cache::flush();          // the endpoint's throttle is per minute; the clock moves, the limiter is cleared between games
        }
    }

    /* ---- after the play-tests (D496): each fix has its guard ---- */

    private function js(string $slug): string
    {
        return file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
    }

    public function test_the_stage_colours_are_the_palette_and_debug_handles_are_for_test_pages_only(): void
    {
        foreach ([...array_keys(self::GAMES), 'aam-kuro'] as $slug) {
            $js = $this->js($slug);
            $this->assertStringNotContainsStringIgnoringCase('#0c161e', $js, $slug.': the dark stage is the palette navy or sky-night');
            foreach (explode("\n", $js) as $n => $line) {
                if (preg_match('/\b(cv|sky)\.hp\s*=[^=]|hpArcadeFrom/', $line)) {
                    $this->assertStringContainsString('ctx.test', $line, $slug.':'.($n + 1).' a debug handle or a start offset only under ctx.test');
                }
            }
        }
    }

    public function test_the_brick_walls_spell_real_words_of_whole_letters(): void
    {
        $this->assertSame(1, preg_match('/const WORDS = \[([^\]]+)\]/u', $this->js('it-sajao'), $m));
        preg_match_all("/'([^']+)'/u", $m[1], $w);
        $this->assertGreaterThanOrEqual(10, count($w[1]));
        $dict = \App\Support\Akshorjal::dictionary();
        $known = array_is_list($dict) ? array_fill_keys(array_filter($dict, 'is_string'), 1) : $dict;
        foreach ($w[1] as $word) {
            $this->assertArrayHasKey($word, $known, $word.': a word of the site\'s own list');
            // one wall is one letter: consonants and vowels only, no vowel sign, no hasanta, no nukta
            $this->assertMatchesRegularExpression('/^[অ-ঔক-হ]{2,4}$/u', $word, $word);
        }
        $this->assertSame($w[1], array_values(array_unique($w[1])));
        // the first walls are named on the page
        $how = implode(' ', (require database_path('arcade/it-sajao.php'))['how']);
        foreach (array_slice($w[1], 0, 3) as $word) {
            $this->assertStringContainsString('“'.$word.'”', $how);
        }
        $this->assertStringNotContainsString('“ই”', $how, 'the wall nobody could read is gone');
    }

    public function test_letter_rain_has_a_real_curve_and_star_marks_for_each_level(): void
    {
        $js = $this->js('okkhor-brishti');
        $d = require database_path('arcade/okkhor-brishti.php');
        $bn = fn (int $n) => strtr(number_format($n), array_combine(str_split('0123456789'), ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']));
        $stars = implode(' ', $d['how']);
        $before = null;
        foreach (['sohoj', 'majhari', 'kothin'] as $level) {
            $this->assertSame(1, preg_match('/'.$level.': \{ fall: ([\d.]+), lose: ([\d.]+),.*?stars: \[(\d+), (\d+), (\d+)\]/', $js, $m), $level);
            [, $fall, $lose, $one, $two, $three] = $m;
            // the rain truly quickens: after two minutes a drop falls in well under two thirds of its first time
            $this->assertLessThan(.66 * $fall, $fall - 120 * $lose, $level);
            if ($before !== null) {
                $this->assertLessThan($before, (float) $fall, $level.': a harder level starts faster');
            }
            $before = (float) $fall;
            $this->assertTrue($one < $two && $two < $three);
            // far from the old marks (three stars at 200 came in half a minute); D507: one rule for the three levels:
            // about 1.2 times what the good, not flawless, player of the play-test made (947, 817 and 588 points)
            $good = ['sohoj' => 947, 'majhari' => 817, 'kothin' => 588][$level];
            $this->assertGreaterThanOrEqual(700, (int) $three, $level);
            $this->assertEqualsWithDelta(1.2, (int) $three / $good, .05, $level.': the third star is within a good player\'s reach');
            foreach ([$one, $two, $three] as $mark) {
                $this->assertStringContainsString($bn((int) $mark), $stars, $level.': the page says the mark '.$mark);
            }
            // a strong minute of play (800 points in 47 seconds was played) still fits under the ceiling
            $this->assertLessThanOrEqual($d['score']['base'] + $d['score']['per_sec'] * 47, 800);
        }
        // two letters called at once from the 60th second, at every level; a cloud from the 90th
        $this->assertSame(3, preg_match_all('/pair: 60\b/', $js));
        $this->assertSame(3, preg_match_all('/cloud: 90\b/', $js));
    }

    /** D499 (the blind re-test): tapping the newest drop without reading earns nothing; a reading player is not hurt. */
    public function test_letter_rain_cannot_be_played_blind(): void
    {
        $js = $this->js('okkhor-brishti');
        $this->assertStringContainsString('const opening = () =>', $js, 'three drops wait before the first tap, the called one among them');
        $this->assertStringContainsString("ctx.on(sky, 'pointerdown'", $js, 'a tap goes to the nearest drop under the finger');
        $this->assertStringNotContainsString('d.ph', $js, 'the wind sways every drop together: neighbours never cross');
        $node = (new \Symfony\Component\Process\ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new \Symfony\Component\Process\Process([$node, base_path('tests/js/okkhor-brishti.check.mjs')], base_path());
        $p->setTimeout(120);
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    public function test_the_other_play_test_fixes_stay(): void
    {
        // আম কুড়োও: "ঝুড়ি ভরল!" only for a full basket (60 points), never at 1
        $this->assertMatchesRegularExpression('/score >= 60 \? t\(\'ঝুড়ি ভরল!\'/u', $this->js('aam-kuro'));
        $this->assertStringContainsString('short:', $this->js('aam-kuro'));
        // ঢাকের তাল: a count of four and eight rehearsal beats that cost nothing
        $dt = $this->js('dhaker-taal');
        $this->assertStringContainsString('WARM = 8', $dt);
        $this->assertStringContainsString('if (n.warm) S.run = 0; else drain(12);', $dt);
        $this->assertStringContainsString('মহড়া', implode(' ', (require database_path('arcade/dhaker-taal.php'))['how']));
        // নৌকা বাও: everything new has come by the 80th second (a careful player gets there), and the page says the same
        $nb = $this->js('nouka-bao');
        foreach (["S.clock > 20) kinds.push('log'", "S.clock > 40) kinds.push('whirl'", "S.clock > 60) kinds.push('boat'", "S.clock > 80) kinds.push('flow'"] as $step) {
            $this->assertStringContainsString($step, $nb);
        }
        $this->assertStringContainsString('৮০ সেকেন্ড পর আড়াআড়ি স্রোত', implode(' ', (require database_path('arcade/nouka-bao.php'))['how']));
        // ঠিক সময়ে: the time for a stop is said on the page
        $this->assertStringContainsString('সময় বাঁধা', implode(' ', (require database_path('arcade/thik-somoye.php'))['how']));
    }
}
