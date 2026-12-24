<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ActivityPacks;
use App\Support\PinterestPrintables;
use App\Support\Printables;
use App\Support\PuzzlePages;
use App\Support\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The stand-alone puzzle pages in English (App\Support\PuzzlePages): /printable-mazes/, /color-by-number/ and
 * /word-scramble-maker/, each one sheet of the activity packs as a tool of its own; and the packs' pins and share
 * pictures. The rules the pages draw with (N mazes all different, sound picture grids) are checked in
 * tests/js/pack.check.mjs, which this test runs on every picture.
 */
class PuzzlePagesTest extends TestCase
{
    use RefreshDatabase;

    private const MODE = ['printable-mazes' => 'maze', 'color-by-number' => 'color', 'word-scramble-maker' => 'scramble'];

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

    public function test_the_three_pages_are_the_ones_planned(): void
    {
        $this->assertSame(array_keys(self::MODE), PuzzlePages::SLUGS);
        foreach (PuzzlePages::SLUGS as $slug) {
            $this->assertArrayHasKey($slug, Printables::LIST);
            $this->assertSame('Kids', Printables::LIST[$slug]['group']);
        }
    }

    public function test_each_page_opens_with_the_slash_and_redirects_without(): void
    {
        $titles = [];
        $heads = [];
        foreach (PuzzlePages::SLUGS as $slug) {
            $w = Printables::content($slug)['words'];
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->get('/'.$slug)->assertStatus(301)->assertRedirect(url('/'.$slug).'/');
            $this->assertStringContainsString('<html lang="en">', $html, $slug);
            $this->assertStringContainsString('content="en_US"', $html, $slug);
            $this->assertStringContainsString('<title>'.e($this->titleEn($w['title'])).'</title>', $html, $slug);
            $this->assertStringContainsString('<meta name="description" content="'.e($w['description']).'"', $html, $slug);
            $this->assertLessThanOrEqual(60, mb_strlen($w['title']), $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($w['description']), $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertMatchesRegularExpression('/<h1 class="tl-h1">'.preg_quote(e($w['h1']), '/').'</', $html, $slug);
            $this->assertStringContainsString('data-tool="puzzle" data-pz="'.self::MODE[$slug].'" lang="en"', $html, $slug);
            $this->assertSame(1, substr_count($html, 'class="tl-print"'), $slug);
            $titles[] = $w['title'];
            $heads[] = $w['h1'];
            // structured data comes from App\Seo\JsonLd: the app, the trail and the questions, word for word
            foreach (['"@type":"WebApplication"', '"@type":"FAQPage"', '"@type":"BreadcrumbList"'] as $type) {
                $this->assertStringContainsString($type, $html, $slug.' '.$type);
            }
            $this->assertGreaterThanOrEqual(5, count($w['faq']), $slug);
            $this->assertLessThanOrEqual(6, count($w['faq']), $slug);
            foreach ($w['faq'] as [$q]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
            }
            // a guide for parents and teachers, and the way to the packs and the other two pages
            $this->assertCount(3, $w['guide'], $slug);
            foreach ($w['guide'] as [$h, $text]) {
                $this->assertStringContainsString('<h3>'.e($h).'</h3>', $html, $slug);
                $this->assertGreaterThan(200, strlen($text), $slug.': '.$h);
            }
            foreach ([ActivityPacks::HUB, Printables::HUB, ...array_diff(PuzzlePages::SLUGS, [$slug])] as $to) {
                $this->assertStringContainsString('href="'.url('/'.$to).'/"', $html, $slug.' → '.$to);
            }
            // the English menu bar lights "Kids" (its menu leads with the children's section, where these pages are listed;
            // the footer of every English page keeps a link to both) and offers the daily game
            $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="en-nav-kids"[^>]*aria-current="true"/', $html, $slug);
            $this->assertMatchesRegularExpression('/<a href="'.preg_quote(url('/kids').'/', '/').'"[^>]*>Everything for kids<\/a>/', $html, $slug);
            $this->assertMatchesRegularExpression('/<a href="'.preg_quote(url('/first-lines').'/', '/').'"[^>]*>First Lines<\/a>/', $html, $slug);
        }
        $this->assertSame(3, count(array_unique($titles)));
        $this->assertSame(3, count(array_unique($heads)));
    }

    public function test_the_controls_come_before_the_first_ad_and_no_script_is_inline(): void
    {
        $controls = [
            'printable-mazes' => ['name="pz-level" value="easy"', 'name="pz-level" value="medium"', 'name="pz-level" value="hard"', 'name="pz-shape" value="star"', 'name="pz-shape" value="pumpkin"',
                'data-pz-count', 'min="1" max="6"', 'data-pz-answers', 'name="pz-paper" value="letter"', 'name="pz-paper" value="a4"', 'data-pz-new', 'data-pz-print'],
            'color-by-number' => ['name="pz-pic" value="butterfly"', 'name="pz-pic" value="valentines-day"', 'name="pz-kind" value="numbers"', 'name="pz-kind" value="blank"',
                'name="pz-paper" value="a4"', 'data-pz-print'],
            'word-scramble-maker' => ['data-pz-in', 'data-pz-title', 'data-pz-lists', 'data-pz-use', 'data-pz-wordbox', 'data-pz-answers', 'name="pz-paper" value="a4"', 'data-pz-new', 'data-pz-print'],
        ];
        foreach ($controls as $slug => $list) {
            $html = $this->get('/'.$slug.'/')->getContent();
            $after = strpos($html, 'class="tl-after');
            $bench = strpos($html, 'data-tl-bench');
            $this->assertNotFalse($after, $slug);
            foreach ($list as $c) {
                $at = strrpos($html, $c);
                $this->assertNotFalse($at, $slug.' '.$c);
                $this->assertLessThan($after, $at, $slug.': '.$c.' comes before the reading part');
            }
            // ads only after the tool and its controls (D433)
            $this->assertFalse(strpos(substr($html, $bench, $after - $bench), 'class="tl-ad'), $slug.': no ad inside the bench');
            $this->assertGreaterThan($after, strpos($html, 'class="tl-ad'), $slug);
            // CSP: no inline handlers; the only script in the tool is a JSON data block (none on the scramble page)
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|input|load)=/i', $html, $slug);
            $tool = substr($html, strpos($html, 'data-tool="puzzle"'), $after - strpos($html, 'data-tool="puzzle"'));
            $this->assertSame($slug === 'word-scramble-maker' ? 0 : 1, substr_count($tool, '<script'), $slug);
            $this->assertSame($slug === 'word-scramble-maker' ? 0 : 1, substr_count($tool, '<script type="application/json" data-pz-data>'), $slug);
        }
    }

    /** Typed words stay in the browser: the scramble page has no form, and no address takes a POST. */
    public function test_the_scramble_page_sends_nothing_to_the_server(): void
    {
        $html = $this->get('/word-scramble-maker/')->getContent();
        $tool = substr($html, strpos($html, 'data-tool="puzzle"'), strpos($html, 'class="tl-after') - strpos($html, 'data-tool="puzzle"'));
        $this->assertStringNotContainsString('<form', $tool);
        $this->assertStringNotContainsString(' name="words"', $tool);
        $this->assertDoesNotMatchRegularExpression('/<textarea[^>]*\sname=/', $tool, 'the words box has no name: it could not be posted');
        $this->post('/word-scramble-maker/', ['words' => 'CAT'])->assertStatus(405);
        $script = (string) file_get_contents(resource_path('js/tools/puzzle-page.js'));
        $this->assertDoesNotMatchRegularExpression('/\b(fetch|XMLHttpRequest|sendBeacon|WebSocket)\b/', $script, 'the page script never calls the network');
        // the ready-made lists are the packs' own scramble words
        foreach (PuzzlePages::wordLists() as [$name, $words]) {
            $this->assertStringContainsString('data-words="'.implode('|', $words).'"', $html, $name);
        }
        $this->assertCount(16, PuzzlePages::wordLists());
    }

    public function test_the_pages_are_on_the_hubs_in_the_sitemap_and_linked_from_every_pack(): void
    {
        $hub = $this->get('/free-printables/')->assertOk()->getContent();
        $packs = $this->get('/printable-activities/')->assertOk()->getContent();
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<section class="tl-group" id="g-kids".*?<\/section>/s', $hub, $m));
        foreach (PuzzlePages::SLUGS as $slug) {
            $href = 'href="'.url('/'.$slug).'/"';
            $this->assertStringContainsString($href, $m[0], $slug.' in the Kids group of /free-printables/');
            $this->assertStringContainsString($href, $packs, $slug.' on /printable-activities/');
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug.' in the sitemap, once');
        }
        foreach (ActivityPacks::slugs() as $pack) {
            $html = $this->get('/'.$pack.'/')->getContent();
            foreach (PuzzlePages::SLUGS as $slug) {
                $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $html, $pack.' → '.$slug);
            }
        }
    }

    public function test_the_menu_bar_and_the_footer_offer_the_packs_and_the_game(): void
    {
        foreach (['/free-printables/', '/human-bingo/', '/first-lines/', '/valentines-day-activities/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, preg_match('/<nav aria-label="Free printables".*?<\/nav>/s', $html, $bar), $path);
            $this->assertStringContainsString('>Activity packs</a>', $bar[0], $path);
            $this->assertStringContainsString('>First Lines</a>', $bar[0], $path);
            $this->assertSame(1, preg_match('/<footer lang="en".*?<\/footer>/s', $html, $foot), $path);
            // the footer's Kids column leads with the children's section (which lists every puzzle page) and keeps two of them
            foreach (['printable-activities', 'first-lines', 'kids', 'printable-mazes', 'color-by-number'] as $slug) {
                $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $foot[0], $path.' footer → '.$slug);
            }
        }
        // the page's own item is the one underlined: a plain link says "page"; a menu's button says "true" and the page's
        // own link inside the menu says "page" (a pack lights Kids → Activity packs, which is its hub, not the page itself)
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>First Lines</', $this->get('/first-lines/')->getContent());
        $pack = $this->get('/halloween-activities/')->getContent();
        $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="en-nav-kids"[^>]*aria-current="true"/', $pack);
        $this->assertMatchesRegularExpression('/aria-current="true"\s*>Activity packs</', $pack);
        $bingo = $this->get('/human-bingo/')->getContent();
        $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="en-nav-bingo"[^>]*aria-current="true"/', $bingo);
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>Human bingo</', $bingo);
        $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="en-nav-bingo"[^>]*aria-current="true"/', $this->get('/diwali-bingo/')->getContent(), 'a theme that is not in the menu still lights Bingo');
        // a Bengali page has neither the English bar nor the English footer
        $bn = $this->get('/tools/')->assertOk()->getContent();
        $this->assertStringNotContainsString('aria-label="Free printables"', $bn);
        $this->assertStringNotContainsString('<footer lang="en"', $bn);
    }

    public function test_a_piece_cannot_take_a_puzzle_pages_address(): void
    {
        foreach (PuzzlePages::SLUGS as $slug) {
            $this->assertContains($slug, Printables::reservedSlugs());
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
        $this->assertSame([], array_values(array_intersect(PuzzlePages::SLUGS, [...ActivityPacks::reservedSlugs(), ...Tools::reservedSlugs()])));
    }

    /** D432: no page is a copy of another: no title, line, paragraph or full sentence is shared between them or with a pack. */
    public function test_no_paragraph_is_shared_with_another_page(): void
    {
        $pages = [];
        foreach (PuzzlePages::SLUGS as $slug) {
            $w = Printables::content($slug)['words'];
            $pages[$slug] = [[$w['title'], $w['description'], $w['h1'], $w['h1More'], $w['lead'], $w['guideTitle'], $w['packsLine'], Printables::LIST[$slug]['what'],
                ...array_merge(...array_column($w['steps'], 1)), ...array_merge(...$w['guide']), ...array_merge(...$w['faq'])],
                implode(' ', [$w['lead'], ...array_merge(...array_column($w['steps'], 1)), ...array_column($w['guide'], 1), ...array_column($w['faq'], 1)])];
        }
        foreach (ActivityPacks::slugs() as $slug) {
            $p = ActivityPacks::load($slug);
            $pages[$slug] = [[$p['title'], $p['description'], $p['h1'], $p['lead'], $p['what'], ...array_merge(...$p['ideas']), ...array_merge(...$p['faq'])],
                implode(' ', [$p['lead'], ...array_column($p['ideas'], 1), ...array_column($p['faq'], 1)])];
        }
        foreach (['word-search-maker', 'name-tracing-worksheet', 'bingo-card-generator', 'first-lines'] as $slug) {
            $c = Printables::content($slug);
            $pages[$slug] = [array_merge(...$c['faq']), implode(' ', array_column($c['faq'], 1))];
        }
        $seen = [];
        $sentences = [];
        foreach ($pages as $slug => [$texts, $body]) {
            foreach ($texts as $t) {
                $key = mb_strtolower(trim($t));
                if (in_array($slug, PuzzlePages::SLUGS, true) || in_array($seen[$key] ?? null, PuzzlePages::SLUGS, true)) {
                    $this->assertArrayNotHasKey($key, $seen, $slug.' repeats '.($seen[$key] ?? '').': '.$t);
                }
                $seen[$key] ??= $slug;
            }
            foreach (array_unique(preg_split('/(?<=[.!?])\s+/', $body)) as $s) {
                if (mb_strlen($s) < 40) {
                    continue;
                }
                if (in_array($slug, PuzzlePages::SLUGS, true) || in_array($sentences[$s] ?? null, PuzzlePages::SLUGS, true)) {
                    $this->assertArrayNotHasKey($s, $sentences, $slug.' and '.($sentences[$s] ?? '').' share: '.$s);
                }
                $sentences[$s] ??= $slug;
            }
        }
    }

    public function test_every_color_picture_is_a_sound_grid_and_the_page_counts_them_rightly(): void
    {
        $pics = PuzzlePages::pictures();
        $own = require resource_path('puzzles/pictures.php');
        $this->assertGreaterThanOrEqual(8, count($own));
        $this->assertLessThanOrEqual(12, count($own));
        $this->assertCount(count($own) + 16, $pics, 'every pack\'s picture and the page\'s own');
        $this->assertSame(array_keys($own), array_slice(array_keys($pics), 0, count($own)));
        $titles = [];
        foreach ($pics as $id => $pic) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $id);
            $width = strlen($pic['rows'][0]);
            $this->assertGreaterThanOrEqual(16, $width, $id);
            $this->assertLessThanOrEqual(26, $width, $id);
            $this->assertGreaterThanOrEqual(12, count($pic['rows']), $id);
            $this->assertLessThanOrEqual(26, count($pic['rows']), $id);
            $used = [];
            foreach ($pic['rows'] as $i => $row) {
                $this->assertSame($width, strlen($row), $id.' row '.($i + 1).' is as long as the first');
                $this->assertMatchesRegularExpression('/^[1-9]+$/', $row, $id.' row '.($i + 1));
                foreach (str_split($row) as $d) {
                    $this->assertArrayHasKey($d, $pic['key'], $id.' uses '.$d.', which its key does not name');
                    $used[$d] = true;
                }
            }
            $this->assertCount(count($pic['key']), $used, $id.': every color of the key is used');
            $this->assertSame(count($pic['key']), count(array_unique($pic['key'])), $id.': no color twice in the key');
            $this->assertMatchesRegularExpression('/^(an?|the) /', $pic['name'], $id);
            $titles[] = $pic['title'];
        }
        $this->assertSame(count($titles), count(array_unique($titles)), 'every picture has its own name');
        // every crayon a picture names can be drawn in color on a pin (scripts/make-pins.cjs: CRAYON)
        preg_match('/const CRAYON = \{(.*?)\};/s', (string) file_get_contents(base_path('scripts/make-pins.cjs')), $m);
        preg_match_all("/(?:'([a-z ]+)'|\\b([a-z]+)): '#/", $m[1], $names);
        $crayons = array_filter([...$names[1], ...$names[2]]);
        foreach ($pics as $id => $pic) {
            $this->assertSame([], array_values(array_diff($pic['key'], $crayons)), $id.': a crayon with no color in make-pins.cjs');
        }
        // the page: every picture as a choice and in its data, and the number it promises is the number it has
        $html = $this->get('/color-by-number/')->getContent();
        preg_match('/<script type="application\/json" data-pz-data>(.*?)<\/script>/s', $html, $m);
        $data = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(array_keys($pics), array_column($data, 'id'));
        $this->assertSame(array_column(array_values($pics), 'rows'), array_column($data, 'rows'));
        $this->assertSame(count($pics), substr_count($html, 'name="pz-pic"'));
        $n = count($pics);
        $w = Printables::content('color-by-number')['words'];
        foreach ([$w['title'], $w['description'], $w['h1More']] as $text) {
            $this->assertStringContainsString((string) $n, $text);
        }
        $spelled = ucfirst((new \NumberFormatter('en', \NumberFormatter::SPELLOUT))->format($n));
        $this->assertStringContainsString($spelled, Printables::LIST['color-by-number']['what']);
        $this->assertStringContainsString($spelled.'.', $w['faq'][0][1]);
        foreach ($pics as $pic) {
            if ($pic['pack']) {
                $this->assertStringContainsString('href="'.url('/'.$pic['pack']).'/"', $html, 'the picture\'s pack is linked');
            }
        }
        // the maze page offers every shape of the packs
        $mazes = $this->get('/printable-mazes/')->getContent();
        preg_match('/<script type="application\/json" data-pz-data>(.*?)<\/script>/s', $mazes, $m);
        $this->assertSame(ActivityPacks::SHAPES, json_decode($m[1], true, 512, JSON_THROW_ON_ERROR));
        $this->assertSame(count(ActivityPacks::SHAPES), substr_count($mazes, 'name="pz-shape"'));
    }

    public function test_no_brand_character_or_person_is_among_the_pictures(): void
    {
        $file = (string) file_get_contents(resource_path('puzzles/pictures.php'));
        foreach (['Disney', 'Pixar', 'Marvel', 'Pokemon', 'Barbie', 'Lego', 'Crayola', 'Mickey', 'Elsa', 'Minecraft', 'Roblox', 'Bluey', 'Sesame',
            'boy', 'girl', 'man', 'woman', 'face', 'princess', 'pirate', 'santa', 'clown', 'robot'] as $word) {
            $this->assertDoesNotMatchRegularExpression('/\'name\' => \'[^\']*\b'.preg_quote($word, '/').'\b/i', $file, $word);
        }
    }

    public function test_every_pack_has_a_pin_and_a_share_picture_and_is_pinned_in_its_season(): void
    {
        $pages = PinterestPrintables::pages();
        $this->assertEqualsCanonicalizing(ActivityPacks::slugs(), array_keys(PinterestPrintables::PACK_SEASON), 'every pack has a season, and only packs');
        foreach (ActivityPacks::slugs() as $slug) {
            $this->assertArrayHasKey($slug, $pages, $slug);
            [$title, $desc, $months] = $pages[$slug];
            $this->assertSame('Free Printable '.ActivityPacks::load($slug)['h1'], $title);
            $this->assertLessThanOrEqual(100, mb_strlen($title), $slug);
            $this->assertLessThanOrEqual(450, mb_strlen($desc), $slug);
            $this->assertCount(3, $months, $slug.': two months ahead, through the occasion');
            // the pin: 1000 x 1500, a small JPEG
            $pin = public_path('images/pins/'.$slug.'.jpg');
            $this->assertFileExists($pin);
            $this->assertSame([1000, 1500, IMAGETYPE_JPEG], array_slice((array) getimagesize($pin), 0, 3), $slug);
            $this->assertLessThan(160 * 1024, filesize($pin), $slug.' pin is small');
            $this->assertSame(asset('images/pins/'.$slug.'.jpg'), PinterestPrintables::picture($slug));
            // the share picture: 1200 x 630, the page's og:image
            $card = public_path('images/og/pack-'.$slug.'.jpg');
            $this->assertFileExists($card);
            $this->assertSame([1200, 630, IMAGETYPE_JPEG], array_slice((array) getimagesize($card), 0, 3), $slug);
            $this->assertLessThan(150 * 1024, filesize($card), $slug.' share picture is small');
            $this->assertSame(asset('images/og/pack-'.$slug.'.jpg'), ActivityPacks::shareImage($slug));
        }
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/og/pack-easter-activities.jpg').'"', $this->get('/easter-activities/')->getContent());
        // the months are the ones before the occasion: Valentine's from December, Halloween from August, Christmas from October
        $this->assertSame([12, 1, 2], PinterestPrintables::PACK_SEASON['valentines-day-activities']);
        $this->assertSame([8, 9, 10], PinterestPrintables::PACK_SEASON['halloween-activities']);
        $this->assertSame([10, 11, 12], PinterestPrintables::PACK_SEASON['christmas-activities']);
        // in season a pack comes before pages out of season: with everything else pinned lately, February's pick is a February pack
        \App\Models\Setting::put(PinterestPrintables::LOG, (string) json_encode(array_fill_keys(array_diff(array_keys($pages), ActivityPacks::slugs()), '2027-01-25')));
        $next = PinterestPrintables::next(Carbon::parse('2027-02-01 11:40', 'America/New_York'));
        $this->assertContains($next, ['100th-day-of-school-activities', 'valentines-day-activities', 'st-patricks-day-activities', 'spring-activities', 'easter-activities', 'earth-day-activities']);
        $this->assertContains(2, PinterestPrintables::PACK_SEASON[$next]);
    }

    public function test_the_puzzle_rules_pass_for_every_picture(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $packs = tempnam(sys_get_temp_dir(), 'packs');
        $pics = tempnam(sys_get_temp_dir(), 'pics');
        file_put_contents($packs, json_encode(array_map(fn ($s) => ActivityPacks::load($s), ActivityPacks::slugs())));
        file_put_contents($pics, json_encode(array_values(PuzzlePages::pictures())));
        $p = new Process([$node, base_path('tests/js/pack.check.mjs'), $packs, $pics], base_path());
        $p->run();
        @unlink($packs);
        @unlink($pics);
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
