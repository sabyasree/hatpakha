<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\DotsAndDays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Dot-to-dot printables and India's two national-day drawing kits (App\Support\DotsAndDays): /dot-to-dot-printables/,
 * /republic-day-drawing/ and /independence-day-drawing/. The rules the sheets are drawn by (room for every number, no
 * crossing lines, the flag three to two with a wheel of 24 spokes) are checked in tests/js/dots.check.mjs, which this
 * test runs on every picture.
 */
class DotsAndDaysTest extends TestCase
{
    use RefreshDatabase;

    private const FORBIDDEN = ['Disney', 'Pixar', 'Marvel', 'Pokemon', 'Pokémon', 'Barbie', 'Lego', 'Crayola', 'Mickey', 'Elsa', 'Frozen', 'Minecraft', 'Roblox', 'Bluey', 'Sesame',
        'Peppa', 'Paw Patrol', 'Spider', 'Batman', 'Chhota Bheem', 'Doraemon', 'Motu', 'Camlin', 'Faber'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_three_pages_are_the_ones_planned(): void
    {
        $this->assertSame(['dot-to-dot-printables', 'republic-day-drawing', 'independence-day-drawing'], DotsAndDays::slugs());
        $this->assertSame(['us', 'in', 'in'], array_column(DotsAndDays::PAGES, 'country'));
    }

    public function test_each_page_opens_with_the_slash_and_redirects_without(): void
    {
        $titles = $heads = $descriptions = [];
        foreach (DotsAndDays::slugs() as $slug) {
            $p = DotsAndDays::load($slug);
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertStatus(301)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('content="'.($p['country'] === 'in' ? 'en_IN' : 'en_US').'"', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($p['seoTitle'])).'</title>', $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/">', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1[^>]*>'.preg_quote(e($p['h1']), '/').'/', $html, $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug.': the description is shown whole');
            $this->assertStringContainsString('"BreadcrumbList"', $html, $slug);
            $this->assertStringContainsString('"FAQPage"', $html, $slug);
            $this->assertStringContainsString('"WebApplication"', $html, $slug);
            $this->assertStringContainsString('data-tool="dots"', $html, $slug);
            preg_match('/<article class="tl-page".*?<\/article>/s', $html, $m);
            $this->assertFalse(str_contains($m[0], '<form'), $slug.': the tool has no form, so nothing is sent');
            $titles[] = $p['seoTitle'];
            $heads[] = $p['h1'];
            $descriptions[] = $p['description'];
            $this->assertGreaterThanOrEqual(5, count($p['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($p['faq']), $slug);
            foreach ($p['with'] as [$to]) {
                $this->get('/'.$to.'/')->assertOk();
            }
        }
        $this->assertSame(3, count(array_unique($titles)));
        $this->assertSame(3, count(array_unique($heads)));
        $this->assertSame(3, count(array_unique($descriptions)));
    }

    public function test_the_catalogue_names_every_page_and_each_opens(): void
    {
        $pages = DotsAndDays::pages();
        $this->assertCount(3, $pages);
        foreach ($pages as $page) {
            foreach (['slug', 'url', 'title', 'blurb', 'group', 'ages', 'country', 'thumb', 'svg'] as $key) {
                $this->assertNotEmpty($page[$key], $key);
            }
            $this->assertContains($page['country'], ['us', 'in', 'both']);
            $this->assertMatchesRegularExpression('/^\d+-\d+$/', $page['ages']);
            $this->assertStringStartsWith('<svg', $page['svg']);
            $this->assertStringEndsWith('/'.$page['slug'].'/', $page['url']);
            $this->get('/'.$page['slug'].'/')->assertOk();
        }
    }

    public function test_the_pages_are_in_the_sitemap_and_their_addresses_are_kept_from_pieces(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (DotsAndDays::slugs() as $slug) {
            $this->assertStringContainsString('<loc>'.url('/'.$slug).'/</loc>', $xml);
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
    }

    public function test_no_paragraph_is_shared_between_the_pages(): void
    {
        $seen = [];
        foreach (DotsAndDays::slugs() as $slug) {
            $p = DotsAndDays::load($slug);
            $texts = [$p['lead'], $p['description'], ...$p['steps'], ...array_column($p['guide'], 1), ...array_column($p['faq'], 0), ...array_column($p['faq'], 1),
                ...($p['about'] ?? []), ...array_column($p['facts'] ?? [], 1), ...($p['ideas'] ?? []), $p['linesNote'] ?? $slug];
            foreach ($texts as $t) {
                $this->assertArrayNotHasKey($t, $seen, $slug.' repeats a paragraph of '.($seen[$t] ?? '').': '.$t);
                $seen[$t] = $slug;
            }
        }
        $this->assertGreaterThan(80, count($seen));
    }

    public function test_the_pictures_have_what_the_page_needs(): void
    {
        $pics = DotsAndDays::pictures();
        $this->assertGreaterThanOrEqual(20, count($pics));
        $this->assertLessThanOrEqual(24, count($pics));
        foreach ($pics as $id => $pic) {
            foreach (['id', 'title', 'name', 'level', 'closed', 'points', 'extra', 'rings'] as $key) {
                $this->assertArrayHasKey($key, $pic, $id);
            }
            $this->assertMatchesRegularExpression('/^[a-z-]+$/', $id);
            $this->assertMatchesRegularExpression('/^(a|an|the) [a-z ]+$/', $pic['name'], $id);
            $this->assertContains($pic['level'], ['easy', 'medium', 'hard'], $id);
            $n = count($pic['points']);
            $this->assertSame($n <= 20 ? 'easy' : ($n <= 40 ? 'medium' : 'hard'), $pic['level'], $id);
            $this->assertStringStartsWith('<svg', DotsAndDays::outline($pic));
        }
        $html = $this->get('/dot-to-dot-printables/')->assertOk()->getContent();
        $this->assertSame(count($pics), substr_count($html, 'data-dt-pic'));
        foreach ($pics as $pic) {
            $this->assertStringContainsString('>'.$pic['title'].'<', $html);
        }
    }

    public function test_the_day_pages_differ_and_state_the_dates_correctly(): void
    {
        $r = DotsAndDays::load(DotsAndDays::REPUBLIC);
        $i = DotsAndDays::load(DotsAndDays::INDEPENDENCE);
        foreach ([$r, $i] as $p) {
            foreach ($p['sheets'] as $id) {
                $this->assertArrayHasKey($id, DotsAndDays::SHEETS);
            }
            $this->assertContains('flag', $p['sheets']);
            $this->assertContains('Jai Hind', $p['captions']);
        }
        $this->assertGreaterThanOrEqual(2, count(array_diff($r['sheets'], $i['sheets'])));
        $this->assertGreaterThanOrEqual(2, count(array_diff($i['sheets'], $r['sheets'])));
        $this->assertSame([], array_intersect($r['ideas'], $i['ideas']));
        $this->assertStringContainsString('the Constitution of India came into effect', implode(' ', $r['about']));
        $this->assertStringContainsString('1950', implode(' ', $r['about']));
        $this->assertStringContainsString('India became independent on 15 August 1947', implode(' ', $i['about']));
        // British and Indian spelling on the two India pages, US spelling on the dot-to-dot page
        foreach ([DotsAndDays::REPUBLIC, DotsAndDays::INDEPENDENCE] as $slug) {
            $text = strip_tags($this->get('/'.$slug.'/')->assertOk()->getContent());
            $this->assertStringContainsString('colour', $text);
            $this->assertStringContainsString('saffron', $text);
            $this->assertStringContainsString('24 spokes', $text);
        }
        $us = json_encode(DotsAndDays::load(DotsAndDays::DOTS));
        $this->assertStringNotContainsStringIgnoringCase('colour', $us);
        $this->assertStringContainsString('color', $us);
        // every sheet a page names is drawn by the page script
        $js = file_get_contents(resource_path('js/tools/dots-sheets.js'));
        preg_match('/export const DAY_SHEETS = \{(.*?)\};/s', $js, $m);
        foreach (array_keys(DotsAndDays::SHEETS) as $id) {
            if (str_starts_with($id, 'draw-')) {   // D525: a lesson's sheet is drawn from its own lines
                $this->assertArrayHasKey(substr($id, 5), \App\Support\DrawingLessons::all());
                continue;
            }
            $this->assertMatchesRegularExpression('/\b'.$id.':/', $m[1], $id);
        }
    }

    /** D525: the drawings can be seen without the page script: six steps each, and a finished picture that image search is told of. */
    public function test_the_republic_day_page_teaches_five_drawings_on_the_page_itself(): void
    {
        $lessons = \App\Support\DrawingLessons::all();
        $html = $this->get('/republic-day-drawing/')->assertOk()->getContent();
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertCount(5, $lessons);
        foreach ($lessons as $id => $lesson) {
            $this->assertCount(6, $lesson['steps'], $id);
            $this->assertContains('draw-'.$id, DotsAndDays::load(DotsAndDays::REPUBLIC)['sheets']);
            $this->assertStringContainsString('<section class="dl" id="draw-'.$id.'">', $html);
            $this->assertStringContainsString('data-dt-only="draw-'.$id.'"', $html);
            $this->assertStringContainsString('data-dt-sheet value="draw-'.$id.'" >', $html);   // not ticked: nobody prints them without choosing
            foreach ($lesson['steps'] as [$say]) {
                $this->assertStringContainsString(e($say), $html);
            }
            $pic = \App\Support\DrawingLessons::picture(DotsAndDays::REPUBLIC, $id);
            $this->assertNotNull($pic, $id.': run scripts/make-lesson-pictures.cjs');
            $this->assertStringContainsString('<img src="'.$pic[0].'" width="1200" height="1000"', $html);
            $this->assertStringContainsString('<image:loc>'.$pic[0].'</image:loc>', $xml);
            $svg = simplexml_load_string(\App\Support\DrawingLessons::svg($lesson, 6));   // well-formed, so the printed sheet can read it
            $this->assertNotFalse($svg, $id);
        }
        $this->assertSame(30, substr_count($html, 'class="dl-pic"'));
        $this->assertStringNotContainsString('id="lessons"', $this->get('/independence-day-drawing/')->getContent());
    }

    public function test_no_brand_or_character_name_is_on_the_pages(): void
    {
        $all = json_encode([array_map(fn ($s) => DotsAndDays::load($s), DotsAndDays::slugs()), DotsAndDays::pictures(), DotsAndDays::SHEETS]);
        foreach (self::FORBIDDEN as $name) {
            $this->assertStringNotContainsStringIgnoringCase($name, $all, $name);
        }
    }

    public function test_the_dot_and_flag_rules_pass_for_every_picture(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $file = tempnam(sys_get_temp_dir(), 'dots');
        file_put_contents($file, json_encode(array_values(DotsAndDays::pictures())));
        $p = new Process([$node, base_path('tests/js/dots.check.mjs'), $file], base_path());
        $p->run();
        @unlink($file);
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
