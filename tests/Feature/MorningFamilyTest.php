<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Serial;
use App\Support\FamilyPack;
use App\Support\Morning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D441: /aaj/, today's Hatpakha on one page. D443: /poribar/, for the whole house. */
class MorningFamilyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 04:00:00');   // 9:30 in the morning in India
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_morning_page_shows_the_piece_of_the_day_todays_episode_and_the_games(): void
    {
        $piece = $this->makePost(['slug' => 'megher-chithi', 'title' => 'মেঘের চিঠি', 'published_at' => '2026-12-10 03:00:00']);
        $serial = Serial::create(['slug' => 'kuasha', 'title' => 'কুয়াশার শহর', 'status' => 'active', 'day' => 6, 'genre' => 'রহস্য', 'logline' => 'এক শহর।']);
        $today = $this->makePost(['slug' => 'kuasha-4', 'title' => 'কুয়াশার শহর (পর্ব ৪)', 'serial_id' => $serial->id, 'episode_no' => 4, 'format' => 'prose', 'published_at' => '2026-12-20 03:30:00']);
        $old = $this->makePost(['slug' => 'kuasha-3', 'title' => 'কুয়াশার শহর (পর্ব ৩)', 'serial_id' => $serial->id, 'episode_no' => 3, 'format' => 'prose', 'published_at' => '2026-12-19 03:30:00']);

        $res = $this->get('/aaj/')->assertOk()
            ->assertSee('আজকের হাতপাখা')->assertSee('রবিবার')->assertSee('মেঘের চিঠি')
            ->assertSee('কুয়াশার শহর')->assertSee($today->url(), false)->assertDontSee($old->url(), false)
            ->assertSee(url('/khela/aaj').'/', false)->assertSee(FamilyPack::url(), false)
            ->assertSee('<link rel="canonical" href="'.Morning::url().'"', false)->assertDontSee('noindex', false);
        $this->assertSame($piece->id, Morning::piece()?->id);
        $this->assertStringContainsString('s-maxage=300', (string) $res->headers->get('Cache-Control'));
    }

    public function test_a_day_with_nothing_new_still_has_a_page_and_no_empty_headings(): void
    {
        $this->get('/aaj/')->assertOk()->assertSee('আজকের খেলা')->assertDontSee('data-morning="episodes"', false)->assertDontSee('data-morning="fresh"', false)->assertDontSee('data-morning="piece"', false);
    }

    public function test_the_family_page_gives_the_weeks_lesson_poem_and_story_and_shows_no_ads(): void
    {
        $kids = Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের পাতা', 'format' => 'poem']);
        $poem = $this->makePost(['slug' => 'chhora-ek', 'title' => 'টাপুর টুপুর', 'section_id' => $kids->id, 'format' => 'poem']);
        $story = $this->makePost(['slug' => 'golpo-ek', 'title' => 'বেড়ালের বিয়ে', 'section_id' => $kids->id, 'format' => 'prose']);
        $lesson = FamilyPack::lesson();
        $this->assertNotNull($lesson);

        $this->get('/poribar/')->assertOk()
            ->assertSee('পরিবারের হাতপাখা')->assertSee('Bengali for the whole family')
            ->assertSee($lesson['title'])->assertSee($lesson['url'], false)->assertSee($lesson['sheet'], false)
            ->assertSee('টাপুর টুপুর')->assertSee('বেড়ালের বিয়ে')->assertSee($poem->url(), false)->assertSee($story->url(), false)
            ->assertSee(Morning::url(), false)
            ->assertDontSee('adsbygoogle', false);
        // the week's lesson is the same all week and another one the week after
        $this->assertSame($lesson, FamilyPack::lesson(FamilyPack::week()));
        $this->assertNotSame($lesson['url'], FamilyPack::lesson(FamilyPack::week() + 1)['url']);
    }

    public function test_every_link_of_the_family_page_opens(): void
    {
        foreach (['', 'parents', 'english', 'worksheets', 'alphabet-chart', 'flashcards', 'certificate'] as $page) {
            $this->get(parse_url(\App\Support\LearnCourse::url($page ?: null), PHP_URL_PATH))->assertOk();
        }
        $lesson = FamilyPack::lesson();
        $this->get(parse_url($lesson['url'], PHP_URL_PATH))->assertOk();
        $this->get(parse_url($lesson['sheet'], PHP_URL_PATH))->assertOk();
    }

    public function test_a_piece_cannot_take_the_two_addresses(): void
    {
        foreach (['aaj', 'poribar'] as $slug) {
            $this->assertNotSame($slug, $this->makePost(['slug' => $slug])->fresh()->slug);
        }
    }
}
