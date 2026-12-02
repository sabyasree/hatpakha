<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Section;
use App\Models\Serial;
use App\Support\HomeRotation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Owner (2026-11-08): the home shelves change daily instead of showing the same pieces until something new appears. */
class HomeRotationTest extends TestCase
{
    use RefreshDatabase;

    private array $old = [];

    protected function setUp(): void
    {
        parent::setUp();
        $sec = Section::updateOrCreate(['slug' => 'short-stories'], ['name_bn' => 'গল্প', 'format' => 'prose']);
        foreach (range(1, 30) as $i) {
            $this->old[] = $this->makePost(['slug' => 'old-'.$i, 'title' => 'পুরনো গল্প '.$i, 'format' => 'prose', 'section_id' => $sec->id, 'published_at' => now()->subYears(3)->subDays($i)])->id;
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_new_pieces_first_then_archive_that_changes_daily_without_repeats(): void
    {
        $sec = Section::where('slug', 'short-stories')->first();
        $new = $this->makePost(['slug' => 'fresh', 'title' => 'নতুন গল্প', 'format' => 'prose', 'section_id' => $sec->id, 'published_at' => now()->subDays(2)])->id;

        $day1 = HomeRotation::today();
        $this->assertSame($new, $day1['stories'][0], 'A piece from the last three weeks comes first');
        $this->assertContains($new, $day1['fresh']);
        $this->assertCount(4 + HomeRotation::SPARE, $day1['stories'], 'Four shown plus spares for pieces this reader has read');
        $this->assertSame($day1, HomeRotation::today(), 'The same all day, so every cached copy agrees');

        Carbon::setTestNow(now()->addDay());
        $day2 = HomeRotation::today();
        $this->assertSame($new, $day2['stories'][0]);
        $this->assertEmpty(array_intersect(array_slice($day1['stories'], 1, 3), array_slice($day2['stories'], 1, 3)), 'Archive pieces shown yesterday rest for two weeks');
    }

    public function test_serials_are_featured_near_the_top_with_the_newest_episode(): void
    {
        $sec = Section::firstOrCreate(['slug' => 'dharabahik'], ['name_bn' => 'ধারাবাহিক', 'format' => 'prose']);
        $s = Serial::create(['title' => 'ছায়ার বাড়ি', 'logline' => 'রাতে টোকা পড়ে।', 'genre' => 'অলৌকিক', 'status' => 'active', 'slug' => 'chhayar-bari', 'day' => 6]);
        $this->makePost(['slug' => 'ep1', 'title' => 'ছায়ার বাড়ি (পর্ব ১): বন্ধ দরজা', 'serial_id' => $s->id, 'episode_no' => 1, 'section_id' => $sec->id, 'published_at' => now()->subDays(10)]);
        $this->makePost(['slug' => 'ep2', 'title' => 'ছায়ার বাড়ি (পর্ব ২): দ্বিতীয় রাত', 'serial_id' => $s->id, 'episode_no' => 2, 'section_id' => $sec->id, 'published_at' => now()->subDay()]);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('পর্ব ২: দ্বিতীয় রাত', $html, 'Straight to the newest episode');
        $this->assertStringContainsString('নতুন পর্ব', $html);
        $this->assertLessThan(strpos($html, 'id="choose-h"'), strpos($html, 'id="serials-h"'), 'Serials come before "কী পড়বেন আজ?"');
        $this->assertStringContainsString('href="'.\App\Models\Post::where('slug', 'ep2')->first()->url().'"', $html, 'The card opens the newest episode');
    }

    public function test_a_long_prose_pick_shows_only_its_opening_on_the_home_page(): void
    {
        // Owner (2026-11-09): a long essay as the editor's pick filled the whole home page.
        $long = '<p>'.str_repeat('শ্যামরায় মন্দিরের সামনে দাঁড়ালে প্রথমে চোখে পড়ে রং। ', 40).'</p><p>শেষ অনুচ্ছেদ যা দেখা উচিত নয়।</p>';
        $this->makePost(['slug' => 'pick', 'format' => 'prose', 'language' => 'bn', 'body_html' => $long]);
        $post = \App\Models\Post::where('slug', 'pick')->first();
        \App\Models\Setting::put('home.pick', json_encode(['post_id' => $post->id, 'note' => 'ভালো লেখা']));
        cache()->flush();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('পুরো লেখা পড়ুন', $html);
        $this->assertStringNotContainsString('শেষ অনুচ্ছেদ যা দেখা উচিত নয়', $html);
        $this->assertLessThan(500, mb_strlen(strip_tags(\App\Support\Excerpt::prose($long, 320))));
        $this->assertStringEndsWith('। …</p>', \App\Support\Excerpt::prose($long, 320), 'Cut at a full stop');
    }

    public function test_the_daily_piece_rotates_between_poems_stories_and_other_prose(): void
    {
        // Owner (2026-11-09): "it can be anything, why only poem?"
        $poetry = Section::firstOrCreate(['slug' => 'poetry'], ['name_bn' => 'কবিতা', 'format' => 'poem']);
        $travel = Section::updateOrCreate(['slug' => 'travel'], ['name_bn' => 'ভ্রমণ', 'format' => 'prose']);
        $this->makePost(['slug' => 'a-poem', 'title' => 'একটি কবিতা', 'format' => 'poem', 'section_id' => $poetry->id]);
        $this->makePost(['slug' => 'a-trip', 'title' => 'একটি ভ্রমণ', 'format' => 'prose', 'section_id' => $travel->id]);
        $seen = [];
        $start = now()->addDay();
        foreach ([0, 1, 2] as $d) {
            Carbon::setTestNow($start->copy()->addDays($d));
            cache()->flush();
            $html = $this->get('/')->getContent();
            preg_match('/id="pick-h"[^>]*>([^<]+)</u', $html, $m);
            $seen[] = trim($m[1] ?? '');
        }
        $this->assertContains('আজকের কবিতা', $seen);
        $this->assertContains('আজকের গল্প', $seen);
        $this->assertContains('আজকের লেখা', $seen);
    }

    /** D289 (owner, UX review): a pool in the page, the same for every guest; the browser picks per visit; ↻ for a new set (D368: the letters). */
    public function test_the_page_holds_a_pool_the_browser_orders_per_visit(): void
    {
        Carbon::setTestNow('2026-11-25 10:00:00');
        $post = \App\Models\Post::where('slug', 'old-1')->first();
        foreach (range(1, 5) as $i) {
            \App\Models\Comment::create(['post_id' => $post->id, 'author_name' => 'পাঠক '.$i, 'status' => 'approved',
                'body' => 'গল্পটা পড়ে অনেকক্ষণ চুপ করে বসে ছিলাম, এমন লেখা আরও চাই। চিঠি '.$i]);
        }
        $first = $this->get('/')->assertOk()->getContent();
        $second = $this->get('/')->getContent();
        $shelf = fn (string $html) => substr($html, strpos($html, 'data-shelf="letters"'), 4000);
        $this->assertSame($shelf($first), $shelf($second), 'The same page for every guest (it can be cached); the browser picks the order');
        $box = substr($first, strpos($first, 'data-shelf="letters"'));
        $box = substr($box, 0, strpos($box, '</section>'));
        $this->assertSame(5, substr_count($box, 'data-pid='), 'The whole pool is in the page');
        $this->assertSame(3, substr_count($box, ' hidden '), 'Two shown');
        $this->assertStringContainsString('data-reshuffle="letters"', $first);
        $this->assertStringContainsString("sessionStorage", $first);
    }
}
