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
        'it-sajao' => [284, 130],
        'okkhor-brishti' => [258, 120],
        'belun-phatao' => [288, 150],
        'laphao' => [156, 150],
        'dhaker-taal' => [2180, 140],
        'thik-somoye' => [150, 90],
        'nouka-bao' => [175, 70],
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
            $this->assertArrayNotHasKey('levels', $d, $slug.': an endless run has no level menu; its curve is in `ramp` and in `how`');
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
                $token = $this->actingAs($u)->postJson('/khela/arcade/start/', ['slug' => $slug, 'level' => ''])->assertOk()->json('token');
                Carbon::setTestNow(now()->addSeconds($after));

                return $this->postJson('/khela/arcade/score/', ['token' => $token, 'score' => $score, 'won' => true]);
            };
            $send($points, $secs)->assertOk();
            $this->assertSame('rate', $send($s['base'] + $s['per_sec'] * 22 + 1, 20)->assertStatus(422)->json('why'), $slug);
            $this->assertSame('too-fast', $send(1, 1)->assertStatus(422)->json('why'), $slug);
            Cache::flush();          // the endpoint's throttle is per minute; the clock moves, the limiter is cleared between games
        }
    }
}
