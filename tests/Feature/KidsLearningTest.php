<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\KidsLearning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The printable maths worksheets and teachers' forms in English (App\Support\KidsLearning): 12 worksheet generators
 * (/kindergarten-math-worksheets/ … /shapes-worksheets/) and 12 forms (/daycare-daily-report-template/ …
 * /weekly-newsletter-template-for-teachers/). The rules the worksheets are made with (every answer right, number
 * names spelled correctly, clock hands in place) are checked in tests/js/learn.check.mjs, which this test runs.
 */
class KidsLearningTest extends TestCase
{
    use RefreshDatabase;

    /** Brand, character, film and celebrity names that must never be on these pages (whole words). */
    private const FORBIDDEN = ['Disney', 'Pixar', 'Marvel', 'Pokemon', 'Pokémon', 'Barbie', 'Lego', 'Crayola', 'Mickey', 'Elsa', 'Frozen', 'Bluey', 'Peppa', 'Cocomelon',
        'Montessori', 'Brightwheel', 'Procare', 'Canva', 'Pinterest', 'Vedantu', 'Byju', 'NCERT', 'CBSE', 'ICSE', 'Common Core', 'Chhota Bheem', 'Doraemon', 'Minecraft', 'Roblox'];

    /** Words a childcare form must not use: these pages make no legal, licensing or medical claim. */
    private const CLAIMS = ['licensing requirement', 'required by law', 'state law', 'legally required', 'complies with', 'compliant', 'HIPAA', 'approved by', 'certified', 'guaranteed', 'proven to', 'studies show', 'research shows', 'diagnos', 'autism', 'ADHD', 'therapy'];

    private const MATH = ['kindergarten-math-worksheets', 'counting-worksheets', 'addition-worksheets', 'subtraction-worksheets', 'multiplication-chart', 'tables-2-to-20',
        'number-names-worksheets', 'before-after-between-worksheets', 'hundred-chart-printable', 'telling-time-worksheets', 'skip-counting-worksheets', 'shapes-worksheets'];

    private const FORMS = ['daycare-daily-report-template', 'daycare-sign-in-sheet', 'daycare-incident-report-form', 'attendance-sheet-printable', 'preschool-lesson-plan-template', 'circle-time-calendar-printable',
        'classroom-job-chart', 'visual-schedule-cards', 'parent-teacher-meeting-form', 'school-daily-diary-format', 'report-card-remarks', 'weekly-newsletter-template-for-teachers'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_pages_are_the_ones_planned(): void
    {
        $this->assertSame(self::MATH, array_keys(KidsLearning::MATH));
        $this->assertSame(self::FORMS, array_keys(KidsLearning::FORMS));
        $this->assertSame([...self::MATH, ...self::FORMS], KidsLearning::slugs());
        $this->assertCount(24, array_unique(KidsLearning::slugs()));
        // the builders named here exist in the page scripts
        $sheets = (string) file_get_contents(resource_path('js/tools/learn-sheets.js'));
        $forms = (string) file_get_contents(resource_path('js/tools/learn-forms.js'));
        preg_match('/export const BUILDERS = \{([^}]+)\}/', $sheets, $m);
        $inSheets = array_map('trim', explode(',', $m[1]));
        preg_match('/export const BUILDERS = \{([^}]+)\}/', $forms, $m);
        $inForms = array_map('trim', explode(',', $m[1]));
        foreach (KidsLearning::MATH as $slug => $kind) {
            $this->assertContains($kind, $inSheets, $slug);
        }
        foreach (KidsLearning::FORMS as $slug => $kind) {
            $this->assertContains($kind, $inForms, $slug);
        }
    }

    public function test_every_data_file_has_what_a_page_needs(): void
    {
        $files = array_map(fn ($f) => basename($f, '.php'), glob(resource_path('learn/*.php')));
        sort($files);
        $slugs = KidsLearning::slugs();
        sort($slugs);
        $this->assertSame($slugs, $files, 'one data file per page, and no other');
        foreach (KidsLearning::slugs() as $slug) {
            $p = KidsLearning::load($slug);
            foreach (['short', 'blurb', 'ages', 'country', 'thumb', 'title', 'description', 'h1', 'h1More', 'lead', 'sections', 'insideTitle', 'insideLead', 'inside', 'steps', 'guideTitle', 'guide', 'faq', 'related'] as $key) {
                $this->assertNotEmpty($p[$key] ?? null, $slug.': '.$key);
            }
            $this->assertLessThanOrEqual(60, mb_strlen($p['title']), $slug.' title');
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug.' description');
            $this->assertGreaterThanOrEqual(110, mb_strlen($p['description']), $slug.' description');
            $this->assertContains($p['country'], ['us', 'in', 'both'], $slug);
            $this->assertMatchesRegularExpression('/^(\d+-\d+|adults)$/', $p['ages'], $slug);
            $this->assertArrayHasKey($p['thumb'], KidsLearning::THUMBS, $slug);
            $this->assertGreaterThanOrEqual(5, count($p['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($p['faq']), $slug);
            $this->assertCount(4, $p['guide'], $slug);
            foreach ($p['guide'] as [$h, $text]) {
                $this->assertGreaterThan(180, strlen($text), $slug.': '.$h);
            }
            $this->assertCount(3, $p['steps'], $slug);
            $this->assertGreaterThanOrEqual(4, count($p['related']), $slug);
            foreach ($p['related'] as $to) {
                $this->assertContains($to, KidsLearning::slugs(), $slug.' → '.$to);
                $this->assertNotSame($slug, $to);
            }
            // every control is one the view can draw, with a name of its own
            $keys = [];
            foreach ($p['sections'] as [$title, $controls]) {
                $this->assertNotSame('', $title);
                foreach ($controls as $c) {
                    $this->assertContains($c['t'], ['seg', 'select', 'step', 'switch', 'text', 'area', 'checks'], $slug);
                    $this->assertNotSame('', $c['label'], $slug);
                    $keys[] = $c['k'];
                    if (in_array($c['t'], ['seg', 'select'], true)) {
                        $this->assertArrayHasKey($c['value'], $c['options'], $slug.' '.$c['k']);
                        if ($c['t'] === 'seg') {
                            $this->assertLessThanOrEqual(4, count($c['options']), $slug.' '.$c['k'].': a segmented choice holds four at most');
                        }
                    }
                }
            }
            $this->assertSame($keys, array_unique($keys), $slug.': a control name twice');
            foreach ($p['sections'] as [, $controls]) {
                foreach ($controls as $c) {
                    if (! empty($c['when'])) {
                        $this->assertContains(explode('=', $c['when'])[0], $keys, $slug.': "when" names a control of the page');
                    }
                }
            }
            // a maths page says "New sheet"; a form has nothing random
            $this->assertSame(KidsLearning::family($slug) === 'math', $p['random'] ?? false, $slug);
        }
    }

    public function test_each_page_opens_with_the_slash_and_redirects_without(): void
    {
        $titles = [];
        $heads = [];
        $descriptions = [];
        foreach (KidsLearning::slugs() as $slug) {
            $p = KidsLearning::load($slug);
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertStatus(301)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($p['title'])).'</title>', $html, $slug);
            $this->assertStringContainsString('<meta name="description" content="'.e($p['description']).'"', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1 class="tl-h1">'.preg_quote(e($p['h1']), '/').'</', $html, $slug);
            $this->assertStringContainsString('data-tool="learn-sheet" data-ln-family="'.KidsLearning::family($slug).'" data-ln-kind="'.KidsLearning::kind($slug).'" data-ln-slug="'.$slug.'"', $html, $slug);
            // the pages written for India start on A4, the others on Letter
            $this->assertStringContainsString('data-ln-paper="'.($p['country'] === 'in' ? 'a4' : 'letter').'"', $html, $slug);
            $this->assertSame(1, substr_count($html, 'class="tl-print"'), $slug);
            foreach (['"@type":"WebApplication"', '"@type":"FAQPage"', '"@type":"BreadcrumbList"'] as $type) {
                $this->assertStringContainsString($type, $html, $slug.' '.$type);
            }
            foreach ($p['faq'] as [$q, $a]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            }
            foreach ($p['guide'] as [$h]) {
                $this->assertStringContainsString('<h3>'.e($h).'</h3>', $html, $slug);
            }
            foreach ($p['related'] as $to) {
                $this->assertStringContainsString('href="'.url('/'.$to).'/"', $html, $slug.' → '.$to);
            }
            $this->assertStringContainsString('href="'.url('/free-printables').'/"', $html, $slug);
            $titles[] = $p['title'];
            $heads[] = $p['h1'];
            $descriptions[] = $p['description'];
        }
        $this->assertCount(24, array_unique($titles));
        $this->assertCount(24, array_unique($heads));
        $this->assertCount(24, array_unique($descriptions));
        $this->get('/multiplication-table-chart/')->assertNotFound();   // the planned name that was never live
    }

    public function test_titles_begin_with_the_words_people_search(): void
    {
        $starts = [
            'multiplication-chart' => 'Multiplication Chart', 'tables-2-to-20' => 'Tables 2 to 20', 'report-card-remarks' => 'Report Card Remarks',
            'kindergarten-math-worksheets' => 'Kindergarten Math Worksheets', 'number-names-worksheets' => 'Number Names Worksheets',
            'before-after-between-worksheets' => 'Before, After, Between Worksheets', 'addition-worksheets' => 'Addition Worksheets',
        ];
        foreach ($starts as $slug => $start) {
            $this->assertStringStartsWith($start, KidsLearning::load($slug)['title'], $slug);
        }
        // the Indian class labels are in the words of every maths page, and PTM on the meeting form
        foreach (array_keys(KidsLearning::MATH) as $slug) {
            $html = $this->get('/'.$slug.'/')->getContent();
            $this->assertMatchesRegularExpression('/\b(Nursery|LKG|UKG|Class [1-5])\b/', strip_tags($html), $slug.': an Indian class label');
        }
        $this->assertStringContainsString('PTM', KidsLearning::load('parent-teacher-meeting-form')['description']);
        $shapes = $this->get('/shapes-worksheets/')->getContent();
        foreach (['Circle', 'Square', 'Rectangle', 'Triangle', 'Oval', 'Star', 'Heart', 'Diamond'] as $shape) {
            $id = strtolower($shape).'-worksheets';
            $this->assertStringContainsString('<a href="#'.$id.'">'.$shape.'</a>', $shapes, $shape.': a jump link');
            $this->assertStringContainsString('<section id="'.$id.'">', $shapes, $shape);
            $this->assertStringContainsString('<h3>'.$shape.' worksheets for preschool</h3>', $shapes, $shape);
            $this->assertStringContainsString('data-ln-set="shape='.strtolower($shape).'"', $shapes, $shape);
        }
    }

    public function test_the_charts_can_be_read_on_the_page_without_printing(): void
    {
        $html = $this->get('/multiplication-chart/')->getContent();
        $this->assertStringContainsString('<table class="ln-chart">', $html);
        $this->assertSame(144, substr_count($html, '<td'), 'the 1 to 12 chart has 144 answers');
        $this->assertStringContainsString('<td class="is-sq">144</td>', $html);
        $this->assertStringContainsString('<th scope="row">7</th><td>7</td><td>14</td><td>21</td><td>28</td><td>35</td><td>42</td><td class="is-sq">49</td><td>56</td>', $html);
        $html = $this->get('/tables-2-to-20/')->getContent();
        $this->assertSame(19, substr_count($html, '<h3>Table of '), 'nineteen tables, 2 to 20');
        $this->assertSame(190, substr_count($html, ' = <b>'));
        foreach (['2 × 1 = <b>2</b>', '7 × 8 = <b>56</b>', '13 × 7 = <b>91</b>', '19 × 9 = <b>171</b>', '20 × 10 = <b>200</b>'] as $line) {
            $this->assertStringContainsString($line, $html);
        }
        $this->assertStringContainsString('<a href="#table-17">17</a>', $html);
        $this->assertStringContainsString('<section id="table-17">', $html);
        // D525: all nineteen in one chart, reached from the top of the page, with a trick for each hard table whose sum is right
        $this->assertSame(190, substr_count($html, '<td>'), 'the 2 to 20 chart has 190 answers');
        $this->assertStringContainsString('<th scope="row">17</th><td>17</td><td>34</td><td>51</td>', $html);
        $this->assertLessThan(strpos($html, 'data-ln-print'), strpos($html, 'href="#table-17"'));
        $tricks = KidsLearning::load('tables-2-to-20')['tricks'];
        $this->assertSame(range(11, 20), array_keys($tricks));
        foreach ($tricks as $t => [, $sum]) {
            $this->assertSame(1, preg_match('/^(\d+) × (\d+) = (?:(\d+) ([+−]) (\d+) = )?(\d+)$/u', $sum, $m), $sum);
            $this->assertSame([$t, $t * (int) $m[2]], [(int) $m[1], (int) $m[6]], $sum);
            if ($m[4] !== '') {
                $this->assertSame((int) $m[6], (int) $m[3] + ($m[4] === '+' ? 1 : -1) * (int) $m[5], $sum);
            }
        }
        if ($node = (new \Symfony\Component\Process\ExecutableFinder)->find('node')) {
            $run = new \Symfony\Component\Process\Process([$node, base_path('tests/js/tables-quiz.check.mjs')], base_path());
            $run->run();
            $this->assertSame('ok', trim($run->getOutput()), $run->getErrorOutput());
        }
        // the other pages carry neither
        $this->assertStringNotContainsString('ln-chart', $this->get('/addition-worksheets/')->getContent());
    }

    public function test_the_controls_come_before_the_first_ad_and_no_script_is_inline(): void
    {
        foreach (KidsLearning::slugs() as $slug) {
            $p = KidsLearning::load($slug);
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
            $this->assertSame(($p['random'] ?? false) ? 2 : 0, substr_count($html, 'data-ln-new'), $slug.': "New sheet" on the maths pages only');
            // ads only after the tool and its controls (D379, D433)
            $this->assertFalse(strpos(substr($html, $bench, $after - $bench), 'class="tl-ad'), $slug.': no ad inside the bench');
            $this->assertGreaterThan($after, strpos($html, 'class="tl-ad'), $slug);
            // CSP: no inline handlers or styles that run code; the only script in the tool is the JSON data block
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|input|load)=/i', $html, $slug);
            $tool = substr($html, strpos($html, 'data-tool="learn-sheet"'), $after - strpos($html, 'data-tool="learn-sheet"'));
            $this->assertSame(1, substr_count($tool, '<script'), $slug);
            $this->assertSame(1, substr_count($tool, '<script type="application/json" data-ln-data>'), $slug);
        }
    }

    /** Names and headings typed on a form stay in the browser: no form, no field with a name, no POST, no network call. */
    public function test_nothing_typed_is_sent_to_the_server(): void
    {
        foreach (array_keys(KidsLearning::FORMS) as $slug) {
            $html = $this->get('/'.$slug.'/')->getContent();
            $tool = substr($html, strpos($html, 'data-tool="learn-sheet"'), strpos($html, 'class="tl-after') - strpos($html, 'data-tool="learn-sheet"'));
            $this->assertStringNotContainsString('<form', $tool, $slug);
            $this->assertDoesNotMatchRegularExpression('/<textarea[^>]*\sname=/', $tool, $slug.': a text box has no name, so it could not be posted');
            $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="text"[^>]*\sname=/', $tool, $slug);
            $this->post('/'.$slug.'/', ['names' => 'A Child'])->assertStatus(405);
        }
        foreach (['learn-page.js', 'learn-forms.js', 'learn-sheets.js', 'learn-math.js'] as $file) {
            $script = (string) file_get_contents(resource_path('js/tools/'.$file));
            $this->assertDoesNotMatchRegularExpression('/\b(fetch|XMLHttpRequest|sendBeacon|WebSocket)\b/', $script, $file.' never calls the network');
            $this->assertStringNotContainsString('innerHTML', $script, $file.': typed words are put on the sheet as text');
        }
    }

    public function test_the_pages_are_in_the_sitemap_and_their_addresses_are_reserved(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (KidsLearning::slugs() as $slug) {
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug);
            $this->assertContains($slug, KidsLearning::reservedSlugs());
        }
        // a piece can never take one of these addresses
        foreach (['addition-worksheets', 'tables-2-to-20', 'report-card-remarks'] as $slug) {
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
    }

    /** The catalogue for the children's landing page: every entry complete, and every address answers. */
    public function test_the_catalogue_lists_every_page_and_each_resolves(): void
    {
        $pages = KidsLearning::pages();
        $this->assertCount(24, $pages);
        $this->assertSame(KidsLearning::slugs(), array_column($pages, 'slug'));
        foreach ($pages as $page) {
            foreach (['slug', 'url', 'title', 'blurb', 'group', 'family', 'ages', 'country', 'thumb', 'svg'] as $key) {
                $this->assertNotEmpty($page[$key], $page['slug'].': '.$key);
            }
            $this->assertSame(url('/'.$page['slug']).'/', $page['url']);
            $this->assertContains($page['group'], KidsLearning::GROUPS);
            $this->assertLessThanOrEqual(30, mb_strlen($page['title']), $page['slug']);
            $this->assertLessThanOrEqual(110, mb_strlen($page['blurb']), $page['slug']);
            $this->assertStringStartsWith('<svg viewBox="0 0 100 100"', $page['svg']);
            $this->assertStringNotContainsString('<script', $page['svg']);
            $this->get(parse_url($page['url'], PHP_URL_PATH))->assertOk();
        }
        foreach (['us', 'in', 'both'] as $country) {
            $this->assertContains($country, array_column($pages, 'country'));
        }
    }

    /** D432: no paragraph is used on two pages. */
    public function test_no_paragraph_is_shared_between_pages(): void
    {
        $seen = [];
        foreach (KidsLearning::slugs() as $slug) {
            $p = KidsLearning::load($slug);
            $texts = [$p['title'], $p['description'], $p['lead'], $p['blurb'], $p['insideLead'], ...$p['steps'],
                ...array_column($p['guide'], 1), ...array_column($p['faq'], 1), ...array_column($p['faq'], 0), ...array_column($p['inside'], 1),
                ...array_column($p['topics'] ?? [], 'text')];
            foreach ($texts as $text) {
                $key = mb_strtolower(trim($text));
                $this->assertArrayNotHasKey($key, $seen, $slug.' repeats a paragraph of '.($seen[$key] ?? '').': '.$text);
                $seen[$key] = $slug;
            }
        }
        $this->assertGreaterThan(500, count($seen));
    }

    public function test_no_brand_name_and_no_legal_or_medical_claim_is_on_a_page(): void
    {
        foreach (KidsLearning::slugs() as $slug) {
            $words = json_encode(KidsLearning::load($slug), JSON_UNESCAPED_UNICODE);
            foreach (self::FORBIDDEN as $word) {
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($word, '/').'\b/i', $words, $slug.': '.$word);
            }
            foreach (self::CLAIMS as $claim) {
                $this->assertStringNotContainsStringIgnoringCase($claim, $words, $slug.': '.$claim);
            }
            $this->assertDoesNotMatchRegularExpression('/\d+ ?%|\bper ?cent\b/i', $words, $slug.': no statistics');
            $this->assertStringNotContainsString('—', $words, $slug);
        }
        // the childcare forms say that local rules and the center's own requirements come first
        foreach (['daycare-daily-report-template', 'daycare-sign-in-sheet'] as $slug) {
            $guide = implode(' ', array_column(KidsLearning::load($slug)['guide'], 1));
            $this->assertMatchesRegularExpression('/(local rules|differ from place to place|where you are)/', $guide, $slug);
            $this->assertMatchesRegularExpression('/(own policy|own requirements)/', $guide, $slug);
        }
    }

    /** The remarks bank: general sentences with a blank for the name, never a pronoun, never the same one twice. */
    public function test_the_report_card_remarks_are_general_and_have_a_blank_for_the_name(): void
    {
        $p = KidsLearning::load('report-card-remarks');
        $bank = $p['script']['bank'];
        $this->assertCount(14, $bank);
        $this->assertSame(['Nursery to UKG', 'Class 1 to 5'], array_values(array_unique(array_column($bank, 'band'))));
        $all = [];
        foreach ($bank as $g) {
            $this->assertGreaterThanOrEqual(10, count($g['list']), $g['band'].' '.$g['area']);
            foreach ($g['list'] as $s) {
                $this->assertStringStartsWith('____ ', $s, $s);
                $this->assertSame(1, substr_count($s, '____'), $s);
                $this->assertDoesNotMatchRegularExpression('/\b(he|she|his|her|him)\b/i', $s, $s);
                $this->assertStringEndsWith('.', $s);
                $this->assertLessThanOrEqual(110, strlen($s), $s);
                $this->assertDoesNotMatchRegularExpression('/\b(lazy|stupid|bad|worst|poor|weak|naughty|brilliant|genius|best in)\b/i', $s, 'a label, not a description: '.$s);
                $all[] = $s;
            }
        }
        $this->assertGreaterThanOrEqual(145, count($all));
        $this->assertLessThanOrEqual(160, count($all));
        $this->assertSame(count($all), count(array_unique($all)));
        // the band and area choices on the page are the bank's own
        $controls = array_column($p['sections'][0][1], null, 'k');
        $this->assertSame(array_values(array_unique(array_column($bank, 'band'))), array_keys($controls['bands']['options']));
        $this->assertSame(array_values(array_unique(array_column($bank, 'area'))), array_keys($controls['areas']['options']));
        // the remarks are on the page as text, and the page tells teachers to adapt them
        $html = $this->get('/report-card-remarks/')->getContent();
        $this->assertStringContainsString(e('____ reads fluently and with understanding.'), $html);
        $this->assertSame(14, substr_count($html, '<h3>Nursery to UKG: ') + substr_count($html, '<h3>Class 1 to 5: '));
        $this->assertStringContainsString('not finished remarks', $html);
        $this->assertStringContainsString('adapt', $p['faq'][1][1]);
    }

    public function test_the_worksheet_rules_hold(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed');
        }
        $p = new Process([$node, base_path('tests/js/learn.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getErrorOutput());
    }
}
