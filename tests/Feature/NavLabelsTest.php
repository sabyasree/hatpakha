<?php

namespace Tests\Feature;

use App\Support\Doors;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D493 (owner, with the D492 wording: "keep the menu names identical across the homepage cards, header, mobile
 * navigation and footer"; an independent UX review found the old names left in the footer and the phone's sheets).
 * A page has one menu name (App\Support\Doors::NAV), and the computer's panels, the phone's sheets and the footer
 * read it there. This test reads the three places on the home page as a reader's browser gets them.
 */
class NavLabelsTest extends TestCase
{
    use RefreshDatabase;

    /** The three places a menu lists pages: XPath of each. */
    private const PLACES = [
        'panel' => '//header[@data-dnav]//*[@data-dnav-panel]',
        'sheet' => '//*[@data-sheet]',
        'footer' => '//footer//nav[@data-footer-cols]',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-25 10:00:00');
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, list<array{path:string,text:string,lines:list<string>}>> place => its links to this site */
    private function menus(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xp = new DOMXPath($dom);
        $host = parse_url(url('/'), PHP_URL_HOST);
        $out = [];
        foreach (self::PLACES as $place => $query) {
            $out[$place] = [];
            foreach ($xp->query($query) as $region) {
                /** @var DOMElement $a */
                foreach ($xp->query('.//a[@href]', $region) as $a) {
                    $href = $a->getAttribute('href');
                    // a card of the day (a date, this week's question) or a fallback is not the page's name
                    if (parse_url($href, PHP_URL_HOST) !== $host || $a->hasAttribute('data-door-live') || $a->hasAttribute('data-nav-other')) {
                        continue;
                    }
                    $text = trim((string) preg_replace('/\s+/u', ' ', $a->textContent));
                    // its lines, one by one: the name, and what stands over or under it (a small line, a count)
                    $lines = [];
                    foreach ($xp->query('.//text()[normalize-space()]', $a) as $t) {
                        $lines[] = trim((string) preg_replace('/\s+/u', ' ', $t->textContent));
                    }
                    $out[$place][] = ['path' => '/'.trim((string) parse_url($href, PHP_URL_PATH), '/'), 'text' => $text, 'lines' => $lines];
                }
            }
        }

        return $out;
    }

    public function test_a_page_has_the_same_name_in_the_header_panels_the_phone_sheets_and_the_footer(): void
    {
        $menus = $this->menus();
        // what a door's own hub is called in its panel and tile: the door's name, and its last line
        $doors = [];
        foreach (Doors::list() as $d) {
            $doors['/'.trim((string) parse_url($d['url'], PHP_URL_PATH), '/')] = [$d['name'], $d['all'].' →'];
        }
        $seen = [];
        foreach ($menus as $place => $links) {
            $n = 0;
            foreach ($links as $l) {
                $name = Doors::NAV[$l['path']] ?? null;
                // D494, D504: "খেলাঘর: সব খেলা" and the shelves are places inside the games home, named by Doors::arcade()
                if ($name === null || in_array($l['text'], $doors[$l['path']] ?? [], true) || array_intersect($l['lines'], array_column(Doors::arcade(), 0)) !== []) {   // (one whole line of the link, as for every name)
                    continue;
                }
                $n++;
                $seen[$l['path']][$place] = true;
                // the name is one whole line of the link (a small line over or under it may be there); "সব …" is the same name
                $this->assertNotEmpty(array_intersect($l['lines'], [$name, 'সব '.$name, $name.' →']), "{$place}: the link to {$l['path']} says \"{$l['text']}\", the menus' name for it is \"{$name}\"");
            }
            $this->assertGreaterThanOrEqual(12, $n, "{$place}: too few known pages were found to prove anything");
        }
        // the pages the review found under two names are in all three places, so the three were really compared
        foreach (['/lekhok', '/archive', '/hatpakhay-ki-ache'] as $path) {
            $this->assertSame(['footer', 'panel', 'sheet'], collect($seen[$path] ?? [])->keys()->sort()->values()->all(), $path);
        }
        $this->assertArrayHasKey('footer', $seen['/khela/purono'] ?? []);
        $this->assertArrayHasKey('panel', $seen['/khela/purono'] ?? []);
    }

    public function test_no_page_is_named_two_ways_between_the_three_places(): void
    {
        // also for pages that are not in Doors::NAV (sections, shelves, tools): the same address, the same Bengali words.
        // Left out: a door's own hub (its name and its last line are both right), and English names (the English tile
        // of the phone's sheet is a list in another language).
        $doorPaths = array_map(fn ($d) => '/'.trim((string) parse_url($d['url'], PHP_URL_PATH), '/'), Doors::list());
        $kickers = ['সবাই মিলে', 'এই মাসের', 'সব'];   // a small line over the name on a card of the phone's sheet
        $names = [];
        foreach ($this->menus() as $place => $links) {
            foreach ($links as $l) {
                // the link's own first line, after a small line that stands over a name on a card
                $first = collect($l['lines'])->reject(fn ($t) => in_array($t, $kickers, true))->first() ?? '';
                if (in_array($l['path'], $doorPaths, true) || ! preg_match('/[\x{0980}-\x{09FF}]/u', $first)) {
                    continue;
                }
                $name = trim((string) preg_replace('/^সব |\s*→$|\s*\(ইংরেজিতে\)$/u', '', $first));
                $names[$l['path']][$name][] = $place;
            }
        }
        $two = [];
        foreach ($names as $path => $byName) {
            // the issue is named by its title in one place and as "this month's issue" in another (and the list of issues
            // is "all issues" beside an issue, "the magazine's issues" where there is none yet)
            if (count($byName) > 1 && ! str_starts_with($path, '/sonkha')) {
                $two[$path] = array_keys($byName);
            }
        }
        $this->assertSame([], $two, 'the same page under two names in the menus');
    }

    public function test_the_footer_and_the_sheet_groups_carry_the_doors_names_and_the_old_words_are_gone(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<footer.*?<\/footer>/s', $html, $footer);
        $this->assertStringContainsString('>'.Doors::ALL['write'][0].'</h2>', $footer[0]);
        $this->assertStringNotContainsString('>লিখুন</h2>', $footer[0]);
        preg_match('/<div data-sheet="more".*?<\/section>\s*<\/div>/s', $html, $more);
        foreach (['write', 'learn'] as $door) {
            $this->assertStringContainsString('>'.Doors::ALL[$door][0].'</p>', $more[0]);
        }
        foreach (['learn', 'make', 'kids'] as $door) {
            $this->assertStringContainsString(Doors::ALL[$door][0], $more[0]);
        }
        // the words the owner replaced (D492) are in none of the menus, the cards of the home page included
        $old = ['লেখকেরা', 'পুরনো লেখা', 'পুরনো খেলা', 'হাতপাখায় কী কী আছে', 'লিখুন ও অংশ নিন', 'জেনে রাখুন ও শিখুন', 'অ্যাপ ইনস্টল',
            'শব্দ-খেলা', 'বানান-যাচাই', 'পত্রিকা-কুইজ', 'বাংলা টুল<', 'বাংলা টুল,', 'ওয়ার্কশিট'];
        $visible = (string) preg_replace('/<script\b.*?<\/script>|<head>.*?<\/head>/s', '', $html);
        foreach ($old as $word) {
            $this->assertStringNotContainsString($word, $visible, $word);
        }
        // the games in a card are named as the menu names them
        $this->assertSame('অক্ষর সাজাও', Doors::menuWord('শব্দ-খেলা'));   // D508: the one game has its own name in the menus
        $this->assertStringContainsString(Doors::nav('/khela'), \App\Support\DoorsMenu::liveItem('play')['title']);
        $this->assertNotContains('শব্দ-খেলা', \App\Support\HomeToday::games(null)['names']);
    }
}
