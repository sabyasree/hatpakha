<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Post;
use App\Models\Section;
use App\Seo\Seo;
use App\Support\WpContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** D486: the plain faults found by the read of every address in the live sitemap (2026-12-24). */
class SitemapCrawlFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-23 06:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_no_template_code_is_printed_on_any_lesson_set_print_page(): void
    {
        $seen = [];
        foreach (array_keys(\App\Support\LearnCourse::units()) as $unit) {
            $r = $this->get('/janun/learn-bengali/'.$unit.'/print/');
            if ($r->status() !== 200) {
                continue;
            }
            $this->assertStringNotContainsString('@if', $r->getContent(), $unit);
            $this->assertStringNotContainsString('@endif', $r->getContent(), $unit);
            // the notes promise answers on the last page exactly when that page is there
            $this->assertSame(str_contains($r->getContent(), '>উত্তর</h2>'), str_contains($r->getContent(), 'উত্তর শেষ পাতায়'), $unit);
            $seen[] = str_contains($r->getContent(), '>উত্তর</h2>');
        }
        $this->assertContains(true, $seen);   // at least one set has an answers page
        $this->get('/janun/learn-bengali/first-letters/print/')->assertOk()->assertSee('ছবি আর শব্দ মেলানো');
    }

    public function test_the_serials_chip_goes_straight_to_the_serials_page(): void
    {
        $this->assertStringEndsWith('/dharabahik/', (new Section(['slug' => 'dharabahik']))->url());
        $this->assertStringEndsWith('/category/poetry/', (new Section(['slug' => 'poetry']))->url());
    }

    public function test_a_bio_with_written_out_entities_reads_as_plain_text(): void
    {
        $a = Author::create(['slug' => 'amp-writer', 'display_name' => 'Amp Writer', 'bio' => 'Stories &amp; poems, &quot;since&quot; 2016']);
        $this->assertSame('Stories & poems, "since" 2016', $a->fresh()->bio);
    }

    public function test_old_plugin_tags_go_and_their_words_stay(): void
    {
        $this->assertSame('Before hidden words after', WpContent::convert('Before [sociallocker id="3"]hidden words[/sociallocker] after[WpProQuiz_toplist 2]'));
        $this->assertSame('[Bio] stays', WpContent::convert('[Bio] stays'));

        $post = $this->makePost(['slug' => 'old-tags', 'title' => 'Old tags']);
        DB::table('posts')->where('id', $post->id)->update(['body_html' => '<p>[sociallocker]Read on[/sociallocker]</p><p>[WpProQuiz_toplist 2]</p>']);
        (require database_path('migrations/2026_12_24_000100_old_shortcode_tags.php'))->up();
        $this->assertSame('<p>Read on</p><p></p>', DB::table('posts')->where('id', $post->id)->value('body_html'));
    }

    public function test_a_description_never_ends_in_a_broken_letter(): void
    {
        $post = $this->makePost(['slug' => 'cut', 'title' => 'কাটা', 'excerpt' => str_repeat('আলো আর ছায়ার গল্প। ', 5)."শেষ\u{FFFD}"]);
        $this->assertStringNotContainsString("\u{FFFD}", $post->metaDescription());
    }

    public function test_a_piece_kept_out_of_search_is_not_offered_as_the_next_piece(): void
    {
        $section = Section::firstOrCreate(['slug' => 'golpo'], ['name_bn' => 'গল্প', 'format' => 'story']);
        $writer = Author::create(['slug' => 'one-writer', 'display_name' => 'One Writer']);
        $shown = $this->makePost(['slug' => 'the-piece', 'title' => 'The Piece', 'section_id' => $section->id, 'published_at' => Carbon::parse('2026-12-01 05:00:00', 'UTC')], $writer);
        $this->makePost(['slug' => 'hidden-piece', 'title' => 'Hidden From Search', 'section_id' => $section->id, 'noindex' => true, 'published_at' => Carbon::parse('2026-12-10 05:00:00', 'UTC')], $writer);
        $this->makePost(['slug' => 'open-piece', 'title' => 'Open To Search', 'section_id' => $section->id, 'published_at' => Carbon::parse('2026-12-05 05:00:00', 'UTC')], $writer);

        $this->get($shown->url())->assertOk()->assertSee('Open To Search')->assertDontSee('Hidden From Search');
    }

    public function test_the_sitemap_lists_the_game_pages_it_had_missed(): void
    {
        $xml = $this->get('/sitemap-sections.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/khela/purono/</loc>', $xml);
        $this->assertStringContainsString('/khela/board/</loc>', $xml);
        $this->get('/khela/purono/')->assertOk();
        $this->get('/khela/board/')->assertOk();
    }

    public function test_the_festival_pages_point_at_each_other(): void
    {
        $this->assertStringContainsString("alternates: \$section === 'puja' ? ['en' => Url::to('/festivals')] : []", file_get_contents(app_path('Http/Controllers/JanunController.php')));
    }

    public function test_staging_says_noindex_in_the_tag_as_well_as_the_header(): void
    {
        $this->assertSame('index, follow, max-image-preview:large', (new Seo(title: 'x'))->robots());
        config(['seo.indexable' => false]);
        $this->assertSame('noindex, nofollow', (new Seo(title: 'x'))->robots());
    }

    public function test_the_favicon_is_a_real_file_and_the_manifest_has_its_type(): void
    {
        $this->assertGreaterThan(500, filesize(public_path('favicon.ico')));
        $this->assertStringContainsString('AddType application/manifest+json .webmanifest', file_get_contents(public_path('.htaccess')));
    }
}
