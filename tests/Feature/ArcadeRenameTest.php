<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use App\Support\ArcadeScores;
use App\Support\PageSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D508 (owner, 2026-12-25): the new names of the games (addresses unchanged; the old name still finds the game), the
 * card lines made true, "আজকের তিন" on the games home and "হঠাৎ খেলা".
 */
class ArcadeRenameTest extends TestCase
{
    use RefreshDatabase;

    /** slug => [the old name, the new name] */
    private const NAMES = [
        'shobdo' => ['শব্দ-খেলা', 'অক্ষর সাজাও'], 'ek-shobde' => ['এক শব্দে প্রকাশ', 'এক কথায় প্রকাশ'], 'bakyo-sajao' => ['বাক্য সাজাও', 'প্রবাদ সাজাও'],
        'mil-khojo' => ['মিল খোঁজো', 'অমিল খোঁজো'], 'it-sajao' => ['ইট সাজাও', 'ইট ভাঙো'], 'char-sari' => ['চার সারি', 'এক সারিতে চার'],
        'shobdo-chhok' => ['শব্দ-ছক', 'শব্দপথ'], 'shobdo-khoj' => ['শব্দ-খোঁজ', 'শব্দ খোঁজো'], 'pakha-shobdo' => ['পাখা-শব্দ', 'শব্দপাখা'],
        'elomelo' => ['এলোমেলো', 'শব্দের দৌড়'], 'dhape-dhape' => ['ধাপে ধাপে', 'সংখ্যার পথ'], 'sorao' => ['সরাও', 'ছবি সাজাও'], 'age-pore' => ['আগে-পরে', 'কোনটা আগে?'],
        'aam-kuro' => ['আম কুড়োও', 'আম ধরো'], 'saper-khabar' => ['সাপের খাবার', 'সাপের খিদে'], 'laphao' => ['লাফাও', 'লাফিয়ে চলো'], 'thik-somoye' => ['ঠিক সময়ে', 'কাঁটা থামাও'],
        'ki-diye-shuru' => ['কী দিয়ে শুরু', 'প্রথম বর্ণ কোনটি?'], 'somarthok-jor' => ['সমার্থক-জোড়', 'সমার্থক শব্দ'], 'biporit-jor' => ['বিপরীত জোড়', 'বিপরীত শব্দ'],
        'chhondo-melao' => ['ছন্দ মেলাও', 'অন্ত্যমিল'], 'banan' => ['বানান-যাচাই', 'বানান যাচাই'], 'char-ghor' => ['চার-ঘর', 'চার ঘর'], 'banan-dour' => ['বানান দৌড়', 'বানানের দৌড়'],
        'banan-goyenda' => ['বানান-গোয়েন্দা', 'বানান গোয়েন্দা'], 'shobdo-shikol' => ['শব্দ-শিকল', 'শব্দশিকল'], 'songkhya-pyramid' => ['সংখ্যা-পিরামিড', 'সংখ্যার পিরামিড'],
        'jadu-borgo' => ['জাদু-বর্গ', 'জাদুবর্গ'], 'chhobi-chhok' => ['ছবি-ছক', 'ছবির ছক'], 'okkhor-brishti' => ['অক্ষর বৃষ্টি', 'অক্ষরবৃষ্টি'], 'chhobi-shobdo' => ['ছবি–শব্দ', 'ছবি আর শব্দ'],
        'quiz' => ['পত্রিকা-কুইজ', 'পত্রিকার কুইজ'], 'rong-na-naam' => ['রং না নাম', 'রং না নাম?'], 'ki-bodlalo' => ['কী বদলাল', 'কী বদলাল?'], 'beshi-na-kom' => ['বেশি না কম', 'বেশি না কম?'],
        'ke-age' => ['কে আগে', 'কে আগে?'], 'bangla-english-match' => ['বাংলা–ইংরেজি জোড়', 'বাংলা–ইংরেজি মিল'],
    ];

    /** Names that are also everyday words: they may stand in a sentence, so only the name's own places are checked. */
    private const EVERYDAY = ['elomelo', 'dhape-dhape', 'sorao', 'age-pore', 'laphao', 'thik-somoye', 'rong-na-naam', 'ki-bodlalo', 'beshi-na-kom', 'ke-age', 'char-sari', 'mil-khojo'];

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

    public function test_every_renamed_game_has_its_new_name_its_old_address_and_its_old_name_as_an_alias(): void
    {
        $all = Arcade::all();
        $this->assertSame(array_keys(self::NAMES), array_keys(Arcade::WAS), 'the table of old names');
        foreach (self::NAMES as $slug => [$old, $new]) {
            $this->assertSame($new, $all[$slug]['bn'], $slug);
            $this->assertSame($old, Arcade::WAS[$slug], $slug);
            // the old name is one of the phrases the games home finds the game by
            $this->assertStringContainsString(Arcade::fold($old), Arcade::searchOwn($all[$slug]), $slug.': found by "'.$old.'" on the games home');
        }
        // addresses: exactly where they were
        $this->assertSame('/khela/', parse_url($all['shobdo']['url'], PHP_URL_PATH));
        $this->assertSame('/khela/ek-shobde/', parse_url($all['ek-shobde']['url'], PHP_URL_PATH));
        $this->assertSame('/khela/pakha-shobdo/', parse_url($all['pakha-shobdo']['url'], PHP_URL_PATH));
        $this->assertSame('/khela/mil-khojo/', parse_url($all['mil-khojo']['url'], PHP_URL_PATH));
        // the names that were kept
        foreach (['dosh-melao' => 'দশ মেলাও', 'sur-mone-rakho' => 'সুর মনে রাখো', 'dhara-puron' => 'ধারা পূরণ', 'ronger-dhara' => 'রঙের ধারা'] as $slug => $name) {
            $this->assertSame($name, $all[$slug]['bn']);
        }
    }

    public function test_public_pages_show_the_new_names_and_not_the_old_ones(): void
    {
        $ready = Arcade::ready();
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        // what a person reads: the tags, scripts and the search words (data-q holds the aliases) are taken out
        $seen = fn (string $html) => strip_tags((string) preg_replace(['/<script\b.*?<\/script>/s', '/<style\b.*?<\/style>/s', '/data-q="[^"]*"/', '/\(আগে: [^)]*\)/u'], ' ', $html));
        $hubText = $seen($hub);
        foreach (self::NAMES as $slug => [$old, $new]) {
            if (! isset($ready[$slug]) || $ready[$slug]['lang'] === 'en') {
                continue;      // an English game goes by its English name
            }
            $this->assertStringContainsString($new, $hubText, $slug.': the games home says "'.$new.'"');
            if (! in_array($slug, self::EVERYDAY, true)) {
                $this->assertStringNotContainsString($old, $hubText, $slug.': "'.$old.'" is gone from the games home');
            }
            if (! $ready[$slug]['classic']) {
                $page = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
                $this->assertMatchesRegularExpression('/<h1[^>]*>\s*'.preg_quote($new, '/').'\s*<\/h1>/u', $page, $slug.': the page\'s heading');
                $this->assertStringContainsString('<title>'.e($new), $page, $slug.': the title');
                if (! in_array($slug, self::EVERYDAY, true)) {
                    $this->assertStringNotContainsString($old, $seen($page), $slug.': the old name is not on its page');
                }
            }
        }
        // the older games' own pages, the menu and the footer
        $word = $this->get('/khela/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<h1[^>]*>অক্ষর সাজাও<\/h1>/u', $word);
        $this->assertStringContainsString('<title>অক্ষর সাজাও', $word);
        $this->assertStringNotContainsString('শব্দ-খেলা', $seen($word));
        $this->assertStringContainsString('এক কথায় প্রকাশ', $this->actingAs(User::factory()->create())->get('/khela/ek-shobde/')->assertOk()->getContent());
        auth()->logout();
        $home = $seen($this->get('/')->assertOk()->getContent());
        foreach (['শব্দ-খেলা', 'বানান-যাচাই', 'পত্রিকা-কুইজ', 'এক শব্দে প্রকাশ'] as $old) {
            $this->assertStringNotContainsString($old, $home, 'the home page and the menus: '.$old);
        }
        $names = collect(\App\Support\DoorsMenu::groups('play'))->flatMap(fn ($g) => $g[1])->pluck(0)->all();
        $this->assertContains('অক্ষর সাজাও', $names, 'the menu names the one game; the shelf stays শব্দের খেলা');
        $this->assertNotContains('শব্দের খেলা', $names);
        $this->assertSame('শব্দের খেলা', Arcade::GROUPS['word'][0]);
    }

    public function test_the_site_search_finds_a_game_by_its_old_name(): void
    {
        foreach (['shobdo' => 'শব্দ-খেলা', 'pakha-shobdo' => 'পাখা-শব্দ', 'mil-khojo' => 'মিল খোঁজো', 'ek-shobde' => 'এক শব্দে প্রকাশ', 'it-sajao' => 'ইট সাজাও', 'shobdo-chhok' => 'শব্দ-ছক'] as $slug => $old) {
            $url = Arcade::all()[$slug]['url'];
            $hits = array_column(PageSearch::find($old, 40), 'url');
            $this->assertContains($url, $hits, '"'.$old.'" finds '.$slug);
            $this->get('/search/?q='.urlencode($old))->assertOk()->assertSee(Arcade::all()[$slug]['bn']);
        }
    }

    public function test_the_two_older_games_say_what_they_were_called_for_thirty_days(): void
    {
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('(আগে: শব্দ-খেলা)', $hub);
        $this->assertStringContainsString('(আগে: শব্দ-খেলা)', $this->get('/khela/')->assertOk()->getContent());
        $this->assertStringContainsString('(আগে: এক শব্দে প্রকাশ)', $this->actingAs(User::factory()->create())->get('/khela/ek-shobde/')->assertOk()->getContent());
        auth()->logout();
        $this->assertSame('শব্দ-খেলা', Arcade::wasNote('shobdo'));
        $this->assertSame('', Arcade::wasNote('pakha-shobdo'), 'only the two games players knew by name');
        // day 30 still, day 31 no more
        Carbon::setTestNow(Carbon::parse('2027-01-24 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('শব্দ-খেলা', Arcade::wasNote('shobdo'));
        Carbon::setTestNow(Carbon::parse('2027-01-25 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('', Arcade::wasNote('shobdo'));
        Cache::flush();
        $this->assertStringNotContainsString('(আগে:', $this->get('/khela/')->assertOk()->getContent());
        // no opening day set: no note
        config(['arcade.opened' => '']);
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('', Arcade::wasNote('shobdo'));
    }

    public function test_the_card_lines_say_what_the_game_really_is(): void
    {
        $all = Arcade::all();
        $this->assertStringContainsString('৮×৮ ছকে', $all['ulte-dokhol']['pitch']);
        $this->assertStringNotContainsString('আট ঘরের', $all['ulte-dokhol']['pitch']);
        $this->assertStringContainsString('বাংলা বা ইংরেজি সংখ্যায়', $all['chhoto-sudoku']['pitch']);
        $this->assertStringContainsString('ভুল ফুরোলে খেলা শেষ', $all['jora-melao']['pitch']);
        $this->assertStringContainsString('সহজে দশ', $all['dosh-melao']['pitch']);
        $this->assertStringContainsString('একশো', $all['dosh-melao']['pitch']);
        $this->assertStringContainsString('পথ বাঁকতে পারে', $all['shobdo-chhok']['pitch']);
        $this->assertStringContainsString('সোজা লাইনে', $all['shobdo-khoj']['pitch']);
        // an English game on a Bengali page: its English name, a Bengali line
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertSame('প্রথম লাইন পড়ে ইংরেজি বইটা চিনুন', Arcade::hintBn($all['first-lines']));
        foreach (['five-tries', 'letter-fan', 'anagram-sprint', 'word-ladder', 'missing-vowels', 'word-chain', 'type-sprint'] as $slug) {
            $this->assertMatchesRegularExpression('/\p{Bengali}/u', Arcade::hintBn($all[$slug]), $slug.': a Bengali hint');
            $this->assertSame(1, preg_match('/data-arc-card="'.$slug.'".*?<\/a>/s', $hub, $m), $slug);
            $this->assertStringContainsString($all[$slug]['en'], $m[0], $slug.': the English name is the name');
            $this->assertStringNotContainsString($all[$slug]['bn'], strip_tags($m[0]), $slug.': the transliterated name is only a search alias');
            $this->assertStringContainsString(e(Arcade::hintBn($all[$slug])), $m[0], $slug);
            $this->assertStringContainsString(Arcade::fold($all[$slug]['bn']), Arcade::searchOwn($all[$slug]), $slug);
        }
        // general hints speak politely (আপনি), the children's shelf as a friend (তুমি)
        foreach ($all as $slug => $g) {
            if (! $g['ready'] || $g['classic'] || $g['lang'] === 'en') {
                continue;
            }
            if ($g['kids']) {
                $this->assertDoesNotMatchRegularExpression('/(করুন|খুঁজুন|দিন|বলুন|সাজান|মেলান|ধরুন)(?![\p{Bengali}])/u', $g['pitch'], $slug.': a children\'s line says তুমি');
            } else {
                $this->assertDoesNotMatchRegularExpression('/(করো|খোঁজো|বলো|সাজাও|মেলাও|ধরো|বসাও)(?![\p{Bengali}])/u', $g['pitch'], $slug.': a general line says আপনি');
            }
        }
    }

    public function test_todays_three_stand_first_with_ticks_the_rule_and_a_surprise_button(): void
    {
        $three = Arcade::three('2026-12-28');
        $this->assertSame(['pakha-shobdo', 'ek-tane'], array_slice(array_column($three, 'slug'), 0, 2));
        $this->assertCount(3, $three);
        // the third changes with the day and with nothing else
        $this->assertSame($three[2]['slug'], Arcade::three('2026-12-28')[2]['slug']);
        $thirds = array_map(fn ($d) => Arcade::three('2026-12-'.$d)[2]['slug'], ['26', '27', '28', '29', '30']);
        $this->assertCount(5, array_unique($thirds), 'a new third game each day');
        foreach ($thirds as $slug) {
            $g = Arcade::find($slug);
            $this->assertSame(['daily', false, false, 'free'], [$g['rhythm'], $g['classic'], $g['kids'], $g['tier']], $slug);
            $this->assertNotSame('en', $g['lang'], $slug);
            $this->assertNotContains($slug, Arcade::THREE);
        }
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $at = fn (string $mark) => (int) strpos($html, $mark);
        $this->assertStringContainsString('আজকের তিন', $html);
        $this->assertStringContainsString('৩-এর মধ্যে ০টা হল', $html);
        foreach ($three as $g) {
            $this->assertStringContainsString('data-three="'.$g['slug'].'"', $html);
        }
        $this->assertSame(3, substr_count($html, 'data-three="'));
        $this->assertStringContainsString('দিনের সেরা তিনটে খেলার পয়েন্টই ধরা হয়।', $html, 'the league\'s rule in one plain line');
        $this->assertSame(\App\Support\GameScores::DAY_MAX, 300, 'the rule itself is unchanged');
        // the older daily games are one tap below, every one of them, under their names
        $this->assertStringContainsString('<summary>আজকের সব খেলা', $html);
        $this->assertLessThan($at('data-arc-alltoday'), $at('data-arc-three'));
        $this->assertLessThan($at('data-arc-dailies'), $at('data-arc-alltoday'));
        foreach (['word', 'riddle', 'cross', 'probad', 'banan', 'ekshobde', 'jal', 'quiz'] as $key) {
            $this->assertStringContainsString('data-old="'.$key.'"', $html, $key);
        }
        // "হঠাৎ খেলা": a plain link to a ready game (the script picks by chance); no new address was made for it
        $this->assertSame(1, preg_match('/<a href="([^"]+)" class="hp-kg-rand" data-arc-random>/', $html, $m));
        $surprise = Arcade::surprise('2026-12-28');
        $this->assertSame($surprise['url'], $m[1]);
        $this->assertNotContains($surprise['slug'], array_column($three, 'slug'));
        $this->get(parse_url($m[1], PHP_URL_PATH))->assertOk();
        $this->assertStringContainsString('হঠাৎ খেলা', $html);

        // a member's finished ones are ticked from the account
        $me = User::factory()->create();
        ArcadeScores::record($me, $three[1], array_values(array_filter(Arcade::levels($three[1])))[0] ?? '', '2026-12-28', 10, 60);
        $mine = $this->actingAs($me)->get('/khela/aaj/')->assertOk()->getContent();
        $this->assertStringContainsString('৩-এর মধ্যে ১টা হল', $mine);
        $this->assertSame(1, preg_match('/<a href="[^"]+" class="is-done" data-three="ek-tane">/', $mine));
        $this->assertStringContainsString('পরেরটা খেলুন →', $mine);
    }
}
