<?php

namespace Tests\Feature;

use App\Support\LandUnits;
use App\Support\ToolLandings;
use App\Support\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * D455: the pages under a tool (an invitation card per occasion, a pair of land units, an exam's grade calculator):
 * each has its own address, title, words and questions, opens the tool with its choice made, and says no number
 * the tool itself would not give.
 */
class ToolLandingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-21 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<int, array{0: string, 1: string, 2: array}> [tool, page, variant fields] */
    private function pages(): array
    {
        $all = [];
        foreach (ToolLandings::families() as $tool => $family) {
            foreach ($family['pages'] as $page => $v) {
                $all[] = [$tool, $page, $v];
            }
        }

        return $all;
    }

    public function test_the_three_tools_have_their_pages(): void
    {
        $this->assertSame(['bangla-invitation-card', 'land-measurement-converter', 'gpa-calculator'], array_keys(ToolLandings::families()));
        $this->assertCount(9, ToolLandings::pages('bangla-invitation-card'));
        $this->assertGreaterThanOrEqual(12, count(ToolLandings::pages('land-measurement-converter')));
        $this->assertSame(['ssc', 'hsc', 'cgpa'], array_keys(ToolLandings::pages('gpa-calculator')));
        foreach ($this->pages() as [$tool, $page, $v]) {
            $this->assertArrayHasKey($tool, Tools::LIST);
            $this->assertMatchesRegularExpression('/^[a-z]+(-[a-z]+)*$/', $page, 'a page address is plain English letters');
            foreach (['title', 'description', 'h1', 'lead', 'crumb', 'body', 'faq', 'preset'] as $key) {
                $this->assertNotEmpty($v[$key] ?? null, "$tool/$page: $key");
            }
            $this->assertMatchesRegularExpression('/[A-Za-z]{4}/', $v['title'], "$tool/$page: the title also carries the words typed in English letters");
            $this->assertLessThanOrEqual(155, mb_strlen($v['description']), "$tool/$page: the description is shown whole (App\\Seo\\Seo cuts at 155)");
            $this->assertLessThanOrEqual(80, mb_strlen($v['title']), "$tool/$page");
            $this->assertGreaterThanOrEqual(2, count($v['body']), "$tool/$page");
            $this->assertGreaterThanOrEqual(3, count($v['faq']), "$tool/$page");
            $this->assertLessThanOrEqual(5, count($v['faq']), "$tool/$page");
            $this->assertDoesNotMatchRegularExpression('/[\[\]{}$<>]/u', json_encode([$v['title'], $v['description'], $v['h1'], $v['lead'], array_merge(...array_column($v['body'], 1)), array_merge(...$v['faq'])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) === false ? '' : implode(' ', [$v['title'], $v['description'], $v['h1'], $v['lead'], ...array_merge(...$v['faq'])]), "$tool/$page: no placeholder or markup");
        }
    }

    public function test_every_page_answers_with_its_own_title_words_and_questions(): void
    {
        $titles = [];
        $h1s = [];
        $sitemap = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach ($this->pages() as [$tool, $page, $v]) {
            $path = '/'.$tool.'/'.$page.'/';
            $address = url('/'.$tool.'/'.$page).'/';
            $html = $this->get($path)->assertOk()->getContent();
            $at = $tool.'/'.$page;

            // its own address, with the closing slash, indexable
            $this->assertStringContainsString('<link rel="canonical" href="'.$address.'"', $html, $at);
            $this->assertStringNotContainsString('noindex', $html, $at);
            $this->assertStringContainsString('<loc>'.$address.'</loc>', $sitemap, $at);

            // its own title and heading
            $this->assertSame(1, preg_match('/<title>(.*?)<\/title>/su', $html, $m), $at);
            $this->assertStringContainsString(e($v['title']), $m[1], $at);
            $titles[$at] = $m[1];
            $this->assertSame(1, substr_count($html, '<h1'), $at);
            $this->assertSame(1, preg_match('/<h1[^>]*>(.*?)<\/h1>/su', $html, $h), $at);
            $this->assertStringContainsString(e($v['h1']), $h[1], $at);
            $h1s[$at] = trim(strip_tags($h[1]));
            $this->assertStringContainsString(e($v['lead']), $html, $at);
            $this->assertStringContainsString('content="'.e($v['description']).'"', $html, $at);

            // its own text
            foreach ($v['body'] as [$head, $paras]) {
                $this->assertStringContainsString('<h2 class="tl-h2">'.e($head).'</h2>', $html, $at);
                foreach ($paras as $para) {
                    foreach ((array) $para as $line) {
                        $this->assertStringContainsString(e($line), $html, $at);
                    }
                }
            }

            // its questions, on the page and in the FAQPage data, word for word
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $at);
            foreach ($v['faq'] as [$q, $a]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $at.': '.$q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), $html, $at.': '.$q);
            }
            // the tool's own questions are not repeated under another address
            foreach (Tools::faq($tool) as [$q]) {
                if (! in_array($q, array_column($v['faq'], 0), true)) {
                    $this->assertStringNotContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $at.': '.$q);
                }
            }

            // where it sits: হাতপাখা → বাংলা টুলস → the tool → this page
            $this->assertStringContainsString('"name":'.json_encode($v['crumb'], JSON_UNESCAPED_UNICODE), $html, $at);
            $this->assertStringContainsString('"@type":"WebApplication"', $html, $at);

            // back to the tool, and on to four of its other pages (or all of them, when there are fewer)
            $this->assertStringContainsString('<a href="'.url('/'.$tool).'/">'.e(Tools::LIST[$tool]['name']).'</a>', $html, $at);
            $links = ToolLandings::links($tool, $page);
            $this->assertCount(min(4, count(ToolLandings::pages($tool)) - 1), $links, $at);
            foreach ($links as [$name, $url]) {
                $this->assertNotSame($address, $url, $at);
                $this->assertStringContainsString('<a href="'.$url.'">'.e($name).'</a>', $html, $at);
            }
        }
        $this->assertSame(count($titles), count(array_unique($titles)), 'no two pages share a title');
        $this->assertSame(count($h1s), count(array_unique($h1s)), 'no two pages share a heading');
        $this->assertSame(count($titles), count(array_unique(array_column(array_column($this->pages(), 2), 'description'))), 'no two pages share a description');

        // and none takes the title or heading of its tool's own page
        foreach (array_keys(ToolLandings::families()) as $tool) {
            $html = $this->get('/'.$tool.'/')->assertOk()->getContent();
            preg_match('/<title>(.*?)<\/title>/su', $html, $m);
            $this->assertNotContains($m[1], $titles, $tool);
        }
    }

    public function test_the_tools_own_page_lists_its_pages_and_keeps_its_own_words(): void
    {
        foreach (ToolLandings::families() as $tool => $family) {
            $html = $this->get('/'.$tool.'/')->assertOk()->getContent();
            $this->assertStringContainsString('এই টুলের পাতাগুলো', $html, $tool);
            foreach ($family['pages'] as $page => $v) {
                $this->assertStringContainsString('<a href="'.url('/'.$tool.'/'.$page).'/">'.e($v['crumb']).'</a>', $html, $tool.'/'.$page);
            }
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$tool).'/"', $html, $tool);
            foreach (Tools::faq($tool) as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $tool);
            }
        }
        // a tool without such pages has no list
        $this->assertStringNotContainsString('এই টুলের পাতাগুলো', $this->get('/bangla-word-counter/')->assertOk()->getContent());
    }

    public function test_an_unknown_page_under_a_tool_is_not_found(): void
    {
        foreach (['/gpa-calculator/jsc/', '/land-measurement-converter/katha-to-kani/', '/bangla-invitation-card/onno/', '/bangla-word-counter/ssc/'] as $path) {
            $this->get($path)->assertNotFound();
        }
        // without the closing slash it goes to the address with it (docs/SEO.md)
        $this->get('/gpa-calculator/ssc')->assertRedirect(url('/gpa-calculator/ssc').'/');
    }

    public function test_an_invitation_page_opens_with_its_occasion_chosen(): void
    {
        $js = file_get_contents(resource_path('js/tools/invitation.js'));
        // the tool's occasions and their headings, read from the tool itself
        preg_match_all("/^    (\w+): \{\s*label: '([^']+)', heading: '([^']+)'/mu", $js, $m, PREG_SET_ORDER);
        $occasions = [];
        foreach ($m as [, $key, $label, $heading]) {
            $occasions[$key] = [$label, $heading];
        }
        $this->assertArrayHasKey('biye', $occasions);
        $this->assertArrayHasKey('onno', $occasions);

        $seen = [];
        foreach (ToolLandings::pages('bangla-invitation-card') as $page => $v) {
            $key = $v['preset']['occasion'];
            $this->assertArrayHasKey($key, $occasions, $page.': an occasion the tool has');
            $seen[] = $key;
            [$label, $heading] = $occasions[$key];
            $html = $this->get('/bangla-invitation-card/'.$page.'/')->assertOk()->getContent();
            $this->assertStringContainsString('data-inv-preset="'.$key.'"', $html, $page);
            $this->assertSame(1, preg_match_all('/<option value="(\w+)" data-inv-occasion="\w+"\s+selected/u', $html, $sel), $page);
            $this->assertSame($key, $sel[1][0], $page);
            // the heading the page promises is the one the tool puts on the card
            $this->assertStringContainsString('“'.$heading.'”', $v['lead'], $page);
            $this->assertStringContainsString('“'.$label.'” বাছা থাকে', $v['body'][0][1][1], $page);
        }
        // every occasion but "অন্য অনুষ্ঠান" has one page
        sort($seen);
        $want = array_values(array_diff(array_keys($occasions), ['onno']));
        sort($want);
        $this->assertSame($want, $seen);

        // the tool's own page still opens on the first occasion, with no choice made for the reader
        $main = $this->get('/bangla-invitation-card/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-inv-preset', $main);
        $this->assertSame(1, preg_match('/<option value="biye" data-inv-occasion="biye"\s+selected/u', $main));
        $this->assertStringContainsString('|| root.dataset.invPreset', file_get_contents(resource_path('js/tools/invitation-page.js')));
    }

    public function test_a_grade_page_opens_on_its_own_kind(): void
    {
        $js = file_get_contents(resource_path('js/tools/gpa-page.js'));
        $this->assertStringContainsString('root.dataset.gpaPreset', $js);
        foreach (ToolLandings::pages('gpa-calculator') as $page => $v) {
            $mode = $v['preset']['mode'];
            $this->assertContains($mode, ['ssc', 'uni'], $page.': a kind the tool has');
            $html = $this->get('/gpa-calculator/'.$page.'/')->assertOk()->getContent();
            $this->assertStringContainsString('data-gpa-preset="'.$mode.'"', $html, $page);
            $this->assertSame(1, preg_match('/<input type="radio" name="gpa-mode" value="'.$mode.'"[^>]*checked/u', $html), $page);
            $other = $mode === 'ssc' ? 'uni' : 'ssc';
            $this->assertSame(1, preg_match('/<div data-gpa-panel="'.$other.'"\s+hidden/u', $html), $page);
            $this->assertSame(0, preg_match('/<div data-gpa-panel="'.$mode.'"\s+hidden/u', $html), $page);
        }
        $this->assertSame('uni', ToolLandings::pages('gpa-calculator')['cgpa']['preset']['mode']);
        $main = $this->get('/gpa-calculator/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-gpa-preset', $main);
        $this->assertSame(1, preg_match('/<input type="radio" name="gpa-mode" value="ssc"[^>]*checked/u', $main));

        // the grades said on these pages are the tool's own tables (resources/js/tools/gpa.js)
        $rules = file_get_contents(resource_path('js/tools/gpa.js'));
        $this->assertStringContainsString("[[80, 'A+', 5], [70, 'A', 4], [60, 'A-', 3.5], [50, 'B', 3], [40, 'C', 2], [33, 'D', 1], [0, 'F', 0]]", $rules);
        $this->assertStringContainsString("[[80, 'A+', 4], [75, 'A', 3.75], [70, 'A-', 3.5], [65, 'B+', 3.25], [60, 'B', 3], [55, 'B-', 2.75],", $rules);
        $this->assertStringContainsString("[50, 'C+', 2.5], [45, 'C', 2.25], [40, 'D', 2], [0, 'F', 0]]", $rules);
        $pages = ToolLandings::pages('gpa-calculator');
        foreach (['ssc', 'hsc'] as $page) {
            $this->assertStringContainsString('৮০ বা বেশি পেলে A+ (৫.০০), ৭০–৭৯ পেলে A (৪.০০), ৬০–৬৯ পেলে A- (৩.৫০), ৫০–৫৯ পেলে B (৩.০০), ৪০–৪৯ পেলে C (২.০০), ৩৩–৩৯ পেলে D (১.০০), আর ৩৩-এর কম পেলে F (০.০০)', $pages[$page]['body'][0][1][0]);
        }
        $this->assertStringContainsString('৮০ বা বেশি A+ (৪.০০), ৭৫ থেকে ৮০-এর কম A (৩.৭৫), ৭০ থেকে ৭৫-এর কম A- (৩.৫০), ৬৫ থেকে ৭০-এর কম B+ (৩.২৫), ৬০ থেকে ৬৫-এর কম B (৩.০০), ৫৫ থেকে ৬০-এর কম B- (২.৭৫), ৫০ থেকে ৫৫-এর কম C+ (২.৫০), ৪৫ থেকে ৫০-এর কম C (২.২৫), ৪০ থেকে ৪৫-এর কম D (২.০০), ৪০-এর কম F (০.০০)', $pages['cgpa']['body'][0][1][1]);
    }

    public function test_a_land_page_opens_with_its_two_units_and_says_only_the_tools_own_numbers(): void
    {
        $sqft = fn (string $k) => LandUnits::UNITS[$k][2];
        $five = ['shatak', 'katha', 'bigha', 'acre', 'sqft'];
        // what the tool takes each unit to be (App\Support\LandUnits, the list the page's script reads)
        $this->assertSame([435.6, 720, 14400, 43560, 1], array_map($sqft, $five));
        $toFloat = fn (string $s) => (float) str_replace(',', '', strtr($s, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9))));
        // a number as the tool's slip writes it (land.js fmt), worked out here a second time
        $bn = function (float $x): string {
            $s = rtrim(rtrim(number_format(round($x, 4), 4, '.', ''), '0'), '.');
            [$i, $f] = array_pad(explode('.', $s), 2, '');
            $g = strlen($i) > 3 ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($i, 0, -3)).','.substr($i, -3) : $i;

            return strtr($g.($f !== '' ? '.'.$f : ''), array_combine(range(0, 9), ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']));
        };
        $this->assertSame('১,২৩,৪৫৬.৫', $bn(123456.5));
        $this->assertSame('১,২৩,৪৫৬.৫', ToolLandings::num(123456.5));
        $this->assertSame('০.০৫', ToolLandings::num(0.05));
        $this->assertSame('৪৩,৫৬০', ToolLandings::num(43560));

        $pages = ToolLandings::pages('land-measurement-converter');
        $pairs = [];
        foreach ($pages as $page => $v) {
            ['from' => $from, 'to' => $to, 'samples' => $samples] = $v['pair'];
            $this->assertContains($from, $five, $page);
            $this->assertContains($to, $five, $page);
            $this->assertNotSame($from, $to, $page);
            $pairs[] = $from.'>'.$to;
            $this->assertSame($from, $v['preset']['from'], $page);
            $this->assertSame($to, $v['preset']['to'], $page);
            $this->assertGreaterThanOrEqual(3, count($samples), $page);
            $this->assertLessThanOrEqual(4, count($samples), $page);

            $html = $this->get('/land-measurement-converter/'.$page.'/')->assertOk()->getContent();
            // the converter opens with the two units asked for: marked for the script, and their boxes first
            $this->assertStringContainsString('data-land-from="'.$from.'" data-land-to="'.$to.'" data-land-value="'.$v['preset']['value'].'"', $html, $page);
            preg_match_all('/data-land-row="(\w+)"/', $html, $rows);
            $this->assertSame([$from, $to], array_slice($rows[1], 0, 2), $page);
            $this->assertCount(count(LandUnits::UNITS), $rows[1], $page.': every unit is still there, once');
            $this->assertCount(count(LandUnits::UNITS), array_unique($rows[1]), $page);
            // the amount it opens with is a whole side of the relation: ১ কাঠা, or ৭২০ বর্গফুট
            $this->assertEqualsWithDelta($sqft($from) / $sqft($to) < 0.01 ? $sqft($to) / $sqft($from) : 1, $v['preset']['value'], 1e-9, $page);

            // each worked line is what the tool's sizes give, and it is on the page
            $lines = $v['body'][1][1][0];
            $this->assertCount(count($samples), $lines, $page);
            foreach ($samples as $i => $amount) {
                $answer = $amount * $sqft($from) / $sqft($to);
                $exact = abs(round($answer, 4) - $answer) < 1e-9;
                $this->assertMatchesRegularExpression('/^'.preg_quote($bn($amount), '/').' \S+ = '.($exact ? '' : 'প্রায় ').preg_quote($bn($answer), '/').' \S+$/u', $lines[$i], $page);
                $this->assertStringContainsString('<li>'.e($lines[$i]).'</li>', $html, $page);
            }

            // every number written anywhere in the page's words is one the tool's sizes give
            $allowed = [1.0];
            foreach ($five as $x) {
                $allowed[] = (float) $sqft($x);
                foreach ($five as $y) {
                    $allowed[] = round($sqft($x) / $sqft($y), 4);
                }
            }
            foreach ($samples as $amount) {
                $allowed[] = (float) $amount;
                $allowed[] = round($amount * $sqft($from) / $sqft($to), 4);
            }
            $words = [$v['title'], $v['description'], $v['h1'], $v['lead'], $v['crumb']];
            array_walk_recursive($v['body'], function ($x) use (&$words) { $words[] = $x; });
            array_walk_recursive($v['faq'], function ($x) use (&$words) { $words[] = $x; });
            $found = 0;
            foreach ($words as $text) {
                $this->assertDoesNotMatchRegularExpression('/[0-9]/', $text, $page.': numbers are in Bengali digits');
                preg_match_all('/[০-৯][০-৯,]*(?:\.[০-৯]+)?/u', $text, $nums);
                foreach ($nums[0] as $num) {
                    $found++;
                    $value = $toFloat($num);
                    $ok = false;
                    foreach ($allowed as $a) {
                        $ok = $ok || abs($a - $value) < 1e-9;
                    }
                    $this->assertTrue($ok, "$page: $num in “{$text}” is not a number the tool gives");
                }
            }
            $this->assertGreaterThan(10, $found, $page);

            // the relation in the lead: ১ from = X to (or, for a small unit, Y from = ১ to)
            $one = $sqft($from) / $sqft($to);
            $say = fn (float $x) => (abs(round($x, 4) - $x) < 1e-9 ? '' : 'প্রায় ').$bn($x);
            $this->assertMatchesRegularExpression($one < 0.01
                ? '/^'.preg_quote($say(1 / $one), '/').' \S+ = ১ \S+। /u'
                : '/^১ \S+ = '.preg_quote($say($one), '/').' \S+। /u', $v['lead'], $page);
            // the basis is said as the tool says it
            if (in_array('katha', [$from, $to], true)) {
                $this->assertStringContainsString('কাঠা ধরা হয়েছে ৭২০ বর্গফুট, যেভাবে বাংলাদেশ আর পশ্চিমবঙ্গের কাগজপত্রে চলে', $v['lead'], $page);
            }
            if (in_array('bigha', [$from, $to], true)) {
                $this->assertStringContainsString('বিঘা ধরা হয়েছে ২০ কাঠা, অর্থাৎ ১৪,৪০০ বর্গফুট', $v['lead'], $page);
                $this->assertStringContainsString('বিঘার মাপ এলাকাভেদে আলাদা', json_encode($v['faq'], JSON_UNESCAPED_UNICODE), $page);
            }
        }
        $this->assertSame(count($pairs), count(array_unique($pairs)), 'one page per pair');

        // the tool's own page opens as before
        $main = $this->get('/land-measurement-converter/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-land-from', $main);
        preg_match_all('/data-land-row="(\w+)"/', $main, $rows);
        $this->assertSame(['shatak', 'katha', 'bigha', 'acre'], array_slice($rows[1], 0, 4));
        $js = file_get_contents(resource_path('js/tools/land-page.js'));
        $this->assertStringContainsString('root.dataset.landFrom', $js);
        $this->assertStringContainsString('root.dataset.landTo', $js);
    }
}
