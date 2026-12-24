<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D111: AdSense only where it belongs: the live site, allowed page types, never children's or account pages. */
class AdsTest extends TestCase
{
    use RefreshDatabase;

    private function slots(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'article' => '3', 'article_2' => '4', 'sidebar' => '5', 'list' => '6']]);
    }

    public function test_ads_txt_names_hatpakhas_publisher(): void
    {
        $this->assertSame("google.com, pub-4627594058272769, DIRECT, f08c47fec0942fa0\n", file_get_contents(public_path('ads.txt')));
    }

    public function test_no_ads_off_the_live_site(): void
    {
        $this->slots();
        config(['app.url' => 'https://new.hatpakha.com']);
        $post = $this->makePost(['slug' => 'a-poem']);
        $this->assertStringNotContainsString('adsbygoogle', $this->get($post->url())->getContent(), 'Staging never shows real ads');
    }

    public function test_piece_page_has_labelled_lazy_spots_after_the_text_and_none_on_the_first_screen(): void
    {
        $this->slots();
        $this->asLiveSite();
        $post = $this->makePost(['slug' => 'a-story', 'format' => 'prose', 'body_html' => '<p>'.str_repeat('গল্পের লাইন। ', 50).'</p>']);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('ca-pub-4627594058272769', $html);
        $this->assertStringNotContainsString('src="https://pagead2.googlesyndication.com', $html, 'D246: the ad script starts after the page has drawn');
        $this->assertStringContainsString("hpLater('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4627594058272769'", $html);
        $this->assertSame(2, substr_count($html, 'class="hp-ad-pending"'), 'Article and the wide-screen side ad; with no comments there is no second article ad (D371: it follows the comments, so the two never meet)');
        $this->assertStringContainsString('>বিজ্ঞাপন<', $html);
        $this->assertGreaterThan(strpos($html, 'গল্পের লাইন'), strpos($html, 'data-ad-slot="3"'), 'Never before or inside the text');
        $this->assertStringContainsString('min-[1280px]:flex', $html, 'The side ad only on laptop-wide screens (D167: from 1280px, narrow)');
        $this->assertStringContainsString('w-[160px]', $html);
        $this->assertStringContainsString('min-[1500px]:w-[300px]', $html);

        $post->forceFill(['no_ads' => true])->save();
        $this->assertStringNotContainsString('adsbygoogle', $this->get($post->url())->getContent(), 'The editor can switch ads off for a piece');
    }

    public function test_long_stories_get_one_ad_near_the_middle_at_a_paragraph_end(): void
    {
        $this->slots();
        config(['services.adsense.slots.article_mid' => '7']);
        $this->asLiveSite();
        $paras = collect(range(1, 40))->map(fn ($i) => '<p>অনুচ্ছেদ '.$i.' '.str_repeat('গল্পের লাইন। ', 25).'</p>')->implode("\n");
        $post = $this->makePost(['slug' => 'long-story', 'format' => 'prose', 'body_html' => $paras]);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-ad-slot="7"'), 'Exactly one mid-story ad');
        $mid = strpos($html, 'data-ad-slot="7"');
        $this->assertTrue(strpos($html, 'অনুচ্ছেদ 15 ') < $mid && $mid < strpos($html, 'অনুচ্ছেদ 26 '), 'Near the middle, never in the first screens');
        $this->assertSame(1, substr_count($html, 'অনুচ্ছেদ 20 '), 'The story itself is cut, not changed: every paragraph once');
        $this->assertMatchesRegularExpression('#</p></div>\s*<aside class="hp-ad my-12 !mb-2 !mt-10" aria-label="বিজ্ঞাপন">#', $html, 'Between whole paragraphs');
        $this->assertStringContainsString('লেখাটি চলছে', $html, 'Readers are told the story goes on after the ad');
        $this->assertSame(2, substr_count($html, 'data-side-ad'), 'D352: a long piece gets a second ad in the wide-screen margin');
        $this->assertSame(2, substr_count($html, 'data-ad-slot="5"'));
        $this->assertDoesNotMatchRegularExpression('/data-ad-slot="5"[^>]*data-ad-format="vertical"/', $html, 'D353: the margin ad takes any size that fits');
        $this->assertDoesNotMatchRegularExpression('/data-ad-slot="5"[^>]*full-width-responsive/', $html, 'and never stretches out of the margin');

        $short = $this->makePost(['slug' => 'short-story', 'format' => 'prose', 'body_html' => '<p>'.str_repeat('গল্পের লাইন। ', 300).'</p>']);
        $shortHtml = $this->get($short->url())->getContent();
        $this->assertStringNotContainsString('data-ad-slot="7"', $shortHtml, 'Short pieces: none');
        $this->assertSame(1, substr_count($shortHtml, 'data-side-ad'), 'A shorter piece keeps one margin ad');
        $poem = $this->makePost(['slug' => 'long-poem', 'format' => 'poem', 'body_html' => $paras]);
        $this->assertStringNotContainsString('data-ad-slot="7"', $this->get($poem->url())->getContent(), 'Poems: never');
        $post->forceFill(['no_ads' => true])->save();
        $this->assertStringNotContainsString('data-ad-slot="7"', $this->get($post->url())->getContent(), '"No ads" piece: none');
    }

    public function test_long_lists_get_an_ad_every_ten_and_long_years_one_partway(): void
    {
        $this->slots();
        $this->asLiveSite();
        $author = \App\Models\Author::create(['slug' => 'busy', 'display_name' => 'Busy Writer']);
        foreach (range(1, 24) as $i) {
            $this->makePost(['slug' => 'p'.$i, 'title' => 'লেখা '.$i, 'published_at' => now()->setDate(2016, 1 + intdiv($i - 1, 3), 5)], $author);
        }
        $page = $this->get('/author/busy/')->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(4, substr_count($page, 'data-ad-slot="6"'), 'Phone list every 10, grid every 6, and one at the end');
        $year = $this->get('/archive/2016/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($year, 'data-ad-slot="6"'), 'One ad partway down a long year');
        $this->assertNull(\App\Http\Controllers\ArchiveController::adAfter(collect([1 => 3, 2 => 4])), 'Short years: none');
        $this->assertSame(2, \App\Http\Controllers\ArchiveController::adAfter(collect([1 => 6, 2 => 6, 3 => 6])));
    }

    public function test_home_and_lists_have_ads_but_children_forms_and_info_pages_never(): void
    {
        $this->slots();
        $this->asLiveSite();
        $this->assertStringContainsString('data-ad-slot="1"', $this->get('/')->getContent());

        $kids = Section::where('slug', Section::KIDS)->first();
        $kidsPost = $this->makePost(['slug' => 'kids-rhyme', 'section_id' => $kids->id]);
        foreach ([$kidsPost->url(), '/bornomala/', '/category/chhotoder/', '/login/', '/register/'] as $url) {
            $this->assertStringNotContainsString('adsbygoogle', $this->get($url)->getContent(), $url);
        }
        $this->actingAs(User::factory()->create(['role' => Role::Writer]));
        $this->assertStringNotContainsString('adsbygoogle', $this->get('/account/')->getContent(), 'No ads on the account pages');
    }

    public function test_programs_driving_a_browser_get_no_analytics_ads_or_read_count(): void
    {
        // D354: Analytics showed most "desktop" users were programs (6 seconds, square 1600×1600 windows)
        $this->slots();
        $this->asLiveSite();
        $post = $this->makePost(['slug' => 'bot-check', 'format' => 'prose', 'body_html' => '<p>'.str_repeat('গল্পের লাইন। ', 50).'</p>']);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('window.hpBot = navigator.webdriver === true', $html);
        $this->assertStringContainsString('screen.width === screen.height', $html);
        $this->assertLessThan(strpos($html, "hpLater('https://pagead2"), strpos($html, 'window.hpBot ='), 'Decided before any Google script is asked for');
        $this->assertSame(substr_count($html, 'window.hpLater = window.hpLater ||'), substr_count($html, '{ if (window.hpBot) return;'), 'Every loader skips programs');
        $this->assertStringContainsString("if (window.hpBot) return;   // D354", $html, 'and the ad filler');
        $this->assertStringContainsString('!window.hpBot', file_get_contents(resource_path('js/app.js')), 'and the read counter');
    }

    public function test_an_empty_ad_spot_is_hidden_and_stories_from_4000_characters_get_the_mid_ad(): void
    {
        // D354
        // D361: hidden by the ad script once it is off the screen (a CSS rule hid it even while the reader looked at it)
        $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));
        $this->assertStringContainsString("getAttribute('data-ad-status') === 'unfilled'", $layout);
        $this->assertStringContainsString('if (!es[0].isIntersecting) { box.hidden = true;', $layout);
        $this->assertStringNotContainsString('data-ad-status="unfilled"', file_get_contents(resource_path('css/app.css')), 'No CSS rule that hides it at once');
        $this->slots();
        config(['services.adsense.slots.article_mid' => '7']);
        $this->asLiveSite();
        $paras = collect(range(1, 12))->map(fn ($i) => '<p>অনুচ্ছেদ '.$i.' '.str_repeat('গল্পের লাইন। ', 30).'</p>')->implode("\n");   // about 4,400 characters
        $post = $this->makePost(['slug' => 'mid-story', 'format' => 'prose', 'body_html' => $paras]);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('class="hp-ad ', $html);
        $this->assertSame(1, substr_count($html, 'data-ad-slot="7"'), 'A 4,400-character story now has the in-text ad');
        $this->assertGreaterThan(strpos($html, 'অনুচ্ছেদ 6 '), strpos($html, 'data-ad-slot="7"'), 'and never in the first screens');
    }

    public function test_the_new_pieces_page_has_an_ad_every_ten_and_one_at_the_end_at_most_three(): void   // D383
    {
        $this->slots();
        $this->asLiveSite();
        \Illuminate\Support\Carbon::setTestNow('2026-12-05 12:00:00');
        foreach (range(1, 20) as $i) {
            $this->makePost(['title' => 'নতুন '.$i, 'published_at' => \Illuminate\Support\Carbon::parse('2026-12-05 09:00:00')->subMinutes($i)]);
        }
        $page = $this->get('/notun-lekha/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($page, 'data-ad-slot="6"'), 'after the 10th, and one at the end (not after the 20th as well)');
        $this->assertStringNotContainsString('!my-6', $page);
        \Illuminate\Support\Carbon::setTestNow();
    }

    /**
     * The children's section (/kids/ and its hubs, App\Support\KidsHub): pages for adults, so normal ads, between
     * sections only: none above the first grid, none inside a list of tiles, at most three, each with its height kept.
     */
    public function test_the_childrens_landing_page_and_hubs_have_ads_between_sections_only(): void
    {
        config(['services.adsense.slots' => ['english' => '21', 'tool' => '22', 'tool_faq' => '23']]);
        \App\Support\KidsHub::reset();
        $this->assertStringNotContainsString('data-ad-slot', $this->get('/kids/')->assertOk()->getContent(), 'none off the live site');
        $this->asLiveSite();
        \App\Support\KidsHub::reset();
        $hubs = \App\Support\KidsHub::liveHubs();
        $this->assertNotEmpty($hubs);
        foreach (['kids', ...$hubs] as $slug) {
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $page = substr($html, strpos($html, '<article'), strpos($html, '</article>') - strpos($html, '<article'));
            $parts = explode('class="hp-ad ', $page);
            $this->assertGreaterThanOrEqual(2, count($parts), $slug.' has an ad');
            $this->assertLessThanOrEqual(4, count($parts), $slug.': at most three');
            foreach (['21', '22', '23'] as $slot) {
                $this->assertLessThanOrEqual(1, substr_count($page, 'data-ad-slot="'.$slot.'"'), $slug.': each unit once');
            }
            $this->assertSame(count($parts) - 1, substr_count($page, 'aria-label="Advertisement"'), $slug.': labelled in English');
            $this->assertSame(count($parts) - 1, substr_count($page, 'style="min-height: 250px"'), $slug.': the height is kept, so nothing jumps');
            // none above the first grid: the first list of tiles (or the age row) is complete before the first ad
            $this->assertMatchesRegularExpression('/class="(kd-ages|pc-grid)[^"]*".*?<li class="pc"|class="kd-ages"/s', $parts[0], $slug);   // D484: the shared picture card
            $this->assertGreaterThanOrEqual(6, substr_count($parts[0], '<li class="pc"') + substr_count($parts[0], 'class="kd-age"'), $slug.': at least six tiles before the first ad');
            // never inside a list: every list opened before an ad is closed before it
            $before = '';
            foreach (array_slice($parts, 0, -1) as $part) {
                $before .= $part;
                $this->assertSame(substr_count($before, '<ul'), substr_count($before, '</ul>'), $slug.': no ad inside a list of tiles');
                $this->assertSame(substr_count($before, '<section'), substr_count($before, '</section>') + ($slug === 'kids' && substr_count($before, 'id="skills"') && ! substr_count($before, 'id="activities"') ? 1 : 0), $slug.': between sections');
            }
            // the filter box is far above the first ad: a whole section lies between them
            if ($slug === 'kids') {
                $this->assertLessThan(strpos($page, 'id="season"'), strpos($page, 'data-tl-filter'));
                $this->assertLessThan(strpos($page, 'class="hp-ad '), strpos($page, 'id="skill-numbers"'));
            }
            // and the questions (things to tap) never touch an ad: a heading stands between
            $this->assertDoesNotMatchRegularExpression('#</aside>\s*</div>\s*<details#', $page, $slug);
        }
        \App\Support\KidsHub::reset();
    }
}
