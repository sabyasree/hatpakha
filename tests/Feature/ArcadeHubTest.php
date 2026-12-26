<?php

namespace Tests\Feature;

use App\Support\Arcade;
use App\Support\Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * D499: the games home after the blind re-test. The shelves are one tap from the first screen (a row of chips under
 * the sign), today's games come first under their old names, the player's own row (or six games to start with)
 * stands right under them, and every shelf is one row. No address moved: /khela/ is still অক্ষর সাজাও and says where
 * the খেলাঘর is.
 */
class ArcadeHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2027-01-13 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_hub_runs_sign_chips_todays_games_own_row_then_one_row_a_shelf(): void
    {
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        // D504: the sign and today's games stand together (side by side on a wide screen), then the chip row, pinned for the rest of the page
        $marks = ['class="hp-kg-hero"', 'id="ajker-khela"', 'data-arc-dailies', 'data-arc-jump ', 'data-arc-yours ', 'id="notun"', 'data-arc-starter', 'data-arc-today-box', 'data-arc-daily>'];
        foreach (array_keys(Arcade::hubShelves()) as $group) {
            $marks[] = 'id="tak-'.$group.'"';
        }
        $marks[] = 'id="shob-khela"';
        $at = -1;
        foreach ($marks as $mark) {
            $pos = strpos($html, $mark);
            $this->assertNotFalse($pos, $mark);
            $this->assertGreaterThan($at, $pos, $mark.' is out of its place');
            $at = $pos;
        }
        // a chip for every shelf, in the page's own order, then every game and the search
        $nav = substr($html, (int) strpos($html, 'data-arc-jump '), (int) strpos($html, 'data-arc-yours ') - (int) strpos($html, 'data-arc-jump '));
        foreach (array_keys(Arcade::hubShelves()) as $group) {
            $this->assertStringContainsString('href="#tak-'.$group.'"', $nav);
            $this->assertStringContainsString('>'.e(Arcade::HUB[$group][0]).'</a>', $nav);
        }
        $this->assertSame(array_keys(Arcade::HUB), array_keys(Arcade::hubShelves()));
        $this->assertSame(array_keys(Arcade::GROUPS), array_keys(Arcade::shelves()), 'the registry\'s own order is as it was');
        $this->assertStringContainsString('class="is-all" data-arc-jump-to="all"', $nav);
        $this->assertStringContainsString('data-arc-find', $nav);
        // the chip row is pinned under the site's small header (the page's script moves --kg-top with it) and is one line with faded edges
        $css = (string) file_get_contents(resource_path('css/arcade-hub.css'));
        $this->assertStringContainsString('.hp-kg-jump { position: sticky; top: var(--kg-top, 0px);', $css);
        $this->assertStringContainsString("querySelector('[data-dnav-compact]')", $html);
        $this->assertStringContainsString('.hp-kg-jump[data-more-left]::before, .hp-kg-jump[data-more-right]::after { opacity: 1; }', $css);
        $this->assertStringContainsString('data-arc-jump-to="day"', $nav);
        // every shelf is one row with a way to all of it
        foreach (array_keys(Arcade::hubShelves()) as $group) {
            $shelf = substr($html, (int) strpos($html, 'id="tak-'.$group.'"'), 1400);
            $this->assertStringContainsString('data-arc-more="'.$group.'"', $shelf);
            $this->assertStringContainsString('<div class="hp-kg-run">', $shelf);
        }
        // the old strip of game chips is not repeated above the sign: the same games are the first block
        $this->assertStringNotContainsString('<ul class="-mx-5 mt-2 flex gap-2', $html);
        $block = substr($html, (int) strpos($html, 'data-arc-dailies'), (int) strpos($html, 'data-arc-yours ') - (int) strpos($html, 'data-arc-dailies'));
        $last = -1;
        foreach (['অক্ষর সাজাও', 'বানান যাচাই', 'ধাঁধা', 'শব্দজব্দ', 'প্রবাদ পূরণ', 'এক কথায় প্রকাশ', 'অক্ষরজাল', 'পত্রিকার কুইজ'] as $name) {
            $this->assertStringContainsString('<b>'.$name.'</b>', $block, $name.' is in today\'s games under its own name');
        }
        $this->assertGreaterThan($last, strpos($block, 'পত্রিকার কুইজ'));
        // D508: "আজকের তিন" are three featured games above this list now (ArcadeRenameTest); the older games carry no star
        $this->assertSame(0, substr_count($block, 'class="hp-kg-old-star"'));
        $this->assertSame(3, substr_count($html, 'data-three="'), 'today\'s three stand above');
        // the filters no longer hide the shelves (they stand above the list now)
        $this->assertStringNotContainsString('shelves.hidden', $html);
    }

    public function test_six_games_to_start_with_come_from_six_shelves(): void
    {
        $starters = Arcade::starters();
        $this->assertCount(6, $starters);
        $this->assertCount(6, array_unique(array_column($starters, 'group')), 'one from each of six shelves');
        foreach ($starters as $g) {
            $this->assertFalse($g['classic']);
            $this->assertFalse($g['kids']);
            $this->assertNotSame('daily', $g['kind'], $g['slug'].': a round starts at once');
            $this->assertGreaterThanOrEqual(Arcade::FUN_MIN, (int) $g['fun'], $g['slug']);
        }
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $row = substr($html, (int) strpos($html, 'data-arc-starter'), (int) strpos($html, 'data-arc-yours-games') - (int) strpos($html, 'data-arc-starter'));
        foreach ($starters as $g) {
            $this->assertStringContainsString('data-arc-card="'.$g['slug'].'"', $row);
        }
        // a guest's page is the same for everyone: the row is drawn, and the browser hides it for a player with a history
        $this->assertStringNotContainsString('data-arc-starter hidden', $html);
        $this->assertStringContainsString('data-arc-yours data-played="[]" hidden', $html);
    }

    public function test_khela_is_still_the_word_game_and_says_where_the_arcade_is(): void
    {
        $page = $this->get('/khela/')->assertOk();
        $page->assertSee('অক্ষর সাজাও')->assertSee('data-khela', false);
        $html = $page->getContent();
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(Url::to('/khela/aaj'), '/').'"[^>]*data-arc-door/', $html);
        $this->assertStringContainsString('সব '.\App\Support\Bn::num((string) count(Arcade::ready())).'টি খেলা এক জায়গায়', $html);
        $this->get('/khela/dhadha/')->assertOk()->assertDontSee('data-arc-door', false);
        $this->get('/khela/aaj/')->assertOk()->assertDontSee('data-arc-door', false);
    }
}
