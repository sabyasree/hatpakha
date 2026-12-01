<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Support\Ads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D361: the ad plan the owner approved after the UX, marketing and SEO reviews (A-2, A-4, A-5, B1–B7, E). */
class AdPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Kolkata'));
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'article' => '3', 'article_2' => '4', 'sidebar' => '5', 'list' => '6'], 'services.adsense.force' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_own_units_fall_back_until_the_owner_creates_them(): void
    {
        $this->assertSame('6', Ads::slot('games'));
        $this->assertSame('6', Ads::slot('reference'));
        $this->assertSame('1', Ads::slot('home_3'));
        config(['services.adsense.slots.games' => '77']);
        $this->assertSame('77', Ads::slot('games'), 'Once set, the own unit is used');
    }

    public function test_every_ad_keeps_48px_and_a_line_from_what_is_above_it(): void
    {
        $this->makePost(['slug' => 'nodi']);
        $html = $this->get('/nodi/')->getContent();
        $this->assertMatchesRegularExpression('/<aside class="hp-ad my-12[^"]*" aria-label="বিজ্ঞাপন">\s*\{\{--|<aside class="hp-ad my-12/', $html);
        $this->assertStringContainsString('border-t border-rule pt-2 text-center text-[11px]', $html);
        $this->assertStringContainsString('top-[100svh]', $html, 'A-2: the margin ad starts a full screen down');
    }

    public function test_pages_that_had_no_ad_now_carry_one(): void
    {
        $a = Author::create(['slug' => 'lekhok', 'display_name' => 'লেখক']);
        foreach (range(1, 3) as $i) {
            $this->makePost(['slug' => 'p'.$i, 'published_at' => now()->subDays($i)], $a);
        }
        $this->assertStringContainsString('data-ad-slot="6"', $this->get('/author/lekhok/')->getContent(), 'B3: a writer with 3 pieces');
        $this->assertStringContainsString('data-ad-slot="6"', $this->get('/lekhok/')->getContent(), 'B3: the writers list');
        $this->assertStringContainsString('data-ad-slot="6"', $this->get('/archive/')->getContent(), 'B3: the archive');
    }

    public function test_home_has_a_third_ad_after_more_of_today(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-ad-slot="1"'), 'B1: home and home_3 (home_3 uses the home unit until its own is set)');
        $this->assertSame(1, substr_count($html, 'data-ad-slot="2"'));
    }

    public function test_the_game_ad_sits_in_the_result_card(): void
    {
        $html = $this->get('/khela/dhadha/')->assertOk()->getContent();
        $card = strpos($html, 'data-khela-done');
        $ad = strpos($html, 'data-ad-slot="6"');
        $this->assertNotFalse($ad);
        $this->assertGreaterThan($card, $ad, 'B2: inside the result card, shown only when the game is over');
        $this->assertLessThan(strpos($html, 'নতুন খেলা আসবে রাত বারোটায়'), $ad);
    }

    public function test_the_typing_and_english_pages_have_the_margin_ad(): void
    {
        $this->assertStringContainsString('data-ad-slot="5"', $this->get('/bangla-typing/')->getContent(), 'B7');
        $this->assertStringContainsString('data-ad-slot="5"', $this->get('/janun/learn-bengali/phrases/')->getContent(), 'B7');
    }

    /** 2026-12-01 (owner: "I can't see any ad on /kolom/"): পাঠকের কলম had none; ads after the picks and before the past weeks, never by the form. */
    public function test_the_readers_column_has_ads_away_from_its_form(): void
    {
        $weeks = [];
        foreach (['bristi' => 3, 'chithi' => 2] as $slug => $ago) {
            $w = \App\Models\ReaderPrompt::create(['slug' => $slug, 'kind' => 'letter', 'title' => 'বিষয় '.$slug, 'ask' => 'লিখুন', 'max_chars' => 600,
                'status' => 'published', 'opens_at' => now()->subDays($ago * 7), 'closes_at' => now()->subDays($ago * 7 - 5), 'published_at' => now()->subDays($ago * 7 - 6)]);
            foreach (range(1, 10) as $i) {
                \App\Models\ReaderEntry::create(['reader_prompt_id' => $w->id, 'name' => 'পাঠক '.$i, 'body' => 'লেখা নম্বর '.$i, 'sender_hash' => $slug.$i, 'status' => 'picked']);
            }
            $weeks[] = $w;
        }
        $html = $this->get('/kolom/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-ad-slot="6"'), 'after the picks and before the past weeks');
        $this->assertGreaterThan(strpos($html, 'id="picks"'), strpos($html, 'data-ad-slot="6"'), 'never above the picks or the form');

        $week = $this->get($weeks[0]->url())->assertOk()->getContent();
        $this->assertSame(2, substr_count($week, 'data-ad-slot="6"'), 'a week\'s own page: between the 5th and 6th of ten, and after them');
        $this->assertLessThan(strpos($week, 'লেখা নম্বর 6'), strpos($week, 'data-ad-slot="6"'));
    }
}
