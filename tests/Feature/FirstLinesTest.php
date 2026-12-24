<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\FirstLines;
use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * First Lines (/first-lines/): the English daily game of opening lines. One puzzle a day by the New York date; the answer
 * is never readable in the page of the day; past puzzles are pages of their own; a finished game adds one number to a
 * total and nothing about the player. The game's rules are checked in tests/js/first-lines.check.mjs, which this test runs.
 */
class FirstLinesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Tuesday 5 January 2027, 10:00 in New York: puzzle No. 15 (No. 1 was 22 December 2026)
        Carbon::setTestNow(Carbon::parse('2027-01-05 10:00:00', 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_page_of_the_day_is_english_and_at_one_address(): void
    {
        $this->assertSame(15, FirstLines::today());
        $res = $this->get('/first-lines/')->assertOk();
        $html = $res->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<title>First Lines: Guess the Classic Book from Its Opening Line</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/first-lines').'/">', $html);
        $this->assertStringContainsString('content="en_US"', $html);
        $this->assertStringContainsString('index, follow, max-image-preview:large', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('data-no="15"', $html);
        $this->assertStringContainsString('Tuesday, January 5, 2027', $html);
        $this->assertStringContainsString(e(FirstLines::puzzle(15)['line']), $html);
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{80,155}">/', $html);
        $this->get('/first-lines')->assertStatus(301)->assertRedirect(url('/first-lines').'/');
        // structured data: built by App\Seo\JsonLd, a game, free, with the page's own questions
        preg_match('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $m);
        $types = array_column(json_decode($m[1], true)['@graph'], '@type');
        $this->assertContains('WebApplication', $types);
        $this->assertContains('FAQPage', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertStringContainsString('"applicationCategory":"GameApplication"', $m[1]);
        foreach (Printables::content('first-lines')['faq'] as [$q]) {
            $this->assertStringContainsString(e($q), $html);
        }
        $this->assertGreaterThanOrEqual(5, count(Printables::content('first-lines')['faq']));
        $this->assertStringContainsString('Project Gutenberg', $html);
        $this->assertStringContainsString('data-fl-project', $html);   // the classroom's Project view
        $this->assertStringNotContainsString('/login', substr($html, strpos($html, 'data-fl '), 6000));   // no sign-in anywhere in the game
    }

    public function test_guests_get_a_page_any_cache_may_share(): void
    {
        $res = $this->get('/first-lines/');
        $this->assertStringContainsString('public', $res->headers->get('Cache-Control'));
        $this->assertStringContainsString('s-maxage=600', $res->headers->get('Cache-Control'));
        $this->assertSame([], $res->headers->getCookies(), 'no cookie on the game page');
        $this->assertSame([], $this->get('/first-lines/3/')->headers->getCookies());
    }

    public function test_the_answer_of_the_day_is_not_readable_in_the_page(): void
    {
        $p = FirstLines::puzzle(15);
        $html = $this->get('/first-lines/')->getContent();
        $answer = FirstLines::answer($p);
        $this->assertStringNotContainsString(e($p['author']), $html, 'the author is the last clue');
        $this->assertStringNotContainsString(e($p['fact']), $html);
        $this->assertStringNotContainsString(e(mb_substr($p['fact'], 0, 40)), $html);
        $this->assertStringNotContainsString($p['source'], $html);
        // the title is on the page once only: as one of the titles the guess box offers, among all the others
        $this->assertSame(1, substr_count(html_entity_decode($html), json_encode($p['title'], JSON_UNESCAPED_UNICODE)));
        $this->assertSame(1, substr_count(html_entity_decode($html, ENT_QUOTES), $p['title']), 'nowhere but in the list of suggestions');
        $this->assertGreaterThanOrEqual(150, count(FirstLines::titles()));
        // it is there sealed, and the seal opens to the answer (the script does the same; see the node check)
        preg_match('/data-seal="([^"]+)"/', $html, $m);
        $this->assertSame(FirstLines::seal($answer, 15), $m[1]);
        $this->assertStringNotContainsString($p['title'], (string) base64_decode($m[1]), 'not plain base64 either');
        $this->assertNotSame(FirstLines::seal($answer, 15), FirstLines::seal($answer, 16), 'the offset turns with the number');
        $this->assertSame($answer, json_decode($this->unseal($m[1], 15), true));
        // the day's own archive address shows no answer: it sends the player to the page of the day
        $this->get('/first-lines/15/')->assertStatus(302)->assertRedirect(url('/first-lines').'/');
        // and the data the script may ask for carries the line and the seal only
        $json = $this->get('/first-lines/15/data/')->assertOk()->json();
        $this->assertSame(['no', 'day', 'line', 'cut', 'seal'], array_keys($json));
        $this->assertSame($p['line'], $json['line']);
    }

    public function test_a_day_that_has_not_come_does_not_exist(): void
    {
        $this->get('/first-lines/16/')->assertNotFound();
        $this->get('/first-lines/16/data/')->assertNotFound();
        $this->get('/first-lines/999/')->assertNotFound();
        $this->get('/first-lines/0/')->assertNotFound();
        $this->get('/first-lines/014/')->assertNotFound();
        $this->get('/first-lines/abc/')->assertNotFound();
    }

    public function test_a_past_puzzle_is_a_page_of_its_own_with_its_answer(): void
    {
        $p = FirstLines::puzzle(14);
        $html = $this->get('/first-lines/14/')->assertOk()->getContent();
        $this->assertStringContainsString('index, follow, max-image-preview:large', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/first-lines/14').'/">', $html);
        $this->assertStringContainsString('<title>First Lines No. 14: Which Book Opens with This Line?</title>', $html);
        $this->assertStringContainsString('Monday, January 4, 2027', $html);
        $this->assertStringContainsString('data-daily="0"', $html);
        $this->assertStringContainsString(e($p['line']), $html);
        $this->assertStringContainsString('Show the answer to No. 14', $html);
        $this->assertStringContainsString('<b>'.e($p['title']).'</b> by '.e($p['author']), $html);
        $this->assertStringContainsString($p['source'], $html);
        $this->get('/first-lines/14')->assertStatus(301)->assertRedirect(url('/first-lines/14').'/');
        // the page of the day links yesterday's line and lists every past day, never today or a day to come
        $today = $this->get('/first-lines/')->getContent();
        $this->assertStringContainsString('href="'.url('/first-lines/14').'/" data-fl-prev>Yesterday&#039;s line</a>', $today);
        $this->assertStringContainsString('href="'.url('/first-lines/1').'/"', $today);
        $this->assertStringNotContainsString('href="'.url('/first-lines/15').'/"', $today);
        $this->assertStringNotContainsString('href="'.url('/first-lines/16').'/"', $today);
    }

    public function test_the_puzzle_changes_at_midnight_in_new_york(): void
    {
        $this->assertSame(1, FirstLines::today(Carbon::parse('2026-12-22 00:00:00', 'America/New_York')));
        $this->assertSame(1, FirstLines::today(Carbon::parse('2026-12-01 12:00:00', 'America/New_York')), 'before the first day: the first puzzle');
        $this->assertSame(3, FirstLines::today(Carbon::parse('2026-12-24 23:59:59', 'America/New_York')));
        $this->assertSame(4, FirstLines::today(Carbon::parse('2026-12-25 00:00:00', 'America/New_York')));
        // 04:59 UTC on 25 December is still the 24th in New York; in Kolkata it has been the 25th for hours
        $this->assertSame(3, FirstLines::today(Carbon::parse('2026-12-25 04:59:59', 'UTC')));
        $this->assertSame(4, FirstLines::today(Carbon::parse('2026-12-25 05:00:00', 'UTC')));
        $this->assertSame(3, FirstLines::today(Carbon::parse('2026-12-25 10:29:00', 'Asia/Kolkata')));
        // across the change to summer time (14 March 2027) there is still exactly one a day
        $this->assertSame(83, FirstLines::today(Carbon::parse('2027-03-14 23:30:00', 'America/New_York')));
        $this->assertSame(84, FirstLines::today(Carbon::parse('2027-03-15 00:30:00', 'America/New_York')));
        $this->assertSame('2026-12-25', FirstLines::dateOf(4)->toDateString());

        Carbon::setTestNow(Carbon::parse('2026-12-24 23:59:30', 'America/New_York'));
        $before = $this->get('/first-lines/')->getContent();
        $this->assertStringContainsString('data-no="3"', $before);
        $this->get('/first-lines/3/')->assertStatus(302);
        Carbon::setTestNow(Carbon::parse('2026-12-25 00:00:30', 'America/New_York'));
        $after = $this->get('/first-lines/')->getContent();
        $this->assertStringContainsString('data-no="4"', $after);
        $this->assertStringContainsString(e(FirstLines::puzzle(4)['line']), $after);
        $this->assertStringNotContainsString(e(FirstLines::puzzle(3)['line']), $after);
        $this->get('/first-lines/3/')->assertOk();   // yesterday's is now a past puzzle
        // when the list has been played through it starts again
        $n = FirstLines::count();
        $this->assertSame(FirstLines::puzzle(1)['title'], FirstLines::puzzle($n + 1)['title']);
    }

    public function test_every_puzzle_is_complete_and_no_two_share_a_title(): void
    {
        $data = FirstLines::data();
        $this->assertGreaterThanOrEqual(60, count($data['puzzles']));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $data['epoch']);
        $seen = [];
        $norm = fn (string $t) => preg_replace('/^(the|a|an) /', '', trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(\Illuminate\Support\Str::ascii($t)))));
        foreach ($data['puzzles'] as $i => $p) {
            $at = 'puzzle '.($i + 1).' '.($p['title'] ?? '?');
            foreach (['line', 'title', 'author', 'kind', 'country', 'fact', 'source'] as $key) {
                $this->assertIsString($p[$key] ?? null, $at.' '.$key);
                $this->assertNotSame('', trim($p[$key]), $at.' '.$key);
            }
            $this->assertIsInt($p['year'], $at);
            $this->assertLessThan(1929, $p['year'], $at.': first published before 1929');
            $this->assertMatchesRegularExpression('#^https://(www\.gutenberg\.org/ebooks/\d+|en\.wikisource\.org/wiki/[\w()%.,-]+)$#', $p['source'], $at);
            $this->assertSame(trim($p['line']), $p['line'], $at);
            $this->assertStringNotContainsString('  ', $p['line'], $at);
            $this->assertDoesNotMatchRegularExpression('/["\'_]|--/', $p['line'], $at.': typographic quotes and dashes, no plain-text marks');
            $this->assertLessThanOrEqual(75, str_word_count($p['line']), $at.': short enough to read on a screen');
            $this->assertMatchesRegularExpression('/[.!?”’]$/u', $p['fact'], $at);
            if (isset($p['more'])) {
                $this->assertContains($p['more'], \App\Support\Classics::slugs(), $at.': the study page exists');
            }
            foreach ([$p['title'], ...($p['also'] ?? [])] as $name) {
                $this->assertArrayNotHasKey($norm($name), $seen, $at.': "'.$name.'" is also '.($seen[$norm($name)] ?? ''));
            }
            foreach ([$p['title'], ...($p['also'] ?? [])] as $name) {
                $seen[$norm($name)] = $p['title'];
            }
        }
        $titles = array_column($data['puzzles'], 'title');
        $this->assertSame(count($titles), count(array_unique($titles)), 'no two puzzles share a title');
        // the extra titles in the suggestions: a title and an author each, never one that is (or sounds like) an answer
        foreach ($data['titles'] as [$title, $author, $ebook]) {
            $this->assertNotSame('', trim($title).trim($author));
            $this->assertIsInt($ebook);
            $this->assertArrayNotHasKey($norm($title), $seen, $title.' is also '.($seen[$norm($title)] ?? ''));
            $seen[$norm($title)] = $title;
        }
        $this->assertSame(count(FirstLines::titles()), count(array_unique(FirstLines::titles())));
        // a translated work names its translation; the clues read as written
        $this->assertSame('J. A.', FirstLines::initials('Jane Austen'));
        $this->assertSame('F. S. F.', FirstLines::initials('F. Scott Fitzgerald'));
        $this->assertSame('H.', FirstLines::initials('Homer'));
        $this->assertSame('W. E. B. D. B.', FirstLines::initials('W. E. B. Du Bois'));
        // the first two weeks are told in the order they were planned: Christmas Eve and Christmas Day have their own
        $this->assertSame('A Visit from St. Nicholas', FirstLines::puzzle(3)['title']);
        $this->assertSame('2026-12-24', FirstLines::puzzle(3)['date']->toDateString());
        $this->assertSame('A Christmas Carol', FirstLines::puzzle(4)['title']);
    }

    public function test_a_finished_game_adds_one_number_and_nothing_about_the_player(): void
    {
        $ua = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130 Safari/537.36'];
        // wrong input changes nothing
        $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 7], $ua)->assertStatus(422);
        $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 0], $ua)->assertStatus(422);
        $this->postJson('/first-lines/tally', ['n' => 16, 'g' => 3], $ua)->assertStatus(422);   // a day that has not come
        $this->postJson('/first-lines/tally', ['n' => 'x', 'g' => 3], $ua)->assertStatus(422);
        $this->postJson('/first-lines/tally', [], $ua)->assertStatus(422);
        $this->assertSame(0, DB::table('first_line_tallies')->count());

        $res = $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 3, 'name' => 'Someone', 'email' => 'a@b.c'], $ua)->assertOk();
        $res->assertExactJson(['total' => 0]);   // nothing is told below 20 results
        $this->assertSame([], $res->headers->getCookies(), 'no cookie');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $row = (array) DB::table('first_line_tallies')->first();
        $this->assertSame(['id', 'puzzle', 'guesses', 'n'], array_keys($row), 'a puzzle, a number of guesses and a count: nothing else can be stored');
        $this->assertSame([15, 3, 1], [(int) $row['puzzle'], (int) $row['guesses'], (int) $row['n']]);
        // the same browser is counted once for a puzzle, whatever it sends again
        $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 1], $ua)->assertOk();
        $this->assertSame(1, (int) DB::table('first_line_tallies')->sum('n'));
        // a program is never counted
        $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 2], ['User-Agent' => 'Googlebot/2.1'])->assertOk();
        $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 2], ['User-Agent' => 'Mozilla/5.0 HeadlessChrome/130'])->assertOk();
        $this->assertSame(1, (int) DB::table('first_line_tallies')->sum('n'));
        // another browser, a past puzzle, "not solved"
        $this->postJson('/first-lines/tally', ['n' => 14, 'g' => 6], ['User-Agent' => 'Mozilla/5.0 (iPhone) Safari/605'])->assertOk();
        $this->assertSame([1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 1], FirstLines::tally(14));
    }

    public function test_the_tally_is_throttled_and_tells_only_from_twenty_results(): void
    {
        foreach ([1 => 2, 2 => 5, 3 => 8, 4 => 3, 5 => 1] as $g => $n) {
            DB::table('first_line_tallies')->insert(['puzzle' => 15, 'guesses' => $g, 'n' => $n]);
        }
        $ua = ['User-Agent' => 'Mozilla/5.0 (Macintosh) Firefox/131'];
        $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 6], $ua)->assertOk()
            ->assertExactJson(['total' => 20, 'counts' => [2, 5, 8, 3, 1, 1]]);   // the 20th result opens the comparison
        $codes = collect(range(1, 24))->map(fn () => $this->postJson('/first-lines/tally', ['n' => 15, 'g' => 6], $ua)->getStatusCode());
        $this->assertSame(429, $codes->last(), 'at most 20 a minute from one address');
        $this->assertSame(200, $codes->first());
        $this->assertSame(20, array_sum(FirstLines::tally(15)), 'and none of them was counted twice');
    }

    public function test_the_address_is_reserved_listed_on_the_hub_and_in_the_sitemap(): void
    {
        $this->assertContains('first-lines', Printables::reservedSlugs());
        $post = Post::create(['title' => 'First lines', 'slug' => 'first-lines', 'status' => 'draft', 'body_html' => '<p>x</p>']);
        $this->assertSame('first-lines-2', $post->slug);

        $hub = $this->get('/free-printables/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<section class="tl-group" id="g-bingo-and-word-games".*?<\/section>/s', $hub, $m));   // D484: "Games" was also the Bengali games' name
        $this->assertStringContainsString('href="'.url('/first-lines').'/"', $m[0], 'a games item on the English hub');

        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertSame(1, substr_count($xml, '<loc>'.url('/first-lines').'/</loc>'));
        $this->assertSame(1, substr_count($xml, '<loc>'.url('/first-lines/1').'/</loc>'));
        $this->assertSame(1, substr_count($xml, '<loc>'.url('/first-lines/14').'/</loc>'));
        $this->assertStringNotContainsString('<loc>'.url('/first-lines/15').'/</loc>', $xml, 'today is /first-lines/ itself');
        $this->assertStringNotContainsString('<loc>'.url('/first-lines/16').'/</loc>', $xml);
    }

    public function test_ads_come_only_after_the_game(): void
    {
        config(['services.adsense.slots' => ['english' => '7', 'tool_faq' => '8', 'list' => '6'], 'services.adsense.force' => true]);
        $html = $this->get('/first-lines/')->assertOk()->getContent();
        $gameEnd = strpos($html, '</section>', strpos($html, 'data-fl '));
        $how = strpos($html, 'How to play</h2>');
        $firstAd = strpos($html, 'class="hp-ad');
        $this->assertNotFalse($firstAd, 'the page has an ad place');
        $this->assertNotFalse($how);
        $this->assertGreaterThan($gameEnd, $firstAd, 'no ad before or inside the game');
        $this->assertGreaterThan($how, $firstAd, 'the reading part "How to play" and "Why first lines?" lies between the game and the first ad');
        $this->assertGreaterThan(strpos($html, 'Why first lines?</h2>'), $firstAd);
        $this->assertStringNotContainsString('hp-ad', substr($html, strpos($html, 'data-fl '), $gameEnd - strpos($html, 'data-fl ')));
        $this->assertStringNotContainsString('data-side-ad', $html);
    }

    public function test_the_rules_pass_and_the_script_reads_what_the_server_sealed(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $sealed = [];
        foreach ([1, 3, 15, 40, 129, 130] as $no) {   // verse, accents, a translation, a note, and the list starting again
            $a = FirstLines::answer(FirstLines::puzzle($no));
            $sealed[] = ['no' => $no, 'seal' => FirstLines::seal($a, $no), 'answer' => $a];
        }
        $days = [];
        foreach (['2026-12-22T05:00:00Z', '2026-12-25T04:59:59Z', '2026-12-25T05:00:00Z', '2027-01-05T15:00:00Z', '2027-03-14T06:59:00Z', '2027-03-15T03:59:59Z', '2027-03-15T04:00:00Z', '2027-11-07T05:30:00Z'] as $at) {
            $days[] = ['at' => $at, 'no' => FirstLines::today(Carbon::parse($at))];
        }
        $file = tempnam(sys_get_temp_dir(), 'fl');
        file_put_contents($file, json_encode(['epoch' => FirstLines::data()['epoch'], 'sealed' => $sealed, 'days' => $days]));
        $p = new Process([$node, base_path('tests/js/first-lines.check.mjs'), $file], base_path());
        $p->run();
        @unlink($file);
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    /** The reverse of FirstLines::seal(), as resources/js/tools/first-lines.js does it. */
    private function unseal(string $sealed, int $no): string
    {
        $bin = base64_decode($sealed);
        $out = '';
        for ($i = 0, $n = strlen($bin); $i < $n; $i++) {
            $out .= chr(((ord($bin[$i]) - ($no * 7 + $i * 13 + 41)) % 256 + 256) % 256);
        }

        return $out;
    }
}
