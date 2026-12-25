<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ActivityPacks;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\PuzzlePages;
use App\Support\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The children's section (App\Support\KidsHub): the landing page /kids/ and its hubs by age, class and kind. The hubs
 * are catalogues of pages other builders own, so these tests hold for whatever subset of those pages exists: a hub is
 * checked as a page when it has enough real items today, and as a 404 that is in no sitemap when it has not.
 */
class KidsHubTest extends TestCase
{
    use RefreshDatabase;

    /** The US hub and the Indian hub for the same ages: they must not be one page under two names. */
    private const PAIRS = ['preschool-worksheets' => 'nursery-worksheets', 'pre-k-worksheets' => 'lkg-worksheets', 'kindergarten-worksheets' => 'ukg-worksheets', 'first-grade-worksheets' => 'class-1-worksheets'];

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

    /** A made-up item for a test catalogue. */
    private function item(string $key, string $ages = '3-6', array $more = ['skills' => ['letters']], string $country = 'both'): array
    {
        return KidsHub::item($key, url('/'.$key).'/', ucfirst(str_replace('-', ' ', $key)), 'A line about '.$key.'.', ['kind' => 'paper'], $ages, $country, $more);
    }

    public function test_the_landing_page_opens_with_its_own_title_and_the_sections_in_order(): void
    {
        $w = require resource_path('kids/home.php');
        $html = $this->get('/kids/')->assertOk()->getContent();
        $this->get('/kids')->assertStatus(301)->assertRedirect(url('/kids').'/');
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<title>'.e($this->titleEn($w['title'])).'</title>', $html);
        $this->assertStringStartsWith('Free Printables for Kids: Worksheets, Coloring', $w['title']);
        $this->assertLessThanOrEqual(60, mb_strlen($w['title']));
        $this->assertLessThanOrEqual(155, mb_strlen($w['description']));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/kids').'/">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        // the order (D484): age row, what is next in the calendar, ONE list with each page once, the single letters, numbers and packs, then the page's own words
        $at = array_map(fn ($id) => strpos($html, 'id="'.$id.'"'), ['ages', 'season', 'all', 'each', 'about', 'faq']);
        $this->assertNotContains(false, $at, 'every section is on the page');
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at, 'in the planned order');
        // almost no text above the first grid: the head has the h1, one lede and the filter box, no paragraph of prose
        $head = substr($html, strpos($html, '<h1'), strpos($html, '<div class="lf ') - strpos($html, '<h1'));   // D484: then the find box and its chips (buttons, no prose)
        $this->assertLessThan($at[0], strpos($html, '<div class="lf '));
        $this->assertSame(0, substr_count($head, 'tl-body-p'));
        $this->assertSame(1, substr_count($head, 'data-kd-trust'), 'D488: and the one line that says the sheets are free to use, with its link');
        $this->assertLessThan(260, mb_strlen(trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace(['#<(label|svg)\b.*?</\1>#s', '#<p class="kd-trust".*?</p>#s'], '', $head))))), 'a heading and a line, no more');
        // the filter works in the browser on the tiles; nothing is an address of its own
        $this->assertStringContainsString('data-tl-filter', $html);
        $this->assertStringContainsString('data-tl-hub', $html);
        $this->assertGreaterThan(20, substr_count($html, 'data-tl-item'));
        $this->assertStringNotContainsString('?q=', $html);
        $this->assertStringNotContainsString('<form', substr($html, strpos($html, '<article'), strpos($html, '</article>') - strpos($html, '<article')));
        // both countries' labels on one control
        foreach (['Preschool', 'Nursery', 'Pre-K', 'LKG', 'Kindergarten', 'UKG', 'Grade 1–2', 'Class 1–2'] as $label) {
            $this->assertStringContainsString('<span>'.$label.'</span>', $html, $label);
        }
        foreach (['"@type":"BreadcrumbList"', '"@type":"CollectionPage"', '"@type":"ItemList"', '"@type":"FAQPage"'] as $ld) {
            $this->assertStringContainsString($ld, $html);
        }
        $this->assertCount(6, $w['faq']);
        $this->assertStringContainsString('US Letter or A4', $w['print']);
        $this->assertStringContainsString(e($w['print']), $html);
    }

    public function test_every_link_of_the_catalogue_opens_and_every_tile_has_a_name_and_a_picture(): void
    {
        $all = KidsHub::catalogue();
        $this->assertGreaterThanOrEqual(30, count($all), 'the pages that were live before this section alone are more than thirty');
        $keys = array_column($all, 'key');
        $this->assertSame($keys, array_values(array_unique($keys)), 'no item twice');
        foreach ($all as $it) {
            $this->assertNotSame('', trim($it['title']), $it['key']);
            $this->assertNotSame([], array_filter($it['art']), $it['key'].' has a picture');
            $this->assertStringEndsWith('/', $it['url'], $it['key']);
            $this->assertTrue(KidsHub::live($it['url']), $it['key']);
            $this->get(parse_url($it['url'], PHP_URL_PATH))->assertOk();
        }
        $this->assertFalse(KidsHub::live(url('/no-such-kids-page').'/'), 'an address only the pieces\' catch-all answers is not a page');
        // the pages that were live before this section are in it, at their own addresses (nothing moved or renamed)
        foreach (['name-tracing-worksheet', 'word-search-maker', 'classroom-bingo', 'printable-mazes', 'color-by-number', 'word-scramble-maker', 'seating-chart-maker', ActivityPacks::HUB, 'janun/learn-bengali/alphabet-chart'] as $key) {
            $this->assertContains($key, $keys);
        }
        $html = $this->get('/kids/')->getContent();
        foreach (['name-tracing-worksheet', 'printable-mazes', 'color-by-number', ActivityPacks::HUB] as $slug) {
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $html);
        }
        // the site's Bengali pages for children are linked where they exist, never copied
        foreach (KidsHub::bengaliLinks() as [, , $href]) {
            $this->get(parse_url($href, PHP_URL_PATH))->assertOk();
            $this->assertStringContainsString('href="'.$href.'"', $html);
        }
        $this->assertContains(url('/poribar').'/', array_column(KidsHub::bengaliLinks(), 2));
        // counts on tiles come from the catalogues
        $this->assertStringContainsString(count(ActivityPacks::slugs()).' packs', $html);
        $this->assertStringContainsString(count(PuzzlePages::pictures()).' pictures', $html);
    }

    public function test_each_hub_is_a_page_of_its_own_or_is_not_a_page_at_all(): void
    {
        $live = KidsHub::liveHubs();
        $this->assertGreaterThanOrEqual(6, count($live), 'the tracing sheets, makers and puzzles alone fill the age hubs');
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertSame(1, substr_count($xml, '<loc>'.url('/kids').'/</loc>'));
        $home = $this->get('/kids/')->getContent();
        $titles = [];
        foreach (array_keys(KidsHub::HUBS) as $slug) {
            $w = KidsHub::words($slug);
            $this->assertNotNull($w, $slug.' has its words');
            $this->assertLessThanOrEqual(60, mb_strlen($w['title']), $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($w['description']), $slug);
            $this->assertGreaterThanOrEqual(5, count($w['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($w['faq']), $slug);
            $this->assertGreaterThanOrEqual(2, count($w['guide']), $slug);
            $titles[] = $w['title'];
            if (! in_array($slug, $live, true)) {
                $this->get('/'.$slug.'/')->assertNotFound();
                $this->assertStringNotContainsString('<loc>'.url('/'.$slug).'/</loc>', $xml, $slug.' is not in the sitemap');
                $this->assertStringNotContainsString('href="'.url('/'.$slug).'/"', $home, $slug.' is not linked');

                continue;
            }
            $h = KidsHub::hub($slug);
            $this->assertGreaterThanOrEqual(KidsHub::MIN, $h['count'], $slug);
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertStatus(301)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<title>'.e($this->titleEn($w['title'])).'</title>', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/">', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertStringContainsString(e($w['h1']), $html, $slug);
            $this->assertSame($h['count'], preg_match_all('/<li class="pc"\s+data-tl-item/', $html), $slug.': every item is a card, once');
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug.' in the sitemap, once');
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $home, $slug.' is linked from /kids/');
            $this->assertStringContainsString('href="'.url('/kids').'/"', $html, $slug.' links back to /kids/');
            foreach (array_diff($live, [$slug]) as $other) {
                $this->assertStringContainsString('href="'.url('/'.$other).'/"', $html, $slug.' links to '.$other);
            }
            foreach (['"@type":"BreadcrumbList"', '"@type":"CollectionPage"', '"numberOfItems":'.$h['count'], '"@type":"FAQPage"'] as $ld) {
                $this->assertStringContainsString($ld, $html, $slug);
            }
            // each group that is shown has items, its own anchor and its own note
            foreach ($h['groups'] as $g) {
                $this->assertNotEmpty($g['items'], $slug.' '.$g['id']);
                $this->assertStringContainsString('id="'.$g['id'].'"', $html, $slug);
                $this->assertStringContainsString(e($g['note']), $html, $slug);
            }
            // a title that names Hindi is only true while the Hindi sheets are there
            if (str_contains($w['title'], 'Hindi')) {
                $this->assertContains(true, array_map(fn ($g) => in_array('hindi', (array) ($g['of'] ?? []), true), $h['groups']), $slug.' names Hindi in its title');
            }
            $this->assertStringNotContainsString('EVS worksheets</h2>', $html, 'no EVS heading without EVS sheets');
        }
        $this->assertSame($titles, array_values(array_unique($titles)));
        // nothing that /free-printables/, /printable-activities/ or /coloring-pages/ already is
        $this->assertSame([], array_values(array_intersect(KidsHub::reservedSlugs(), [...Printables::reservedSlugs(), ...ActivityPacks::reservedSlugs(), ...Tools::reservedSlugs(), 'coloring-pages'])));
    }

    public function test_a_hub_with_fewer_than_six_real_items_is_not_a_page_and_is_in_no_sitemap(): void
    {
        $five = array_map(fn ($i) => $this->item('made-up-sheet-'.$i), range(1, 5));
        KidsHub::fake($five);
        Cache::flush();
        $this->assertNull(KidsHub::hub('preschool-worksheets'));
        $this->assertSame([], KidsHub::liveHubs());
        $this->get('/preschool-worksheets/')->assertNotFound();
        $this->assertSame([url('/kids').'/'], KidsHub::sitemapUrls());
        $this->assertStringNotContainsString('preschool-worksheets', $this->get('/sitemap-pages.xml')->assertOk()->getContent());
        $home = $this->get('/kids/')->assertOk()->getContent();
        $this->assertStringNotContainsString('preschool-worksheets', $home);
        $this->assertStringNotContainsString('id="ages"', $home, 'no age row without a hub to lead to');

        KidsHub::fake([...$five, $this->item('made-up-sheet-6')]);
        Cache::flush();
        $this->assertSame(6, KidsHub::hub('preschool-worksheets')['count']);
        $html = $this->get('/preschool-worksheets/')->assertOk()->getContent();
        $this->assertSame(6, preg_match_all('/<li class="pc"\s+data-tl-item/', $html));
        $this->assertContains(url('/preschool-worksheets').'/', KidsHub::sitemapUrls());
        $this->assertStringContainsString('href="'.url('/preschool-worksheets').'/"', $this->get('/kids/')->getContent());
        // an item for other ages or for teachers does not count
        KidsHub::fake([...$five, $this->item('older', '8-10'), $this->item('a-form', 'adults', [])]);
        $this->assertNull(KidsHub::hub('preschool-worksheets'));
    }

    public function test_an_indian_hub_is_indian_and_not_the_us_hub_renamed(): void
    {
        // a catalogue with something for every subject, some of it for one country only
        KidsHub::fake([
            $this->item('alphabet-tracing', '3-7'), $this->item('name-tracing', '3-7'), $this->item('number-tracing', '3-7', ['skills' => ['numbers']]),
            $this->item('counting', '3-7', ['skills' => ['numbers'], 'math' => true]), $this->item('lines', '3-7', ['skills' => ['strokes']]),
            $this->item('coloring', '3-7', ['skills' => ['shapes'], 'acts' => ['coloring']]), $this->item('star-chart', '3-7', ['source' => 'charts']),
            $this->item('hindi-varnamala', '3-7', ['skills' => ['scripts'], 'subject' => 'hindi'], 'in'), $this->item('bengali-letters', '3-7', ['skills' => ['scripts'], 'subject' => 'bengali'], 'in'),
            $this->item('potty-chart', '3-7', ['source' => 'charts'], 'us'),
        ]);
        foreach (self::PAIRS as $us => $in) {
            $a = KidsHub::hub($us);
            $b = KidsHub::hub($in);
            $this->assertNotNull($a, $us);
            $this->assertNotNull($b, $in);
            $this->assertSame('A4', $b['paper'], $in);
            $this->assertSame('Letter', $a['paper'], $us);
            $this->assertSame([], array_intersect(array_column($a['groups'], 'h'), array_column($b['groups'], 'h')), "$us and $in share no heading");
            $this->assertSame([], array_intersect(array_column($a['groups'], 'id'), array_column($b['groups'], 'id')), "$us and $in share no anchor");
            $this->assertNotSame(array_column($a['groups'][0]['items'], 'key'), array_column($b['groups'][0]['items'], 'key'), "$us and $in do not open with the same sheets");
            $keysA = array_column(array_merge(...array_column($a['groups'], 'items')), 'key');
            $keysB = array_column(array_merge(...array_column($b['groups'], 'items')), 'key');
            $this->assertContains('hindi-varnamala', $keysB, $in);
            $this->assertNotContains('hindi-varnamala', $keysA, $us);
            $this->assertNotContains('potty-chart', $keysB, $in.' leaves out what is worded for the USA');
            // Indian spelling in the Indian page's own words, US spelling in the US page's
            $own = fn (array $h) => implode(' ', [$h['title'], $h['description'], $h['lead'], $h['print'], ...array_column($h['groups'], 'h'), ...array_column($h['groups'], 'note'), ...array_merge(...array_column($h['guide'], 1)), ...array_merge(...$h['faq'])]);
            $this->assertMatchesRegularExpression('/\bMaths\b/', $own($b), $in);
            $this->assertDoesNotMatchRegularExpression('/\b(color|coloring|math)\b/i', $own($b), $in);
            $this->assertDoesNotMatchRegularExpression('/\b(colour|colouring|maths)\b/i', $own($a), $us);
            $this->assertMatchesRegularExpression('/April.*June|June.*April/s', $own(KidsHub::hub('nursery-worksheets')).$own(KidsHub::hub('class-1-worksheets')), 'the session note is stated');
            $html = $this->get('/'.$in.'/')->assertOk()->getContent();
            $this->assertStringContainsString('lang="en-IN"', $html, $in);
        }
        // the searched subject headings of the LKG page are sections with anchors, not pages
        $lkg = $this->get('/lkg-worksheets/')->assertOk()->getContent();
        foreach (['lkg-english-worksheets' => 'LKG English worksheets', 'lkg-maths-worksheets' => 'LKG Maths worksheets', 'lkg-hindi-worksheets' => 'LKG Hindi worksheets'] as $id => $heading) {
            $this->assertStringContainsString('<h2 class="kd-h2" id="'.$id.'-h">'.$heading.'</h2>', $lkg);
            $this->assertStringContainsString('href="#'.$id.'"', $lkg);
            $this->get('/'.$id.'/')->assertNotFound();
        }
        // a subject heading appears only where real items exist
        KidsHub::fake(array_values(array_filter(KidsHub::catalogue(), fn ($it) => $it['subject'] !== 'hindi')));
        $this->assertStringNotContainsString('Hindi worksheets</h2>', $this->get('/lkg-worksheets/')->assertOk()->getContent());
    }

    public function test_no_paragraph_is_shared_between_the_pages(): void
    {
        $seen = [];
        $files = ['home' => require resource_path('kids/home.php')];
        foreach (array_keys(KidsHub::HUBS) as $slug) {
            $files[$slug] = KidsHub::words($slug);
        }
        foreach ($files as $slug => $w) {
            $lines = [$w['title'], $w['description'], $w['h1'], $w['lead'], $w['print'], ...($w['intro'] ?? []), ...array_merge(...array_column($w['guide'] ?? [], 1)), ...array_column($w['groups'] ?? [], 'note'),
                ...array_column($w['faq'], 1)];
            foreach ($lines as $line) {
                $key = mb_strtolower(trim($line));
                $this->assertArrayNotHasKey($key, $seen, $slug.' repeats a line of '.($seen[$key] ?? '').': '.$line);
                $seen[$key] = $slug;
            }
            // real content only: no placeholders, no brand or character names, no promises about results
            $text = implode(' ', $lines).' '.implode(' ', array_column($w['faq'], 0));
            $this->assertDoesNotMatchRegularExpression('/\[[A-Z ]+\]|lorem|TODO|\bDisney\b|\bPeppa\b|\bBluey\b|\bPokemon\b|\bMarvel\b|\bCocomelon\b|guarantee|proven to|studies show|\d+% of/i', $text, $slug);
            foreach ($w['groups'] ?? [] as $g) {
                $this->assertMatchesRegularExpression('/^[a-z][a-z0-9-]+$/', $g['id'], $slug);
                $this->assertTrue(isset($g['of']) || isset($g['keys']), $slug.' '.$g['id']);
            }
        }
    }

    public function test_the_seasonal_strip_follows_the_date_it_is_given(): void
    {
        $this->assertSame(range(1, 12), array_keys(KidsHub::SEASON));
        $known = [...ActivityPacks::slugs(), ...array_column(KidsHub::catalogue(), 'key')];
        foreach (KidsHub::SEASON as $month => $rows) {
            $this->assertGreaterThanOrEqual(KidsHub::SEASON_MAX, count($rows), "month $month");
            foreach ($rows as [$find, $label, $country, $until]) {
                $this->assertContains($country, ['us', 'in', 'both']);
                $this->assertTrue($until === null || ($until >= 1 && $until <= 31));
                if (str_ends_with($find, '-activities')) {
                    $this->assertContains($find, $known, "month $month: $find is a pack");
                }
            }
        }
        $labels = fn (string $day) => array_column(KidsHub::seasonal(Carbon::parse($day)), 'label');
        $dec = $labels('2026-12-22');
        $this->assertSame(['Christmas', 'Winter'], array_slice($dec, 0, 2));
        $this->assertLessThanOrEqual(KidsHub::SEASON_MAX, count($dec));
        $this->assertNotContains('Christmas', $labels('2026-12-27'), 'not after the day');
        $this->assertContains('Winter', $labels('2026-12-27'));
        $this->assertSame('Valentine\'s Day', $labels('2027-02-03')[0]);
        $this->assertNotContains('Valentine\'s Day', $labels('2027-02-20'));
        $this->assertContains('Back to school', $labels('2027-08-10'));
        // the page uses the clock it is given, in New York
        $this->assertStringContainsString('<b class="pc-t">Christmas</b>', $this->get('/kids/')->getContent());
        Carbon::setTestNow(Carbon::parse('2027-07-02 09:00:00', 'America/New_York'));
        $july = $this->get('/kids/')->assertOk()->getContent();
        $this->assertStringContainsString('<b class="pc-t">Fourth of July</b>', $july);
        $this->assertStringNotContainsString('<b class="pc-t">Christmas</b>', $july);
    }

    public function test_a_piece_cannot_take_one_of_these_addresses(): void
    {
        foreach (KidsHub::reservedSlugs() as $slug) {
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
        $this->assertContains('kids', KidsHub::reservedSlugs());
    }

    public function test_the_pages_work_whatever_the_other_catalogues_hold(): void
    {
        // nothing at all: the landing page still opens, with no empty section and no hub
        KidsHub::fake([]);
        $html = $this->get('/kids/')->assertOk()->getContent();
        foreach (['id="ages"', 'id="season"', 'id="skills"', 'id="activities"', 'id="makers"', 'id="teachers"'] as $id) {
            $this->assertStringNotContainsString($id, $html);
        }
        foreach (array_keys(KidsHub::HUBS) as $slug) {
            $this->get('/'.$slug.'/')->assertNotFound();
        }
        // an entry from a builder with other key names (svg / thumb, with or without a url) is read all the same
        $it = KidsHub::item('x', url('/x').'/', 'X', '', ['svg' => '<svg viewBox="0 0 4 4"></svg>'], 'adults');
        $this->assertNull($it['from']);
        $this->assertTrue($it['teacher']);
        $this->assertFalse(KidsHub::fitsAges($it, [3, 4]));
        $this->assertTrue(KidsHub::fitsAges($this->item('y', '2-4'), [3, 4]));
        $this->assertFalse(KidsHub::fitsAges($this->item('y', '5-8'), [3, 4]));
    }

    /**
     * The breadcrumb of every children's page: Hatpakha › Free Printables › Kids › (its family's main page) › the page,
     * in sentence case, "Kids" leading to /kids/; the teachers' forms and their hub sit under Free Printables ›
     * Teacher printables. The BreadcrumbList for search engines says the same as the trail on the page.
     */
    public function test_the_breadcrumb_leads_through_kids_and_matches_its_structured_data(): void
    {
        $trail = function (string $path): array {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('/<nav[^>]*class="tl-crumbs".*?<\/nav>/s', $html, $nav);
            preg_match_all('/<li>(.*?)<\/li>/s', $nav[0] ?? '', $li);
            $names = array_map(fn ($x) => html_entity_decode(trim(strip_tags($x))), $li[1]);
            preg_match_all('/<a href="([^"]+)"/', $nav[0] ?? '', $a);
            $ld = null;
            preg_match_all('/<script[^>]*application\/ld\+json[^>]*>(.*?)<\/script>/s', $html, $blocks);
            foreach ($blocks[1] as $block) {
                $data = json_decode($block, true) ?? [];
                foreach (isset($data['@graph']) ? $data['@graph'] : (array_is_list($data) ? $data : [$data]) as $node) {
                    if (($node['@type'] ?? '') === 'BreadcrumbList') {
                        $ld = array_column($node['itemListElement'], 'name');
                    }
                }
            }
            $this->assertSame($names, $ld, $path.': the BreadcrumbList matches the trail on the page');

            return [$names, $a[1]];
        };
        $kids = url('/kids').'/';
        $teachers = url('/teacher-printables').'/';
        $this->assertSame(['Hatpakha', 'Free Printables', 'Kids'], $trail('/kids/')[0]);
        $pages = [
            '/alphabet-tracing-worksheets/' => ['Kids', 'Alphabet tracing'], '/letter-g-tracing-worksheet/' => ['Kids', 'Alphabet tracing', 'Letter G'],
            '/number-10-worksheet/' => ['Kids', 'Number tracing', 'Number 10'], '/reward-chart-printable/' => ['Kids', 'Reward chart'],
            '/addition-worksheets/' => ['Kids', 'Addition worksheets'], '/dot-to-dot-printables/' => ['Kids', 'Dot to dot printables'],
            '/kindergarten-worksheets/' => ['Kids', 'Kindergarten worksheets'],
        ];
        foreach ($pages as $path => $tail) {
            [$names, $links] = $trail($path);
            $this->assertSame(['Hatpakha', 'Free Printables', ...$tail], $names, $path);
            $this->assertSame($kids, $links[2], $path.': Kids leads to /kids/');
            foreach (array_slice($names, 1) as $name) {
                $this->assertDoesNotMatchRegularExpression('/ [A-Z][a-z]+ [A-Z][a-z]/', ' '.preg_replace('/^(Free Printables|Letter [A-Z]|Number \d+)$/', '', $name), $path.': "'.$name.'" is in sentence case');
            }
        }
        // the teachers' side
        if (KidsHub::hub('teacher-printables') !== null) {
            $this->assertSame(['Hatpakha', 'Free Printables', 'Teacher printables'], $trail('/teacher-printables/')[0]);
            [$names, $links] = $trail('/attendance-sheet-printable/');
            $this->assertSame(['Hatpakha', 'Free Printables', 'Teacher printables', 'Attendance sheet'], $names);
            $this->assertSame($teachers, $links[2]);
        }
    }
}
