<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D505: the খেলাঘর's shell after the three UX reviews (phone, desktop, returning player). What a test can guard:
 * the wide page has two columns (the stage, and beside it how to play, the player's bests and the board); a won round
 * gets a real result moment and a lost one a calm sheet; the share card carries the player's own name (never an
 * invented one), a challenge and the address, and says so loudly when it cannot be sent; a finished daily game shows
 * its result again that day; the keyboard's focus is kept when a game redraws its buttons; the stage is fitted to a
 * laptop's height; faded states can be read; one word for one thing. How it looks and plays was checked in a browser
 * (every ready game at 390 and 1280×800: no console error, a round ended, the new sheet shown).
 */
class ArcadeUxShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00', 'Asia/Kolkata'));
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Arcade::flush();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function src(string $file): string
    {
        return (string) file_get_contents(resource_path($file));
    }

    private function config(string $html): array
    {
        return (array) json_decode(html_entity_decode((string) preg_replace('/^.*data-arcade="([^"]+)".*$/s', '$1', $html)), true);
    }

    public function test_a_wide_screen_has_two_columns_and_a_phone_keeps_the_stage_first(): void
    {
        $html = $this->get('/khela/lokkho-songkhya/')->assertOk()->getContent();
        $at = fn (string $needle) => strpos($html, $needle);
        // the order in the page (a phone reads it top to bottom): the stage's column, then how to play, the player's own marks, the board
        $last = 0;
        foreach (['class="hp-arc-main"', 'data-arc-stage', 'data-arc-sheet', 'class="hp-arc-side"', 'id="hp-arc-how-h"', 'id="hp-arc-mine-h"', 'id="hp-arc-board-h"', 'id="hp-arc-qa-h"', 'id="hp-arc-next-h"'] as $needle) {
            $this->assertNotFalse($at($needle), $needle);
            $this->assertGreaterThan($last, $at($needle), $needle.' is in its place');
            $last = $at($needle);
        }
        $this->assertSame(1, substr_count($html, '<main id="main">'));
        // the questions and the next games are not inside the side column: they run across the page under both
        $side = substr($html, (int) $at('class="hp-arc-side"'), $at('id="hp-arc-qa-h"') - $at('class="hp-arc-side"'));
        $this->assertStringContainsString('id="hp-arc-board-h"', $side);
        $this->assertStringNotContainsString('hp-arc-grid', $side);
        // the result sheet is a named region (it takes focus when a round ends)
        $this->assertStringContainsString('data-arc-sheet hidden tabindex="-1" role="region" aria-labelledby="hp-arc-sheet-h"', $html);

        $css = $this->src('css/arcade.css');
        // from 1024px: a grid on the site header's own width (1320px less its padding), the two lower sections across it
        $this->assertMatchesRegularExpression('/@media \(min-width: 1024px\) \{\s*\.hp-arc-page \{ display: grid; max-width: 1320px; grid-template-columns: minmax\(0, 1\.32fr\) minmax\(0, 1fr\);/', $css);
        $this->assertStringContainsString('.hp-arc-page > .hp-arc-sec { grid-column: 1 / -1; }', $css);
        // a phone's safe areas are respected
        $this->assertStringContainsString('env(safe-area-inset-left)', $css);
        $this->assertStringContainsString('env(safe-area-inset-bottom)', $css);
        // a computer zoomed in keeps the site's header; a phone on its side gives the screen to the game
        $this->assertStringContainsString('@media (max-width: 767px) and (hover: hover) and (pointer: fine) { header[data-dnav] { display: block; } }', $html);
        $this->assertStringContainsString('@media (max-height: 480px) and (pointer: coarse) { header[data-dnav], nav.en-nav[data-en-nav] { display: none; } }', $html);
    }

    public function test_the_stage_is_fitted_to_the_screen_and_focus_is_kept_through_a_redraw(): void
    {
        $js = $this->src('js/arcade/shell.js');
        // the fit: narrowed first, then drawn smaller, never under 70%; a phone held upright is left alone
        $this->assertStringContainsString('const fit = () => {', $js);
        $this->assertStringContainsString('if (innerWidth < 768 && innerHeight > 480) return;', $js);
        $this->assertStringContainsString("stage.style.zoom = Math.max(.7, room / stage.offsetHeight).toFixed(3);", $js);
        $this->assertStringContainsString("addEventListener('resize'", $js);
        // the focus keeper watches every stage: no game has to ask for it
        $this->assertStringContainsString('const keepFocus = (stage) => {', $js);
        $this->assertStringContainsString("new MutationObserver(refocus).observe(stage, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'aria-disabled', 'hidden'] });", $js);
        $this->assertStringContainsString("keepFocus(\$('[data-arc-stage]'));", $js);
        // it never takes focus from another part of the page, and never after the round is over (the sheet has it then)
        $this->assertStringContainsString("if (!k || !live || live.done || (at && at !== document.body && at !== k.n && at !== stage)) return;", $js);
        // '*' in ctx.keys is "any other key": a game whose own key is * (multiply) answers that key only, or Tab is swallowed
        // and the keyboard is trapped on one button (it was, in three maths games)
        foreach (glob(resource_path('js/arcade/games/*.js')) as $file) {
            $this->assertDoesNotMatchRegularExpression("/'\\*': \\(\\) =>/", (string) file_get_contents($file), basename($file).' takes every key');
        }
        // a game can also say it out loud, and every game gets the same four helpers and words
        $this->assertStringContainsString('redraw: (fn) => { const out = fn?.(); refocus(); return out; },', $js);
        $this->assertStringContainsString("const WORDS = { undo: ['ফেরান', 'Undo', 'ফেরাও'], hint: ['ইশারা', 'Hint'], restart: ['গোড়া থেকে', 'Restart'], stop: ['থামুন', 'Stop', 'থামো']", $js);
        $this->assertStringContainsString("tools: (map, opts = {}) => {", $js);
    }

    public function test_a_win_is_a_moment_and_a_loss_is_calm(): void
    {
        $js = $this->src('js/arcade/shell.js');
        $css = $this->src('css/arcade.css');
        // how big the moment is: a new best or three stars the most; a loss or a zero calm; a children's game gentle
        $this->assertStringContainsString("const tone = versus ? 'plain' : !result.won || zero ? 'calm' : cfg.kids ? 'kid' : record || stars === 3 ? 'big' : 'win';", $js);
        // nothing scored is no win to cheer: no star
        $this->assertStringContainsString("const zero = !versus && !cfg.kids && !round.path && cfg.dir !== 'low' && score === 0;", $js);
        // confetti: only on a won sheet, never under reduced motion; fetched apart from the shell, palette colours only
        $this->assertStringContainsString("if (!reduced && (m.tone === 'big' || m.tone === 'win' || m.tone === 'kid'))", $js);
        $cheer = $this->src('js/arcade/cheer.js');
        $this->assertStringContainsString('[P.red, P.sky, P.peach, P.pink, P.skyLight, P.paper]', $cheer);
        $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,6}\b/', $cheer, 'the confetti has no colour of its own');
        $this->assertStringNotContainsString('fetch(', $cheer);
        // the coin, the ribbon, the boxes and the three actions
        foreach (['.hp-arc-coin {', '.hp-arc-sheet-h span {', '.hp-arc-boxes {', '.hp-arc-acts {', '.hp-arc-act.is-share {', '.hp-arc-sheet[data-tone="calm"] .hp-arc-coin {', '.hp-arc-sheet[data-tone="calm"]::before'] as $rule) {
            $this->assertStringContainsString($rule, $css, $rule);
        }
        $this->assertStringContainsString('.hp-arc-sheet, .hp-arc-sheet *, .hp-arc-toast, .hp-arc-pop, .hp-arc-shake { animation: none !important; }', $css, 'no motion on the sheet for people who asked for less');
        // no box for a child or for two players: stars and praise only
        $this->assertStringContainsString('if (!cfg.kids && !versus) {', $js);
        // the place is the week's, with how many played; a guest gets a kind line with the way in; a save that failed is said
        $this->assertStringContainsString("' জনের মধ্যে'", $js);
        $this->assertStringContainsString("' নম্বরে'", $js);
        $this->assertStringContainsString('সাইন ইন করুন (বিনামূল্যে) →', $js);
        $this->assertStringContainsString('ফলটা জমা পড়ল না', $js);
        // D510: a repeated score (409) stays silent; a refused one (422) and a failed save are said
        $this->assertStringContainsString("if (j && j.http === 409) rankBox?.remove();", $js);
        $this->assertStringContainsString("else if (j && j.http === 422) {", $js);
        $this->assertStringContainsString('} else failed();', $js);
        // a member's way to "আমার খেলা" on the sheet
        $this->assertStringContainsString("if (cfg.member && !cfg.kids) extra.append(el('a', { href: MINE_URL, text: t('আমার খেলা →', 'My games →') }));", $js);
    }

    public function test_a_finished_daily_game_shows_its_result_again_that_day(): void
    {
        $js = $this->src('js/arcade/shell.js');
        $this->assertStringContainsString('const dayDone = () => {', $js);
        $this->assertStringContainsString("const kept = mine.day?.date === cfg.day ? mine.day.levels?.[level] : null;", $js);
        // what the sheet needs later is kept with the day's score, in the browser only
        $this->assertStringContainsString("Object.assign(mine.day.levels[level], { stars, head, text: result.text || '', share: result.share || '', card: result.card || '', record: record ? 1 : 0 });", $js);
        $this->assertStringContainsString('if (done && (def.replay !== false || !here)) { drawDone(done); return; }', $js);
        $this->assertStringContainsString("t('অনুশীলন করুন', 'Practise')", $js);
    }

    public function test_the_share_card_has_the_players_own_name_a_challenge_and_fails_loudly(): void
    {
        $share = $this->src('js/arcade/share.js');
        $js = $this->src('js/arcade/shell.js');
        // the name: a member's own (from the page), or what a guest typed before; never one made up
        $this->assertStringContainsString("name: cfg.me || all.nm || '',", $js);
        $this->assertStringContainsString("t('আমাকে হারাতে পারবেন?', 'Can you beat me?')", $share);
        foreach (['d.name', 'd.game', 'd.number', 'd.stars', 'd.date', 'd.dare', 'd.address'] as $part) {
            $this->assertStringContainsString($part, $share, $part.' is drawn on the card');
        }
        // dark first; logo palette only
        $this->assertStringContainsString("raat: ['#13212C',", $share);
        preg_match_all('/#[0-9A-Fa-f]{6}\b/', $share, $m);
        $palette = ['#2DAAE2', '#7CCBEE', '#1A86C2', '#12304A', '#CB1B32', '#B0162B', '#7A1022', '#F08D90', '#EFC08D', '#FBEBD8', '#E39A6A', '#13212C', '#FFFBF4', '#4D5A63', '#E8DCCB', '#DDF1FA', '#FFFFFF'];
        $this->assertSame([], array_values(array_diff(array_unique(array_map('strtoupper', $m[0])), $palette)));
        // offline: said in words, the link offered; an error of the share sheet too (but not the player closing it)
        $this->assertStringContainsString('if (navigator.onLine !== false) return false;', $share);
        $this->assertStringContainsString("if (e?.name !== 'AbortError')", $share);
        $this->assertStringContainsString('লিংকটা কপি করুন', $share);
        // the share part could not be fetched at all: the shell itself says so and gives the link
        $this->assertStringContainsString("shareMod ??= import('./share.js').catch(() => null)", $js);
        $this->assertStringContainsString('নেট না থাকায় ছবি-কার্ডটা এখন বানানো গেল না।', $js);
        // nothing is sent anywhere by the card itself
        $this->assertStringNotContainsString('fetch(', $share);
        $this->assertStringNotContainsString('sendBeacon', $share);
        // Esc closes the panel and gives focus back
        $this->assertStringContainsString("if (e.key === 'Escape') { e.stopPropagation(); shut(); }", $share);

        // the member's name reaches the page (the name the boards show); a guest's page and a children's game carry none
        $this->assertArrayNotHasKey('me', $this->config($this->get('/khela/lokkho-songkhya/')->assertOk()->getContent()));
        $me = User::factory()->create(['name' => 'অনিন্দিতা রায়']);
        $member = $this->actingAs($me)->get('/khela/lokkho-songkhya/')->assertOk()->getContent();
        $this->assertSame('অনিন্দিতা রায়', $this->config($member)['me']);
        $this->assertArrayNotHasKey('me', $this->config($this->actingAs($me)->get('/khela/gunte-shikhi/')->assertOk()->getContent()));
        // and the member has the way to "আমার খেলা" in the bar and beside "আপনার সেরা"; a children's game has neither
        $this->assertSame(2, substr_count($member, 'data-arc-minelink'));
        $this->assertStringNotContainsString('data-arc-minelink href="'.\App\Support\Url::to('/account/profile').'#songroho" hidden', $member);
        $this->assertStringNotContainsString('data-arc-minelink', $this->actingAs($me)->get('/khela/gunte-shikhi/')->getContent());
    }

    public function test_one_word_for_one_thing_and_english_pages_speak_english(): void
    {
        $js = $this->src('js/arcade/shell.js').$this->src('js/arcade/share.js');
        $view = (string) file_get_contents(resource_path('views/arcade/play.blade.php'));
        // the league is "সেরাদের তালিকা"; a daily game is "আজকের খেলা" (ধাঁধা is one game's own name); a level is স্তর, a stage of the পথ ধাপ
        foreach (['সেরা ফলক', 'ধাঁধা', 'লিডারবোর্ড', 'সেরা স্কোর', 'বন্ধুর স্কোর', 'এ বার হল না'] as $old) {
            $this->assertStringNotContainsString($old, $js, $old);
        }
        $this->assertStringNotContainsString("t('আজকের ধাঁধা'", $view);
        $this->assertStringNotContainsString('নতুন ধাঁধা', $view);
        $this->assertStringContainsString('সেরাদের তালিকায় +', $js);
        $this->assertStringContainsString("t('আওয়াজ: চালু', 'Sound: on')", $js);
        foreach (glob(resource_path('js/arcade/games/*.js')) as $file) {
            $this->assertStringNotContainsString('এ বার হল না', (string) file_get_contents($file), basename($file));
        }
        // an English game's page: the tab, the reminder and the way back are English, and the way back is the English shelf
        $en = $this->get('/khela/five-tries/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#class="hp-arc-back" href="[^"]*/khela/aaj/\#tak-english"#', $en);
        $this->assertStringContainsString('Today&#039;s game', $en);
        $this->assertStringContainsString('>How to play</h2>', $en);
        $this->assertStringNotContainsString('আজকের খেলা</span>', $en);
        $this->assertStringContainsString("if (en) extra.append(el('a', { href: cfg.hub + '#tak-english', text: 'All English games →' }));", $js);
        // every Bengali line the shell can say on a sheet has its English beside it: t('…', '…') never with one argument
        preg_match_all("/\\bt\\('[^']*[\\x{0980}-\\x{09FF}][^']*'\\)/u", $this->src('js/arcade/shell.js'), $bare);
        $this->assertSame([], $bare[0], 'a shell line without its English');
    }

    public function test_faded_states_can_be_read_and_small_phones_keep_the_keyboard_in_sight(): void
    {
        $css = $this->src('css/arcade.css');
        $this->assertStringContainsString('.hp-arc-k[disabled], .hp-arc-k[aria-disabled="true"] { opacity: .62; border-style: dashed; box-shadow: none; }', $css);
        $this->assertStringContainsString('.hp-arc-go[disabled] { opacity: .7; }', $css);
        // no game dims a switched-off key below that
        foreach (glob(resource_path('js/arcade/games/*.js')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/\[(?:disabled|aria-disabled="true")\] \{ opacity: \.[0-5]\d?;/', (string) file_get_contents($file), basename($file));
        }
        // Five Tries and Word Ladder on a 320×640 phone: taller keys that reach the stage's edges, a tighter board
        $five = $this->src('js/arcade/games/five-tries.js');
        $this->assertStringContainsString('@media (max-width: 420px) { .ft-keys { width: calc(100% + .9rem); max-width: none; margin-inline: -.45rem;', $five);
        $this->assertStringContainsString('@media (max-width: 420px) and (max-height: 700px) { .ft { gap: .35rem; }', $five);
        $this->assertStringContainsString('@media (max-width: 420px) { .wld-keys { width: calc(100% + .9rem);', $this->src('js/arcade/games/word-ladder.js'));
        // names on the podium wrap, they are never cut in the middle
        $this->assertStringNotContainsString('.hp-stage-name { display: -webkit-box;', $css);
        $this->assertStringContainsString('.hp-stage-name { max-width: 100%; overflow-wrap: anywhere;', $css);
    }
}
