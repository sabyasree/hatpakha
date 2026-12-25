<?php

namespace Tests\Feature;

use App\Models\ReaderPrompt;
use App\Models\Section;
use App\Support\Doors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D487: the home page as the front of the whole platform: the banner in five turns, "আজ হাতপাখায়", the six doors, and
 * the small boxes that lead from one door into the others. Every link these show must open a page.
 */
class PlatformHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 06:30:00');   // a Wednesday, noon in India
        Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের হাতপাখা', 'format' => 'prose', 'is_active' => true]);
        // the rules page is one of the site's own pages (the WordPress import and the seeder bring it)
        \App\Models\Page::create(['slug' => 'submissions', 'title' => 'লেখা পাঠানোর নিয়ম', 'body_html' => '<p>একবারে একটি লেখা পাঠান।</p>']);
        cache()->flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function home(): string
    {
        cache()->flush();

        return $this->get('/')->assertOk()->getContent();
    }

    private function part(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match($pattern, $html, $m), $pattern);

        return $m[0];
    }

    /** @return list<string> every href inside a piece of HTML */
    private function hrefs(string $html): array
    {
        preg_match_all('/<a [^>]*href="([^"]+)"/', $html, $m);

        return array_values(array_unique(array_map('html_entity_decode', $m[1])));
    }

    /** Every link opens: a page answers 200, a "#name" has its place on the page. */
    private function assertAllOpen(array $hrefs, string $page, string $what): void
    {
        $this->assertNotEmpty($hrefs, $what.': no links');
        foreach ($hrefs as $href) {
            if (str_starts_with($href, '#')) {
                $this->assertStringContainsString('id="'.substr($href, 1).'"', $page, $what.': '.$href.' has no place on the page');

                continue;
            }
            $this->assertMatchesRegularExpression('~/(#[\w-]+)?$~', $href, $what.': the trailing slash ('.$href.')');
            $this->assertSame(200, $this->get(preg_replace('~#.*$~', '', $href))->getStatusCode(), $what.': '.$href.' does not open');
        }
    }

    public function test_one_heading_with_the_searched_words_in_the_proof_line(): void
    {
        $author = \App\Models\Author::create(['slug' => 'lekhok', 'display_name' => 'রিনা দাস', 'published_count' => 2]);
        $this->makePost(['slug' => 'ek', 'published_at' => '2026-12-20 05:00:00'], $author);
        $this->makePost(['slug' => 'dui', 'published_at' => '2026-12-21 05:00:00'], $author);
        $html = $this->home();

        $this->assertSame(1, substr_count($html, '<h1'));
        $proof = $this->part($html, '/<div class="hp-proof">.*?<\/div>\s*<\/div>/s');
        $this->assertMatchesRegularExpression('/<h1 [^>]*>বাংলা অনলাইন সাহিত্য পত্রিকা<\/h1>/u', $proof);
        $text = preg_replace('/\s+/u', ' ', strip_tags($proof));
        $this->assertStringContainsString('ISSN 2321-3035', $text);
        $this->assertStringContainsString('১ জন লেখক, ২টি লেখা', $text, 'the live counts');
        $this->assertStringContainsString('পড়া ও লেখা প্রকাশ বিনামূল্যে', $text);
        $this->assertStringContainsString('বাংলার নিজের ঠিকানা · ২০১২ থেকে', $html);
        $this->assertStringNotContainsString('সব বিনামূল্যে', $html);
    }

    public function test_the_banner_has_five_turns_and_every_button_opens_a_page(): void
    {
        $this->makePost(['slug' => 'ek']);
        $html = $this->home();
        $hero = $this->part($html, '/<section class="hp"[^>]*data-hero.*?<\/section>/s');

        $this->assertSame(5, preg_match_all('/<div class="hp-slide[^"]*" data-hero-slide="\d"/', $hero));
        $this->assertSame(1, preg_match_all('/<div class="hp-slide is-on" data-hero-slide="0"\s*>/', $hero), 'the first turn is the one shown, also with no script');
        $this->assertSame(4, preg_match_all('/<div class="hp-slide" data-hero-slide="[1-4]"\s+inert aria-hidden="true"/', $hero), 'the others cannot be reached or read');
        $this->assertStringNotContainsString('aria-live', $hero);
        preg_match_all('/<p class="hp-go">(.*?)<\/p>/s', $hero, $rows);
        $this->assertCount(5, $rows[1]);
        foreach ($rows[1] as $i => $row) {
            $this->assertSame(2, substr_count($row, '<a '), 'turn '.($i + 1).': two buttons');
            $this->assertAllOpen($this->hrefs($row), $html, 'turn '.($i + 1));
        }
        $first = $this->hrefs($rows[1][0]);
        $this->assertSame(['#ja-ache', '#aaj'], $first, '"ঘুরে দেখুন" and "আজ হাতপাখায়" stay on the page');
        foreach (['বাংলা ভাষার', 'নতুন হাওয়া', 'পড়ুন মন খুলে,', 'লিখুন প্রাণ খুলে', 'শব্দ নিয়ে', 'খেলুন রোজ', 'বাংলা শিখুন,', 'শেখান ছোটদের', 'নিজের হাতে,', 'নিজের মতো'] as $line) {
            $this->assertStringContainsString('>'.$line.'</b>', $hero);
        }

        // the controls: a pause button first, then five dots, all real buttons with a name
        $ctl = $this->part($hero, '/<div class="hp-ctl"[^>]*>.*?<\/div>/s');
        $this->assertSame(6, substr_count($ctl, '<button type="button"'));
        $this->assertLessThan(strpos($ctl, 'data-hero-dot'), strpos($ctl, 'data-hero-pause'), 'the pause button comes first');
        $this->assertSame(5, preg_match_all('/<button type="button" class="hp-dot"[^>]*data-hero-dot="\d"[^>]*aria-label="[^"]+"/u', $ctl));
        $this->assertMatchesRegularExpression('/<button type="button"[^>]*data-hero-pause[^>]*aria-label="ব্যানার থামান"/u', $ctl);
        $this->assertLessThan(strpos($hero, 'class="hp-slides"'), strpos($hero, 'data-hero-ctl'), 'the controls are before the turns in the tab order');
    }

    public function test_the_banner_counts_the_pieces_itself(): void
    {
        $this->assertSame('১৬টি', \App\Support\Bn::moreThan(16));
        $this->assertSame('৩০০-র বেশি', \App\Support\Bn::moreThan(345));
        $this->assertSame('দেড় হাজারের বেশি', \App\Support\Bn::moreThan(1873));
        $this->assertSame('দু হাজারের বেশি', \App\Support\Bn::moreThan(2010));
        $this->assertSame('আড়াই হাজারের বেশি', \App\Support\Bn::moreThan(2600));
    }

    public function test_the_rules_of_the_banner_and_of_an_empty_ad_place(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        foreach (['banner', 'ad-collapse'] as $check) {
            $p = new Process([$node, base_path('tests/js/'.$check.'.check.mjs')], base_path());
            $p->run();
            $this->assertSame('ok', trim($p->getOutput()), $check.': '.$p->getOutput().$p->getErrorOutput());
        }
        $app = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import './home-banner';", $app);
        $this->assertStringContainsString("import './ad-collapse';", $app);
        $this->assertSame(1, substr_count(file_get_contents(resource_path('css/app.css')), 'platform.css'), 'the stylesheet is brought in once');
    }

    public function test_today_cards_on_a_day_with_a_new_piece(): void
    {
        $ajker = $this->makePost(['slug' => 'ajker', 'title' => 'আজ সকালের কবিতা', 'published_at' => '2026-12-23 03:00:00']);
        $this->makePost(['slug' => 'kalker', 'title' => 'কালকের গল্প', 'published_at' => '2026-12-22 03:00:00']);
        \App\Models\Setting::put('home.pick', json_encode(['post_id' => $ajker->id]));   // D490: the card shows the piece of the day
        ReaderPrompt::create(['slug' => 'bondhu', 'kind' => 'letter', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'চিঠি', 'max_chars' => 600, 'status' => 'open',
            'opens_at' => '2026-12-21 03:00:00', 'closes_at' => '2026-12-25 15:30:00']);
        $html = $this->home();
        $today = $this->part($html, '/<section class="pf" id="aaj".*?<\/section>/s');

        $this->assertMatchesRegularExpression('~<h2 [^>]*id="aaj-h"><a href="'.preg_quote(url('/aaj').'/', '~').'">আজ হাতপাখায়</a></h2>~u', $today);
        $this->assertStringContainsString('বুধবার, ২৩ ডিসেম্বর', $today);
        foreach (['piece', 'games', 'kolom', 'lesson'] as $card) {
            $this->assertSame(1, substr_count($today, 'data-today-card="'.$card.'"'), $card);
        }
        $piece = $this->part($today, '/<a [^>]*data-today-card="piece".*?<\/a>/s');
        $this->assertStringContainsString('data-today-fresh="1"', $piece);
        $this->assertStringContainsString('আজকের লেখা', $piece);
        $this->assertStringContainsString('আজ সকালের কবিতা', $piece);
        $this->assertStringNotContainsString('কালকের গল্প', $piece);
        $kolom = $this->part($today, '/<a [^>]*data-today-card="kolom".*?<\/a>/s');
        $this->assertStringContainsString('data-kolom="open"', $kolom);
        $this->assertStringContainsString('ছোটবেলার বন্ধুকে', $kolom);
        $this->assertStringContainsString('বাংলা শিখি', $this->part($today, '/<a [^>]*data-today-card="lesson".*?<\/a>/s'));
        $this->assertAllOpen($this->hrefs($today), $html, 'আজ হাতপাখায়');
    }

    public function test_today_cards_on_a_day_with_nothing_new(): void
    {
        $this->makePost(['slug' => 'purono', 'title' => 'গত সপ্তাহের কবিতা', 'published_at' => '2026-12-15 03:00:00']);
        $html = $this->home();
        $today = $this->part($html, '/<section class="pf" id="aaj".*?<\/section>/s');
        $piece = $this->part($today, '/<a [^>]*data-today-card="piece".*?<\/a>/s');
        $this->assertStringContainsString('data-today-fresh="0"', $piece);
        $this->assertMatchesRegularExpression('~<span class="pf-k">(নতুন লেখা|আজ পড়ুন)</span>~u', $piece);
        $this->assertStringNotContainsString('আজকের লেখা', $piece, 'a piece from last week is not called today\'s');
        $this->assertStringContainsString('গত সপ্তাহের কবিতা', $piece);
        $this->assertSame(4, substr_count($today, 'data-today-card="'));
        $this->assertStringContainsString('data-kolom="between"', $today, 'no question this week: the card still leads to পাঠকের কলম');
        $this->assertAllOpen($this->hrefs($today), $html, 'আজ হাতপাখায়');

        // with no piece at all the other three cards still stand
        \App\Models\Post::query()->delete();
        $empty = $this->part($this->home(), '/<section class="pf" id="aaj".*?<\/section>/s');
        $this->assertSame(3, substr_count($empty, 'data-today-card="'));
    }

    public function test_the_old_boxes_and_bands_are_gone_and_the_first_ad_comes_after_today(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'home_3' => '3'], 'services.adsense.force' => true]);
        $this->asLiveSite();
        $this->makePost(['slug' => 'ek']);
        $html = $this->home();

        foreach (['কাজের টুল', 'কী পড়বেন আজ?', 'data-home="tools"', 'data-home="choose"', 'id="choose-h"', 'data-game-tiles', 'id="game-h"', 'id="kolom-h"', 'সব বিনামূল্যে'] as $gone) {
            $this->assertStringNotContainsString($gone, $html, $gone);
        }
        $this->assertSame(1, substr_count($html, 'data-home="game"'), 'the games: one card, in "আজ হাতপাখায়"');
        $this->assertSame(1, substr_count($html, 'data-home="kolom"'), 'পাঠকের কলম: one card, in "আজ হাতপাখায়"');
        $this->assertGreaterThan(strpos($html, 'id="aaj"'), strpos($html, 'data-ad-slot="'), 'no ad before "আজ হাতপাখায়"');
        $this->assertGreaterThan(strpos($html, 'id="ja-ache"'), strpos($html, 'data-ad-slot="'));
        $this->assertStringContainsString('.hp-ad[data-ad-empty]', file_get_contents(resource_path('css/platform.css')), 'an ad place that got no ad closes');
    }

    public function test_six_doors_from_the_one_list_in_bengali_and_in_english(): void
    {
        $this->makePost(['slug' => 'ek']);
        $html = $this->home();
        $doors = $this->part($html, '/<section class="dr[^"]*" id="ja-ache".*?<\/section>/s');
        $this->assertStringContainsString('হাতপাখায় যা আছে', $doors);
        $this->assertStringContainsString('পড়া, লেখা, খেলা, শেখা, ছাপা। পড়া ও লেখা প্রকাশ বিনামূল্যে, ২০১২ থেকে।', $doors);
        $this->assertSame(6, substr_count($doors, 'data-door="'));
        foreach (Doors::list('bn') as $d) {
            $tile = $this->part($doors, '/<a [^>]*data-door="'.$d['key'].'".*?<\/a>/s');
            $this->assertStringContainsString('href="'.$d['url'].'"', $tile, $d['key']);
            $this->assertStringContainsString('>'.e($d['name']).'<', $tile, $d['key']);
        }
        $this->assertAllOpen($this->hrefs($doors), $html, 'the doors');

        Section::updateOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'is_active' => true, 'format' => 'prose']);
        cache()->flush();
        $en = $this->get('/english/')->assertOk()->getContent();
        $doors = $this->part($en, '/<section class="dr dr-en" id="doors".*?<\/section>/s');
        $this->assertSame(6, substr_count($doors, 'data-door="'));
        foreach (Doors::list('en') as $d) {
            $tile = $this->part($doors, '/<a [^>]*data-door="'.$d['key'].'".*?<\/a>/s');
            $this->assertStringContainsString('href="'.$d['url'].'"', $tile, $d['key']);
            $this->assertStringContainsString('>'.e($d['name']).'<', $tile, $d['key']);
        }
        $this->assertSame(0, preg_match('/[\x{0980}-\x{09FF}]/u', str_replace(['ক', 'খ', 'গ'], '', strip_tags($doors))), 'the English doors are in English (but for the three letters drawn on the learning door)');
        $this->assertAllOpen($this->hrefs($doors), $en, 'the English doors');
        $this->assertSame(1, substr_count($en, '<h1'));
    }

    /** @return list<string> the cross-link boxes of a page */
    private function boxes(string $html): array
    {
        preg_match_all('/<aside class="xl [^>]*data-cross-links="[\w-]+".*?<\/aside>/s', $html, $m);

        return $m[0];
    }

    public function test_a_piece_has_boxes_into_the_other_doors(): void
    {
        ReaderPrompt::create(['slug' => 'bondhu', 'kind' => 'letter', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'চিঠি', 'max_chars' => 600, 'status' => 'open',
            'opens_at' => '2026-12-21 03:00:00', 'closes_at' => '2026-12-25 15:30:00']);
        $post = $this->makePost(['slug' => 'shiter-kobita', 'title' => 'শীতের কবিতা']);
        cache()->flush();
        $html = $this->get($post->url())->assertOk()->getContent();
        // Part D: ONE box under a piece ("আজ হাতপাখায়" and the links into the other doors), not two or three
        $this->assertSame([], $this->boxes($html), 'no separate cross-link boxes under a piece any more');
        $this->assertSame(1, preg_match_all('/<aside class="xl xl-piece print:hidden" data-piece-end.*?<\/aside>/s', $html, $one));
        preg_match_all('/<section data-cross-links="[\w-]+".*?<\/section>/s', $one[0][0], $m);
        $boxes = $m[0];
        $this->assertCount(2, $boxes);
        $this->assertStringContainsString('>হাতপাখায় আরও</h2>', $boxes[0]);
        $this->assertStringContainsString('>আপনিও লিখুন</h2>', $boxes[1]);
        $this->assertStringContainsString('ছোটবেলার বন্ধুকে', $boxes[1], 'this week\'s question');
        $this->assertStringContainsString('href="'.url('/submissions').'/"', $boxes[1]);
        foreach ($boxes as $box) {
            $links = $this->hrefs($box);
            $this->assertLessThanOrEqual(4, count($links));
            $this->assertSame(count($links), substr_count($box, '<a '), 'no link twice in a box');
            $this->assertAllOpen($links, $html, 'a piece');
        }
        $all = $this->hrefs($one[0][0]);
        $this->assertSame(count($all), count(array_unique($all)), 'no link twice in the whole box');

        // a children's piece stays short (D101): no boxes
        $kids = $this->makePost(['slug' => 'chhora', 'title' => 'ছড়া', 'section_id' => Section::where('slug', Section::KIDS)->value('id')]);
        $this->assertSame([], $this->boxes($this->get($kids->url())->assertOk()->getContent()));

        // and nothing of it on paper
        $print = $this->get('/print/shiter-kobita/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-cross-links', $print);
        $this->assertStringNotContainsString('হাতপাখায় আরও', $print);
        $css = file_get_contents(resource_path('css/platform.css'));
        $this->assertMatchesRegularExpression('/@media print \{[^}]*\.xl\b[^}]*display: none/', $css);
    }

    public function test_a_tool_and_a_game_lead_into_reading_learning_and_the_childrens_pages(): void
    {
        $this->makePost(['slug' => 'ajker', 'title' => 'আজ সকালের কবিতা', 'published_at' => '2026-12-23 03:00:00']);
        $this->makePost(['slug' => 'chhora', 'title' => 'ছড়া', 'section_id' => Section::where('slug', Section::KIDS)->value('id')]);
        cache()->flush();
        foreach (['/bijoy-converter/' => 'সঙ্গে দেখুন', '/bangla-calendar-pdf/' => 'সঙ্গে দেখুন', '/khela/aaj/' => 'এবার', '/khela/' => 'এবার'] as $path => $title) {
            $html = $this->get($path)->assertOk()->getContent();
            $boxes = $this->boxes($html);
            $this->assertCount(1, $boxes, $path);
            $this->assertStringContainsString('>'.$title.'</h2>', $boxes[0], $path);
            $links = $this->hrefs($boxes[0]);
            $this->assertCount(3, $links, $path.': one link each into reading, learning and the children\'s pages');
            foreach ([Doors::ALL['read'][0], Doors::ALL['learn'][0], Doors::ALL['kids'][0]] as $door) {
                $this->assertStringContainsString('<span class="xl-door">'.$door.'</span>', $boxes[0], $path.': '.$door);
            }
            $this->assertAllOpen($links, $html, $path);
        }
    }

    public function test_english_printable_pages_get_more_for_you(): void
    {
        foreach (['/christmas-bingo/' => 'More for you on Hatpakha', '/printable-calendar-2027/' => 'More for you on Hatpakha'] as $path => $title) {
            $html = $this->get($path)->assertOk()->getContent();
            $boxes = $this->boxes($html);
            $this->assertCount(1, $boxes, $path);
            $this->assertStringContainsString('>'.$title.'</h2>', $boxes[0], $path);
            $this->assertStringContainsString('lang="en"', $boxes[0]);
            $this->assertStringContainsString('href="'.url('/janun/learn-bengali/english').'/"', $boxes[0], $path.': Learn Bengali');
            if ($path === '/christmas-bingo/') {   // the calendar's fourth place goes to its Bengali twin
                $this->assertStringContainsString('href="'.url('/first-lines').'/"', $boxes[0], $path.': First Lines');
            }
            $links = $this->hrefs($boxes[0]);
            $this->assertGreaterThanOrEqual(2, count($links));
            $this->assertLessThanOrEqual(4, count($links));
            $this->assertAllOpen($links, $html, $path);
        }
        // the Bengali twin where there is one: the calendar page names the Bengali calendar to print
        $calendar = $this->boxes($this->get('/printable-calendar-2027/')->getContent())[0];
        // D490: named in English, tagged "Page in Bengali"
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/bangla-calendar-pdf').'/', '~').'"\s+hreflang="bn"\s*><b>Bengali calendar to print</b><span class="xl-door">Page in Bengali</span>~', $calendar);
        $this->assertSame([], $this->boxes($this->get('/kids/')->assertOk()->getContent()), 'the kids hub has no box: nothing there is about the page');
    }

    public function test_a_festival_occasion_leads_to_its_date_page_only_once_that_page_exists(): void
    {
        $this->assertSame('durga', \App\Support\Occasions::FESTIVALS['durga-puja']);
        $this->assertNull(\App\Support\Occasions::festivalPage('durga'), 'no checked times: no page, so no link');
        $this->assertNull(\App\Support\Occasions::festivalIn('দুর্গাপুজোর স্মৃতি'));
        $html = $this->get('/durga-puja-bingo/')->assertOk()->getContent();
        $this->assertStringNotContainsString('/festivals/durga-puja', $this->boxes($html)[0] ?? '');
    }
}
