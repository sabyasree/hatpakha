<?php

namespace Tests\Feature;

use App\Support\ActivityPacks;
use App\Support\ColoringPages;
use App\Support\KidsHub;
use App\Support\Occasions;
use App\Support\PrintableCards;
use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * D484 (owner, 2026-12-24: "let UX review all the menus and flows", "the lists are not user-friendly"): the English
 * pages' own phone bar and sheet, the one picture card and filter bar of the list pages, the one find index, the
 * "More for {occasion}" map, and the cards' preview pictures.
 */
class ListPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'America/New_York'));
        KidsHub::reset();
    }

    protected function tearDown(): void
    {
        KidsHub::reset();
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** The hrefs of the cards and rows the filter counts (data-tl-item), in page order. */
    private function itemLinks(string $html): array
    {
        preg_match_all('/<li[^>]*\sdata-tl-item[^>]*>\s*(?:<p[^>]*>)?\s*<a href="([^"]+)"/', $html, $m);

        return $m[1];
    }

    public function test_an_english_page_has_the_english_phone_bar_and_sheet_and_not_the_bengali_menu(): void
    {
        foreach (['/free-printables/', '/kids/', '/printable-activities/', '/bingo-card-generator/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-bottom-nav-en'), $path);
            $bar = substr($html, strpos($html, 'data-bottom-nav-en'));
            $bar = substr($bar, 0, strpos($bar, '</nav>'));
            foreach (['Printables', 'Kids', 'Search', 'All'] as $label) {   // D487: "More" became "All" (the six doors)
                $this->assertStringContainsString('>'.$label.'<', $bar, $path.': '.$label);
            }
            $this->assertStringContainsString('href="'.url('/free-printables').'/"', $bar, $path);
            $this->assertStringContainsString('data-sheet-open="more"', $bar, $path);
            $this->assertSame(1, substr_count($html, 'id="more-sheet"'), $path);
            $this->assertStringContainsString('placeholder="Search printables"', $html, $path);
            // the Bengali magazine's menu, its sheets and its bar are not sent to an English page (SEO audit, defect 3)
            foreach (['id="porun-sheet"', 'id="likhun-sheet"', 'data-more-tools', 'পড়ুন ও খুঁজুন', 'id="dnav-porun"', 'id="dnav-aro"'] as $bengali) {
                $this->assertStringNotContainsString($bengali, $html, $path.': '.$bengali);
            }
            $this->assertStringContainsString('data-dnav-magazine', $html, $path.': one link back to the magazine');
        }
    }

    public function test_a_bengali_page_keeps_the_bengali_bar_and_sheets(): void
    {
        foreach (['/', '/tools/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('data-bottom-nav-en', $html, $path);
            $this->assertStringNotContainsString('more-sheet-en', $html, $path);
            foreach (['data-bottom-nav', 'id="more-sheet"', 'data-more-tools', 'id="porun-sheet"'] as $own) {
                $this->assertStringContainsString($own, $html, $path.': '.$own);
            }
        }
        // the Bengali sheet's three tiles lead to the tools, the children's pages and the printables
        $home = $this->get('/')->getContent();
        $tiles = substr($home, strpos($home, 'data-more-tools'), 2500);
        foreach (['/tools/', '/kids/', '/free-printables/'] as $to) {
            $this->assertStringContainsString('href="'.url(rtrim($to, '/')).'/"', $tiles, $to);
        }
        // D487: the front page's tool strip gave way to the six doors; the children's door is one of them
        $doors = substr($home, strpos($home, 'data-home="doors"'));
        $this->assertStringContainsString('data-door="kids"', substr($doors, 0, strpos($doors, '</section>')));
    }

    public function test_the_kids_page_lists_every_catalogue_page_once_and_all_of_it_is_in_the_html(): void
    {
        $html = $this->get('/kids/')->assertOk()->getContent();
        $links = $this->itemLinks($html);
        $this->assertNotEmpty($links);
        $this->assertSame([], array_keys(array_filter(array_count_values($links), fn ($n) => $n > 1)), 'no page is a counted card twice');
        // every page of the catalogue is reachable from the page as the server sent it: as a card, a chip, or through its group's card
        $coloringHub = ColoringPages::url();
        foreach (KidsHub::catalogue() as $it) {
            if (in_array($it['source'], ['coloring', 'coloring-category'], true) && $it['key'] !== ColoringPages::HUB) {
                $this->assertStringContainsString('href="'.$coloringHub, $html);   // the coloring sets are behind the group cards

                continue;
            }
            $this->assertStringContainsString('href="'.e($it['url']).'"', $html, $it['key']);
            $this->assertLessThanOrEqual(1, count(array_keys($links, $it['url'], true)), $it['key']);
        }
        // the search engines' list has each page once too
        preg_match_all('/"@type":"ListItem","position":\d+,"url":"([^"]+)"/', $html, $m);
        $this->assertSame(count($m[1]), count(array_unique($m[1])));
        // the filter: a find box, chips that are buttons with aria-pressed, a status line, an empty state
        $this->assertSame(1, substr_count($html, 'data-tl-filter '));
        $this->assertMatchesRegularExpression('/<button type="button" class="lf-chip" data-lf-chip data-lf-facet="age" data-lf-v="\d+-\d+" aria-pressed="false">/', $html);
        $this->assertStringContainsString('data-lf-facet="type" data-lf-v="tracing"', $html);
        $this->assertMatchesRegularExpression('/role="status" data-tl-filter-note>\d+ printables</', $html);
        $this->assertStringContainsString('data-tl-filter-empty hidden', $html);
        $this->assertStringNotContainsString('?age=', $html, 'a filter is never an address of its own');
    }

    public function test_the_two_hubs_find_boxes_read_the_same_index(): void
    {
        $words = function (string $html): array {
            preg_match_all('/<li[^>]*\sdata-tl-item[^>]*\sdata-words="([^"]*)"[^>]*>\s*(?:<p[^>]*>)?\s*<a href="([^"]+)"|<li[^>]*\sdata-words="([^"]*)"[^>]*\sdata-tl-item[^>]*>\s*<a href="([^"]+)"/', $html, $m, PREG_SET_ORDER);
            $out = [];
            foreach ($m as $hit) {
                $out[$hit[2] ?: $hit[4]] = $hit[1] ?: $hit[3];
            }

            return $out;
        };
        $kids = $words($this->get('/kids/')->assertOk()->getContent());
        $hub = $words($this->get('/free-printables/')->assertOk()->getContent());
        // every card of the children's page that is a page of its own is found on the printables' hub too, by the same words
        $shared = 0;
        foreach (PrintableCards::landing() as $card) {
            if (str_contains($card['url'], '#')) {
                continue;
            }
            $this->assertArrayHasKey($card['url'], $kids, $card['key']);
            $this->assertArrayHasKey($card['url'], $hub, $card['key'].' is on /free-printables/');
            foreach (array_slice(explode(' ', mb_strtolower($card['title'])), 0, 2) as $word) {
                $this->assertStringContainsString($word, html_entity_decode($hub[$card['url']]), $card['key']);
                $this->assertStringContainsString($word, html_entity_decode($kids[$card['url']]), $card['key']);
            }
            $shared++;
        }
        $this->assertGreaterThan(20, $shared);
        // an age word and a season word find things on both (the old hub box knew neither)
        foreach (['kindergarten', 'christmas'] as $word) {
            $this->assertNotEmpty(array_filter($kids, fn ($w) => str_contains($w, $word)), '/kids/: '.$word);
            $this->assertNotEmpty(array_filter($hub, fn ($w) => str_contains($w, $word)), '/free-printables/: '.$word);
        }
    }

    public function test_the_printables_hub_keeps_every_link_and_puts_kids_before_the_bingo_lists(): void
    {
        $html = $this->get('/free-printables/')->assertOk()->getContent();
        foreach (array_keys(Printables::LIST) as $slug) {
            $this->assertStringContainsString('href="'.Printables::link($slug).'"', $html, $slug);
        }
        foreach (ActivityPacks::slugs() as $slug) {
            $this->assertStringContainsString('href="'.ActivityPacks::url($slug).'"', $html, $slug);
        }
        $this->assertLessThan(strpos($html, 'id="g-bingo-and-word-games"'), strpos($html, 'id="g-kids"'));
        foreach (['g-holidays-and-seasons', 'g-parties-and-gatherings', 'g-south-asian-celebrations', 'g-classroom-bingo'] as $id) {
            $this->assertStringContainsString('<details class="lf-fold" id="'.$id.'" open data-lf-fold>', $html, 'open in the HTML; a phone folds it by script');
        }
        $this->assertStringNotContainsString('>Games <', $html, 'the hub group is "Bingo and word games", not a second "Games"');
        $this->assertMatchesRegularExpression('/data-tl-filter-note>[\d,]+ printables/', $html);
        $this->assertStringNotContainsString('no sign-up needed', $html);   // D511: a print asks for an e-mail address
        $this->assertStringContainsString('Free, and what you type into a tool stays in your browser.', $html);
    }

    public function test_the_other_list_pages_carry_the_shared_card_and_the_find_box(): void
    {
        foreach (['/preschool-worksheets/' => true, '/printable-activities/' => false, '/tools/' => true] as $path => $box) {
            $res = $this->get($path);
            if ($res->status() === 404) {
                continue;   // a hub with too few pages today is no page
            }
            $html = $res->assertOk()->getContent();
            $this->assertGreaterThanOrEqual(4, substr_count($html, '<li class="pc"'), $path);
            $this->assertMatchesRegularExpression('/<li class="pc"[^>]*>\s*<a href="[^"]+\/"/', $html, $path);
            if ($box) {
                $this->assertStringContainsString('data-tl-filter ', $html, $path);
                $this->assertStringContainsString('role="status" data-tl-filter-note', $html, $path);
            }
        }
    }

    public function test_the_occasion_map_names_only_pages_that_exist(): void
    {
        $packs = ActivityPacks::slugs();
        $coloring = ColoringPages::categories();
        foreach (Occasions::MAP as $key => [$name, $cat, $pack, $bingo]) {
            $this->assertNotSame('', $name, $key);
            if ($cat !== null) {
                $this->assertArrayHasKey($cat, $coloring, $key.': coloring category');
            }
            if ($pack !== null) {
                $this->assertContains($pack, $packs, $key.': pack');
            }
            if ($bingo !== null) {
                $this->assertContains($bingo, Printables::BINGO_THEMES, $key.': bingo');
                $this->assertArrayHasKey($bingo, Printables::LIST, $key);
            }
        }
        // a row's cards all open, and a page never offers itself
        $row = Occasions::moreFor('pack', 'christmas-activities');
        $this->assertNotNull($row);
        $this->assertSame('Christmas', $row['name']);
        foreach ($row['cards'] as $card) {
            $this->assertNotSame(ActivityPacks::url('christmas-activities'), $card['url']);
            $this->get(parse_url($card['url'], PHP_URL_PATH))->assertOk();
        }
        $html = $this->get('/christmas-activities/')->assertOk()->getContent();
        $this->assertStringContainsString('data-more-for="christmas"', $html);
        $this->assertStringContainsString('More for Christmas', $html);
        $this->assertStringContainsString('href="'.Printables::link('christmas-bingo').'"', substr($html, strpos($html, 'data-more-for')));
        $this->assertStringContainsString('data-more-for="christmas"', $this->get('/christmas-bingo/')->assertOk()->getContent());
        // a coloring set is offered only while it has approved pictures
        $this->assertSame(isset(ColoringPages::listed()['christmas']), Occasions::card('christmas', 'coloring') !== null);
        // a page of no occasion has no row
        $this->assertNull(Occasions::moreFor('bingo', 'music-bingo'));
    }

    public function test_every_preview_picture_is_a_small_real_webp_of_a_known_page(): void
    {
        $known = PrintableCards::previewPages();
        $files = glob(public_path(PrintableCards::PREVIEWS.'/*')) ?: [];
        $this->assertNotEmpty($files, 'scripts/make-list-previews.cjs has been run');
        foreach ($files as $file) {
            $name = basename($file);
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+\.webp$/', $name);
            $slug = substr($name, 0, -5);
            $this->assertArrayHasKey($slug, $known, $name.' belongs to a page');
            $this->assertLessThanOrEqual(PrintableCards::PREVIEW_MAX, filesize($file), $name);
            $head = file_get_contents($file, false, null, 0, 12);
            $this->assertSame('RIFF', substr($head, 0, 4), $name);
            $this->assertSame('WEBP', substr($head, 8, 4), $name);
            [$w, $h] = getimagesize($file);
            $this->assertSame(400, $w, $name);
            $this->assertGreaterThan(200, $h, $name);
            // the card uses it, with its real size, lazily, and with no alt text of its own (the name is beside it)
            $p = PrintableCards::preview($slug);
            $this->assertSame([$w, $h], [$p[1], $p[2]], $name);
        }
        $html = $this->get('/kids/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<img src="[^"]*/images/previews/[a-z0-9-]+\.webp\?v=[^"]+" alt="" width="400" height="\d+" loading="(lazy|eager)" decoding="async">#', $html);
    }
}
