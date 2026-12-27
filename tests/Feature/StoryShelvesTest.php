<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Section;
use App\Support\StoryShelves;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D526: shelves and answers under the story list and the story topics, and the season line on the pages US visitors find. */
class StoryShelvesTest extends TestCase
{
    use RefreshDatabase;

    private function stories(int $n): void
    {
        $sec = Section::firstOrCreate(['slug' => 'short-stories'], ['name_bn' => 'গল্প', 'format' => 'prose']);
        foreach (range(1, $n) as $i) {
            $post = $this->makePost(['slug' => 'golpo-'.$i, 'title' => 'গল্প নম্বর '.$i, 'format' => 'prose', 'section_id' => $sec->id, 'published_at' => Carbon::parse('2024-01-01 10:00:00')->addDays($i),
                'topics' => ['hasir-golpo'], 'topics_by' => 'desk']);
            Post::whereKey($post->id)->update(['likes_count' => $i <= 4 ? 10 + $i : 0, 'reading_minutes' => $i % 2 ? 3 : 12]);
        }
        Cache::flush();
    }

    public function test_the_story_page_has_shelves_and_answers_on_its_first_page_only(): void
    {
        $this->stories(30);
        $html = $this->get('/category/short-stories/')->assertOk()
            ->assertSee('<title>বাংলা গল্প ও ছোটগল্প (Bangla Golpo, Choto Golpo) | হাতপাখা</title>', false)   // the title people already click is unchanged
            ->getContent();
        foreach (['liked', 'short', 'hasir-golpo'] as $id) {
            $this->assertStringContainsString('id="tak-'.$id.'"', $html);
        }
        $this->assertStringContainsString('href="#tak-short"', $html);
        // the liked shelf: the four with likes, most liked first; the short shelf: only short ones, none shown twice
        $cut = fn (string $id) => substr($html, $a = strpos($html, '<section class="mt-12 scroll-mt-24" id="tak-'.$id.'"'), strpos($html, '</section>', $a) - $a);
        preg_match_all('#/golpo-(\d+)/"#', $cut('liked'), $liked);
        $this->assertSame(['4', '3', '2', '1'], $liked[1]);
        preg_match_all('#/golpo-(\d+)/"#', $cut('short'), $short);
        $this->assertSame(['29', '27', '25', '23', '21', '19'], $short[1]);
        // the answers are the same on the page and in its data, and the count is the real one
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        foreach (StoryShelves::faq(null, 30) as [$q, $a]) {
            $this->assertStringContainsString(e($q), $html);
            $this->assertStringContainsString(e($a), $html);
        }
        $this->assertStringContainsString('এখন ৩০টি লেখা', $html);

        $two = $this->get('/category/short-stories/page/2/');
        $two = $two->isOk() ? $two->getContent() : $this->get('/category/short-stories/?page=2')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="tak-', $two);
        $this->assertStringNotContainsString('FAQPage', $two);
    }

    public function test_a_story_topic_has_its_short_reads_and_other_lists_are_unchanged(): void
    {
        $this->stories(12);
        $this->get('/bishoy/hasir-golpo/')->assertOk()->assertSee('ছোট হাসির গল্প: ৫ মিনিটে পড়া যায়')->assertDontSee('id="tak-liked"', false)->assertSee('"@type":"FAQPage"', false);
        $this->makePost(['slug' => 'kobita']);
        $this->get('/category/poetry/')->assertOk()->assertDontSee('id="tak-', false)->assertDontSee('FAQPage', false);
    }

    public function test_a_page_us_visitors_find_names_what_classrooms_print_now(): void
    {
        Carbon::setTestNow('2027-01-05 12:00:00');
        foreach (['/the-raven-analysis/', '/january-2027-calendar/'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-season'), $page);
            $line = substr($html, strpos($html, 'data-season'), 900);
            $this->assertStringContainsString('/valentines-day-activities/"', $line, $page);
            $this->assertStringContainsString('/100th-day-of-school-activities/"', $line, $page);
            $this->assertStringContainsString('Winter activity sheets</a>', $line, $page);
            $this->assertStringNotContainsString('republic-day', $line, $page);
        }
    }
}
