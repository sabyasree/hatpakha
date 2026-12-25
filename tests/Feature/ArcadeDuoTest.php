<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D494: the দু'জনে shelf of the খেলাঘর: two players on one phone, or the computer at three strengths. */
class ArcadeDuoTest extends TestCase
{
    use RefreshDatabase;

    /** The nine games of the shelf, in shelf order. */
    private const SHELF = ['katakuti', 'ghor-dokhol', 'ke-age', 'char-sari', 'baghbondi', 'sholo-guti', 'guti-katakati', 'ulte-dokhol', 'pashar-dour'];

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

    /** @return array<string, array<string, mixed>> the games of the shelf that can be played now */
    private function ready(): array
    {
        return array_filter(array_intersect_key(Arcade::all(), array_flip(self::SHELF)), fn ($g) => $g['ready']);
    }

    public function test_the_shelf_is_versus_games_that_never_feed_a_board_or_the_league(): void
    {
        $all = Arcade::all();
        foreach (self::SHELF as $slug) {
            $this->assertArrayHasKey($slug, $all, $slug);
            $this->assertSame('duo', $all[$slug]['group'], $slug);
            $this->assertSame('versus', $all[$slug]['kind'], $slug);
            $this->assertFalse(Arcade::hasBoard($all[$slug]), $slug.': a versus game has no board');
        }
        $this->assertGreaterThanOrEqual(8, count($this->ready()));
    }

    public function test_each_ready_game_has_its_page_with_the_how_to_and_the_three_strengths(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString(e($g['how'][0]), $html, $slug.': the first how-to step is on the page');
            $this->assertStringContainsString(e($g['qa'][0][0]), $html, $slug.': the first question is on the page');
            foreach (['sohoj', 'majhari', 'kothin'] as $level) {
                $this->assertStringContainsString('data-level="'.$level.'"', $html, $slug.' '.$level);
            }
            // a versus game sends no score: nothing to start a scored round with, and no share of a score
            $this->assertStringNotContainsString('data-arc-board', $html, $slug);
        }
    }

    public function test_each_detail_file_is_complete_and_says_what_a_level_changes(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $d = Arcade::detail($slug);
            foreach (['ready', 'since', 'how', 'levels', 'qa'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertArrayNotHasKey('score', $d, $slug.': a versus game has no score rule');
            $this->assertNull($d['fun'] ?? null, $slug.': the play-tester sets the mark, not the author');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertSame(['sohoj', 'majhari', 'kothin'], array_keys($d['levels']), $slug);
            foreach ($d['levels'] as $level => $note) {
                $this->assertGreaterThan(20, mb_strlen($note), $slug.' '.$level);
                $this->assertStringContainsString('কম্পিউটার', $note, $slug.' '.$level.': a level is the computer\'s strength');
            }
            $this->assertCount(3, array_unique($d['levels']), $slug.': three different notes');
            foreach ([...$d['how'], ...$d['levels'], ...array_merge(...$d['qa'])] as $text) {
                $this->assertSame($text, \Normalizer::normalize($text, \Normalizer::FORM_C), $slug.': text is NFC');
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|lorem/i', $text, $slug.': no placeholder');
            }
            // every game can be played alone and by two: the page says so
            $this->assertStringContainsString('কম্পিউটারের সঙ্গে', implode(' ', [...$d['how'], ...array_merge(...$d['qa'])]), $slug);
        }
    }

    public function test_each_game_file_mounts_itself_and_stays_inside_the_shell(): void
    {
        foreach ($this->ready() as $slug => $g) {
            $js = file_get_contents(Arcade::scriptPath($slug));
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js, $slug);
            // listeners, timers and frames only through the shell, so they end with the round
            $this->assertDoesNotMatchRegularExpression('/\b(setInterval|setTimeout|requestAnimationFrame|addEventListener)\s*\(/', $js, $slug);
            $this->assertStringNotContainsString('fetch(', $js, $slug.': a game never talks to the server');
            $this->assertStringNotContainsString('localStorage', $js, $slug.': notes go through ctx.store');
            // colours come from the logo palette's variables (white and its see-through shades apart)
            preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $js, $m);
            $this->assertSame([], array_values(array_diff(array_map('strtolower', $m[0]), ['#fff'])), $slug.': a colour outside the palette');
        }
    }

    public function test_the_rules_named_on_the_pages_are_the_ones_the_brief_asked_to_state(): void
    {
        $ready = $this->ready();
        if (isset($ready['guti-katakati'])) {
            $this->assertStringContainsString('কাটা বাধ্যতামূলক', implode(' ', $ready['guti-katakati']['how']));
        }
        if (isset($ready['sholo-guti'])) {
            $this->assertStringContainsString('কাটা বাধ্যতামূলক নয়', implode(' ', $ready['sholo-guti']['how']));
            $this->assertStringContainsString('৩৭', implode(' ', $ready['sholo-guti']['how']));
        }
        if (isset($ready['baghbondi'])) {
            $this->assertStringContainsString('ছাগল', implode(' ', $ready['baghbondi']['how']));
        }
    }
}
