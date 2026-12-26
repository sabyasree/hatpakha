<?php

namespace Tests\Feature;

use App\Console\Commands\ArcadeStatus;
use App\Models\User;
use App\Support\Arcade;
use App\Support\ArcadeDaily;
use App\Support\ArcadeScores;
use App\Support\ArcadeStage;
use App\Support\PageSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * 2026-12-25: the server's share of the three UX reviews before the খেলাঘর's release: the slim welcome line and who
 * sees it, a guest's older games, the search (games home and site), one word per thing (docs/ARCADE.md, "Words"),
 * the opening day's warning. (The score fault has its own files: ArcadeScoreDetailTest, ValidationRulesExistTest.)
 */
class ArcadeUxFixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));   // a Monday, day 3 of the opening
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

    // ---- the welcome line --------------------------------------------------------------------------------------

    public function test_the_welcome_is_one_slim_line_under_an_older_game_and_never_above_it(): void
    {
        foreach (['/khela/' => 'data-khela-board', '/khela/dhadha/' => 'data-khela-board', '/khela/probad/' => 'data-probad-board', '/khela/shobdojobdo/sohoj/' => 'data-jobdo-board'] as $path => $board) {
            $res = $this->get($path);
            if ($res->status() !== 200) {
                $res = $this->get('/khela/shobdojobdo/');
            }
            $html = $res->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-arc-welcome role="note"'), $path);
            $this->assertGreaterThan(strpos($html, $board), strpos($html, 'data-arc-welcome role="note"'), $path.': the line stands after the game, never above it');
            $this->assertStringContainsString('window.hpArc = ', $html);
        }
        $html = $this->get('/khela/')->getContent();
        // one line: one link, one close mark, no second button; 56px at most (its own rule, so the site's stylesheet does not change)
        $line = substr($html, strpos($html, '<div class="hp-arc-wl'), 900);
        $this->assertSame(1, substr_count($line, '<a '));
        $this->assertSame(1, substr_count($line, '<button'));
        $this->assertStringContainsString('aria-label="বন্ধ করুন"', $line);
        $this->assertStringContainsString('/khela/aaj/#notun"', $line);
        $this->assertStringNotContainsString('#shob-khela', $line);
        $this->assertStringContainsString('আপনার খেলা, পয়েন্ট আর খেতাব আগের মতোই আছে', $line);
        $this->assertStringContainsString('max-height: 56px', $html);
        $this->assertStringContainsString('.hp-arc-wl { display: none;', $html);
        // shown only to someone who played before the opening day
        $this->assertStringContainsString('if (!window.hpArc || !window.hpArc.before) return;', $html);
        // the games home and the board keep it under their tabs (the hub may place it itself: ['welcome' => false])
        foreach (['/khela/aaj/', '/khela/board/'] as $path) {
            $this->assertSame(1, substr_count($this->get($path)->assertOk()->getContent(), 'data-arc-welcome role="note"'), $path);
        }
    }

    public function test_the_welcome_runs_for_fourteen_days_from_the_opening_day_and_not_before_it(): void
    {
        $this->assertTrue(Arcade::welcoming());
        Carbon::setTestNow(Carbon::parse('2026-12-25 23:00:00', 'Asia/Kolkata'));   // the day before
        $this->assertFalse(Arcade::welcoming());
        $this->get('/khela/')->assertOk()->assertDontSee('data-arc-welcome', false);
        Carbon::setTestNow(Carbon::parse('2027-01-08 23:00:00', 'Asia/Kolkata'));   // day 14
        $this->assertTrue(Arcade::welcoming());
        Carbon::setTestNow(Carbon::parse('2027-01-09 00:30:00', 'Asia/Kolkata'));   // day 15
        $this->assertFalse(Arcade::welcoming());
        $this->get('/khela/')->assertOk()->assertDontSee('data-arc-welcome', false)->assertSee('window.hpArc = ', false);
        foreach (['', 'soon', '2026-13-45x'] as $bad) {
            config(['arcade.opened' => $bad]);
            $this->assertSame('', Arcade::opened());
            $this->assertFalse(Arcade::welcoming());
            $this->get('/khela/')->assertOk()->assertDontSee('data-arc-welcome', false);
        }
    }

    public function test_an_account_is_welcomed_only_with_scores_from_before_the_opening(): void
    {
        $old = User::factory()->create(['email_verified_at' => now()]);
        $new = User::factory()->create(['email_verified_at' => now()]);
        DB::table('game_scores')->insert(['user_id' => $old->id, 'game' => 'riddle', 'day' => '2026-12-20', 'points' => 100, 'seconds' => 50, 'created_at' => now()]);
        DB::table('game_scores')->insert(['user_id' => $new->id, 'game' => 'word', 'day' => '2026-12-27', 'points' => 100, 'seconds' => 50, 'created_at' => now()]);
        $this->actingAs($old)->get('/khela/dhadha/')->assertOk()->assertSee('"account":true', false);
        $this->actingAs($new)->get('/khela/dhadha/')->assertOk()->assertSee('"account":false', false);
        // closed once: gone on the account's every device
        $this->actingAs($old)->postJson('/khela/arcade/welcomed/')->assertOk();
        $this->actingAs($old->fresh())->get('/khela/dhadha/')->assertOk()->assertDontSee('data-arc-welcome', false)->assertSee('"account":false', false);
    }

    public function test_every_older_game_keeps_its_marks_under_a_key_the_arcade_knows(): void
    {
        // the keys as the older games' own scripts write them
        $js = fn (string $f) => (string) file_get_contents(public_path('js/'.$f));
        $this->assertStringContainsString("'hp-dhadha2' : (riddle ? 'hp-dhadha' : 'hp-khela')", $js('hp-khela.js'));
        $this->assertStringContainsString("'hp-jobdo' + (data.level && data.level !== 'medium' ? '-' + data.level : '')", $js('hp-jobdo.js'));
        $this->assertStringContainsString("'hp-probad'", $js('hp-probad.js'));
        $this->assertStringContainsString("'hp-jal'", $js('hp-jal.js'));
        $this->assertStringContainsString("'hp-c-' + data.key", $js('hp-choice.js'));
        $this->assertStringContainsString("const KEY = 'hp.firstlines'", (string) file_get_contents(resource_path('js/tools/first-lines-page.js')));
        foreach (['hp-khela' => 'shobdo', 'hp-dhadha' => 'dhadha', 'hp-dhadha2' => 'dhadha', 'hp-probad' => 'probad', 'hp-jobdo' => 'shobdojobdo', 'hp-jobdo-easy' => 'shobdojobdo',
            'hp-jobdo-hard' => 'shobdojobdo', 'hp-jal' => 'akshorjal', 'hp-c-banan' => 'banan', 'hp-c-ekshobde' => 'ek-shobde', 'hp-c-quiz' => 'quiz', 'hp.firstlines' => 'first-lines'] as $key => $slug) {
            $this->assertSame($slug, Arcade::OLD_KEYS[$key] ?? null, $key);
            $this->assertTrue(Arcade::all()[$slug]['classic'], $slug);
        }
        // every older game with a page of its own is reached by some key
        $this->assertSame([], array_values(array_diff(array_keys(array_filter(Arcade::all(), fn ($g) => $g['classic'] && $g['slug'] !== 'lorai')), array_values(Arcade::OLD_KEYS))));
    }

    public function test_the_browsers_older_marks_say_who_returns_and_what_a_guest_finished_today(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $html = $this->get('/khela/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<script nonce="[^"]*">\s*(window\.hpArc = .*?)</script>~s', $html, $m));
        $list = ['শব্দ খেলা', 'অক্ষর সাজাও', 'ধাধা', 'ধাঁধা', 'অংক', 'অঙ্ক', 'দুজন', "দু'জনে", 'ক্রসওয়ার্ড', 'ক্রসওয়ার্ড', 'সুডোকু', 'Sudoku ', '২৪ বানাও', 'বানান যাচাই', 'পড়া', 'ণত্ব', 'TIC-TAC', 'ঘুড়ি ওড়াও', 'a|b'];
        $dir = storage_path('framework/testing');
        @mkdir($dir, 0775, true);
        file_put_contents($code = $dir.'/arcade-marks.js', $m[1]);
        file_put_contents($words = $dir.'/arcade-marks.json', json_encode(['today' => '2026-12-28', 'before' => '2026-12-20', 'foldJs' => Arcade::FOLD_JS, 'list' => $list], JSON_UNESCAPED_UNICODE));
        $p = new Process([$node, base_path('tests/js/arcade-marks.check.mjs'), $code, $words], base_path());
        $p->run();
        $out = json_decode($p->getOutput(), true);
        @unlink($code);
        @unlink($words);
        $this->assertIsArray($out, $p->getOutput().$p->getErrorOutput());
        $is = fn (string $who) => [$out[$who]['old'], $out[$who]['before']];
        $this->assertSame([false, false], $is('nothing'));
        $this->assertSame([false, false], $is('newcomer'), 'a page merely opened is not history');
        $this->assertSame([false, false], $is('openedOnly'));
        $this->assertSame([false, false], $is('broken'));
        $this->assertSame([true, false], $is('newPlayer'), 'first played after the opening: a player, not a returning one');
        $this->assertSame([true, true], $is('riddleOnly'), 'ধাঁধা alone counts');
        $this->assertSame([true, true], $is('choiceOnly'), 'বানান যাচাই alone counts');
        $this->assertSame([true, true], $is('remembered'));
        $this->assertSame([true, true], $is('firstLines'));
        $this->assertSame('1', $out['riddleOnly']['sticky']);
        $this->assertNull($out['newPlayer']['sticky']);
        // a guest's older games finished today: named as the registry names them, and written into the day's log the
        // games home ticks its tasks from (beside what a new game wrote there)
        $done = $out['doneToday']['done'];
        sort($done);
        $this->assertSame(['akshorjal', 'dhadha', 'ek-shobde', 'shobdo', 'shobdojobdo'], $done);
        $this->assertSame('2026-12-28', $out['doneToday']['log']['date']);
        $this->assertSame(['aam-kuro', 'akshorjal', 'dhadha', 'ek-shobde', 'shobdo', 'shobdojobdo'], collect(array_keys($out['doneToday']['log']['games']))->sort()->values()->all());
        $this->assertSame(2, $out['doneToday']['log']['games']['aam-kuro']['n']);
        // those names are games a task can be ticked by
        $facts = ArcadeDaily::facts(null, '2026-12-28');
        foreach ($done as $slug) {
            $this->assertArrayHasKey($slug, $facts['games']);
        }
        // the folding is the same in the browser and on the server
        $this->assertSame(array_map(fn ($w) => str_replace('|', '', Arcade::fold($w)), $list), $out['folded']);
    }

    // ---- search ------------------------------------------------------------------------------------------------

    /**
     * D506: every script written into the arcade's pages parses. After three branches were merged the games home
     * printed a map where a list was meant ("{…}.forEach"): the page looked whole and its "আপনার খেলা" row was dead.
     */
    public function test_every_script_written_into_the_arcades_pages_parses(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $dir = storage_path('framework/testing');
        @mkdir($dir, 0775, true);
        $me = User::factory()->create();
        DB::table('game_scores')->insert(['user_id' => $me->id, 'game' => 'word', 'day' => '2026-12-10', 'points' => 80, 'seconds' => 90, 'created_at' => '2026-12-10 09:00:00']);
        $files = [];
        foreach (['guest' => null, 'member' => $me] as $who => $user) {
            foreach (['/khela/aaj/', '/khela/', '/khela/board/', '/khela/'.array_values(Arcade::playable())[0]['slug'].'/', '/khela/purono/'] as $i => $path) {
                $html = ($user ? $this->actingAs($user) : $this)->get($path)->assertOk()->getContent();
                $this->assertGreaterThan(2, substr_count($html, '<script'), $path);
                file_put_contents($files[] = "$dir/arcade-page-$who-$i.html", $html);
            }
        }
        $p = new Process([$node, base_path('tests/js/inline-scripts.check.mjs'), ...$files], base_path());
        $p->run();
        array_map('unlink', $files);
        $this->assertSame('[]', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    public function test_the_games_home_search_finds_games_by_the_names_people_type(): void
    {
        $find = fn (string $q) => array_column(Arcade::search($q), 'slug');
        foreach (['শব্দ খেলা' => 'shobdo', 'শব্দখেলা' => 'shobdo', 'শব্দছক' => 'shobdojobdo', 'ক্রসওয়ার্ড' => 'shobdojobdo', 'crossword' => 'shobdojobdo', 'ধাধা' => 'dhadha', 'ধাঁধা' => 'dhadha',
            'অংক' => 'lokkho-songkhya', 'অঙ্ক' => 'lokkho-songkhya', 'math' => 'chobbish-banao', 'দুজন' => 'katakuti', "দু'জনে" => 'katakuti', '2 player' => 'char-sari', 'kids' => 'borno-cheno',
            'puzzle' => 'joler-nol', 'সুডকু' => 'chhoto-sudoku', 'sudoku' => 'chhoto-sudoku', 'tic tac' => 'katakuti', 'ludo' => 'pashar-dour', 'লুডো' => 'pashar-dour', 'wordle' => 'five-tries',
            '২৪' => 'chobbish-banao', '24' => 'chobbish-banao', 'Mango' => 'aam-kuro', 'আম ধরো' => 'aam-kuro', 'aam kuro' => 'aam-kuro', 'অমিল' => 'mil-khojo', 'খেলাঘর' => 'elomelo'] as $q => $slug) {
            $this->assertContains($slug, $find($q), '"'.$q.'" should find '.$slug);
        }
        // "ধাঁধা" is the game of that name (and the maze), not a whole shelf any more
        $this->assertSame(['dhadha', 'golokdhadha'], $find('ধাঁধা'));
        $this->assertSame([], $find('xyzq'));
        $this->assertSame([], $find('  '));
        $this->assertSame([], $find('|'));
        // shelf words find the shelf, whole
        $this->assertSame(array_column(Arcade::shelves()['kids'], 'slug'), $find('kids'));
        $this->assertEqualsCanonicalizing(array_column(Arcade::shelves()['duo'], 'slug'), $find('দুজন'));
        // a game kept back or only planned is never found
        foreach (Arcade::all() as $g) {
            if (! $g['ready']) {
                $this->assertNotContains($g['slug'], $find($g['bn']));
            }
            $text = Arcade::searchText($g);
            $this->assertMatchesRegularExpression('/^[a-z0-9\x{0980}-\x{09FF}|]+$/u', $text, $g['slug']);
            $this->assertLessThan(900, strlen($text), $g['slug'].': the tile\'s search words stay small');
        }
        // every synonym belongs to a game or a shelf that exists
        $this->assertSame([], array_diff(array_keys(Arcade::SEARCH_GAMES), array_keys(Arcade::all())));
        $this->assertSame([], array_diff(array_keys(Arcade::SEARCH_SHELVES), array_keys(Arcade::GROUPS)));
    }

    public function test_the_sites_search_knows_the_arcade_by_its_new_name_and_the_games_by_their_other_names(): void
    {
        $first = fn (string $q) => PageSearch::find($q)[0] ?? ['title' => '', 'url' => ''];
        foreach (['খেলাঘর', 'খেলা', 'arcade', 'khelaghor', 'আজকের খেলা'] as $q) {
            $this->assertStringEndsWith('/khela/aaj/', $first($q)['url'], $q);
        }
        $this->assertSame('খেলাঘর (আজকের খেলা)', $first('খেলাঘর')['title']);
        $this->assertContains(url('/khela/aaj').'/', array_column(PageSearch::find('games'), 'url'));
        foreach (['শব্দছক' => '/khela/shobdojobdo', 'ক্রসওয়ার্ড' => '/khela/shobdojobdo', 'sudoku' => '/khela/chhoto-sudoku/', 'ludo' => '/khela/pashar-dour/', 'লক্ষ্য সংখ্যা' => '/khela/lokkho-songkhya/',
            'আম ধরো' => '/khela/aam-kuro/', 'Target Number' => '/khela/lokkho-songkhya/', 'লিডারবোর্ড' => '/khela/board/', 'সেরাদের তালিকা' => '/khela/board/'] as $q => $path) {
            $this->assertNotEmpty(array_filter(array_column(PageSearch::find($q), 'url'), fn ($u) => str_contains($u, $path)), $q);
        }
        $this->get('/search/?q='.urlencode('খেলাঘর'))->assertOk()->assertSee('খেলাঘর (আজকের খেলা)')->assertSee('/khela/aaj/', false);
        $this->get('/search/?q='.urlencode('ক্রসওয়ার্ড'))->assertOk()->assertSee('শব্দজব্দ');
    }

    // ---- one word per thing (docs/ARCADE.md, "Words") --------------------------------------------------------------

    /**
     * Every text a player may read that the server's side owns: [where, text]. $wide (D506, after the three shares
     * were merged): also the shell, the share card, the confetti, every arcade view, the games home and the board,
     * and every string of every detail file (those inside its functions too).
     */
    private static function texts(bool $wide = false): array
    {
        $out = [];
        $walk = function ($v, string $where) use (&$walk, &$out) {
            if (is_string($v)) {
                $out[] = [$where, $v];
            } elseif (is_array($v)) {
                foreach ($v as $k => $x) {
                    $walk($x, $where.'.'.$k);
                }
            }
        };
        foreach (Arcade::all() as $slug => $g) {
            $walk(array_diff_key($g, ['slug' => 1, 'url' => 1]) + ['title' => Arcade::title($g), 'description' => Arcade::description($g)], 'game '.$slug);
        }
        $walk(Arcade::GROUPS, 'shelves');
        $walk(Arcade::HUB, 'chips');
        foreach (range(0, 13) as $i) {
            $walk(ArcadeDaily::tasks(Carbon::parse('2026-12-28')->addDays($i)->toDateString()), 'tasks');
        }
        // texts written in code: the strings of the arcade's own classes, the game scripts and the report form
        foreach ([...glob(app_path('Support/Arcade*.php')), app_path('Http/Controllers/ArcadeController.php'), app_path('Console/Commands/ArcadeStatus.php')] as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $t) {
                if (is_array($t) && in_array($t[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true) && preg_match('/\p{Bengali}/u', $t[1])) {
                    $out[] = [basename($file).':'.$t[2], $t[1]];
                }
            }
        }
        foreach ([...glob(resource_path('js/arcade/games/*.js')), resource_path('js/arcade/report.js')] as $file) {
            $js = preg_replace(['~/\*.*?\*/~s', '~(^|\s)//[^\n]*~'], ['', '$1'], (string) file_get_contents($file));
            $out[] = [basename($file), $js];
        }
        foreach (['arcade/welcome.blade.php', 'arcade/marks.blade.php'] as $view) {
            $out[] = [$view, preg_replace('~\{\{--.*?--\}\}~s', '', (string) file_get_contents(resource_path('views/'.$view)))];
        }
        if ($wide) {
            foreach (['shell.js', 'share.js', 'cheer.js'] as $name) {
                $out[] = [$name, preg_replace(['~/\*.*?\*/~s', '~(^|\s)//[^\n]*~'], ['', '$1'], (string) file_get_contents(resource_path('js/arcade/'.$name)))];
            }
            $views = array_merge(glob(resource_path('views/arcade/*.blade.php')), array_map(fn ($v) => resource_path('views/'.$v),
                ['game-hub.blade.php', 'game-board.blade.php', 'partials/game-nav.blade.php', 'partials/game-festival.blade.php', 'partials/home-today.blade.php']));
            $files = array_unique($views);
            foreach ($files as $file) {
                $out[] = ['view '.basename($file), preg_replace('~\{\{--.*?--\}\}~s', '', (string) file_get_contents($file))];
            }
            foreach (glob(database_path('arcade/*.php')) as $file) {
                foreach (token_get_all((string) file_get_contents($file)) as $t) {
                    if (is_array($t) && in_array($t[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true) && preg_match('/\p{Bengali}/u', $t[1])) {
                        $out[] = ['detail '.basename($file).':'.$t[2], $t[1]];
                    }
                }
            }
            foreach ([app_path('Support/Doors.php'), app_path('Support/DoorsMenu.php')] as $file) {
                $out[] = [basename($file), (string) preg_replace(['~/\*.*?\*/~s', '~(^|\s)//[^\n]*~'], ['', '$1'], (string) file_get_contents($file))];
            }
        }

        return $out;
    }

    public function test_a_retired_word_stands_in_no_arcade_text(): void
    {
        $retired = [
            'সেরা ফলক' => 'the board is "সেরাদের তালিকা"',
            'আজকের তিন কাজ' => 'the three tasks are "ছাপের কাজ"; "আজকের তিন" is the three ★ games',
            'সংখ্যা ও বুদ্ধি' => 'the shelf is "বুদ্ধির খেলা"',
            'অঙ্কের ধাঁধা' => 'the shelf is "অঙ্কের খেলা"',
            'লিডারবোর্ড' => 'the board is "সেরাদের তালিকা"',
            'স্কোর' => 'a result is "ফল", "পয়েন্ট" or "নিজের সেরা"',
            'এ বার হল না' => '"এবার হল না"',
            'পুরো নম্বর' => '"পুরো পয়েন্ট"',
            'অন্যটা দাও' => 'আপনি to an adult: "অন্যটা দিন"',
        ];
        $patterns = [
            '/(সহজ|মাঝারি|কঠিন)[ -]ধাপ/u' => 'easy/medium/hard is a "স্তর"; "ধাপ" is a stage on the পথ',
            '/প্রতি(টা)? ধাপে (রোজ|ষাটটা|আরও ষাটটা)|তিন ধাপেই|ধাপ বদলা/u' => 'easy/medium/hard is a "স্তর"',
            '/পরের স্তর|স্তর [০-৯]+ ?\/|[০-৯]+ নম্বর স্তর/u' => 'a stage on the পথ is a "ধাপ"',
            '/(দৈনিক|নতুন দৈনিক|আজকের একটা) ধাঁধা/u' => 'a daily game is "আজকের খেলা" / "দৈনিক খেলা"',
        ];
        $bad = [];
        $texts = self::texts(true);
        $this->assertGreaterThan(2500, count($texts));
        $this->assertContains('shell.js', array_column($texts, 0));
        $this->assertContains('view game-hub.blade.php', array_column($texts, 0));
        foreach ($texts as [$where, $text]) {
            foreach ($retired as $word => $why) {
                // "ইউনেস্কোর" (UNESCO's) holds the letters of স্কোর; a quiz fact is not a score
                $seen = $word === 'স্কোর' ? preg_match('/(?<!নে)স্কোর/u', $text) : str_contains($text, $word);
                if ($seen) {
                    $bad[] = $where.': "'.$word.'" ('.$why.')';
                }
            }
            foreach ($patterns as $re => $why) {
                if (preg_match($re, $text, $m)) {
                    $bad[] = $where.': "'.$m[0].'" ('.$why.')';
                }
            }
        }
        $this->assertSame([], array_values(array_unique($bad)));
    }

    public function test_dhadha_names_only_the_game_of_that_name(): void
    {
        $bad = [];
        foreach (self::texts() as [$where, $text]) {
            // the game itself, its tile, and the words it is searched by are its own
            if (str_starts_with($where, 'game dhadha.') || preg_match('/^(Arcade|ArcadeScores|ArcadeDeal)\.php:/', $where)) {
                continue;
            }
            if (preg_match('/(?<!গোলক)(?<!গোলক )ধাঁধা/u', $text)) {
                $bad[] = $where;
            }
        }
        $this->assertSame([], array_values(array_unique($bad)), '"ধাঁধা" is the older game; a daily game is "আজকের খেলা", a puzzle is named for what it is (ছক, অঙ্ক, সিঁড়ি)');
        // in the registry the word stands only in that game's own row and search words
        $src = (string) file_get_contents(app_path('Support/Arcade.php'));
        $this->assertSame(0, preg_match('/^(?!.*(\'dhadha\' =>|\'golokdhadha\' =>|^\s*(\/?\*|\/\/))).*(?<!গোলক)(?<!গোলক )ধাঁধা.*$/mu', $src, $m), $m[0] ?? '');
    }

    public function test_the_shelves_and_the_tasks_carry_the_agreed_names(): void
    {
        $this->assertSame('বুদ্ধির খেলা', Arcade::GROUPS['logic'][0]);
        $this->assertSame('অঙ্কের খেলা', Arcade::GROUPS['math'][0]);
        $this->assertSame('ঝটপট', Arcade::GROUPS['reflex'][0]);
        $this->assertSame('দুই ছবির অমিল খুঁজুন', Arcade::find('mil-khojo')['pitch']);
        $this->assertStringContainsString('ভাঙুন', Arcade::find('it-sajao')['pitch']);
        $this->assertStringContainsString('প্রবাদ', Arcade::find('bakyo-sajao')['pitch']);
        // no game's line begins with its own name
        foreach (Arcade::all() as $g) {
            $this->assertStringStartsNotWith($g['bn'].':', $g['pitch'], $g['slug']);
        }
        // addresses did not move; the names are the owner's of 2026-12-25 (D508, ArcadeRenameTest)
        foreach (['mil-khojo' => 'অমিল খোঁজো', 'it-sajao' => 'ইট ভাঙো', 'bakyo-sajao' => 'প্রবাদ সাজাও', 'guti-katakati' => 'গুটি কাটাকাটি', 'shobdo-chhok' => 'শব্দপথ', 'dhape-dhape' => 'সংখ্যার পথ'] as $slug => $name) {
            $this->assertSame($name, Arcade::all()[$slug]['bn']);
        }
        $this->assertStringContainsString("দু\\'মিনিটের খেলা।", (string) file_get_contents(app_path('Support/ArcadeReminders.php')));
        $doc = (string) file_get_contents(base_path('docs/ARCADE.md'));
        foreach (['সেরাদের তালিকা', 'ছাপের কাজ', 'আজকের তিন', 'স্তর', 'ধাপ', 'বুদ্ধির খেলা', 'Proposed renames'] as $word) {
            $this->assertStringContainsString($word, $doc);
        }
    }

    public function test_a_winners_page_reads_as_a_person_wrote_it(): void
    {
        $this->assertSame('১৩–১৯ ডিসেম্বরের সপ্তাহে', ArcadeStage::weekOf('2026-12-13'));
        $this->assertSame('২৯ নভেম্বর–৫ ডিসেম্বরের সপ্তাহে', ArcadeStage::weekOf('2026-11-29'));
        $this->assertSame('২–৮ মে মাসের সপ্তাহে', ArcadeStage::weekOf('2027-05-02'));
        $this->assertSame('২৭ জুন–৩ জুলাইয়ের সপ্তাহে', ArcadeStage::weekOf('2027-06-27'));
        $this->assertSame('৩–৯ জানুয়ারির সপ্তাহে', ArcadeStage::weekOf('2027-01-03'));
        $this->assertStringNotContainsString("-এ সপ্তাহের সেরা", (string) file_get_contents(app_path('Support/ArcadeStage.php')));
    }

    // ---- the opening day -------------------------------------------------------------------------------------------

    public function test_the_status_command_warns_while_the_opening_day_is_the_default(): void
    {
        config(['arcade.opened' => '2026-12-26', 'arcade.opened_set' => false]);
        $this->assertStringContainsString('ARCADE_OPENED is not set', implode(' ', ArcadeStatus::openingNotes()));
        $this->artisan('hatpakha:arcade-status')->expectsOutputToContain('ARCADE_OPENED is not set: the opening day is the default 2026-12-26')->assertSuccessful();
        config(['arcade.opened_set' => true]);
        $notes = implode(' ', ArcadeStatus::openingNotes());
        $this->assertStringNotContainsString('not set', $notes);
        $this->assertStringContainsString('the welcome line is showing (until 2027-01-08)', $notes);
        config(['arcade.opened' => '']);
        $this->assertStringContainsString('is empty', implode(' ', ArcadeStatus::openingNotes()));
        config(['arcade.opened' => 'next week']);
        $this->assertStringContainsString('is not a date', implode(' ', ArcadeStatus::openingNotes()));
        // the config file says whether the day was given (what the warning reads), and the release step is written down
        $this->assertStringContainsString("'opened_set' => env('ARCADE_OPENED') !== null", (string) file_get_contents(config_path('arcade.php')));
        $this->assertStringContainsString('ARCADE_OPENED', (string) file_get_contents(base_path('docs/PROGRESS.md')));
    }
}
