<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\User;
use App\Support\EnglishMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The ways between the Bengali magazine, the English printables and the children's section (three UX reviews,
 * 2026-12-22): doors from the Bengali side to /kids/ and /free-printables/, a language entry that leads somewhere, a
 * search that stays English when started from an English page, and the smaller aids on the English pages.
 */
class NavigationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-05 10:00:00');
        Section::updateOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'is_active' => true, 'nav_group' => 'more', 'sort' => 9, 'format' => 'prose']);
        cache()->flush();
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

    public function test_a_guest_on_a_bengali_page_gets_a_link_to_the_english_pages_not_a_switch_that_does_nothing(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertSame(url('/english').'/', EnglishMenu::englishHome(), 'one place says where the English pages are: the English home page (EnglishHomeTest)');
        $this->assertStringNotContainsString('/language/en', $home, 'guests\' public pages stay Bengali, so the switch is not offered there');
        $this->assertGreaterThanOrEqual(2, preg_match_all('~<a href="'.preg_quote(EnglishMenu::englishHome(), '~').'" lang="en"[^>]*>(?:(?!</a>).)*English Pages~s', $home), 'in the phone sheet and in the computer\'s panel');

        // the sign-in page still follows the person's own choice (D169)
        $this->get('/login/')->assertOk()->assertSee('/language/en', false);

        // a signed-in person still gets the real switch on a Bengali page
        $reader = User::factory()->create();
        $mine = $this->actingAs($reader)->get('/')->assertOk()->getContent();
        $this->assertStringContainsString(url('/language/en').'/?back=', $mine);
        $this->assertStringNotContainsString('data-lang-link', $mine);
    }

    public function test_on_an_english_page_the_language_entry_leads_to_the_bengali_magazine(): void
    {
        foreach (['/free-printables/', '/category/english/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('/language/', $html, $path.': the switch only came back to the same English page');
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/').'/', '~').'" lang="bn" data-lang-link[^>]*>\s*<svg.*?</svg>\s*বাংলা পত্রিকা\s*</a>~su', $html, $path);
            $foot = $this->part($html, '/<footer lang="en".*?<\/footer>/s');
            $this->assertStringContainsString('lang="bn" class="flex min-h-11 items-center hover:text-sky">হাতপাখা বাংলায় · Bengali magazine</a>', $foot, $path);
        }
        // the English section says its language in <html>, and its small menu names the children's section
        $english = $this->get('/category/english/')->getContent();
        $this->assertStringContainsString('<html lang="en">', $english);
        $strip = $this->part($english, '/<nav aria-label="Hatpakha in English".*?<\/nav>/s');
        $this->assertStringContainsString('<a href="'.url('/kids').'/"', $strip);
        $this->assertStringContainsString('>Kids printables</a>', $strip);
        $this->assertLessThanOrEqual(EnglishMenu::BAR_MAX, count(EnglishMenu::magazine()));
        $this->assertTrue(EnglishMenu::isEnglishSection('english'));
        $this->assertFalse(EnglishMenu::isEnglishSection('poetry'));
        $this->assertFalse(EnglishMenu::isEnglishSection(null));
        // a Bengali section is untouched
        $this->assertStringContainsString('<html lang="bn">', $this->get('/category/'.Section::KIDS.'/')->getContent());
    }

    public function test_the_bengali_side_has_doors_to_the_kids_pages_and_the_printables(): void
    {
        $kids = url('/kids').'/';
        $sheet = url('/bangla-bornomala-worksheet').'/';
        $home = $this->get('/')->assertOk()->getContent();

        // the computer's header (D487): the children's pages are behind the ছোটদের door, the printables and the tools behind বানিয়ে ছাপুন
        $kidsDoor = $this->part($home, '/<section id="dnav-door-kids".*?<\/section>/s');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote($kids, '~').'"[^>]*>ছোটদের ছাপার পাতা</a>~u', $kidsDoor);
        $makeDoor = $this->part($home, '/<section id="dnav-door-make".*?<\/section>/s');
        $this->assertMatchesRegularExpression('~সব বাংলা টুল.*<a href="'.preg_quote(url('/free-printables').'/', '~').'"\s+lang="en"[^>]*>All free printables</a>~su', $makeDoor);
        // the phone's আরও sheet (D484): three tiles, the tools, the children's pages and the printables
        $tools = $this->part($home, '/<div[^>]*data-more-tools>.*?<\/div>/s');
        $this->assertSame(3, substr_count($tools, '<a href='));
        $this->assertStringContainsString('href="'.$kids.'"', $tools);
        $this->assertStringContainsString('Bingo, calendars, kids', $tools);
        // D487: the home page's tool strip is gone (the six doors are there); the footer's bottom line stays
        $this->assertStringNotContainsString('data-home="tools"', $home);
        $this->assertSame(6, substr_count($this->part($home, '/<section[^>]*data-home="doors".*?<\/section>/s'), 'data-door="'));
        $foot = $this->part($home, '/<footer.*?<\/footer>/s');
        $this->assertMatchesRegularExpression('~Free printables</a>.*?<a href="'.preg_quote($kids, '~').'"[^>]*lang="en"[^>]*>Kids printables</a>~s', $foot);

        // the tools hub: the alphabet sheet among the pages to print, a card for the kids pages, and a way down to the English block
        $hub = $this->get('/tools/')->assertOk()->getContent();
        $chhapa = $this->part($hub, '/<section class="tl-group" id="chhapa".*?<\/section>/s');
        $this->assertStringContainsString('<a href="'.$sheet.'" class="pc-a"', $chhapa);   // D484: the shared picture card
        $this->assertMatchesRegularExpression('~<b class="pc-t">বাংলা বর্ণমালা লেখার পাতা</b>\s*<span class="pc-b">স্বরবর্ণ, ব্যঞ্জনবর্ণ, সংখ্যা: ফুটকি ধরে লেখা</span>~u', $chhapa);
        $this->assertStringContainsString('<li><a href="#english" lang="en">English printables</a></li>', $hub);
        $en = $this->part($hub, '/<section class="tl-group" id="english".*?<\/section>/s');   // a strip that steps aside while the find box is in use
        $this->assertStringContainsString('<a href="'.$kids.'" class="tl-tile">', $en);
        $this->assertStringContainsString('ছোটদের ছাপার পাতা (ইংরেজিতে)</b><span>Coloring, tracing, worksheets</span>', $en);
        $this->get($sheet)->assertOk();

        // the children's section, the alphabet page, the worksheets page and the handwriting tool
        $section = $this->get('/category/'.Section::KIDS.'/')->assertOk()->getContent();
        $this->assertStringContainsString('<a href="'.$kids.'" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">ছাপার পাতা: রং করা, অক্ষর লেখা, অঙ্ক (ইংরেজিতে) →</a>', $section);
        $this->assertStringContainsString('<a href="'.$sheet.'" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বর্ণমালা লেখার পাতা →</a>', $section);
        $alphabet = $this->get('/bornomala/')->assertOk()->getContent();
        $this->assertStringContainsString('<a href="'.$sheet.'" class="inline-flex min-h-11 items-center underline">ছেপে নিন: বাংলা বর্ণমালা লেখার পাতা →</a>', $alphabet);
        $this->assertStringContainsString('<a href="'.$kids.'" class="inline-flex min-h-11 items-center underline">A B C আর 1 2 3 লেখার পাতা, রং করার পাতা (ইংরেজিতে) →</a>', $alphabet);
        $this->get('/janun/learn-bengali/worksheets/')->assertOk()->assertSee('<a href="'.$sheet.'"', false);
        $related = $this->part($this->get('/bangla-handwriting-sheet/')->assertOk()->getContent(), '/<ul class="tl-related">.*?<\/ul>/s');
        $this->assertStringContainsString('<a href="'.$sheet.'">', $related);
        $this->assertSame(4, substr_count($related, '<li>'), 'the list keeps its length');
        $this->assertStringNotContainsString($sheet, $this->part($this->get('/bijoy-converter/')->getContent(), '/<ul class="tl-related">.*?<\/ul>/s'));
    }

    public function test_a_search_started_from_an_english_page_stays_english(): void
    {
        // the header's box and the phone's search link carry en=1 on an English page, and nothing on a Bengali one
        // (D487: the header has one search box now, under the round button; it had two)
        $printables = $this->get('/free-printables/')->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($printables, '<input type="hidden" name="en" value="1">'));
        $this->assertStringContainsString('href="'.url('/search').'/?en=1"', $printables);
        $home = $this->get('/')->getContent();
        $this->assertStringNotContainsString('name="en"', $home);
        $this->assertStringNotContainsString('?en=1', $home);

        $r = $this->get('/search/?q=bingo&en=1')->assertOk();
        $html = $r->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('noindex', (string) $r->headers->get('X-Robots-Tag').$html);
        $this->assertStringNotContainsString('public', (string) $r->headers->get('Cache-Control'), 'search is never shared from a cache');
        $this->assertSame(1, substr_count($html, '<footer lang="en"'));
        $this->assertSame(1, preg_match('/<nav aria-label="Free printables"/', $html), 'the printables\' menu');
        $main = $this->part($html, '/<main id="main">.*?<\/main>/s');
        $this->assertStringContainsString('<h1 class="font-display text-4xl font-extrabold">Search</h1>', $main);
        $this->assertStringContainsString('placeholder="Search printables, worksheets, coloring pages"', $main);
        $this->assertStringContainsString('Pages, printables and tools</h2>', $main);
        $this->assertStringContainsString('data-search-pages', $main);
        $this->assertStringNotContainsString('data-search-filters', $main, 'the magazine\'s filters are left out');
        $this->assertStringContainsString('<input type="hidden" name="en" value="1">', $main, 'the next search stays English');
        $this->assertStringNotContainsString('খুঁজুন', $main);
        $this->assertStringNotContainsString('লেখা ·', $main);

        // nothing found, and no words yet: English too
        $none = $this->part($this->get('/search/?q=zzqqxx&en=1')->assertOk()->getContent(), '/<main id="main">.*?<\/main>/s');
        $this->assertStringContainsString('Nothing found for "zzqqxx".', html_entity_decode($none));
        $this->assertSame(0, preg_match('/\p{Bengali}/u', strip_tags($none)));
        $empty = $this->part($this->get('/search/?en=1')->assertOk()->getContent(), '/<main id="main">.*?<\/main>/s');
        $this->assertStringContainsString('Try one of these', $empty);
        $this->assertStringContainsString('?q=coloring%20pages&amp;en=1"', $empty);
        $this->assertSame(0, preg_match('/\p{Bengali}/u', strip_tags($empty)));

        // the page links keep en=1 and say "Next"
        foreach (range(1, 21) as $i) {
            $this->makePost(['slug' => 'river-'.$i, 'title' => 'River song '.$i]);
        }
        $many = $this->get('/search/?q=river&en=1')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~href="[^"]*en=1[^"]*page=2"[^>]*>Next →</a>~', $many);
        $this->assertStringContainsString('From the magazine · 21', $many);

        // without the flag the page is the Bengali one it was
        $bn = $this->get('/search/?q=bingo')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="bn">', $bn);
        $this->assertStringContainsString('<h1 class="font-display text-4xl font-extrabold">খুঁজুন</h1>', $bn);
        $this->assertStringContainsString('data-search-filters', $bn);
        $this->assertStringContainsString('<html lang="bn">', $this->get('/search/?q=bingo&en=yes')->getContent(), 'only en=1 counts');
    }

    public function test_tool_pages_show_the_way_on_before_the_tool_and_the_trail_names_kids(): void
    {
        // the "Next" link is repeated under the lede, before the tool and before any ad
        foreach (['/letter-b-tracing-worksheet/' => ['← Previous: Letter A', 'Next: Letter C →'], '/letter-a-tracing-worksheet/' => [null, 'Next: Letter B →'],
            '/number-2-worksheet/' => ['← Previous: Number 1', 'Next: Number 3 →'], '/reward-chart-printable/' => [null, 'Next: '], '/addition-worksheets/' => [null, 'Next: ']] as $path => [$before, $next]) {
            $html = $this->get($path)->assertOk()->getContent();
            $step = $this->part($html, '/<p class="tl-seq">.*?<\/p>/s');
            $this->assertStringContainsString($next, $step, $path);
            $before === null ? $this->assertStringNotContainsString('Previous', $step, $path) : $this->assertStringContainsString($before, $step, $path);
            $this->assertLessThan(strpos($html, 'tl-bench'), strpos($html, '<p class="tl-seq">'), $path.': above the tool');
            $this->assertSame(0, preg_match('/data-ad|adsbygoogle/', substr($html, strpos($html, '<main id="main">'), strpos($html, 'tl-bench') - strpos($html, '<main id="main">'))), $path.': never an ad above the tool');
            $this->assertSame(1, substr_count($html, 'class="tl-next"'), $path.': the link after the tool is still there');
        }

        // a page that lights Kids in the bar has Kids in its trail, in the page and in its data
        $kids = url('/kids').'/';
        $pack = '/'.\App\Support\ActivityPacks::slugs()[0].'/';
        foreach (['/printable-activities/', $pack, '/printable-mazes/', '/color-by-number/', '/word-scramble-maker/', '/word-search-maker/', '/name-tracing-worksheet/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $crumbs = $this->part($html, '/<nav aria-label="Breadcrumb" class="tl-crumbs">.*?<\/nav>/s');
            $this->assertMatchesRegularExpression('~Free Printables</a></li>\s*<li><a href="'.preg_quote($kids, '~').'" title="Kids">Kids</a></li>~', $crumbs, $path);
            $this->assertMatchesRegularExpression('~"name":"Free Printables"[^\]]*?"position":3,"name":"Kids","item":"[^"]*kids\\\\?/"~', $html, $path.': the BreadcrumbList matches');
        }
        // a page outside the children's section keeps its short trail
        $this->assertStringNotContainsString('title="Kids"', $this->part($this->get('/raffle-ticket-generator/')->getContent(), '/<nav aria-label="Breadcrumb" class="tl-crumbs">.*?<\/nav>/s'));

        // /kids/ (D484): the row of jump links gave way to the find box and the filter chips; each chip is a button, never an address
        $home = $this->get('/kids/')->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(4, preg_match_all('/<button type="button" class="lf-chip" data-lf-chip data-lf-facet="[a-z]+" data-lf-v="[a-z0-9-]+" aria-pressed="false">/', $home));
        foreach (['ages', 'season', 'all', 'about'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $home, 'the section exists');
        }
        // both English menus carry the cue for "more to the left"
        $this->assertSame(1, substr_count($home, 'data-en-nav-back'));
        $this->assertSame(1, substr_count($this->get('/category/english/')->getContent(), 'data-en-nav-back'));
    }
}
