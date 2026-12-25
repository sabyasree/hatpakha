<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D504: every game of the খেলাঘর has its own drawn tile (scripts/arcade-tiles.mjs), small, in the logo's colours. */
class ArcadeTilesTest extends TestCase
{
    use RefreshDatabase;

    /** docs/DESIGN.md: the logo palette and its tints, white and paper. Nothing else may be drawn with. */
    private const PALETTE = ['#2DAAE2', '#7CCBEE', '#1A86C2', '#12304A', '#CB1B32', '#B0162B', '#7A1022', '#F08D90', '#EFC08D', '#FBEBD8', '#E39A6A',
        '#13212C', '#FFFBF4', '#DDF1FA', '#FFFFFF'];

    public function test_every_ready_game_has_its_own_small_tile_in_the_palette(): void
    {
        $tiles = require resource_path('arcade/tiles.php');
        $seen = [];
        foreach (Arcade::ready() as $slug => $game) {
            $file = public_path("images/arcade/tiles/{$slug}.svg");
            $this->assertFileExists($file, "{$slug} has no drawn tile: add it to scripts/arcade-tiles.mjs and run the script");
            $svg = (string) file_get_contents($file);
            $this->assertLessThanOrEqual(1400, strlen($svg), "{$slug}: a tile stays near 1.2 KB");
            $this->assertStringContainsString('viewBox="0 0 180 120"', $svg);
            $this->assertStringContainsString('<g id="t"', $svg, "{$slug}: the page takes the drawing by this name");
            $this->assertDoesNotMatchRegularExpression('~<script|<image|<foreignObject|\son[a-z]+=|href=|url\(~i', $svg, "{$slug}: a tile is shapes only");
            preg_match_all('~#[0-9A-Fa-f]{3,8}\b~', $svg, $m);
            foreach (array_unique($m[0]) as $colour) {
                $this->assertContains(strtoupper($colour), self::PALETTE, "{$slug}: {$colour} is not a colour of the logo palette");
            }
            $this->assertDoesNotMatchRegularExpression('~(fill|stroke)="(?!none|#)[a-z]~i', $svg, "{$slug}: colours are written as palette values");
            $this->assertArrayHasKey($slug, $tiles['ground'], "{$slug}: resources/arcade/tiles.php is out of step: run scripts/arcade-tiles.mjs");
            $seen[md5($svg)][] = $slug;
        }
        $this->assertCount(count(Arcade::ready()), $seen, 'two games share one drawing: '.json_encode(array_values(array_filter($seen, fn ($s) => count($s) > 1))));
        // no drawing is left over from a game that is gone
        $files = array_map(fn ($f) => basename($f, '.svg'), glob(public_path('images/arcade/tiles/*.svg')) ?: []);
        $this->assertSame([], array_values(array_diff($files, array_keys(Arcade::ready()))));
    }

    public function test_the_hub_draws_its_first_screen_itself_and_fetches_the_rest_when_it_is_near(): void
    {
        $html = $this->get('/khela/aaj/')->assertOk()->getContent();
        $tiles = require resource_path('arcade/tiles.php');
        // the daily games of the first screen carry their drawing in the page: nothing to wait for
        $day = substr($html, (int) strpos($html, 'data-arc-dailies'), 9000);
        $this->assertStringContainsString('class="hp-arc-art"', $day);
        $this->assertStringNotContainsString('data-art=', substr($day, 0, (int) strpos($day, '</ul>')));
        // a shelf's tiles name their file and are fetched by the page's small script as they come near
        // (D506: a tile below the first screen is its name only; each drawing is defined once, in its own file)
        $this->assertMatchesRegularExpression('~<span class="hp-arc-tile is-art" style="background:#[0-9A-F]{6}" data-art="[a-z0-9-]+" aria-hidden="true"></span>~', $html);
        $this->assertStringContainsString("'/images/arcade/tiles/' + t.getAttribute('data-art') + '.svg?v=' + v + '#t'", $html);
        $this->assertStringContainsString(json_encode($tiles['v']), $html);
        // the sign's three flying tiles point at drawings that stand in the page (today's games): nothing is fetched for them
        foreach (['dhadha', 'shobdojobdo', 'quiz'] as $slug) {
            $this->assertStringContainsString('<use href="#t-'.$slug.'"/>', $html);
            $this->assertSame(1, substr_count($html, '<g id="t-'.$slug.'"'), $slug);
        }
        $this->assertStringNotContainsString('<g id="t"', $html);
        // no drawing is written into the page twice
        preg_match_all('~<svg class="hp-arc-art"[^>]*>(?!<use)(.*?)</svg>~s', $html, $drawn);
        $this->assertSame(count($drawn[1]), count(array_unique($drawn[1])));
        $this->assertStringContainsString('IntersectionObserver', $html);
        // a card says what the game is: name, one line, daily or endless, minutes; stars wait for this browser's marks
        $this->assertStringContainsString('hp-arc-card-p', $html);
        $this->assertStringContainsString('data-arc-stars hidden', $html);
        // the stylesheet with the drawings' rules comes only through the arcade's own
        $this->assertStringStartsWith('@import "./arcade-hub.css";', (string) file_get_contents(resource_path('css/arcade.css')));
        $this->assertStringNotContainsString('arcade-hub', (string) file_get_contents(resource_path('css/app.css')));
    }

    public function test_hub_board_and_menus_share_one_grid_and_one_set_of_names(): void
    {
        $hub = $this->get('/khela/aaj/')->assertOk()->getContent();
        $board = $this->get('/khela/board/')->assertOk()->getContent();
        // one page grid (the header's content edge) for the hub and the board; <main id="main"> is the layout's, once
        $this->assertStringContainsString('<div class="hp-kg" data-arc-hub>', $hub);
        $this->assertStringContainsString('<div class="hp-kg-page hp-kg-board">', $board);
        $css = (string) file_get_contents(resource_path('css/arcade-hub.css'));
        $this->assertStringContainsString('.hp-kg, .hp-kg-page { margin-inline: auto; max-width: 1320px; padding-inline: 1.25rem; }', $css);
        // the sign and today's games stand side by side from a laptop up
        $this->assertMatchesRegularExpression('~@media \(min-width: 1024px\) \{\s+\.hp-kg \{ display: block;[^}]+\}\s+\.hp-kg-top \{ display: grid;~', $css);
        // the names: the page is সেরাদের তালিকা, the top-three block is সেরাদের মঞ্চ, the retired word is gone
        $this->assertStringContainsString('<h1><span>সেরাদের তালিকা</span></h1>', $board);
        $this->assertStringContainsString('সেরাদের মঞ্চ: এ সপ্তাহে এগিয়ে', $board);
        // (inside the page: its title and description are the controller's)
        foreach ([$hub, $board] as $html) {
            $this->assertStringNotContainsString('লিডারবোর্ড', substr($html, (int) strpos($html, '<main')));
        }
        // a name on the stage is not cut inside a word
        $this->assertStringContainsString('.hp-kg-page .hp-stage-name { -webkit-line-clamp: 3; overflow-wrap: break-word; }', $css);
        // the starter row has its address, and "এ সপ্তাহে এগিয়ে" names the way to the board by its name
        $this->assertStringContainsString('<div id="notun" class="hp-kg-anchor">', $hub);
        // the menus name the খেলাঘর and every shelf of its chip row
        $arcade = \App\Support\Doors::arcade();
        $this->assertSame('খেলাঘর: সব খেলা', $arcade[0][0]);
        $this->assertCount(1 + count(Arcade::HUB), $arcade);
        foreach (array_keys(Arcade::HUB) as $key) {
            $this->assertStringContainsString('#tak-'.$key.'"', $hub, 'the menu\'s link to a shelf has its place on the page');
            $this->assertContains(\App\Support\Url::to('/khela/aaj').'#tak-'.$key, array_column($arcade, 1));
        }
        // the home page's game box sends to the খেলাঘর by name
        $this->assertStringContainsString('খেলাঘর · আজকের খেলা', (string) file_get_contents(resource_path('views/partials/home-today.blade.php')));
    }
}
