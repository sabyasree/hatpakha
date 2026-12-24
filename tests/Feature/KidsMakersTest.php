<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ActivityPacks;
use App\Support\ChartMakers;
use App\Support\Printables;
use App\Support\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The printable makers for parents and teachers (App\Support\ChartMakers): reward, potty, routine, chore and behavior
 * charts, a weekly planner, a study time table, a certificate maker, a first-day-of-school sign, name tags, classroom
 * labels, school book labels and bookmarks. Each has its own root address, its own words, a tool whose fields cannot be
 * posted, and ads only after the tool. The rules the sheets are drawn with are checked in tests/js/chart.check.mjs,
 * which this test runs on every page's ready lists.
 */
class KidsMakersTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['reward-chart-printable', 'potty-training-chart-printable', 'daily-routine-chart-for-kids', 'chore-chart-printable',
        'behavior-chart-printable', 'weekly-planner-for-kids', 'study-timetable-printable', 'certificate-maker-for-kids', 'first-day-of-school-sign',
        'name-tags-printable', 'classroom-labels-printable', 'book-labels-for-school', 'bookmark-maker-printable'];

    private const KINDS = ['reward', 'potty', 'routine', 'chore', 'behavior', 'planner', 'timetable', 'certificate', 'sign', 'nametags', 'labels', 'booklabels', 'bookmarks'];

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

    public function test_the_pages_are_the_ones_planned_and_the_catalogue_names_each(): void
    {
        $this->assertSame(self::SLUGS, ChartMakers::slugs());
        $this->assertSame(self::KINDS, array_column(ChartMakers::PAGES, 'kind'));
        $pages = ChartMakers::pages();
        $this->assertCount(13, $pages);
        foreach ($pages as $p) {
            foreach (['slug', 'url', 'title', 'blurb', 'group', 'ages', 'country', 'thumb', 'svg', 'kind'] as $key) {
                $this->assertNotEmpty($p[$key], $p['slug'].' '.$key);
            }
            $this->assertSame(url('/'.$p['slug']).'/', $p['url']);
            $this->assertContains($p['country'], ['us', 'in', 'both'], $p['slug']);
            $this->assertContains($p['group'], [ChartMakers::CHARTS, ChartMakers::NAMED], $p['slug']);
            $this->assertMatchesRegularExpression('/^\d+-\d+$/', $p['ages'], $p['slug']);
            $this->assertLessThanOrEqual(100, strlen($p['blurb']), $p['slug']);
            $this->assertStringStartsWith('<svg viewBox="0 0 40 30"', $p['svg']);
            $this->assertMatchesRegularExpression('/^<svg [^<>]*><path d="[MmLlHhVvZzAa0-9 .,-]+"\/><\/svg>$/', $p['svg'], $p['slug'].': line art only');
            // every entry of the catalogue opens
            $this->get(parse_url($p['url'], PHP_URL_PATH))->assertOk();
        }
        $this->assertSame(13, count(array_unique(array_column($pages, 'title'))));
        $this->assertSame(13, count(array_unique(array_column($pages, 'blurb'))));
    }

    public function test_each_page_opens_with_the_slash_and_redirects_without(): void
    {
        $titles = [];
        $heads = [];
        $descriptions = [];
        foreach (self::SLUGS as $slug) {
            $p = ChartMakers::load($slug);
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertStatus(301)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('content="en_US"', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($p['seoTitle'])).'</title>', $html, $slug);
            $this->assertStringContainsString('<meta name="description" content="'.e($p['description']).'"', $html, $slug);
            $this->assertLessThanOrEqual(60, mb_strlen($p['seoTitle']), $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug.' '.mb_strlen($p['description']));
            $this->assertGreaterThanOrEqual(110, mb_strlen($p['description']), $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1 class="tl-h1">'.preg_quote(e($p['h1']), '/').'</', $html, $slug);
            $this->assertStringContainsString('data-tool="chart" data-chart="'.$p['kind'].'" lang="en"', $html, $slug);
            $this->assertSame(1, substr_count($html, 'class="tl-print"'), $slug);
            $titles[] = $p['seoTitle'];
            $heads[] = $p['h1'];
            $descriptions[] = $p['description'];
            // structured data comes from App\Seo\JsonLd: the app, the trail and the questions, word for word
            foreach (['"@type":"WebApplication"', '"@type":"FAQPage"', '"@type":"BreadcrumbList"'] as $type) {
                $this->assertStringContainsString($type, $html, $slug.' '.$type);
            }
            $this->assertGreaterThanOrEqual(5, count($p['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($p['faq']), $slug);
            foreach ($p['faq'] as [$q, $a]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
                $this->assertGreaterThan(80, strlen($a), $slug.': '.$q);
            }
            // a real guide for parents and teachers, the steps, and the breadcrumb on the page
            $this->assertGreaterThanOrEqual(3, count($p['guide']), $slug);
            foreach ($p['guide'] as [$h, $text]) {
                $this->assertStringContainsString('<h3>'.e($h).'</h3>', $html, $slug);
                $this->assertGreaterThan(200, strlen($text), $slug.': '.$h);
            }
            $this->assertCount(3, $p['steps'], $slug);
            $this->assertStringContainsString('aria-current="page" title="'.e($p['title']).'"', $html, $slug);
            // links to related pages: each one is a page of the site that opens
            $this->assertStringContainsString('href="'.url('/free-printables').'/"', $html, $slug);
            $this->assertCount(3, $p['with'], $slug);
            $this->assertCount(4, $p['more'], $slug);
            foreach ([...array_column($p['with'], 0), ...$p['more'], $p['next']] as $to) {
                $this->assertNotSame($slug, $to, $slug.' links to itself');
                // D482: a printable is linked at its indexed address (the calendar: this year's page)
                $this->assertStringContainsString('href="'.(isset(\App\Support\Printables::LIST[$to]) ? \App\Support\Printables::link($to) : url('/'.$to).'/').'"', $html, $slug.' → '.$to);
            }
            foreach ([...$p['more'], $p['next']] as $to) {
                $this->assertContains($to, self::SLUGS, $slug.' → '.$to);
            }
        }
        $this->assertSame(13, count(array_unique($titles)));
        $this->assertSame(13, count(array_unique($heads)));
        $this->assertSame(13, count(array_unique($descriptions)));
        // the "goes well with" pages outside this set are real pages too
        $others = [];
        foreach (self::SLUGS as $slug) {
            $others = [...$others, ...array_diff(array_column(ChartMakers::load($slug)['with'], 0), self::SLUGS)];
        }
        foreach (array_unique($others) as $to) {
            $this->get('/'.$to.'/')->assertOk();
        }
    }

    public function test_titles_say_what_people_search_for(): void
    {
        $starts = [
            'reward-chart-printable' => 'Reward Chart Printable', 'potty-training-chart-printable' => 'Potty Training Chart', 'daily-routine-chart-for-kids' => 'Daily Routine Chart for Kids',
            'chore-chart-printable' => 'Chore Chart Printable', 'behavior-chart-printable' => 'Behavior Chart Printable', 'weekly-planner-for-kids' => 'Weekly Planner for Kids',
            'study-timetable-printable' => 'Study Time Table for Students', 'certificate-maker-for-kids' => 'Certificate Maker for Kids', 'first-day-of-school-sign' => 'First Day of School Sign',
            'name-tags-printable' => 'Name Tags Printable', 'classroom-labels-printable' => 'Classroom Labels', 'book-labels-for-school' => 'Book Labels for School', 'bookmark-maker-printable' => 'Bookmark Maker',
        ];
        foreach ($starts as $slug => $start) {
            $p = ChartMakers::load($slug);
            $this->assertStringStartsWith($start, $p['seoTitle'], $slug);
            $this->assertStringStartsWith($start, $p['h1'], $slug);
            $this->assertStringContainsStringIgnoringCase('free', $p['seoTitle'].' '.$p['description'], $slug);
            $this->assertStringContainsStringIgnoringCase('print', $p['seoTitle'].' '.$p['description'], $slug);
        }
        // the reward chart names the charts people ask for; the sign is customizable and has a last day; the book label says where it is from
        $reward = $this->get('/reward-chart-printable/')->getContent();
        foreach (['Star chart', 'Sticker chart', 'Weekly reward chart', 'Reading reward chart', 'Classroom reward chart', 'toddler'] as $words) {
            $this->assertStringContainsStringIgnoringCase($words, $reward);
        }
        $sign = $this->get('/first-day-of-school-sign/')->getContent();
        foreach (['Customizable', 'last day of school sign', 'Senior Year', 'High School', 'Middle School', 'Kindergarten', '12th Grade', 'UKG', 'Class 12', 'School year'] as $words) {
            $this->assertStringContainsStringIgnoringCase($words, $sign);
        }
        $this->assertDoesNotMatchRegularExpression('/\b20[2-4]\d\b/', strip_tags(preg_replace('/<(script|style|header|footer|nav)\b.*?<\/\1>/s', '', substr($sign, strpos($sign, 'data-tool="chart"'), strpos($sign, 'id="more"') - strpos($sign, 'data-tool="chart"')))), 'the sign page never names a year: the adult types it');
        $book = $this->get('/book-labels-for-school/')->getContent();
        foreach (['India', 'roll number', 'Section'] as $words) {
            $this->assertStringContainsStringIgnoringCase($words, $book);
        }
        $potty = ChartMakers::fields(ChartMakers::load('potty-training-chart-printable'));
        $this->assertSame(['steps', 'path', 'tries'], array_keys($potty['layout']['options']));
        // India pages say "print or save as PDF", never "download"
        foreach (['study-timetable-printable', 'book-labels-for-school'] as $slug) {
            $p = ChartMakers::load($slug);
            $this->assertStringContainsStringIgnoringCase('save as PDF', $p['description'], $slug);
            $this->assertSame('in', $p['country']);
            $this->assertStringContainsString('name="ch-paper" value="a4"  checked', preg_replace('/\s+checked/', '  checked', $this->get('/'.$slug.'/')->getContent()), $slug.' opens on A4');
        }
        foreach (self::SLUGS as $slug) {
            $this->assertStringNotContainsStringIgnoringCase('download', json_encode(ChartMakers::load($slug)), $slug.': nothing is downloaded; the browser prints or saves a PDF');
        }
    }

    public function test_the_controls_come_before_the_first_ad_and_nothing_can_be_posted(): void
    {
        foreach (self::SLUGS as $slug) {
            $p = ChartMakers::load($slug);
            $html = $this->get('/'.$slug.'/')->getContent();
            $start = strpos($html, 'data-tool="chart"');
            $bench = strpos($html, 'data-tl-bench');
            $after = strpos($html, 'class="tl-after');
            $this->assertNotFalse($after, $slug);
            $tool = substr($html, $start, $after - $start);
            foreach (ChartMakers::fields($p) as $id => $f) {
                $this->assertContains($f['type'], ['text', 'list', 'choice', 'select', 'switch', 'borders'], $slug.' '.$id);
                $mark = in_array($f['type'], ['choice', 'borders'], true) ? 'name="ch-'.$id.'"' : 'data-chart-field="'.$id.'"';
                $this->assertStringContainsString($mark, $tool, $slug.': '.$id.' is in the tool, before the reading part');
                $this->assertNotEmpty($f['label'], $slug.' '.$id);
            }
            foreach (['name="ch-paper" value="letter"', 'name="ch-paper" value="a4"', 'name="ch-accent" value="black"', 'name="ch-accent" value="red"', 'data-chart-print', 'data-chart-clear', 'data-chart-preview', 'data-chart-warn'] as $c) {
                $this->assertStringContainsString($c, $tool, $slug.' '.$c);
            }
            // ads only after the tool and its controls (D379, D433)
            $this->assertFalse(strpos(substr($html, $bench, $after - $bench), 'class="tl-ad'), $slug.': no ad inside the bench');
            $this->assertGreaterThan($after, strpos($html, 'class="tl-ad'), $slug);
            // CSP: no inline handlers; the only script in the tool is the JSON block of the page's own starting values
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|input|load|error)=/i', $html, $slug);
            $this->assertSame(1, substr_count($tool, '<script'), $slug);
            $this->assertSame(1, substr_count($tool, '<script type="application/json" data-chart-data>'), $slug);
            // typed names stay in the browser: no form, no field a form could post, no address that takes a POST
            $this->assertStringNotContainsString('<form', $tool, $slug);
            $this->assertDoesNotMatchRegularExpression('/<(textarea|select)[^>]*\sname=/', $tool, $slug);
            $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="text"[^>]*\sname=/', $tool, $slug);
            $this->post('/'.$slug.'/', ['name' => 'Maya'])->assertStatus(405);
            // the page says where the typed words are kept
            $this->assertStringContainsString(e($p['privacy']), $tool, $slug);
            $this->assertMatchesRegularExpression('/this (device|browser)|your (own )?browser/i', $p['privacy'], $slug);
            // the JSON block: the kind and each field's starting value, nothing else
            $this->assertSame(1, preg_match('/<script type="application\/json" data-chart-data>(.*?)<\/script>/s', $tool, $m));
            $data = json_decode($m[1], true);
            $this->assertSame(['slug', 'kind', 'print', 'noun', 'fields'], array_keys($data), $slug);
            $this->assertSame($p['kind'], $data['kind']);
            $this->assertSame([...array_keys(ChartMakers::fields($p)), 'paper', 'accent'], array_keys($data['fields']), $slug);
            $this->assertSame('', $data['fields']['name'] ?? $data['fields']['names'] ?? $data['fields']['words'] ?? '', $slug.': no invented name on a first visit (D433)');
        }
    }

    public function test_the_scripts_never_call_the_network_and_write_text_nodes_only(): void
    {
        foreach (['chart-page.js', 'chart-sheets.js', 'chart-rules.js'] as $file) {
            $script = (string) file_get_contents(resource_path('js/tools/'.$file));
            $this->assertDoesNotMatchRegularExpression('/\b(fetch|XMLHttpRequest|sendBeacon|WebSocket|EventSource)\b/', $script, $file.' never calls the network');
            $this->assertDoesNotMatchRegularExpression('/innerHTML|outerHTML|insertAdjacentHTML|document\.write|\beval\(|new Function/', $script, $file.' puts typed words on the sheet as text only');
        }
        // what is typed is kept only through the shared store, which fails quietly in a private window
        $page = (string) file_get_contents(resource_path('js/tools/chart-page.js'));
        $this->assertStringNotContainsString('localStorage', preg_replace('#^//.*$#m', '', $page));
        $this->assertStringContainsString('h.store.set(KEY', $page);
        $tools = (string) file_get_contents(resource_path('js/tools.js'));
        $this->assertMatchesRegularExpression('/set: \(k, v\) => \{ try \{ localStorage\.setItem/', $tools);
        $this->assertStringContainsString("chart: () => import('./tools/chart-page.js')", $tools);
    }

    public function test_the_pages_are_in_the_sitemap_once_and_a_piece_cannot_take_their_address(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $taken = [...Printables::reservedSlugs(), ...ActivityPacks::reservedSlugs(), ...Tools::reservedSlugs()];
        foreach (self::SLUGS as $slug) {
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug.' in the sitemap, once');
            $this->assertContains($slug, ChartMakers::reservedSlugs());
            $this->assertNotContains($slug, $taken, $slug.' is not another tool\'s address');
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
    }

    /** D432: no page is a copy of another: no title, line, paragraph, question or full sentence is shared between them. */
    public function test_no_paragraph_is_shared_between_the_pages(): void
    {
        $seen = [];
        $sentences = [];
        foreach (self::SLUGS as $slug) {
            $p = ChartMakers::load($slug);
            $texts = [$p['seoTitle'], $p['description'], $p['h1'], $p['h1More'], $p['lead'], $p['guideTitle'], $p['privacy'], $p['blurb'],
                ...$p['steps'], ...array_merge(...$p['guide']), ...array_merge(...$p['faq']), ...array_column($p['with'], 2)];
            foreach ($texts as $t) {
                $key = mb_strtolower(trim($t));
                $this->assertArrayNotHasKey($key, $seen, $slug.' repeats '.($seen[$key] ?? '').': '.$t);
                $seen[$key] = $slug;
            }
            $body = implode(' ', [$p['lead'], ...$p['steps'], ...array_column($p['guide'], 1), ...array_column($p['faq'], 1)]);
            foreach (array_unique(preg_split('/(?<=[.!?])\s+/', $body)) as $s) {
                if (mb_strlen($s) < 40) {
                    continue;
                }
                $this->assertArrayNotHasKey($s, $sentences, $slug.' and '.($sentences[$s] ?? '').' share: '.$s);
                $sentences[$s] = $slug;
            }
        }
    }

    public function test_the_data_files_have_what_a_page_needs_and_no_forbidden_names(): void
    {
        $forbidden = '/\b(disney|pixar|marvel|pokemon|pokémon|minecraft|spider-?man|batman|superman|barbie|lego|frozen|elsa|mickey|peppa|bluey|paw patrol|cocomelon|harry potter|hello kitty|sesame|roblox|fortnite|mario|sonic|avery|crayola|pinterest|canva|teachers pay teachers|studies show|research shows|experts say|scientifically|proven|percent of|according to)\b/i';
        foreach (self::SLUGS as $slug) {
            $this->assertFileExists(resource_path('chart/'.$slug.'.php'));
            $p = ChartMakers::load($slug);
            foreach (['seoTitle', 'description', 'h1', 'h1More', 'lead', 'preview', 'print', 'privacy', 'next', 'sections', 'steps', 'guideTitle', 'guide', 'with', 'faq', 'more'] as $key) {
                $this->assertNotEmpty($p[$key] ?? null, $slug.' has no '.$key);
            }
            foreach ($p['sections'] as $sec) {
                $this->assertNotEmpty($sec['title'], $slug);
                $this->assertNotEmpty($sec['fields'], $slug);
                foreach ($sec['fields'] as $f) {
                    $this->assertContains($f['type'], ['text', 'list', 'choice', 'select', 'switch', 'borders', 'presets'], $slug);
                    if ($f['type'] === 'choice') {
                        $this->assertLessThanOrEqual(4, count($f['options']), $slug.' '.$f['id'].': a segmented choice has at most four options');
                        $this->assertArrayHasKey($f['value'], $f['options'], $slug.' '.$f['id']);
                    }
                    if ($f['type'] === 'presets') {
                        $this->assertGreaterThanOrEqual(2, count($f['items']), $slug);
                    }
                }
            }
            $all = json_encode($p, JSON_UNESCAPED_UNICODE);
            $this->assertDoesNotMatchRegularExpression($forbidden, $all, $slug.': no brand, character or research claim');
            $this->assertDoesNotMatchRegularExpression('/\b(colour|grey|centre|favourite|practise|organis|labell|behaviour|millimetre|neighbour|honour)\w*/i', $all, $slug.': US spelling');
            $this->assertDoesNotMatchRegularExpression('/[\[\{]\s*(name|todo|tbd|xxx)\s*[\]\}]|lorem ipsum/i', $all, $slug.': no placeholder');
            if (isset($p['table'])) {
                foreach ($p['table']['rows'] as $row) {
                    $this->assertCount(count($p['table']['head']), $row, $slug.' table');
                }
            }
        }
        // the potty chart gives no medical advice and says so
        $potty = json_encode(ChartMakers::load('potty-training-chart-printable'));
        $this->assertDoesNotMatchRegularExpression('/\b(constipat|regress|diagnos|disorder|symptom|treat(ment)?s?\b|months old|by age)\b/i', $potty);
        $this->assertStringContainsString('doctor', $potty);
    }

    public function test_the_rules_the_sheets_are_drawn_with_hold_for_every_ready_list(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $pages = [];
        foreach (self::SLUGS as $slug) {
            $p = ChartMakers::load($slug);
            $presets = [];
            foreach ($p['sections'] as $sec) {
                foreach ($sec['fields'] as $f) {
                    if ($f['type'] === 'presets') {
                        $presets[] = ['items' => $f['items']];
                    }
                }
            }
            $pages[] = ['slug' => $slug, 'kind' => $p['kind'], 'fields' => ChartMakers::fields($p), 'presets' => $presets];
        }
        $file = tempnam(sys_get_temp_dir(), 'chart');
        file_put_contents($file, json_encode($pages));
        $run = new Process([$node, base_path('tests/js/chart.check.mjs'), $file], base_path());
        $run->run();
        @unlink($file);
        $this->assertSame('ok', trim($run->getOutput()), $run->getOutput().$run->getErrorOutput());
    }

    /**
     * Print quality (2026-12-22): every sheet of the children's pages is one page on Letter and on A4, upright or
     * sideways, also in a browser that ignores @page; long typed words are made to fit; nothing with a meaning is a
     * background. The rules are text in the stylesheets and page scripts: tests/js/sheet-fit.check.mjs reads them.
     */
    public function test_the_print_rules_of_the_childrens_sheets_are_in_place(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $run = new Process([$node, base_path('tests/js/sheet-fit.check.mjs')], base_path());
        $run->run();
        $this->assertSame('ok', trim($run->getOutput()), $run->getOutput().$run->getErrorOutput());
    }
}
