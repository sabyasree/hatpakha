<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\ReaderPrompt;
use App\Models\Serial;
use App\Models\User;
use App\Support\Doors;
use App\Support\DoorsMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D487 (owner, 2026-12-25, after three UX reviews): the six doors in the menus. The computer's header, the phone's bar
 * and sheets, the English "All of Hatpakha", the /explore/ page and the band above the footer, all from App\Support\Doors
 * and App\Support\DoorsMenu.
 */
class DoorsMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-25 10:00:00');
        // the site's own pages the menus link to are rows the owner keeps in /desk
        foreach (['submissions' => 'লেখা পাঠানোর নিয়ম', 'about-hatpakha' => 'আমাদের কথা', 'contact-us' => 'যোগাযোগ', 'advertise' => 'বিজ্ঞাপন'] as $slug => $title) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'status' => 'published', 'body_html' => '<p>'.$title.'</p>']);
        }
        // the two sections the reading menus have always named (D369); on the site they are among the first rows
        \App\Models\Section::firstOrCreate(['slug' => 'short-stories'], ['name_bn' => 'গল্প', 'format' => 'prose']);
        \App\Models\Section::firstOrCreate(['slug' => 'poetry'], ['name_bn' => 'কবিতা', 'format' => 'poem']);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function part(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match($pattern, $html, $m), $pattern);

        return $m[0];
    }

    private function header(string $html): string
    {
        return $this->part($html, '/<header data-dnav.*?<\/header>/s');
    }

    /** Every address of this site in a piece of a page, without fragments. */
    private function links(string $html): array
    {
        preg_match_all('/<a\s[^>]*href="([^"#]+)[^"]*"/', $html, $m);

        return array_values(array_unique(array_filter(array_map('html_entity_decode', $m[1]), fn ($h) => str_starts_with($h, url('/')))));
    }

    /** A link opens: 200, or a redirect that ends at a 200 (a guest's "লেখা পাঠান" leads to the sign-in page). */
    private function assertOpens(string $href, string $from): void
    {
        $r = $this->get($href);
        for ($i = 0; $i < 4 && $r->isRedirect(); $i++) {
            $r = $this->get((string) $r->headers->get('Location'));
        }
        $this->assertSame(200, $r->getStatusCode(), $from.': '.$href);
    }

    public function test_the_header_has_the_six_doors_from_doors_each_a_disclosure_button_with_its_panel(): void
    {
        $header = $this->header($this->get('/')->assertOk()->getContent());
        $nav = $this->part($header, '/<nav aria-label="প্রধান মেনু" data-dnav-bar data-dnav-doors.*?<\/nav>/s');
        $this->assertSame(['read', 'write', 'play', 'learn', 'make', 'kids'], array_column(Doors::list(), 'key'));
        $at = -1;
        foreach (Doors::list() as $door) {
            // the button names the door, says it is closed, and names the panel it opens; the panel is in the page
            $this->assertSame(1, preg_match('~<button type="button" id="[a-z-]+-btn" data-dnav-item data-dnav-trigger data-dnav-door="'.$door['key'].'" aria-expanded="false" aria-controls="([a-z-]+)"[^>]*>'.preg_quote($door['name'], '~').'</button>~u', $nav, $m, PREG_OFFSET_CAPTURE), $door['key']);
            $this->assertGreaterThan($at, $m[0][1], 'in the order of Doors: '.$door['key']);
            $at = $m[0][1];
            $this->assertSame(1, substr_count($header, 'id="'.$m[1][0].'"'), 'one panel: '.$m[1][0]);
            // without JavaScript the door is a plain link to its hub, and the panel ends with the door's own last line (D492) to the same place
            $this->assertStringContainsString('<a href="'.$door['url'].'" class="', $nav, $door['key']);
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote($door['url'], '~').'"[^>]*>'.preg_quote(Doors::ALL_LINK[$door['key']], '~').' →</a>~u', $header, $door['key']);
        }
        // D492: the doors are a row of their own under the logo; all six from 1024px. Under it: পড়ুন, লেখা ও আড্ডা, খেলুন, then "আরও", which holds the other three doors
        $this->assertStringContainsString('<span class="hidden lg:contents">', $nav);
        $rest = $this->part($nav, '~<span class="contents lg:hidden">.*?</span></a><button[^>]*>~s');
        $this->assertStringContainsString('aria-controls="dnav-rest"', $rest);
        $restPanel = substr($header, strpos($header, 'id="dnav-rest"'));
        foreach (['dnav-door-learn', 'dnav-door-make', 'dnav-door-kids'] as $id) {
            $this->assertStringContainsString('<section id="'.$id.'" aria-labelledby="'.$id.'-h"', $restPanel);
        }
        // disclosures, not a menu; search is a round 44px button named "খুঁজুন" that opens the search row
        $this->assertStringNotContainsString('role="menu', $header);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/search').'/', '~').'" data-dnav-item data-dnav-trigger data-dnav-search aria-expanded="false" aria-controls="dnav-search" class="flex h-11 w-11 [^"]*rounded-full border-2 border-navy[^"]*" aria-label="খুঁজুন"~u', $header);
        $this->assertStringContainsString('id="dnav-search" data-dnav-panel hidden', $header);
        $this->assertStringContainsString('data-dnav-q', $header, 'the "/" key puts the cursor here');
        // সাইন ইন and the red লেখা পাঠান stay
        $this->assertLessThan(strpos($header, '>লেখা পাঠান</a>'), strpos($header, '>সাইন ইন</a>'));
        // every button's panel exists
        preg_match_all('/aria-controls="([a-z-]+)"/', $header, $c);
        foreach (array_unique($c[1]) as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $header, $id);
        }
    }

    public function test_every_link_in_every_panel_sheet_and_band_opens(): void
    {
        // a running serial and an open question, so the live items are links too
        $serial = Serial::create(['title' => 'নদীর ওপারে', 'slug' => 'nodir-opare', 'status' => 'active', 'day' => 6, 'user_id' => User::factory()->create()->id]);
        $this->makePost(['slug' => 'nodi-porbo-dui', 'title' => 'দ্বিতীয় পর্ব', 'published_at' => '2026-12-24 05:00:00'])->forceFill(['serial_id' => $serial->id, 'episode_no' => 2])->saveQuietly();
        ReaderPrompt::create(['slug' => 'w9-abcd', 'kind' => 'six', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'ছয় শব্দে লিখুন', 'status' => 'open', 'opens_at' => '2026-12-21 03:00:00', 'closes_at' => '2026-12-26 12:30:00']);
        Cache::flush();

        $home = $this->get('/')->assertOk()->getContent();
        $bn = [
            'header' => $this->header($home),
            'sheets' => $this->part($home, '/<div data-sheet="porun".*?<nav aria-label="প্রধান" data-bottom-nav/s'),
            'band' => $this->part($home, '/<aside data-doors-band.*?<\/aside>/s'),
        ];
        foreach (['read' => 'dharabahik/nodir-opare', 'write' => 'kolom', 'play' => 'khela/aaj', 'learn' => 'janun/bangla-calendar'] as $door => $path) {
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url($path).'/', '~').'" data-door-live="'.$door.'"~', $bn['header'], 'the live item of '.$door);
        }
        $this->assertStringContainsString('পর্ব ২ · ২৪ ডিসেম্বর ২০২৬', $bn['header'], 'the serial\'s newest episode, by number and day');
        $this->assertStringNotContainsString('/nodi-porbo-dui/', $bn['header'], 'the card leads to the serial, never into the middle of it');
        $this->assertStringContainsString('ছোটবেলার বন্ধুকে', $bn['header']);

        $explore = $this->get('/explore/')->assertOk()->getContent();
        $en = [
            'English header' => $this->header($explore),
            'English sheet' => $this->part($explore, '/<div data-sheet="more".*?<nav aria-label="Main"/s'),
            'English band' => $this->part($explore, '/<aside data-doors-band.*?<\/aside>/s'),
            'explore' => $this->part($explore, '/<div lang="en" data-explore>.*?<\/main>/s'),
        ];
        $seen = [];
        foreach ($bn + $en as $where => $html) {
            $links = $this->links($html);
            $this->assertNotEmpty($links, $where);
            foreach ($links as $href) {
                $this->assertMatchesRegularExpression('~/(\?[^/]*)?$|\.[a-z]{3,4}$~', $href, $where.': a trailing slash on '.$href);
                if (! isset($seen[$href])) {
                    $seen[$href] = true;
                    $this->assertOpens($href, $where);
                }
            }
        }
        $this->assertGreaterThan(80, count($seen), 'the menus were read');

        // what a reviewer found missing from the first drawing is reachable from the menus (decision 13)
        $all = implode(' ', $bn);
        foreach (['/poribar', '/aaj', '/janun/learn-bengali/parents', '/khela/akshorjal', '/khela/lorai', '/khela/purono', '/pathoker-pochhondo', '/archive', '/lekhar-dak', '/adda', '/hatpakhay-ki-ache'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $all, $p);
        }
    }

    public function test_a_door_without_a_live_thing_shows_no_card_and_nothing_made_up(): void
    {
        $this->assertNull(DoorsMenu::liveItem('read'), 'no serial is running');
        $this->assertNull(DoorsMenu::liveItem('write'), 'no question is open');
        $this->assertNull(DoorsMenu::liveItem('make'));
        $header = $this->header($this->get('/')->assertOk()->getContent());
        foreach (['read', 'write', 'make'] as $door) {
            $this->assertStringNotContainsString('data-door-live="'.$door.'"', $header);
        }
        // today's games and today's Bengali date are always real
        $this->assertSame('২৫ ডিসেম্বর ২০২৬', explode(' · ', DoorsMenu::liveItem('play')['sub'])[0]);
        $this->assertMatchesRegularExpression('/১৪৩৩/u', DoorsMenu::liveItem('learn')['title']);
        // a closed question is not offered
        ReaderPrompt::create(['slug' => 'w8-abcd', 'kind' => 'six', 'title' => 'বৃষ্টি', 'ask' => 'ছয় শব্দে বৃষ্টি', 'status' => 'open', 'opens_at' => '2026-12-14 03:00:00', 'closes_at' => '2026-12-19 12:30:00']);
        Cache::flush();
        $this->assertNull(DoorsMenu::liveItem('write'));
    }

    public function test_the_language_link_is_two_links_only_where_the_page_has_a_twin(): void
    {
        // no twin: one plain link to the other side's front door, never a pair
        $home = $this->header($this->get('/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-lang-twin', $home);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/english').'/', '~').'" lang="en" data-lang-link[^>]*>(?:(?!</a>).)*English Pages\s*</a>~s', $home);
        $explore = $this->header($this->get('/explore/')->assertOk()->getContent());
        $this->assertStringNotContainsString('data-lang-twin', $explore);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/').'/', '~').'" lang="bn" data-lang-link[^>]*>(?:(?!</a>).)*বাংলা পত্রিকা\s*</a>~su', $explore);

        // a twin (the same pair as hreflang): two real links, the page's own marked
        $bnUrl = url('/bijoy-converter').'/';
        $enUrl = url('/bijoy-converter/en').'/';
        $bn = $this->get('/bijoy-converter/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.$enUrl.'">', $bn);
        $pair = $this->part($this->header($bn), '~<span data-lang-twin.*?</span>~s');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote($bnUrl, '~').'" lang="bn" hreflang="bn"\s+aria-current="page"[^>]*>বাংলা</a>\s*<a href="'.preg_quote($enUrl, '~').'" lang="en" hreflang="en"\s+class="[^"]*">English</a>~u', $pair);
        $en = $this->get('/bijoy-converter/en/')->assertOk()->getContent();
        $pair = $this->part($this->header($en), '~<span data-lang-twin.*?</span>~s');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote($bnUrl, '~').'" lang="bn" hreflang="bn"\s+class="[^"]*">বাংলা</a>\s*<a href="'.preg_quote($enUrl, '~').'" lang="en" hreflang="en"\s+aria-current="page"[^>]*>English</a>~u', $pair);

        // a signed-in reader's interface switch is what it was (D169): still offered on a Bengali page, never on a twin pair
        $mine = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();
        $this->assertStringContainsString(url('/language/en').'/?back=', $this->header($mine));
        $this->assertStringNotContainsString('data-lang-twin', $mine);
    }

    public function test_the_phone_bar_keeps_its_shape_and_the_more_sheet_opens_with_the_door_tiles(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $bar = $this->part($home, '/<nav aria-label="প্রধান" data-bottom-nav.*?<\/nav>/s');
        foreach (['আজ', 'পড়ুন', 'লিখুন', 'খেলুন', 'আরও'] as $label) {
            $this->assertStringContainsString('>'.$label.'</span>', $bar, $label);
        }
        $this->assertStringNotContainsString('হোম', $bar);
        // the red centre "+" and one tap to today's games stay
        $this->assertStringContainsString('data-tab-centre data-sheet-open="likhun"', $bar);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/khela/aaj').'/', '~').'" class="relative flex h-16~', $bar);
        // the phone's header is not changed: no language link there
        $phoneHeader = $this->part($home, '~<header data-dnav[^>]*>.*?<div data-dnav-full~s');
        $this->assertStringNotContainsString('data-lang', $phoneHeader);

        $sheet = $this->part($home, '/<div data-sheet="more".*?<nav aria-label="প্রধান" data-bottom-nav/s');
        $tiles = $this->part($sheet, '~<div class="dn-tiles" data-door-tiles>.*?</details>\s*</div>~s');
        $this->assertLessThan(strpos($sheet, 'id="more-q"'), strpos($sheet, 'data-door-tiles'), 'the tiles come first');
        foreach (['learn' => 'জানুন ও শিখুন', 'make' => 'টুলস ও ছাপার পাতা', 'kids' => 'ছোটদের জন্য', 'english' => 'English'] as $key => $name) {
            $tile = $this->part($tiles, '~<details class="dn-tile" name="more-doors" data-door-tile="'.$key.'".*?</details>~s');
            $this->assertMatchesRegularExpression('~<summary><span class="dn-tile-name">'.preg_quote($name, '~').'<svg~u', $tile);
            $this->assertGreaterThanOrEqual(4, substr_count($tile, '<a href="'), $key.' opens its own links');
        }
        // everything else the sheet had is still there
        foreach (['data-more-tools', 'আমার হাতপাখা', 'সব বিভাগ', 'সাহায্য ও যোগাযোগ', 'লেখার ডাক', 'data-news-item="adda-2026-12"'] as $kept) {
            $this->assertStringContainsString($kept, $sheet, $kept);
        }
        // পড়ুন and লিখুন keep what they listed and gain what a reviewer missed
        $porun = $this->part($home, '/<div data-sheet="porun".*?<div data-sheet="likhun"/s');
        foreach (['/category/short-stories', '/category/poetry', '/dharabahik', '/notun-lekha', '/lekhok', '/pathoker-pochhondo', '/sonkha', '/archive'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $porun, $p);
        }
        $this->assertStringContainsString('data-local-resume', $porun, 'পড়া চালিয়ে যান');
        $likhun = $this->part($home, '/<div data-sheet="likhun".*?<div data-sheet="more"/s');
        foreach (['/submit', '/lekhar-dak', '/kolom', '/adda', '/submissions'] as $p) {
            $this->assertStringContainsString('href="'.url($p).'/"', $likhun, $p);
        }
    }

    public function test_an_english_page_has_the_six_doors_in_english_and_a_row_to_the_bengali_side(): void
    {
        $html = $this->get('/free-printables/')->assertOk()->getContent();
        $bar = $this->part($html, '/<nav aria-label="Main".*?<\/nav>/s');
        $this->assertStringContainsString('<span>All</span>', $bar);
        $this->assertStringNotContainsString('<span>More</span>', $bar);
        $sheet = $this->part($html, '/<div data-sheet="more".*?<nav aria-label="Main"/s');
        $this->assertStringContainsString('>All of Hatpakha</p>', $sheet);
        foreach (\App\Support\KidsDoor::doors(Doors::list('en')) as $door) {   // D488: on a printable page Kids comes first and "Play" is "Word games & puzzles" (KidsDoorTest)
            $this->assertMatchesRegularExpression('~<li class="dn-tile"><a href="'.preg_quote($door['url'], '~').'"[^>]*><span class="dn-tile-name">'.preg_quote(e($door['name']), '~').'</span>~', $sheet, $door['key']);
        }
        $this->assertStringContainsString('href="'.url('/explore').'/"', $sheet);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/').'/', '~').'" lang="bn" data-lang-link[^>]*>(?:(?!</a>).)*বাংলা পত্রিকা~su', $sheet);

        // the computer's header: one item that opens the six doors; a plain link to /explore/ without JavaScript
        $header = $this->header($html);
        $this->assertStringContainsString('<a href="'.url('/explore').'/" data-dnav-magazine', $header);
        $this->assertStringNotContainsString('>Bengali magazine</a>', $header, 'the lone link is gone');
        $this->assertStringContainsString('aria-controls="dnav-all-en"', $header);
        $panel = $this->part($header, '~<section id="dnav-all-en".*?</section>~s');
        foreach (\App\Support\KidsDoor::doors(Doors::list('en')) as $door) {   // D488
            $this->assertStringContainsString('<a href="'.$door['url'].'" class="hover:text-red">'.e($door['name']).'</a>', $panel, $door['key']);
        }
        // the Bengali six doors are not drawn on an English page
        $this->assertStringNotContainsString('data-dnav-doors', $header);
    }

    public function test_explore_opens_is_indexable_lists_six_doors_and_is_in_the_sitemap(): void
    {
        $url = url('/explore').'/';
        $html = $this->get('/explore/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html);
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertSame(1, preg_match_all('~<h1[ >]~', $html));
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        $this->assertStringContainsString('"@type":"CollectionPage"', $html);
        $this->assertSame(6, substr_count($html, 'data-explore-door="'));
        foreach (DoorsMenu::english() as $door) {
            $card = $this->part($html, '~<li[^>]*data-explore-door="'.$door['key'].'">.*?</li>\s*(?=<li[^>]*data-explore-door|</ul>\s*<section)~s');
            $this->assertStringContainsString('<a href="'.$door['url'].'" class="hover:text-red">'.e($door['name']).'</a>', $card);
            $this->assertGreaterThanOrEqual(2, count($door['links']), $door['key'].' has a few real links');
        }
        $this->get('/explore')->assertRedirect($url);   // the trailing slash
        $this->assertStringContainsString('<loc>'.$url.'</loc>', $this->get('/sitemap-pages.xml')->assertOk()->getContent());
        // a piece can never take the address
        $this->assertSame('explore-2', $this->makePost(['slug' => 'explore'])->slug);
    }

    public function test_the_band_is_above_the_footer_in_both_languages_and_all_free_is_said_nowhere(): void
    {
        $line = 'হাতপাখা: পড়ুন, লিখুন, খেলুন, শিখুন। পড়া ও লেখা প্রকাশ বিনামূল্যে, ২০১২ থেকে।';
        $this->makePost(['slug' => 'ek']);
        foreach (['/', '/ek/', '/khela/aaj/', '/adda/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $band = $this->part($html, '~<aside data-doors-band class="hp-band" lang="bn".*?</aside>\s*<footer~s');
            $this->assertStringContainsString($line, $band, $path);
            foreach (Doors::list() as $door) {
                $this->assertStringContainsString('<li><a href="'.$door['url'].'">'.$door['name'].'</a></li>', $band, $path.' '.$door['key']);
            }
            $this->assertStringContainsString('<li><a href="'.url('/english').'/" lang="en">English</a></li>', $band, $path);
            $this->assertStringNotContainsString('সব বিনামূল্যে', $html, $path);
        }
        foreach (['/free-printables/', '/explore/', '/kids/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $band = $this->part($html, '~<aside data-doors-band class="hp-band" lang="en".*?</aside>\s*<footer lang="en"~s');
            // D490: a printable or kids page says what a teacher came for; the other English pages say the general line
            $this->assertStringContainsString($path === '/explore/' ? 'Free to read and free to publish, since 2012.' : 'free printables for home, classroom and daycare', $band, $path);
            foreach (\App\Support\KidsDoor::doors(Doors::list('en')) as $door) {   // D488: the same six doors; on a kids page in the kids' order (KidsDoorTest)
                $this->assertStringContainsString('<li><a href="'.$door['url'].'">'.e($door['name']).'</a></li>', $band, $path.' '.$door['key']);
            }
            $this->assertStringContainsString('<li><a href="'.url('/').'/" lang="bn">বাংলা পত্রিকা</a></li>', $band, $path);
            $this->assertStringNotContainsString('সব বিনামূল্যে', $html, $path);
        }
        // not printed, white on red, with a white focus ring
        $css = file_get_contents(resource_path('css/doors.css'));
        $this->assertMatchesRegularExpression('/@media print \{ \.hp-band \{ display: none; \} \}/', $css);
        $this->assertStringContainsString('.hp-band { margin-top: 4rem; background: var(--color-red); color: #fff; }', $css);
        $this->assertStringContainsString('.hp-band a:focus-visible { outline: 3px solid #fff;', $css);
        // the phrase is in none of the layout's files
        foreach (['components/layouts/app.blade.php', 'partials/site-footer.blade.php', 'printables/partials/footer.blade.php', 'partials/more-sheet.blade.php', 'partials/more-sheet-en.blade.php',
            'partials/sheets/porun.blade.php', 'partials/sheets/likhun.blade.php', 'partials/doors/band.blade.php', 'partials/doors/tiles.blade.php', 'partials/doors/lang.blade.php',
            'partials/desk-nav/header.blade.php', 'partials/desk-nav/door.blade.php', 'partials/desk-nav/porun.blade.php', 'partials/desk-nav/likhun.blade.php', 'partials/desk-nav/all-en.blade.php', 'explore.blade.php'] as $file) {
            $this->assertStringNotContainsString('সব বিনামূল্যে', file_get_contents(resource_path('views/'.$file)), $file);
        }
    }

    /** D492 (owner's wording, 2026-12-25): the names and the panels' last lines, one list, and every label in English too. */
    public function test_the_owners_menu_wording_is_the_one_list_and_no_old_word_is_left_in_the_menus(): void
    {
        $this->assertSame(['পড়ুন', 'লেখা ও আড্ডা', 'খেলুন', 'জানুন ও শিখুন', 'টুলস ও ছাপার পাতা', 'ছোটদের জন্য'], array_column(Doors::list(), 'name'));
        $this->assertSame(['সব লেখা দেখুন', 'লেখা ও আড্ডার সব বিভাগ', 'সব খেলা দেখুন', 'আরও জানুন ও শিখুন', 'সব টুলস ও ছাপার পাতা দেখুন', 'ছোটদের সব আয়োজন দেখুন'], array_column(Doors::list(), 'all'));
        $html = $this->get('/')->assertOk()->getContent();
        $header = $this->header($html);
        $sheets = substr($html, strpos($html, 'id="more-sheet"'));
        foreach (['লেখক পরিচিতি', 'পুরোনো লেখার ভাণ্ডার', 'লেখকদের জন্য', 'লেখকদের প্রতি আমাদের বার্তা', 'লেখক সম্মাননা', 'হাতপাখা সম্পর্কে', 'হাতপাখা ঘুরে দেখুন', 'মোবাইলে হাতপাখা',
            'আজকের আয়োজন', 'শব্দের খেলা', 'পত্রিকার কুইজ', 'বানান যাচাই', 'প্রতিযোগিতা ও ফলাফল', 'সেরাদের তালিকা', 'খেলার সংগ্রহশালা', 'বাংলা শেখার আসর', 'বাংলা অনুশীলনপত্র',
            'বাংলা টুলস', 'ছাপার উপকরণ', 'সংখ্যাকে কথায় লিখুন', 'জমির মাপজোক', 'ক্যালেন্ডার (PDF)', 'ছবিতে বাংলা লিখুন', 'সব বাংলা টুলস', 'গল্প ও ছড়া', 'খেলতে খেলতে শেখা', 'Activity Packs', 'English Pages'] as $word) {
            $this->assertStringContainsString($word, $header, $word);
        }
        foreach (['বানিয়ে ছাপুন', 'লিখুন ও আড্ডা', 'সব দেখুন:', 'English pages', 'সম্মান-ফলক', 'শব্দ-খেলা<', 'পত্রিকা-কুইজ<', 'বানান-যাচাই<', 'Activity packs', 'এ মরসুমে', '>ছাপার জিনিস', '>সেরা তালিকা'] as $old) {
            $this->assertStringNotContainsString($old, $header, $old);
            $this->assertStringNotContainsString($old, $sheets, $old);
        }
        // the same door names on the home page's tiles and in the band above the footer
        foreach (Doors::list() as $door) {
            $this->assertGreaterThanOrEqual(3, substr_count($html, '>'.$door['name'].'<'), $door['name']);
        }
        $en = json_decode(file_get_contents(base_path('lang/en.json')), true);
        foreach (Doors::list() as $door) {
            $this->assertArrayHasKey($door['all'], $en, $door['all']);
        }
    }

    /** D492: a card made while an English page was being drawn must not carry "পর্ব 9 · 25 December 2026" into a Bengali menu. */
    public function test_the_menus_live_card_is_in_bengali_digits_whoever_asked_first(): void
    {
        $src = file_get_contents(app_path('Support/DoorsMenu.php'));
        $this->assertMatchesRegularExpression('/function liveItem\(.*?Bn::\$latin = false;.*?finally.*?Bn::\$latin = \$latin;/s', $src);
    }

    /** D492 (owner: "an extra navigation bar below the top bar, below the logo"): row 1 is the logo, search and account; row 2 is the six doors. */
    public function test_the_desktop_header_has_two_rows_and_the_doors_have_a_row_of_their_own(): void
    {
        $header = $this->header($this->get('/')->assertOk()->getContent());
        $full = substr($header, strpos($header, 'data-dnav-full'));
        $full = substr($full, 0, strpos($full, 'data-dnav-compact') ?: null);
        $row1 = strpos($full, 'data-dnav-row="1"');
        $row2 = strpos($full, 'data-dnav-row="2"');
        $this->assertNotFalse($row1);
        $this->assertGreaterThan($row1, $row2);
        $first = substr($full, $row1, $row2 - $row1);
        // row 1: the logo, the search field with its old words, the language link, sign in, the red button; no door
        foreach (['data-logo', 'data-dnav-inline-search', 'placeholder="লেখা, লেখক বা বিষয় খুঁজুন"', 'data-lang-link', '>সাইন ইন</a>', '>লেখা পাঠান</a>'] as $part) {
            $this->assertStringContainsString($part, $first, $part);
        }
        $this->assertStringNotContainsString('data-dnav-door=', $first);
        // row 2: a nav of its own, with a navy rule above it, holding all six doors; the tab order is the source order
        $this->assertMatchesRegularExpression('~<nav aria-label="প্রধান মেনু" data-dnav-bar data-dnav-doors class="border-t border-navy">\s*<div data-dnav-row="2" class="[^"]*\bh-\[3\.25rem\][^"]*max-w-\[1320px\]~u', $full);
        $second = substr($full, $row2);
        foreach (Doors::list() as $door) {
            $this->assertSame(1, substr_count($second, 'data-dnav-door="'.$door['key'].'"'), $door['key']);
        }
        // the doors' text is not shrunk to make room, and each is 44px tall
        $this->assertMatchesRegularExpression('~data-dnav-door="read"[^>]*class="dn-item [^"]*\bh-11\b[^"]*\btext-\[17px\][^"]*\blg:text-lg\b~', $second);
        // six doors from 1024px, in the page and in the script that moves focus
        $this->assertStringContainsString("matchMedia('(min-width: 1024px)')", file_get_contents(resource_path('js/desk-nav.js')));
        // an English page keeps its own bar (D460): the same first row, no door row
        $en = $this->header($this->get('/free-printables/')->assertOk()->getContent());
        $this->assertStringContainsString('data-dnav-row="1"', $en);
        $this->assertStringNotContainsString('data-dnav-row="2"', $en);
        $this->assertStringContainsString('id="dnav-all-en-btn"', $en);
    }

    /** D492 (owner: "the banner right side image went too far"): the fan and book sit in a box of the page's width. */
    public function test_the_banners_scene_stays_inside_the_pages_column(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<div class="hp-scene-box" data-hero-scene>\s*<svg class="hp-scene" ~', $html);
        $this->assertSame(1, substr_count($html, 'class="hp-scene"'));
        $css = file_get_contents(resource_path('css/platform.css'));
        $this->assertStringContainsString('.hp-scene-box { position: absolute; z-index: 1; inset: 0; max-width: 1320px; margin-inline: auto; pointer-events: none; }', $css);
        $this->assertMatchesRegularExpression('/\.hp-in \{[^}]*max-width: 1320px; margin-inline: auto;/', $css, 'the words keep the same column');
        $this->assertMatchesRegularExpression('/\.hp-proof-in \{ max-width: 1320px; margin-inline: auto;/', $css);
        // the fan has a fixed height at each step: it does not grow with the window
        preg_match_all('/\.hp-scene \{[^}]*\}/', $css, $m);
        foreach ($m[0] as $rule) {
            $this->assertDoesNotMatchRegularExpression('/\d(vw|vh|%)/', $rule, $rule);
        }
    }

    public function test_door_names_have_their_english_for_a_reader_whose_interface_is_english(): void
    {
        $en = json_decode(file_get_contents(base_path('lang/en.json')), true);
        foreach (Doors::list() as $door) {
            $this->assertArrayHasKey($door['name'], $en, $door['name']);
            $this->assertArrayHasKey($door['line'], $en, $door['line']);
        }
        foreach (['আজ', 'সব দেখুন', 'খুঁজুন', 'আরও'] as $key) {
            $this->assertArrayHasKey($key, $en, $key);
        }
    }
}
