<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** docs/SEO.md §1–4 — old WordPress URLs must keep working. */
class SeoUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_bengali_wordpress_slug_resolves_with_trailing_slash(): void
    {
        $post = $this->makePost(['slug' => 'কোনজন-তুমি', 'legacy_wp_id' => 20604]);

        $this->get('/'.rawurlencode('কোনজন-তুমি').'/')->assertOk()->assertSee('পরীক্ষার কবিতা');
        // WordPress stored lowercase percent-encoding; both cases must work.
        $this->get('/'.strtolower(rawurlencode('কোনজন-তুমি')).'/')->assertOk();
        $this->assertStringEndsWith('/', $post->url());
    }

    public function test_missing_trailing_slash_is_301_to_slashed_url(): void
    {
        $this->makePost(['slug' => 'kon-jon-tumi']);

        $this->get('/kon-jon-tumi?x=1')->assertStatus(301)->assertRedirect(url('/kon-jon-tumi').'/?x=1');
    }

    public function test_legacy_query_id_and_amp_redirect_to_canonical(): void
    {
        $post = $this->makePost(['slug' => 'old-post', 'legacy_wp_id' => 123]);

        $this->get('/?p=123')->assertStatus(301)->assertRedirect($post->url());
        $this->get('/old-post/amp/')->assertStatus(301)->assertRedirect($post->url());
    }

    public function test_redirect_table_and_gone(): void
    {
        $this->makePost(['slug' => 'new-home']);
        Redirect::create(['from_path' => '/category/fiction/', 'to_path' => '/category/short-stories/', 'status_code' => 301]);
        Redirect::create(['from_path' => '/spam-post/', 'to_path' => null, 'status_code' => 410]);

        $this->get('/category/fiction/')->assertStatus(301)->assertRedirect(url('/category/short-stories').'/');
        $this->get('/spam-post/')->assertStatus(410);
        $this->get('/nothing-here/')->assertNotFound();
    }

    public function test_unpublished_posts_are_not_public(): void
    {
        $this->makePost(['slug' => 'pending-one', 'status' => 'pending', 'published_at' => null]);
        $this->makePost(['slug' => 'future-one', 'published_at' => now()->addDay()]);

        $this->get('/pending-one/')->assertNotFound();
        $this->get('/future-one/')->assertNotFound();
    }

    public function test_post_has_title_description_canonical_and_jsonld(): void
    {
        $post = $this->makePost(['slug' => 'meta-check', 'seo_description' => 'একটি বর্ণনা, যা সম্পাদক নিজে লিখেছেন এবং যা যেমন আছে তেমনই থাকে।']);

        $html = $this->get('/meta-check/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.$post->url().'">', $html);
        $this->assertStringContainsString('<meta name="description" content="একটি বর্ণনা, যা সম্পাদক নিজে লিখেছেন এবং যা যেমন আছে তেমনই থাকে।">', $html);
        $this->assertStringContainsString('max-image-preview:large', $html);

        preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
        $graph = json_decode($m[1], true)['@graph'];
        $this->assertSame('CreativeWork', $graph[0]['@type']);
        $this->assertSame('Poetry', $graph[0]['genre']);
        $this->assertSame('BreadcrumbList', $graph[1]['@type']);
    }

    public function test_home_declares_periodical_with_issn(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('"issn":"2321-3035"', $html);
    }

    public function test_thin_author_pages_are_noindex(): void
    {
        $thin = Author::create(['slug' => 'thin', 'display_name' => 'Thin', 'published_count' => 1]);
        $rich = Author::create(['slug' => 'rich', 'display_name' => 'Rich', 'published_count' => 5]);
        $this->makePost([], $thin);
        $this->makePost([], $rich);

        $this->get('/author/thin/')->assertOk()->assertSee('noindex, follow', false);
        $this->get('/author/rich/')->assertOk()->assertSee('index, follow, max-image-preview:large', false);
    }

    public function test_sitemap_lists_only_published_posts_and_robots_points_to_it(): void
    {
        $this->makePost(['slug' => 'in-sitemap']);
        $this->makePost(['slug' => 'not-in-sitemap', 'status' => 'draft']);

        $this->get('/sitemap.xml')->assertOk()->assertSee('sitemap-posts-1.xml');
        $this->get('/sitemap-posts-1.xml')->assertOk()->assertSee(url('/in-sitemap').'/', false)->assertDontSee('not-in-sitemap');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'), false)->assertDontSee('Disallow: /wp-content');
        foreach (['/login', '/register', '/language/', '/csrf-token'] as $p) {   // D263
            $this->get('/robots.txt')->assertSee('Disallow: '.$p."\n", false);
        }
        $this->get('/robots.txt')->assertDontSee('Disallow: /fonts')->assertDontSee('Disallow: /build');   // CSS, JS and fonts stay open
    }

    public function test_staging_is_never_indexable(): void
    {
        config(['seo.indexable' => false]);
        $this->makePost(['slug' => 'staging-post']);

        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:');
        $this->get('/staging-post/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_live_site_has_no_blanket_noindex_header(): void
    {
        $this->makePost(['slug' => 'live-post']);

        $this->get('/live-post/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    /** D93: old member-profile pages (/user/{login}/?profiletab=…) 301 to the writer's page, never 404. */
    public function test_piece_pictures_are_described_by_their_titles(): void
    {
        // Seobility, 2026-11-30: 60 of 61 pictures on the home page had no description. A piece's picture is described by
        // its title, so Google Images can show it (the piece's own description wins when the editor wrote one).
        $p = $this->makePost(['slug' => 'nodir-dhare', 'title' => 'নদীর ধারে', 'featured_image_path' => 'media/n.jpg', 'featured_image_width' => 1200, 'featured_image_height' => 800]);
        $this->get('/nodir-dhare/')->assertOk()->assertSee('alt="নদীর ধারে"', false);
        $p->forceFill(['featured_image_alt' => 'নদীর ধারে নৌকো'])->saveQuietly();
        $this->get('/nodir-dhare/')->assertSee('alt="নদীর ধারে নৌকো"', false);
        $card = \Illuminate\Support\Facades\Blade::render('<x-title-card :post="$p" />', ['p' => $p->fresh()]);
        $this->assertStringContainsString('alt="নদীর ধারে"', $card);
        $this->assertStringContainsString('বাংলা অনলাইন সাহিত্য পত্রিকা | Bengali Magazine</title>', $this->get('/')->getContent());
    }

    public function test_site_audit_rules_hold(): void
    {
        // D347 (SEO crawl, 2026-11-30)
        $poetry = \App\Models\Section::firstOrCreate(['slug' => 'poetry'], ['name_bn' => 'কবিতা', 'format' => 'poem']);
        $writer = \App\Models\Author::create(['slug' => 'test-writer', 'display_name' => 'Test Writer']);
        foreach (range(1, 25) as $i) {
            $this->makePost(['slug' => 'k'.$i, 'title' => 'কবিতা '.$i, 'section_id' => $poetry->id, 'published_at' => now()->subDays($i)], $writer);
        }
        // page 2's canonical: the slashed path and only ?page=2 (not a redirect, not utm words)
        $this->get('/category/poetry/?page=2&utm_source=x')->assertOk()->assertSee('<link rel="canonical" href="'.\App\Support\Url::to('/category/poetry').'?page=2">', false)
            ->assertSee('পাতা ২');
        $this->get('/category/poetry/?page=9')->assertNotFound();
        // "last changed" follows the words, not any save
        $p = \App\Models\Post::where('slug', 'k1')->first();
        $p->forceFill(['noindex' => true])->save();
        $this->assertNull($p->fresh()->content_modified_at);
        $p->forceFill(['title' => 'কবিতা এক'])->save();
        $this->assertNotNull($p->fresh()->content_modified_at);
        // the sitemap lists only sections with live pieces
        \App\Models\Section::firstOrCreate(['slug' => 'anugolpo'], ['name_bn' => 'অণুগল্প', 'format' => 'prose']);
        $xml = $this->get('/sitemap-sections.xml')->getContent();
        $this->assertStringContainsString('/category/poetry/', $xml);
        $this->assertStringNotContainsString('/category/anugolpo/', $xml);
        // /@name without the slash reaches the writer page in one step
        $this->get('/@test-writer')->assertStatus(301)->assertHeader('Location', \App\Support\Url::to('/author/test-writer'));
    }

    public function test_picture_only_pieces_serials_and_the_edge_cache(): void
    {
        // D348: a piece that is only a picture stays out of Google and the sitemap
        $pic = $this->makePost(['slug' => 'golap', 'title' => 'Golap', 'body_html' => '<p><img src="/media/g.jpg" alt=""></p>']);
        $text = $this->makePost(['slug' => 'nodi-gaan', 'title' => 'নদীর গান', 'body_html' => '<p>নদী বয়ে যায় দূরে, আমি দাঁড়িয়ে থাকি।</p>']);
        $this->get('/golap/')->assertOk()->assertSee('noindex', false);
        $xml = $this->get('/sitemap-posts-1.xml')->getContent();
        $this->assertStringNotContainsString('/golap/', $xml);
        $this->assertStringContainsString('/nodi-gaan/', $xml);
        // an episode is part of its serial in the structured data
        $writer = \App\Models\User::factory()->create();
        $serial = \App\Models\Serial::create(['title' => 'নদীর ওপারে', 'slug' => 'nodir-opare', 'status' => 'active', 'day' => 6, 'user_id' => $writer->id]);
        $text->forceFill(['serial_id' => $serial->id, 'episode_no' => 2])->saveQuietly();
        $html = $this->get('/nodi-gaan/')->assertOk()->getContent();
        $this->assertStringContainsString('"@type":"CreativeWorkSeries"', $html);
        $this->assertStringContainsString('"position":2', $html);
        // Cloudflare answers from its copy while it fetches a fresh one (a piece: a day)
        $this->assertStringContainsString('stale-while-revalidate=86400', (string) $this->get('/nodi-gaan/')->headers->get('CDN-Cache-Control'));
    }

    public function test_old_member_profile_urls_go_to_the_writer_page(): void
    {
        $author = \App\Models\Author::create(['slug' => 'shee-maitree9', 'display_name' => 'Maitree Shee']);
        $this->makePost(['status' => 'published', 'published_at' => now()->subDay()], $author);
        $this->get('/user/shee.maitree9/?profiletab=posts')->assertRedirect($author->url())->assertStatus(301);
        $this->get('/user/Shee-Maitree9/')->assertRedirect($author->url());
        $this->get('/user/nobody-here/?profiletab=main')->assertStatus(301)->assertRedirect(url('/').'/');
        $this->get('/user/')->assertStatus(301);
    }
}
