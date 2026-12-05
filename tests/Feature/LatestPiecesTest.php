<?php

namespace Tests\Feature;

use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D382: /notun-lekha/, the last five days of pieces, from the home page's "আজকের লেখা → সব নতুন লেখা". */
class LatestPiecesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-05 12:00:00');   // 17:30 in India, a Saturday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_home_link_and_the_menus_lead_to_the_page_not_the_archive(): void
    {
        foreach ([4, 5, 6] as $h) {   // one may become the poem of the day; the rest fill "আজকের লেখা"
            $this->makePost(['title' => 'আজকের কবিতা '.$h, 'published_at' => "2026-12-05 0{$h}:00:00"]);
        }
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/notun-lekha').'/"', $home);
        $this->assertStringContainsString('সব নতুন লেখা →', $home);
    }

    public function test_the_last_five_days_by_day_newest_first(): void
    {
        $this->makePost(['title' => 'শনিবারের কবিতা', 'published_at' => '2026-12-05 06:00:00']);
        $this->makePost(['title' => 'শুক্রবারের গল্প', 'published_at' => '2026-12-04 10:00:00']);
        // 19:00 UTC on the 1st is 00:30 on the 2nd in India: inside the five days
        $this->makePost(['title' => 'মাঝরাতের লেখা', 'published_at' => '2026-12-01 19:00:00']);
        $this->makePost(['title' => 'ছয় দিন আগের লেখা', 'published_at' => '2026-11-30 10:00:00']);
        $this->makePost(['title' => 'কালকের লেখা', 'published_at' => '2026-12-06 10:00:00']);   // not out yet
        $kids = Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের', 'format' => 'prose']);
        $this->makePost(['title' => 'ছোটদের ছড়া', 'published_at' => '2026-12-05 05:00:00', 'section_id' => $kids->id]);

        $html = $this->get('/notun-lekha/')->assertOk()->assertSee('গত পাঁচ দিনে প্রকাশিত ৩টি লেখা', false)->getContent();
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertStringNotContainsString('ছয় দিন আগের লেখা', $html);
        $this->assertStringNotContainsString('কালকের লেখা', $html);
        $this->assertStringNotContainsString('ছোটদের ছড়া', $html);
        // day headings in order: আজ, গতকাল, then the weekday (Wednesday the 2nd)
        $a = strpos($html, 'id="din-2026-12-05"');
        $b = strpos($html, 'id="din-2026-12-04"');
        $c = strpos($html, 'id="din-2026-12-02"');
        $this->assertTrue($a !== false && $a < $b && $b < $c);
        $this->assertTrue(strpos($html, 'শনিবারের কবিতা') < strpos($html, 'শুক্রবারের গল্প'));
        $this->assertStringContainsString('বুধবার', $html);
        // a day with nothing is shown, not linked
        $this->assertStringNotContainsString('din=2026-12-03', $html);

        // one day only: kept out of Google, canonical on the whole list
        $one = $this->get('/notun-lekha/?din=2026-12-04')->assertOk()->assertSee('noindex', false)->getContent();
        $this->assertStringContainsString('শুক্রবারের গল্প', $one);
        $this->assertStringNotContainsString('শনিবারের কবিতা', $one);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/notun-lekha').'/"', $one);
        // a day outside the five is ignored
        $this->get('/notun-lekha/?din=2026-11-30')->assertOk()->assertSee('শনিবারের কবিতা', false);
    }

    public function test_twenty_a_page_and_a_day_running_onto_the_next_page_says_so(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->makePost(['title' => 'পরখ-'.$i, 'published_at' => Carbon::parse('2026-12-05 08:00:00')->subMinutes($i)]);
        }
        $p1 = $this->get('/notun-lekha/')->assertOk()->getContent();
        $this->assertSame(20, substr_count($p1, 'পরখ-'), 'twenty rows');
        $this->assertStringContainsString('?page=2', $p1);
        $p2 = $this->get('/notun-lekha/?page=2')->assertOk()->assertSee('noindex', false)->assertSee('আগের পাতার পর', false)->getContent();
        $this->assertStringContainsString('পাতা ২', $p2);
        $this->get('/notun-lekha/?page=3')->assertNotFound();
    }

    public function test_five_quiet_days_still_show_the_newest_pieces(): void
    {
        $this->makePost(['title' => 'অনেক আগের কবিতা', 'published_at' => '2026-11-20 10:00:00']);
        $this->get('/notun-lekha/')->assertOk()->assertSee('গত পাঁচ দিনে নতুন লেখা আসেনি', false)->assertSee('অনেক আগের কবিতা', false);
    }

    public function test_the_page_is_in_the_sitemap(): void   // D383
    {
        $this->makePost(['published_at' => '2026-12-05 06:00:00']);
        $this->get('/sitemap-sections.xml')->assertOk()->assertSee(url('/notun-lekha').'/', false);
    }
}
