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

        // D487: "আজ হাতপাখায়" and the six doors come first, the first ad after them; the "কী পড়বেন আজ?" band is gone
        $order = ['id="aaj-h"', 'id="ja-ache-h"', 'data-ad-slot="3"', 'id="pick-h"', 'id="today-h"', 'id="serials-h"', 'id="col-h"', 'data-ad-slot="1"',
            'id="writers-h"', 'id="letters-h"', 'data-ad-slot="2"', 'id="newsletter-home', 'id="janun-h"'];
        $at = array_map(fn ($needle) => strpos($html, $needle), $order);
        foreach ($order as $i => $needle) {
            $this->assertNotFalse($at[$i], $needle.' is on the page');
        }
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at, 'The mock-up\'s order');
        $this->assertLessThan(strpos($html, 'id="aaj-h"'), strpos($html, 'data-hero'), 'The poster first');
        $this->assertStringNotContainsString('id="choose-h"', $html, 'D487: the six doors took the place of "কী পড়বেন আজ?"');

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
        // D490: the first card of "আজ হাতপাখায়" is the piece of the day (here the editor's pick), the one /aaj/ names;
        // it is not repeated in the list of new pieces
        $card1 = substr($html, strpos($html, 'data-today-card="piece"'), 1500);
        $this->assertStringContainsString('বৃষ্টির দিন', $card1);
        $this->assertStringNotContainsString('বৃষ্টির দিন', $today);
        $this->assertStringNotContainsString('বৃষ্টির দিন', $today);
        $this->assertStringContainsString('সকালের মুড়িতে নলেন গুড়', $today, 'The first one with its opening line');

        // D487: the section tiles of "কী পড়বেন আজ?" are gone; the six doors lead on from here
        $this->assertStringNotContainsString('data-home="choose"', $html);
        $this->assertSame(6, substr_count($html, 'data-door="'));

        $writers = substr($html, strpos($html, 'id="writers-h"'));
        $writers = substr($writers, 0, strpos($writers, '</section>'));
        $this->assertStringContainsString('মৌমিতা পাল', $writers);
        $this->assertStringContainsString('ছোট ছবিতে বড় কথা বলেন।', $writers);
        $this->assertStringContainsString($pick->url(), $writers, 'A button to the featured piece');

        $letters = substr($html, strpos($html, 'data-shelf="letters"'));
        $letters = substr($letters, 0, strpos($letters, '</section>'));
        $this->assertSame(1, substr_count($letters, ' hidden '), 'Two letters shown of the pool');
    }

    public function test_the_page_has_three_ads_and_no_topic_tiles(): void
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
        $this->assertStringNotContainsString('id="choose-h"', $html, 'D487: no topic tiles on the home page any more');
        $this->assertSame(3, substr_count($html, 'data-ad-slot="'), 'Three ads, as before');
    }

    /** Owner-approved computer layout (2026-12-02): one markup; the phone keeps D368's order, a computer gets the 12-column grid. */
    public function test_the_computer_layout_keeps_the_phone_order_and_adds_the_grid(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'home_3' => '3'], 'services.adsense.force' => true]);
        $this->asLiveSite();
        [$pick] = $this->fillTheHomePage();
        \App\Models\Issue::create(['slug' => '2020-10', 'title' => 'শারদীয়া ১৪২৭', 'status' => 'published', 'published_at' => Carbon::parse('2020-10-20 03:30:00')]);
        $pick->update(['issue_id' => \App\Models\Issue::first()->id]);
        cache()->flush();
        $html = $this->get('/')->assertOk()->getContent();

        // the front grid: D487 moved the games and পাঠকের কলম into "আজ হাতপাখায়", so a visitor has no rail:
        // the pick takes 1–8 and the issue 9–12 from 1280px; at 1024px the issue is a strip under the pick
        $front = substr($html, strrpos(substr($html, 0, strpos($html, 'data-home="front"')), '<div class="contents'));
        $front = substr($front, 0, strpos($front, 'data-home="bands"'));
        $this->assertStringContainsString('lg:grid-cols-12', $front);
        $this->assertMatchesRegularExpression('/<section class="[^"]*lg:row-\[3\/9\][^"]*lg:col-span-12 xl:col-span-8[^"]*"[^>]*data-home="pick"/', $front, 'The pick');
        $this->assertMatchesRegularExpression('/<section class="[^"]*lg:col-span-12 lg:row-start-9[^"]*xl:col-\[9\/13\][^"]*"[^>]*data-home="issue"/', $front, 'The issue');
        $this->assertStringNotContainsString('data-home="game"', $front, 'D487: the games are a card of "আজ হাতপাখায়", not a box in the rail');
        $this->assertMatchesRegularExpression('/<a [^>]*data-today-card="games"[^>]*data-home="game"|<a [^>]*data-home="game"[^>]*data-today-card="games"/', $html);
        $this->assertStringContainsString('সাম্প্রতিক সংখ্যা', $front, 'An old issue is not called this month\'s');
        $this->assertStringNotContainsString('>এই মাসের সংখ্যা<', $front);
        $this->assertStringContainsString('অক্টোবর ২০২০', $front);
        $this->assertStringContainsString(\App\Support\Url::to('/sonkha/2020-10/boi'), $front, 'পত্রিকা খুলুন');
        $this->assertStringNotContainsString('data-ad-slot', $front, 'No ad in the first screen');

        // ads: three; D487: the first comes after "আজ হাতপাখায়" and the doors, before the front grid; the other two
        // each in their own full-width row of the bands, never inside a band's cell
        $this->assertSame(3, substr_count($html, 'data-ad-slot="'));
        $this->assertGreaterThan(strpos($html, 'id="ja-ache-h"'), strpos($html, 'data-ad-slot="'));
        $this->assertLessThan(strpos($html, 'data-home="front"'), strpos($html, 'data-ad-slot="'));
        $this->assertSame('3', substr($html, strpos($html, 'data-ad-slot="') + 14, 1));
        $this->assertSame(2, preg_match_all('/<aside class="hp-ad my-12 [^"]*lg:col-span-12 lg:my-0 lg:w-full lg:max-w-\[970px\]/', $html));

        // a computer's order of the bands; the source (the phone's order) is unchanged (first test)
        $orders = ['data-home="today"' => 1, 'data-home="serials"' => 2, 'data-home="collection"' => 5,
            'data-ad-slot="1"' => 6, 'data-home="writers"' => 7, 'data-home="letters"' => 8, 'data-ad-slot="2"' => 9, 'data-home="janun"' => 11];
        foreach ($orders as $needle => $n) {
            $at = strpos($html, $needle);
            $from = strrpos(substr($html, 0, $at), str_starts_with($needle, 'data-ad-slot') ? '<aside' : '<');
            $tag = substr($html, $from, strpos($html, '>', $from) - $from);   // the opening tag
            $this->assertStringContainsString('lg:order-'.$n.' ', $tag, $needle);
        }
        $this->assertLessThan(strpos($html, 'data-home="front"'), strpos($html, 'data-hero'), 'The poster first');
    }

    public function test_a_new_issue_is_this_months_and_a_signed_in_reader_gets_the_rail_link(): void
    {
        $this->fillTheHomePage();
        $issue = \App\Models\Issue::create(['slug' => '2026-11', 'title' => 'অগ্রহায়ণ সংখ্যা', 'status' => 'published', 'published_at' => Carbon::parse('2026-11-15 03:30:00')]);
        $this->makePost(['slug' => 'in-issue', 'issue_id' => $issue->id, 'published_at' => now()->subDays(10)]);
        cache()->flush();
        $html = $this->get('/')->assertOk()->getContent();
        $box = substr($html, strpos($html, 'data-home="issue"'), 8000);
        $box = substr($box, 0, strpos($box, '</section>'));
        $this->assertStringContainsString('এই মাসের সংখ্যা', $box);
        $this->assertStringNotContainsString('সাম্প্রতিক সংখ্যা', $box);

        // C1: the phone strip stays above the poster; a computer shows the same link at the top of the rail
        $me = \App\Models\User::factory()->create(['reading_history' => true]);
        $half = $this->makePost(['slug' => 'adhek', 'title' => 'অর্ধেক পড়া গল্প', 'published_at' => now()->subDays(30)]);
        \Illuminate\Support\Facades\DB::table('reading_history')->insert(['user_id' => $me->id, 'post_id' => $half->id, 'progress' => 40, 'read_at' => Carbon::parse('2026-12-01 20:00:00')]);
        $html = $this->actingAs($me)->get('/')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'data-hero'), strpos($html, 'id="resume-h"'), 'The phone strip above the poster');
        $this->assertMatchesRegularExpression('/<section class="[^"]*lg:hidden"[^>]*aria-labelledby="resume-h"/', $html);
        $rail = substr($html, strpos($html, 'data-home="resume-rail"') - 400, 1200);
        $this->assertStringContainsString('hidden ', $rail);
        $this->assertStringContainsString('lg:row-start-4', $rail);
        $this->assertStringContainsString($half->url().'#resume-40', $rail);
    }

    /** Staging (2026-12-02) showed a festival greeting and a shop's advert as readers' letters. */
    public function test_greetings_adverts_links_and_numbers_are_not_readers_letters(): void
    {
        [$pick] = $this->fillTheHomePage();
        $spam = [
            'Happy Holi 2020 In Advance দোল পূর্ণিমা, Happy Holi to all my friends and family members!',
            'স্বপ্নবাড়ী বাংলাদেশী অনলাই শপিং সাইট, এখানে সব কিছু পাওয়া যায় সবচেয়ে কম দামে, আজই দেখুন।',
            'খুব সুন্দর লেখা, আরও পড়তে চাইলে আমাদের পাতায় আসুন www.example.com এ, ধন্যবাদ সবাইকে।',
            'লেখাটা ভালো লাগল, যোগাযোগের জন্য ফোন করুন ৯৮৩০১ ২৩৪৫৬ নম্বরে, সন্ধ্যার পরে পাবেন।',
            'দারুণ অফার! আজই অর্ডার করুন, বাড়িতে পৌঁছে যাবে, লেখাটার মতোই মিষ্টি আমাদের মিষ্টি।',
        ];
        foreach ($spam as $i => $body) {
            Comment::create(['post_id' => $pick->id, 'author_name' => 'স্প্যাম '.$i, 'status' => 'approved', 'body' => $body, 'created_at' => Carbon::parse('2026-12-01 10:00:00')]);
        }
        cache()->flush();
        $html = $this->get('/')->assertOk()->getContent();
        $letters = substr($html, strpos($html, 'data-shelf="letters"'));
        $letters = substr($letters, 0, strpos($letters, '</section>'));
        $this->assertStringContainsString('গল্পটা পড়ে অনেকক্ষণ চুপ করে বসে ছিলাম', $letters, 'Real letters stay');
        $this->assertStringNotContainsString('স্প্যাম', $letters);

        foreach ($spam as $body) {
            $this->assertFalse(\App\Support\HomeLetters::ok($body), $body);
        }
        $this->assertTrue(\App\Support\HomeLetters::ok('দিঘা থেকে ফেরার পথে তাজপুর গিয়েছিলাম কিছুক্ষণের জন্য। আপনার বর্ণনায় আরও সজীব হয়ে উঠল তাজপুরের স্মৃতি।'));
        $this->assertTrue(\App\Support\HomeLetters::ok('খুব ভালো লিখেছো। আমার খুব ভালো লাগার জায়গা উত্তরাখণ্ড, ২০১৯ সালে গিয়েছিলাম। আবার সুযোগ করে যাবো।'), 'A year is not a phone number');
        $this->assertFalse(\App\Support\HomeLetters::ok('ভালো'), 'Too short');
    }
}
