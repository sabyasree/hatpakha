<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ActivityPacks;
use App\Support\EnglishMenu;
use App\Support\KidsHub;
use App\Support\KidsPlay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The print-and-play pages for children in English (App\Support\KidsPlay, D483): dice mats, the one-sheet mini-book,
 * clip cards, dot marker pages, report frames, I-spy sheets, the paper fortune teller, mystery pictures and the board
 * game. What the sheets promise (every number can be rolled, one right answer on a clip card, the mini-book's pages in
 * order when folded, a sound picture behind each color key, a board with no gap, eight answers under the flaps) is
 * checked in tests/js/kids-play.check.mjs, which this test runs.
 */
class KidsPlayTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'roll-and-cover-printables' => 'roll', 'printable-mini-book-template' => 'mini', 'count-and-clip-cards' => 'clip', 'dot-marker-printables' => 'dots',
        'animal-report-template' => 'report', 'i-spy-printables' => 'spy', 'cootie-catcher-template' => 'teller', 'hundred-chart-mystery-pictures' => 'mystery',
        'printable-board-games' => 'board',
    ];

    /** Brand, character and product names that must never be on these pages (whole words). */
    private const FORBIDDEN = ['Do-A-Dot', 'Do A Dot', 'Disney', 'Pixar', 'Marvel', 'Pokemon', 'Pokémon', 'Barbie', 'Lego', 'Crayola', 'Mickey', 'Elsa', 'Bluey', 'Peppa',
        'Cocomelon', 'Montessori', 'Canva', 'Pinterest', 'Teachers Pay Teachers', 'TPT', 'NCERT', 'CBSE', 'ICSE', 'Common Core', 'Minecraft', 'Roblox', 'Monopoly', 'Ludo', 'Candy Land'];

    /** These pages make no claim about what a sheet does for a child, and none about how many people use it. */
    private const CLAIMS = ['studies show', 'research shows', 'proven to', 'guaranteed', 'certified', 'approved by', 'experts', 'scientists', 'therapy', 'therapist', 'diagnos',
        'most popular', 'best-selling', 'teachers love', 'kids love', 'children love', 'millions', 'thousands of', 'improves', 'boosts', 'develops'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_pages_are_the_nine_planned(): void
    {
        $this->assertSame(self::PAGES, KidsPlay::PAGES);
        $this->assertSame(array_keys(self::PAGES), KidsPlay::slugs());
        // the builders named here exist in the page script, and the page script loads them for this family
        $sheets = (string) file_get_contents(resource_path('js/tools/kids-play-sheets.js'));
        preg_match('/export const BUILDERS = \{([^}]+)\}/', $sheets, $m);
        $this->assertSame(array_values(self::PAGES), array_map('trim', explode(',', $m[1])));
        $this->assertStringContainsString("import('./kids-play-sheets.js')", (string) file_get_contents(resource_path('js/tools/learn-page.js')));
        // no address is also a worksheet's, a puzzle's or a pack's
        $this->assertSame([], array_values(array_intersect(KidsPlay::slugs(), \App\Support\KidsLearning::slugs())));
    }

    public function test_every_data_file_has_what_a_page_needs(): void
    {
        $files = array_map(fn ($f) => basename($f, '.php'), glob(resource_path('play/*.php')));
        sort($files);
        $want = [...KidsPlay::slugs(), 'pictures'];
        sort($want);
        $this->assertSame($want, $files, 'one data file per page, and the mystery pictures');
        foreach (KidsPlay::slugs() as $slug) {
            $p = KidsPlay::load($slug);
            foreach (['short', 'blurb', 'ages', 'country', 'thumb', 'skills', 'title', 'description', 'h1', 'h1More', 'lead', 'sections', 'topicsTitle', 'topicsLead', 'topics',
                'insideTitle', 'insideLead', 'inside', 'steps', 'guideTitle', 'guide', 'faq', 'related'] as $key) {
                $this->assertNotEmpty($p[$key] ?? null, $slug.': '.$key);
            }
            $this->assertLessThanOrEqual(60, mb_strlen($p['title']), $slug.' title');
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug.' description');
            $this->assertGreaterThanOrEqual(110, mb_strlen($p['description']), $slug.' description');
            $this->assertStringEndsWith('.', $p['description'], $slug.': the description ends on a full sentence');
            $this->assertLessThanOrEqual(30, mb_strlen($p['short']), $slug);
            $this->assertLessThanOrEqual(110, mb_strlen($p['blurb']), $slug);
            $this->assertSame('both', $p['country'], $slug);
            $this->assertMatchesRegularExpression('/^\d+-\d+$/', $p['ages'], $slug);
            $this->assertArrayHasKey($p['thumb'], KidsPlay::THUMBS, $slug);
            $this->assertGreaterThanOrEqual(5, count($p['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($p['faq']), $slug);
            $this->assertCount(4, $p['guide'], $slug);
            foreach ($p['guide'] as [$h, $text]) {
                $this->assertGreaterThan(180, strlen($text), $slug.': '.$h);
            }
            $this->assertCount(3, $p['steps'], $slug);
            $this->assertGreaterThanOrEqual(4, count($p['related']), $slug);
            foreach ($p['related'] as $to) {
                $this->assertContains($to, KidsPlay::slugs(), $slug.' → '.$to);
                $this->assertNotSame($slug, $to);
            }
            // every control is one the view can draw, with a name of its own
            $controls = [];
            foreach ($p['sections'] as [$title, $list]) {
                $this->assertNotSame('', $title);
                foreach ($list as $c) {
                    $this->assertContains($c['t'], ['seg', 'select', 'step', 'switch', 'text'], $slug);
                    $this->assertNotSame('', $c['label'], $slug);
                    $this->assertArrayNotHasKey($c['k'], $controls, $slug.': a control name twice');
                    $controls[$c['k']] = $c;
                    if (in_array($c['t'], ['seg', 'select'], true)) {
                        $this->assertArrayHasKey($c['value'], $c['options'], $slug.' '.$c['k']);
                        if ($c['t'] === 'seg') {
                            $this->assertLessThanOrEqual(4, count($c['options']), $slug.' '.$c['k']);
                        }
                    }
                }
            }
            foreach ($controls as $c) {
                if (! empty($c['when'])) {
                    $this->assertArrayHasKey(explode('=', $c['when'])[0], $controls, $slug.': "when" names a control of the page');
                }
            }
            // at least six real choices, each a section of the page that sets a control to a value the control has
            $this->assertGreaterThanOrEqual(6, count($p['topics']), $slug);
            $this->assertSame(count($p['topics']), count(array_unique(array_column($p['topics'], 'id'))), $slug);
            $this->assertSame(count($p['topics']), count(array_unique(array_column($p['topics'], 'h'))), $slug);
            foreach ($p['topics'] as $t) {
                $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $t['id'], $slug);
                foreach (explode('&', $t['set']) as $pair) {
                    [$k, $v] = explode('=', $pair);
                    $this->assertArrayHasKey($k, $controls, $slug.': '.$t['set']);
                    if (isset($controls[$k]['options'])) {
                        $this->assertArrayHasKey($v, $controls[$k]['options'], $slug.': '.$t['set']);
                    }
                }
            }
        }
    }

    public function test_each_page_opens_with_the_slash_and_redirects_without(): void
    {
        $unique = ['title' => [], 'h1' => [], 'description' => []];
        foreach (KidsPlay::slugs() as $slug) {
            $p = KidsPlay::load($slug);
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertStatus(301)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($p['title'])).'</title>', $html, $slug);
            $this->assertStringContainsString('<meta name="description" content="'.e($p['description']).'"', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1 class="tl-h1">'.preg_quote(e($p['h1']), '/').'</', $html, $slug);
            $this->assertStringContainsString('data-tool="learn-sheet" data-ln-family="play" data-ln-kind="'.self::PAGES[$slug].'" data-ln-slug="'.$slug.'" data-ln-paper="letter"', $html, $slug);
            $this->assertStringContainsString('name="ln-paper" value="a4"', $html, $slug);
            $this->assertSame(1, substr_count($html, 'class="tl-print"'), $slug);
            // structured data: the trail, the tool, the list of its choices and the questions that are on the page
            foreach (['"@type":"BreadcrumbList"', '"@type":"WebApplication"', '"@type":"ItemList"', '"@type":"FAQPage"'] as $type) {
                $this->assertSame(1, substr_count($html, $type), $slug.' '.$type);
            }
            $this->assertStringContainsString('"numberOfItems":'.count($p['topics']), $html, $slug);
            foreach ($p['topics'] as $t) {
                $this->assertStringContainsString('<section id="'.$t['id'].'">', $html, $slug);
                $this->assertStringContainsString('<h3>'.e($t['h']).'</h3>', $html, $slug);
                $this->assertStringContainsString('data-ln-set="'.e($t['set']).'"', $html, $slug);
                $this->assertStringContainsString(json_encode(url('/'.$slug).'/#'.$t['id'], JSON_UNESCAPED_SLASHES), $html, $slug.': the list names the section');
            }
            foreach ($p['faq'] as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            }
            foreach ($p['guide'] as [$h]) {
                $this->assertStringContainsString('<h3>'.e($h).'</h3>', $html, $slug);
            }
            foreach ($p['related'] as $to) {
                $this->assertStringContainsString('href="'.url('/'.$to).'/"', $html, $slug.' → '.$to);
            }
            // the trail leads back to the printables list and the children's page
            $this->assertStringContainsString('href="'.url('/free-printables').'/"', $html, $slug);
            $this->assertStringContainsString('href="'.KidsHub::url().'"', $html, $slug);
            // the box of the printables list (D480) and the question at the foot (D379)
            $this->assertStringContainsString('id="pl-join"', $html, $slug.': the list\'s box');
            $this->assertStringContainsString('Did this page help?', $html, $slug);
            $this->assertStringContainsString('Preview of the sheet', $html, $slug);
            // every public link on the page ends with a slash
            preg_match_all('/href="('.preg_quote(url('/'), '/').'\/[^"#?]*)"/', $html, $m);
            foreach ($m[1] as $href) {
                if (! preg_match('/\.[a-z0-9]{2,5}$/', $href)) {
                    $this->assertStringEndsWith('/', $href, $slug);
                }
            }
            foreach (array_keys($unique) as $key) {
                $unique[$key][] = $p[$key];
            }
        }
        foreach ($unique as $key => $list) {
            $this->assertCount(9, array_unique($list), $key);
        }
        $this->get('/no-such-play-page/')->assertNotFound();
    }

    public function test_the_controls_come_before_the_first_ad_and_no_script_is_inline(): void
    {
        foreach (KidsPlay::slugs() as $slug) {
            $p = KidsPlay::load($slug);
            $html = $this->get('/'.$slug.'/')->getContent();
            $after = strpos($html, 'class="tl-after');
            $bench = strpos($html, 'data-tl-bench');
            $this->assertNotFalse($after, $slug);
            $list = ['data-ln-print', 'name="ln-paper" value="letter"', 'name="ln-paper" value="a4"'];
            foreach ($p['sections'] as [, $controls]) {
                foreach ($controls as $c) {
                    $list[] = 'data-ln-k="'.$c['k'].'"';
                }
            }
            foreach ($list as $c) {
                $at = strrpos($html, $c);
                $this->assertNotFalse($at, $slug.' '.$c);
                $this->assertLessThan($after, $at, $slug.': '.$c.' comes before the reading part');
            }
            // "New sheet" only where the sheet is drawn by chance
            $this->assertSame(($p['random'] ?? false) ? 2 : 0, substr_count($html, 'data-ln-new'), $slug);
            $this->assertSame(in_array(self::PAGES[$slug], ['roll', 'clip', 'spy', 'teller', 'board'], true), $p['random'] ?? false, $slug);
            $this->assertFalse(strpos(substr($html, $bench, $after - $bench), 'class="tl-ad'), $slug.': no ad inside the bench');
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|input|load)=/i', $html, $slug);
            $tool = substr($html, strpos($html, 'data-tool="learn-sheet"'), $after - strpos($html, 'data-tool="learn-sheet"'));
            $this->assertSame(1, substr_count($tool, '<script'), $slug);
            $this->assertSame(1, substr_count($tool, '<script type="application/json" data-ln-data>'), $slug);
            // nothing typed can be posted: no form, no named text box, and the address takes no POST
            $this->assertStringNotContainsString('<form', $tool, $slug);
            $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="text"[^>]*\sname=/', $tool, $slug);
            $this->post('/'.$slug.'/', ['title' => 'A Book'])->assertStatus(405);
        }
        foreach (['kids-play.js', 'kids-play-sheets.js'] as $file) {
            $script = (string) file_get_contents(resource_path('js/tools/'.$file));
            $this->assertDoesNotMatchRegularExpression('/\b(fetch|XMLHttpRequest|sendBeacon|WebSocket)\b/', $script, $file.' never calls the network');
            $this->assertStringNotContainsString('innerHTML', $script, $file.': typed words are put on the sheet as text');
            $this->assertDoesNotMatchRegularExpression('/new Date|Date\.now|Math\.random/', $script, $file.': a sheet depends on its seed alone, never on the day');
        }
    }

    public function test_the_pages_are_in_the_sitemap_and_their_addresses_are_reserved(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (KidsPlay::slugs() as $slug) {
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug);
            $this->assertContains($slug, KidsPlay::reservedSlugs());
        }
        $this->assertSame(array_map(fn ($s) => url('/'.$s).'/', KidsPlay::slugs()), KidsPlay::sitemapUrls());
        // a piece can never take one of these addresses
        foreach (['cootie-catcher-template', 'i-spy-printables', 'printable-board-games'] as $slug) {
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
    }

    /** The children's page and its hubs: every page is in the catalogue with its ages, skills and a drawing. */
    public function test_the_kids_catalogue_lists_every_page(): void
    {
        $pages = KidsPlay::pages();
        $this->assertSame(KidsPlay::slugs(), array_column($pages, 'slug'));
        foreach ($pages as $page) {
            foreach (['slug', 'url', 'title', 'blurb', 'group', 'family', 'ages', 'country', 'thumb', 'svg', 'skills'] as $key) {
                $this->assertNotEmpty($page[$key], $page['slug'].': '.$key);
            }
            $this->assertSame(url('/'.$page['slug']).'/', $page['url']);
            $this->assertSame(KidsPlay::GROUP, $page['group']);
            $this->assertStringStartsWith('<svg viewBox="0 0 100 100"', $page['svg']);
            $this->assertStringNotContainsString('<script', $page['svg']);
        }
        $catalogue = array_column(KidsHub::catalogue(), null, 'url');
        foreach ($pages as $page) {
            $this->assertArrayHasKey($page['url'], $catalogue, $page['slug'].' is in the children\'s catalogue');
            $entry = $catalogue[$page['url']];
            $this->assertSame($page['title'], $entry['title']);
            $this->assertSame('play', $entry['source']);
            $this->assertNotEmpty($entry['skills']);
        }
        // … and each is drawn on the children's page
        $html = $this->get(parse_url(KidsHub::url(), PHP_URL_PATH))->assertOk()->getContent();
        foreach ($pages as $page) {
            $this->assertStringContainsString('href="'.$page['url'].'"', $html, $page['slug']);
        }
        // the English menu knows them as children's pages
        foreach (KidsPlay::slugs() as $slug) {
            $this->assertSame('kids', EnglishMenu::place($slug)[0], $slug);
        }
    }

    /** D432: no paragraph is used on two pages. */
    public function test_no_paragraph_is_shared_between_pages(): void
    {
        $seen = [];
        foreach (KidsPlay::slugs() as $slug) {
            $p = KidsPlay::load($slug);
            $texts = [$p['title'], $p['description'], $p['lead'], $p['blurb'], $p['insideLead'], $p['topicsLead'], ...$p['steps'],
                ...array_column($p['guide'], 1), ...array_column($p['faq'], 1), ...array_column($p['faq'], 0), ...array_column($p['inside'], 1),
                ...array_column($p['topics'], 'text'), ...array_column($p['topics'], 'h')];
            foreach ($texts as $text) {
                $key = mb_strtolower(trim($text));
                $this->assertArrayNotHasKey($key, $seen, $slug.' repeats a paragraph of '.($seen[$key] ?? '').': '.$text);
                $seen[$key] = $slug;
            }
        }
        $this->assertGreaterThan(300, count($seen));
        // … nor one of a worksheet or a form page
        foreach (\App\Support\KidsLearning::slugs() as $slug) {
            $p = \App\Support\KidsLearning::load($slug);
            foreach ([$p['title'], $p['description'], $p['lead'], ...array_column($p['guide'], 1), ...array_column($p['faq'], 1)] as $text) {
                $this->assertArrayNotHasKey(mb_strtolower(trim($text)), $seen, $slug.': '.$text);
            }
        }
    }

    public function test_no_brand_name_and_no_claim_is_on_a_page_or_a_sheet(): void
    {
        $sources = [];
        foreach (KidsPlay::slugs() as $slug) {
            $sources[$slug] = json_encode(KidsPlay::load($slug), JSON_UNESCAPED_UNICODE);
        }
        foreach (['kids-play.js', 'kids-play-sheets.js'] as $file) {
            $sources[$file] = (string) file_get_contents(resource_path('js/tools/'.$file));
        }
        foreach ($sources as $name => $words) {
            foreach (self::FORBIDDEN as $word) {
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($word, '/').'\b/i', $words, $name.': '.$word);
            }
            foreach (self::CLAIMS as $claim) {
                $this->assertStringNotContainsStringIgnoringCase($claim, $words, $name.': '.$claim);
            }
            if (! str_ends_with($name, '.js')) {
                $this->assertDoesNotMatchRegularExpression('/\d+ ?%|\bper ?cent\b/i', $words, $name.': no statistics');
                $this->assertStringNotContainsString('—', $words, $name);
            }
        }
    }

    /** The mystery pictures: ten rows of ten, known colors only, and the page offers exactly the pictures there are. */
    public function test_the_mystery_pictures_are_sound_and_all_offered(): void
    {
        $pictures = KidsPlay::pictures();
        $this->assertCount(11, $pictures);
        foreach ($pictures as $id => $pic) {
            $this->assertCount(10, $pic['rows'], $id);
            foreach ($pic['rows'] as $row) {
                $this->assertMatchesRegularExpression('/^[.roygbnkp]{10}$/', $row, $id);
            }
            $this->assertNotSame('', $pic['title']);
            $this->assertMatchesRegularExpression('/^(an?|the) /', $pic['name'], $id);
        }
        $p = KidsPlay::load('hundred-chart-mystery-pictures');
        $control = array_column($p['sections'][0][1], null, 'k')['picture'];
        $this->assertSame(array_keys($pictures), array_keys($control['options']));
        $this->assertSame(array_keys($pictures), array_map(fn ($t) => substr($t['set'], 8), $p['topics']), 'a section for each picture');
        // the page gives the script its pictures, and every page the thirteen shapes
        $this->assertSame($pictures, KidsPlay::forScript($p)['pictures']);
        $this->assertSame(ActivityPacks::SHAPES, KidsPlay::forScript(KidsPlay::load('roll-and-cover-printables'))['shapes']);
        $this->assertArrayNotHasKey('pictures', KidsPlay::forScript(KidsPlay::load('roll-and-cover-printables')));
        // a shape a page offers is one of the thirteen
        foreach (KidsPlay::slugs() as $slug) {
            foreach (KidsPlay::load($slug)['sections'] as [, $controls]) {
                foreach ($controls as $c) {
                    if ($c['k'] === 'shape' && $slug !== 'dot-marker-printables') {
                        foreach (array_keys($c['options']) as $shape) {
                            $this->assertArrayHasKey($shape, ActivityPacks::SHAPES, $slug.': '.$shape);
                        }
                    }
                }
            }
        }
    }

    /** The report sheets are frames: the page supplies headings and lines, and says it gives no facts. */
    public function test_the_report_sheets_carry_no_facts(): void
    {
        $p = KidsPlay::load('animal-report-template');
        $this->assertMatchesRegularExpression('/Does the template include facts[^"]*","No\./', json_encode($p['faq']).json_encode($p['guide']).$p['lead']);
    }

    public function test_the_sheet_rules_hold(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed');
        }
        $p = new Process([$node, base_path('tests/js/kids-play.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getErrorOutput());
    }
}
