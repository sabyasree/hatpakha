<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** The home page's pop-up magazine (D242; D487: five turns): five headlines, one real heading, drawn by the page itself. */
class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_real_heading_and_five_turns_that_are_not_headings(): void
    {
        Cache::flush();
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), 'the page keeps a single h1');
        $this->assertMatchesRegularExpression('/<h1 [^>]*>বাংলা অনলাইন সাহিত্য পত্রিকা<\/h1>/u', $html);   // D406: the searched words are the heading
        // D487: five turns, each a headline in two lines; none of them is a heading, and the ones not shown are inert
        foreach (['বাংলা ভাষার', 'নতুন হাওয়া', 'লিখুন প্রাণ খুলে', 'খেলুন রোজ', 'শেখান ছোটদের', 'নিজের মতো'] as $line) {
            $this->assertStringContainsString($line, $html);
        }
        $this->assertSame(5, preg_match_all('/<p class="hp-head"><b class="l1">[^<]+<\/b> <b class="l2">[^<]+<\/b><\/p>/u', $html));
        $this->assertSame(4, preg_match_all('/<div class="hp-slide"[^>]* inert aria-hidden="true"/', $html), 'the other turns are hidden from screen readers and from the keyboard');
    }

    public function test_it_is_light_and_still_for_readers_who_switch_motion_off(): void
    {
        Cache::flush();
        $html = $this->get('/')->assertOk()->getContent();
        $hero = substr($html, strpos($html, 'data-hero'), 40000);
        $hero = substr($hero, 0, strpos($hero, '</section>'));

        $this->assertStringNotContainsString('<img', $hero, 'no picture files in the hero');
        // D487: the banner's styles live in resources/css/platform.css; nothing moves unless motion is welcome
        $this->assertStringContainsString('prefers-reduced-motion: no-preference', file_get_contents(resource_path('css/platform.css')));
        $this->assertStringNotContainsString('<style', $hero);
        $this->assertStringContainsString('aria-hidden="true"', $hero);
        // D487 (the approved banner): the sticker says since when; still no count of years
        $this->assertStringContainsString('বাংলার নিজের ঠিকানা · ২০১২ থেকে', $hero);
        $this->assertStringNotContainsString('বছর ধরে', $hero);
    }
}
