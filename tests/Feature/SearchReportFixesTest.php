<?php

namespace Tests\Feature;

use App\Support\BengaliWords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D447: fixes after the owner's search report of 2026-12-18: twin pieces in two languages, and word-page titles. */
class SearchReportFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 04:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_piece_and_its_twin_in_the_other_language_link_to_each_other(): void
    {
        $en = $this->makePost(['slug' => 'vidyasagar-the-social-reformer', 'title' => 'Vidyasagar, the Social Reformer', 'language' => 'en', 'format' => 'prose', 'published_at' => '2026-12-01 04:00:00']);
        $bn = $this->makePost(['slug' => 'vidyasagar-jiboni', 'title' => 'ঈশ্বরচন্দ্র বিদ্যাসাগর', 'format' => 'prose', 'published_at' => '2026-12-19 04:00:00']);
        $this->get($en->url())->assertOk()->assertDontSee('data-twin', false)->assertDontSee('hreflang', false);

        $bn->forceFill(['twin_post_id' => $en->id])->saveQuietly();   // named on one of the two only
        $this->get($bn->url())->assertOk()->assertSee('data-twin', false)->assertSee('Read in English: Vidyasagar, the Social Reformer')
            ->assertSee('<link rel="alternate" hreflang="en" href="'.$en->url().'">', false)->assertSee('<link rel="alternate" hreflang="bn" href="'.$bn->url().'">', false);
        $this->get($en->url())->assertOk()->assertSee('বাংলায় পড়ুন: ঈশ্বরচন্দ্র বিদ্যাসাগর')
            ->assertSee('<link rel="alternate" hreflang="bn" href="'.$bn->url().'">', false);

        // a twin that is not live, or in the same language, is not shown
        $bn->forceFill(['status' => 'draft'])->saveQuietly();
        $this->get($en->url())->assertOk()->assertDontSee('data-twin', false);
        $other = $this->makePost(['slug' => 'onno', 'title' => 'অন্য লেখা', 'published_at' => '2026-12-10 04:00:00']);
        $other->forceFill(['twin_post_id' => $this->makePost(['slug' => 'aro', 'published_at' => '2026-12-10 04:00:00'])->id])->saveQuietly();
        $this->get($other->url())->assertOk()->assertDontSee('data-twin', false);
    }

    public function test_word_page_titles_fit_and_say_what_people_type(): void
    {
        foreach (BengaliWords::TOPICS as $slug => $t) {
            $this->assertLessThanOrEqual(60, mb_strlen($t['title']), $slug);
        }
        $this->assertStringStartsWith('Family Members in Bengali', BengaliWords::TOPICS['family']['title']);
        $this->assertStringContainsString('Week Names', BengaliWords::TOPICS['days-of-the-week']['title']);
        $this->assertStringStartsWith('Colour Names in Bengali', BengaliWords::TOPICS['colours']['title']);
    }
}
