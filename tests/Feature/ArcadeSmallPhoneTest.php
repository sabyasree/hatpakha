<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D509 (owner, 2026-12-26: "fix everything and check all in browser"): every level of every game ends above the fold
 * on a small phone (320×640), an English game's page says in Bengali what the game is, and the result sheet of a
 * finished day says only what is true. The measuring itself is done in a browser (docs/ARCADE.md §19); these tests
 * keep the rules that make it so in place.
 */
class ArcadeSmallPhoneTest extends TestCase
{
    use RefreshDatabase;

    private const SMALL = '@media (max-width: 380px) and (max-height: 680px)';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        config(['arcade.opened' => '2026-12-26']);
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Arcade::flush();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function js(string $slug): string
    {
        return (string) file_get_contents(Arcade::scriptPath($slug));
    }

    public function test_an_english_games_page_carries_the_cards_bengali_line_under_its_english_name(): void
    {
        $english = array_filter(Arcade::ready(), fn ($g) => $g['lang'] === 'en' && ! $g['classic']);
        $this->assertGreaterThanOrEqual(8, count($english));
        foreach ($english as $g) {
            $hint = Arcade::hintBn($g);
            $this->assertMatchesRegularExpression('/\p{Bengali}/u', $hint, $g['slug'].': the card has a Bengali line');
            $html = $this->get('/khela/'.$g['slug'].'/')->assertOk()->getContent();
            $this->assertStringContainsString('<div class="hp-arc-page" lang="en">', $html, $g['slug']);
            // the line is marked as Bengali inside the English page, right under the game's English name
            $this->assertMatchesRegularExpression('~<h1 data-arc-keep>'.preg_quote(e($g['en']), '~').'</h1>\s*<p class="hp-arc-bnhint" lang="bn" data-arc-bnhint>'.preg_quote(e($hint), '~').'</p>~u', $html, $g['slug']);
            $this->assertSame(1, substr_count($html, 'data-arc-bnhint'), $g['slug']);
        }
        // a Bengali game's page is as it was: no second line
        foreach (['char-ghor', 'dosh-melao', 'gunte-shikhi', 'bhela-dubi'] as $slug) {
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringNotContainsString('data-arc-bnhint', $html, $slug);
            $this->assertStringNotContainsString('hp-arc-bnhint', $html, $slug);
            $this->assertStringContainsString('<div class="hp-arc-page" lang="bn">', $html, $slug);
        }
        // First Lines (its own page) carries its card's line too
        $html = $this->get('/first-lines/')->assertOk()->getContent();
        $this->assertStringContainsString('<p class="fl-bn" lang="bn" data-arc-bnhint>প্রথম লাইন পড়ে ইংরেজি বইটা চিনুন</p>', $html);
        $this->assertStringContainsString('.hp-arc-bnhint { overflow: hidden; font-size: .75rem;', (string) file_get_contents(resource_path('css/arcade.css')));
    }

    public function test_the_games_that_ran_under_the_fold_on_a_small_phone_have_a_compact_layout(): void
    {
        // the eleven whose higher levels (or longest deals) ended under 640px at 320 wide, and what each one gives up
        $rules = [
            'bol-sajao' => '.bs-tube { height: calc(4 * 2.4rem + 1rem); }',
            'chhoto-sudoku' => '.cs-pad.is-6 { grid-auto-flow: column; grid-template-columns: none; gap: .25rem; }',
            'golokdhadha' => '.gd-say { font-size: .8rem; line-height: 1.25; }',
            'jadu-borgo' => '.jb-tray .hp-arc-k { min-height: 42px; }',
            'joler-nol' => '.jn-say { font-size: .85rem; line-height: 1.3; }',
            'phul-khojo' => '.pk-bed.is-7 { margin-inline: -.75rem; border-width: 0; padding: 0;',
            'rong-dhalo' => '.rd-keys .hp-arc-k { min-height: 46px; }',
            'tin-khunti' => '.tk-rule { padding: .25rem .5rem; font-size: .88rem; line-height: 1.3; }',
            'ke-age' => '.ka-track { grid-template-columns: repeat(10, 1fr); gap: 3px; }',
            'taka-gono' => '.tg-plate { min-height: 5.6rem; }',
        ];
        foreach ($rules as $slug => $rule) {
            $js = $this->js($slug);
            $this->assertStringContainsString(self::SMALL.' {', $js, $slug);
            $this->assertStringContainsString($rule, $js, $slug);
        }
        // ছবির ছক and ফুল খোঁজো also ran under the fold at 360×740: their rule reaches to 760px high
        foreach (['chhobi-chhok', 'phul-khojo'] as $slug) {
            $this->assertStringContainsString('@media (max-width: 380px) and (max-height: 760px) {', $this->js($slug), $slug);
        }
        // squares stay 40px and more: the 6×6 sudoku is no longer drawn smaller (37px), it keeps the stage's width;
        // the 7-wide beds of ফুল খোঁজো and জলের নল run to the stage's edges
        $this->assertStringNotContainsString('.cs-b, .cs-b.is-6 { width: min(100%, calc(100dvh - 392px))', $this->js('chhoto-sudoku'));
        $this->assertStringContainsString('.cs-b.is-6 { width: calc(100% + .5rem); margin-inline: -.25rem; }', $this->js('chhoto-sudoku'));
        $this->assertStringContainsString('.jn-b.is-7 { width: calc(100% + 1.5rem); margin-inline: -.75rem; gap: 2px; }', $this->js('joler-nol'));
        // ফুল খোঁজো's line is kept for screen readers on the bed of ten rows (never display: none: it is the live region)
        $this->assertStringContainsString("class: 'pk' + (H > 8 ? ' is-tall' : '')", $this->js('phul-khojo'));
        $this->assertStringContainsString('.pk.is-tall .pk-say { position: absolute; width: 1px; height: 1px;', $this->js('phul-khojo'));
        // no game hides a control or shrinks a button under 40px in its small-phone rule
        foreach (array_keys($rules) + ['x' => 'chhobi-chhok'] as $slug) {
            preg_match_all('~'.preg_quote(self::SMALL, '~').' \{(.*)$~mu', $this->js($slug), $m);
            foreach ($m[1] as $block) {
                $this->assertStringNotContainsString('display: none', $block, $slug);
                preg_match_all('/min-height: (\d+)px/', $block, $px);
                foreach ($px[1] as $h) {
                    $this->assertTrue((int) $h >= 40 || (int) $h <= 30, $slug.': a button of '.$h.'px');   // 24px is a row of sums, not a button
                }
            }
        }
    }

    public function test_the_sheet_of_a_finished_day_says_only_what_is_true(): void
    {
        $shell = (string) file_get_contents(resource_path('js/arcade/shell.js'));
        // a round stopped before its first move asked for no token: nothing was sent, so nothing "could not be saved"
        $this->assertStringContainsString('if (!round.token) { rankBox?.remove(); return; }', $shell);
        // a daily game whose result did not reach the server is not told to "play once more": its one go is used
        $this->assertStringContainsString("dayOver ? t('ফলটা জমা পড়ল না: নেট দেখে নিন। আজকের ফল এই ফোন বা কম্পিউটারে রইল।'", $shell);
        // the sheet kept for the rest of the day offers what the first one offered: the পথ where there is one, else practice
        $this->assertStringContainsString("(hasPath ? t(' ততক্ষণ পথের ধাপগুলো খেলুন।', ' Until then, play the stages of the path.') : t(' ততক্ষণ অনুশীলন চলুক।', ' Practise until then.'))", $shell);
        $this->assertSame(3, substr_count($shell, "'data-again': 'path', onclick: () => setMode('path')"), 'the first sheet, the kept sheet, the kept board');
        $this->assertStringNotContainsString('ততক্ষণ অনুশীলন চলুক।\', \'A new game arrives', $shell);
        // Word Ladder's line of a lost day names the way itself: on a later visit there is no ladder "above" it
        $ladder = $this->js('word-ladder');
        $this->assertStringNotContainsString('ladder above', $ladder);
        $this->assertStringContainsString("route(from, goal, words).map((w) => w.toUpperCase()).join(' → ')", $ladder);
    }

    public function test_a_how_to_names_the_button_and_the_heading_the_game_really_shows(): void
    {
        // চার ঘর's helper is the shell's "ইশারা" (D507 moved it to the tool row); the text still named the old button
        $how = implode(' ', Arcade::detail('char-ghor')['how']);
        $this->assertStringContainsString('"ইশারা" টিপলে ১০ পয়েন্টের বদলে একটা ঘরের নাম জানা যায়', $how);
        $this->assertStringNotContainsString('একটা ঘরের নাম দেখান', $how);
        $this->assertStringContainsString("hint: ['ইশারা', 'Hint']", (string) file_get_contents(resource_path('js/arcade/shell.js')));
        // বেশি না কম? shows the question itself over the two cards, as the content file has it
        $how = implode(' ', Arcade::detail('beshi-na-kom')['how']);
        $this->assertStringContainsString('(যেমন "কোন শৃঙ্গ বেশি উঁচু?")', $how);
        $this->assertStringContainsString("'কোন শৃঙ্গ বেশি উঁচু?'", (string) file_get_contents(database_path('content/arcade/quiz-higher-lower.php')));
        // every button a how-to puts in quotes is a word of that game's script or of the shell
        $shell = file_get_contents(resource_path('js/arcade/shell.js')).file_get_contents(resource_path('views/arcade/play.blade.php'));
        foreach (['ইশারা', 'ফেরান', 'গোড়া থেকে', 'থামুন', 'জমা দিন', 'ঘোরান', 'মুছুন', 'পরের কেস', 'বাদ দিন', 'ঘরে তুলুন', 'ফুল আছে'] as $label) {
            foreach (Arcade::ready() as $g) {
                if ($g['classic'] || ! str_contains(implode(' ', Arcade::detail($g['slug'])['how'] ?? []), '"'.$label.'"')) {
                    continue;
                }
                $this->assertTrue(str_contains($this->js($g['slug']), $label) || str_contains($shell, $label), $g['slug'].': the how-to names "'.$label.'", the game has no such word');
            }
        }
    }

    public function test_the_card_of_a_weekly_quiz_played_elsewhere_says_once_a_week(): void
    {
        $kept = (string) file_get_contents(resource_path('views/partials/game-kept.blade.php'));
        $this->assertStringContainsString("{{ \$week ?? false ? 'সপ্তাহে' : 'দিনে' }} একবারই পয়েন্ট ওঠে।", $kept);
    }
}
