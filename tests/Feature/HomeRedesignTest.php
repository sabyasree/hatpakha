<?php

namespace Tests\Feature;

use App\Ai\Honours;
use App\Models\Author;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Section;
use App\Models\Serial;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D368 (owner approved the phone mock-up, "build all of it"): the lower half of the home page, with pictures. */
class HomeRedesignTest extends TestCase
{
    use RefreshDatabase;

    private const COVER = ['featured_image_path' => 'media/covers/2026/11/aaaaaaaaaaaaaaaaaaaaaaaa.jpg', 'featured_image_width' => 1200, 'featured_image_height' => 800];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-02 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function fillTheHomePage(): array
    {
        $stories = Section::updateOrCreate(['slug' => 'short-stories'], ['name_bn' => 'গল্প', 'format' => 'prose', 'is_active' => true]);
        $travel = Section::updateOrCreate(['slug' => 'travel'], ['name_bn' => 'ভ্রমণ', 'format' => 'prose', 'is_active' => true]);
        $writer = Author::create(['slug' => 'moumita', 'display_name' => 'মৌমিতা পাল']);
        $pick = $this->makePost(['slug' => 'brishti', 'title' => 'বৃষ্টির দিন', 'published_at' => now()->subDays(20)] + self::COVER, $writer);
        Setting::put('home.pick', json_encode(['post_id' => $pick->id, 'note' => 'বর্ষার এমন ছবি অনেকদিন পড়িনি।'], JSON_UNESCAPED_UNICODE));
        foreach (range(1, 5) as $i) {
            $this->makePost(['slug' => 'notun-'.$i, 'title' => 'নতুন গল্প '.$i, 'format' => 'prose', 'section_id' => ($i % 2 ? $stories : $travel)->id,
                'body_html' => '<p>সকালের মুড়িতে নলেন গুড় সবে গলতে শুরু করেছে '.$i.'।</p>', 'published_at' => now()->subHours($i)] + ($i === 1 ? self::COVER : []), $writer);
        }
        $dhara = Section::firstOrCreate(['slug' => 'dharabahik'], ['name_bn' => 'ধারাবাহিক', 'format' => 'prose']);
        $s = Serial::create(['title' => 'লাল কাচ', 'genre' => 'অলৌকিক', 'status' => 'active', 'slug' => 'lal-kach', 'day' => 6]);
        $this->makePost(['slug' => 'ep1', 'title' => 'লাল কাচ (পর্ব ১): বারো নম্বর', 'serial_id' => $s->id, 'episode_no' => 1, 'section_id' => $dhara->id, 'published_at' => now()->subDays(2)]);
        Collection::create(['kind' => 'theme', 'title' => 'শীতের লেখা', 'slug' => 'shiter-lekha', 'status' => 'approved', 'approved_at' => now(), 'months' => [12],
            'post_ids' => [$pick->id]]);
        Honours::give($writer, 'month', 'ছোট ছবিতে বড় কথা বলেন।', false, $pick->id);
        foreach (range(1, 3) as $i) {
            Comment::create(['post_id' => $pick->id, 'author_name' => 'পাঠক '.$i, 'status' => 'approved', 'body' => 'গল্পটা পড়ে অনেকক্ষণ চুপ করে বসে ছিলাম, এমন লেখা আরও চাই। চিঠি '.$i]);
        }
        cache()->flush();

        return [$pick, $stories, $travel];
    }

    public function test_the_sections_come_in_the_approved_order_and_the_old_blocks_are_gone(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'home_3' => '3'], 'services.adsense.force' => true]);
        $this->asLiveSite();
        $this->fillTheHomePage();
        $html = $this->get('/')->assertOk()->getContent();

        $order = ['id="pick-h"', 'id="today-h"', 'data-ad-slot="3"', 'id="serials-h"', 'id="choose-h"', 'id="col-h"', 'data-ad-slot="1"',
            'id="writers-h"', 'id="letters-h"', 'data-ad-slot="2"', 'id="newsletter-home', 'id="janun-h"'];
        $at = array_map(fn ($needle) => strpos($html, $needle), $order);
        foreach ($order as $i => $needle) {
            $this->assertNotFalse($at[$i], $needle.' is on the page');
        }
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at, 'The mock-up\'s order');
        $this->assertLessThan(strpos($html, 'id="pick-h"'), strpos($html, 'data-hero'), 'The top of the page is unchanged: the poster first');

        foreach (['গল্পের পাতা', 'ভ্রমণের ডাকটিকিট', 'আরও আজকের লেখা', 'সম্মানিত লেখক', 'নতুন কলম: প্রথম লেখা', 'id="kids-h"', 'data-debut-strip', 'id="honoured-h"', 'id="milestones-h"', 'data-shelf="stories"', 'data-shelf="travel"'] as $gone) {
            $this->assertStringNotContainsString($gone, $html, $gone.' is no longer on the home page');
        }
    }

    public function test_the_pick_card_today_tiles_and_writers(): void
    {
        [$pick, $stories, $travel] = $this->fillTheHomePage();
        $html = $this->get('/')->getContent();

        $card = substr($html, strpos($html, 'id="pick-h"'), 4000);
        $this->assertStringContainsString('সম্পাদকের পছন্দ', $card);
        $this->assertStringContainsString('বৃষ্টির দিন', $card);
        $this->assertStringContainsString('বর্ষার এমন ছবি অনেকদিন পড়িনি।', $card);
        $this->assertStringContainsString(self::COVER['featured_image_path'], $card, 'The pick\'s cover');
        $this->assertStringContainsString('loading="lazy"', $card);

        $today = substr($html, strpos($html, 'id="today-h"'));
        $today = substr($today, 0, strpos($today, '</section>'));
        foreach (range(1, 4) as $i) {
            $this->assertStringContainsString('নতুন গল্প '.$i, $today, 'The four newest pieces');
        }
        $this->assertStringNotContainsString('নতুন গল্প 5', $today);
        $this->assertStringNotContainsString('বৃষ্টির দিন', $today);
        $this->assertStringContainsString('সকালের মুড়িতে নলেন গুড়', $today, 'The first one with its opening line');

        $choose = substr($html, strpos($html, 'id="choose-h"'));
        $choose = substr($choose, 0, strpos($choose, '</section>'));
        $this->assertStringContainsString($stories->url(), $choose);
        $this->assertStringContainsString($travel->url(), $choose);
        $this->assertStringNotContainsString('/bishoy/premer-golpo/', $choose, 'A topic page that is not live yet is not linked');
        $this->assertStringContainsString(\App\Support\Url::to('/bishoy'), $choose);

        $writers = substr($html, strpos($html, 'id="writers-h"'));
        $writers = substr($writers, 0, strpos($writers, '</section>'));
        $this->assertStringContainsString('মৌমিতা পাল', $writers);
        $this->assertStringContainsString('ছোট ছবিতে বড় কথা বলেন।', $writers);
        $this->assertStringContainsString($pick->url(), $writers, 'A button to the featured piece');

        $letters = substr($html, strpos($html, 'data-shelf="letters"'));
        $letters = substr($letters, 0, strpos($letters, '</section>'));
        $this->assertSame(1, substr_count($letters, ' hidden '), 'Two letters shown of the pool');
    }

    public function test_a_live_topic_gets_its_tile_and_the_page_has_three_ads(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2'], 'services.adsense.force' => true]);
        $this->asLiveSite();
        $this->fillTheHomePage();
        foreach (range(1, \App\Support\Topics::MIN) as $i) {
            $this->makePost(['slug' => 'bhut-'.$i, 'title' => 'ভূত '.$i, 'topics' => ['bhuter-golpo', 'premer-golpo'], 'published_at' => now()->subMonths($i)]);
        }
        \App\Support\Topics::forget();
        cache()->flush();
        $html = $this->get('/')->assertOk()->getContent();
        $choose = substr($html, strpos($html, 'id="choose-h"'));
        $choose = substr($choose, 0, strpos($choose, '</section>'));
        $this->assertStringContainsString('/bishoy/premer-golpo/', $choose, 'The love-story tile');
        $this->assertStringContainsString('/bishoy/bhuter-golpo/', $choose, 'The ghost-story chip');
        $this->assertStringContainsString('প্রেমের গল্প', $choose);
        $this->assertSame(3, substr_count($html, 'data-ad-slot="'), 'Three ads, as before');
    }
}
