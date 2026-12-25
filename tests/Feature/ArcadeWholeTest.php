<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use App\Support\Doors;
use App\Support\DoorsMenu;
use App\Support\PageSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * D506: the খেলাঘর after the three UX-fix branches were joined: what the menus call it, what a phone shows first,
 * and the fixes from the third play-test (re-test C).
 */
class ArcadeWholeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        config(['arcade.opened' => '2026-12-26']);
        Cache::flush();
        Arcade::flush();
        PageSearch::forget();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_footer_and_the_phones_sheet_name_the_arcade_and_its_shelves(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $arcade = Doors::arcade();
        $this->assertSame('খেলাঘর: সব খেলা', $arcade[0][0]);
        foreach (['data-footer-arcade', 'data-more-arcade'] as $mark) {
            $this->assertSame(1, preg_match('~<(nav|div)[^>]*'.$mark.'[^>]*>(.*?)</\1>~s', $html, $m), $mark);
            foreach (array_slice($arcade, 1) as [$name, $href]) {
                $this->assertStringContainsString('href="'.e($href).'"', $m[2], "$mark: $name");
                $this->assertStringContainsString('>'.e($name).'</a>', $m[2], "$mark: $name");
            }
        }
        // the list of every game, by its menu name, in the footer's "প্রতিদিন" and at the head of the sheet's group
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="'.e($arcade[0][1]).'"'));
        // every shelf the menus name is a place on the games home
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        foreach ($arcade as [, $href]) {
            $this->assertStringContainsString('id="'.substr($href, strpos($href, '#') + 1).'"', $hub, $href);
        }
    }

    public function test_play_in_english_opens_the_english_shelf_and_an_english_game_has_games_in_its_header(): void
    {
        $play = collect(Doors::list('en'))->firstWhere('key', 'play');
        $this->assertSame(url('/khela/aaj').'/#tak-english', $play['url']);
        $this->assertStringContainsString('id="tak-english"', $this->get('/khela/aaj/')->assertOk()->getContent());
        $links = collect(DoorsMenu::english())->firstWhere('key', 'play')['links'];
        $this->assertSame(['English word games', url('/khela/aaj').'/#tak-english', 'en'], $links[0]);
        $this->assertContains(url('/first-lines').'/', array_column($links, 1), 'First Lines is still one tap from Play');

        $english = array_values(array_filter(Arcade::playable(), fn ($g) => $g['lang'] === 'en'))[0];
        $bengali = array_values(array_filter(Arcade::playable(), fn ($g) => $g['lang'] !== 'en'))[0];
        $games = '~<a href="'.preg_quote(url('/khela/aaj').'/#tak-english', '~').'" data-dnav-games[^>]*>Games</a>~';
        $this->assertMatchesRegularExpression($games, $this->get('/khela/'.$english['slug'].'/')->assertOk()->getContent());
        $this->assertMatchesRegularExpression($games, $this->get('/first-lines/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-dnav-games', $this->get('/khela/'.$bengali['slug'].'/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-dnav-games', $this->get('/free-printables/')->getContent());
    }

    /** On a phone nothing stands between the tabs and the day's games: the notes come after the eight cards. */
    public function test_a_returning_member_sees_the_days_games_before_the_welcome_line(): void
    {
        $me = User::factory()->create();
        DB::table('game_scores')->insert(['user_id' => $me->id, 'game' => 'word', 'day' => '2026-12-10', 'points' => 80, 'seconds' => 90, 'created_at' => '2026-12-10 09:00:00']);
        $html = $this->actingAs($me)->get('/khela/aaj/')->assertOk()->getContent();
        $at = fn (string $mark) => strpos($html, $mark);
        $this->assertNotFalse($at('data-arc-welcome role="note"'));
        $this->assertLessThan($at('data-arc-dailies'), $at('class="hp-kg-hero"'));
        $this->assertLessThan($at('class="hp-kg-daynotes"'), $at('data-arc-dailies'));
        $this->assertLessThan($at('data-arc-welcome role="note"'), $at('class="hp-kg-daynotes"'));
        $this->assertLessThan($at('data-arc-jump '), $at('data-arc-welcome role="note"'));
        // the eight cards have one height on a phone, so the font, when it comes, moves nothing
        $css = (string) file_get_contents(resource_path('css/arcade-hub.css'));
        $this->assertMatchesRegularExpression('~@media \(max-width: 639px\) \{[^@]*\.hp-kg-old \{ grid-auto-rows: [\d.]+rem;~s', $css);
    }

    public function test_odd_word_out_is_held_and_every_mark_describes_the_game_as_it_is(): void
    {
        $g = Arcade::all()['odd-word-out'];
        $this->assertFalse($g['ready']);
        $this->assertTrue($g['held']);
        $this->get('/khela/odd-word-out/')->assertNotFound();
        $this->assertFileDoesNotExist(public_path('images/arcade/tiles/odd-word-out.svg'));
        $this->assertSame([], Arcade::REPLAY);
        foreach (['bakyo-sajao' => 4, 'shobdo-chhok' => 4, 'beshi-na-kom' => 4, 'okkhor-brishti' => 4, 'odd-word-out' => 3] as $slug => $mark) {
            $this->assertSame($mark, Arcade::FUN[$slug], $slug);
        }
    }

    public function test_the_fixes_of_the_third_play_test_are_in_the_games(): void
    {
        $js = fn (string $slug) => (string) file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
        // অক্ষর-বৃষ্টি: a letter with a sign is a letter and then a sign; "ড়" is one plain letter
        $rain = $js('okkhor-brishti');
        $this->assertStringContainsString('const isKar = (text) => text.length > 1 && KARS.includes(text.slice(-1));', $rain);
        $this->assertStringNotContainsString('T[0] + k', $rain);
        $this->assertStringNotContainsString('h + T.slice(1)', $rain);
        $this->assertStringContainsString('stars: [150, 600, 1100]', $rain);
        // শব্দ-ছক and পাখা-শব্দ stay open for বাড়তি শব্দ after the last list word; a note never sits on the count
        foreach (['shobdo-chhok', 'pakha-shobdo'] as $slug) {
            $code = $js($slug);
            $this->assertStringContainsString('function allFound(again)', $code, $slug);
            $this->assertDoesNotMatchRegularExpression('~if \(!(rest|left)\) ctx\.later\(\(\) => end\(\)~', $code, $slug);
            $this->assertStringContainsString('> .hp-arc-toast:not(.is-low) { top:', $code, $slug);
        }
        // বাক্য সাজাও: sayings with a second order in use are not played; three stars at 900
        $lists = '';
        foreach (range(0, 39) as $i) {   // forty days: every saying of every tier has been dealt
            $day = (Arcade::find('bakyo-sajao')['data'])(Carbon::parse('2026-12-28')->addDays($i)->toDateString(), '');
            $lists .= implode('|', array_merge(...$day['lists'])).'|';
        }
        $this->assertStringContainsString('অতি লোভে তাঁতি নষ্ট|', $lists, 'the lists are read');
        $source = (string) file_get_contents(database_path('arcade/bakyo-sajao.php'));
        foreach (['তেলে জলে মিশ খায় না', 'শ্যাম রাখি না কুল রাখি', 'বাঘে গোরুতে এক ঘাটে জল খায়'] as $saying) {
            $this->assertStringContainsString("'".$saying."'", $source, 'left out by name: '.$saying);
            $this->assertStringNotContainsString($saying.'|', $lists);
        }
        $this->assertStringContainsString('const marks = [150, 400, 900]', $js('bakyo-sajao'));
        $this->assertStringContainsString('৯০০-তে তিনটে', implode(' ', Arcade::find('bakyo-sajao')['how']));
        // বেশি না কম: Uranus's year is the round figure, with both of NASA's figures cited
        $file = require database_path('content/arcade/quiz-higher-lower.php');
        foreach (array_merge(...array_values($file['pairs'])) as [$cat, $a, $x, $b, $y]) {
            if ($cat === 'pyear') {
                $this->assertNotContains(30589, [$x, $y], "$a / $b");
            }
        }
        $this->assertStringContainsString('30,685.4', $file['categories']['pyear'][3]);
        $this->assertStringContainsString('uranusfact.html', $file['categories']['pyear'][3]);
    }
}
