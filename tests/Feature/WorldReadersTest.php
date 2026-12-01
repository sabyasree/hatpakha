<?php

namespace Tests\Feature;

use App\Models\FestivalTime;
use App\Support\BengaliBasics;
use App\Support\NameScript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D359: English pages for readers anywhere: the name tool, festivals in English, numbers and phrases. */
class WorldReadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_known_names_use_the_list_and_others_are_spelt_by_sound(): void
    {
        $this->assertSame('অলিভিয়া', NameScript::write('olivia')['bn']);
        $this->assertTrue(NameScript::write('Olivia')['known']);
        $this->assertSame('মেরি জেন', NameScript::write('Mary-Jane')['bn']);
        foreach (['Mike' => 'মাইক', 'Grace' => 'গ্রেস', 'Scott' => 'স্কট', 'Yuki' => 'ইউকি', 'Diego' => 'ডিয়েগো', 'Hugo' => 'হুগো', 'Wendy' => 'ওয়েন্ডি'] as $en => $bn) {
            $this->assertSame($bn, NameScript::spell(strtolower($en)), $en);
        }
        $this->assertFalse(NameScript::write('Hiroshi')['known'], 'Spelt by sound is said to be a guess');
        $this->assertNull(NameScript::write('<>1234!'), 'Nothing left once only letters are kept');
        $this->assertSame('script', NameScript::clean('<script>1234'), 'Tags and digits are dropped');
        $this->assertSame(['ভ', 'bh (v)', false], NameScript::tiles('ভি')[0]);
        $this->assertSame(['ি', 'i', true], NameScript::tiles('ভি')[1], 'A vowel sign is marked');
    }

    public function test_the_name_page_shows_the_name_and_card_and_is_not_indexed_with_a_name(): void
    {
        $this->get('/your-name-in-bengali/')->assertOk()->assertSee('Your name in Bengali')
            ->assertDontSee('noindex', false)->assertSee('<html lang="en">', false);
        $html = $this->get('/your-name-in-bengali/?name=Olivia')->assertOk()->getContent();
        $this->assertStringContainsString('অলিভিয়া', $html);
        $this->assertStringContainsString('data-yn-card', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex', $html, 'A page with a name is not indexed');
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'/your-name-in-bengali/">', $html);
        $this->assertStringContainsString('Bengali has no &quot;v&quot;', $html);
        $this->get('/your-name-in-bengali/?name='.urlencode('<b>x</b>'))->assertOk()->assertDontSee('<b>x</b>', false);
    }

    public function test_ads_never_come_before_the_tool_on_the_name_page(): void
    {
        config(['services.adsense.slots' => ['list' => '6', 'article_2' => '4'], 'services.adsense.force' => true]);
        $html = $this->get('/your-name-in-bengali/?name=Emma')->getContent();
        // D361: both on the English unit (it falls back to the list unit until the owner creates it)
        $this->assertSame(2, substr_count($html, 'data-ad-slot="6"'));
        $this->assertGreaterThan(strpos($html, 'data-yn-card'), strpos($html, 'data-ad-slot="6"'), 'The first ad comes after the name and the card');
        $this->assertGreaterThan(strpos($html, 'Popular names in Bengali'), strrpos($html, 'data-ad-slot="6"'));
        $empty = $this->get('/your-name-in-bengali/')->getContent();
        $this->assertGreaterThan(strpos($empty, 'How English names become Bengali'), strpos($empty, 'data-ad-slot="6"'), 'D361: with no name yet, never on the first screen');
    }

    public function test_a_festival_in_english_uses_the_checked_times_and_links_to_its_bengali_twin(): void
    {
        FestivalTime::create(['festival' => 'saraswati', 'cycle' => 2027, 'position' => 0, 'label' => 'পঞ্চমী তিথি', 'day' => '2027-02-11',
            'starts_at' => '2027-02-10 21:34:00', 'ends_at' => '2027-02-11 21:48:00', 'status' => 'verified']);
        $html = $this->get('/festivals/saraswati-puja-2027/')->assertOk()->getContent();
        $this->assertStringContainsString('Thu 11 Feb 2027', $html);
        $this->assertStringContainsString('Panchami tithi', $html);
        $this->assertStringContainsString('Wed 10 Feb 2027, 4:34 pm', $html, 'New York time');
        $this->assertStringContainsString('hreflang="bn" href="'.url('/').'/janun/puja/saraswati-puja-2027/"', $html);
        $bn = $this->get('/janun/puja/saraswati-puja-2027/')->assertOk()->getContent();
        $this->assertStringContainsString('hreflang="en" href="'.url('/').'/festivals/saraswati-puja-2027/"', $bn);
        $this->get('/festivals/')->assertOk()->assertSee('Saraswati Puja');
        $this->get('/festivals/durga-puja-2027/')->assertNotFound();   // no checked times yet: no page
    }

    public function test_numbers_and_phrases(): void
    {
        $this->assertCount(100, BengaliBasics::NUMBERS);
        $this->assertCount(100, BengaliBasics::NUMBERS_SAY);
        $this->assertSame('ঊনত্রিশ', BengaliBasics::NUMBERS[29]);
        $this->assertSame('একশো', BengaliBasics::NUMBERS[100]);
        $this->get('/janun/learn-bengali/numbers/')->assertOk()->assertSee('নিরানব্বই')->assertSee('niranobboi')->assertSee('Bangladesh');
        $this->get('/janun/learn-bengali/phrases/')->assertOk()->assertSee('ধন্যবাদ')->assertSee('dhonnobad');
    }
}
