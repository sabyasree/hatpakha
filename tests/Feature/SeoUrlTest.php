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

    // ---------- D482: the SEO audit of 2026-12-24 ----------

    /** The JSON-LD nodes of a page. */
    private function ld(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m), 'the page has structured data');

        return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR)['@graph'];
    }

    private function ldTypes(string $path): array
    {
        return array_column($this->ld($this->get($path)->assertOk()->getContent()), '@type');
    }

    public function test_d482_cached_menus_keep_paths_and_never_the_host_of_another_request(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-24 10:00:00');
        $post = $this->makePost(['slug' => 'megh-brishti']);
        \App\Models\Section::where('slug', 'poetry')->update(['in_top_bar' => true, 'nav_group' => 'literature', 'is_active' => true]);
        \Illuminate\Support\Facades\Cache::flush();

        // a request under a foreign host fills the caches
        $first = $this->get('http://preview.example.test/megh-brishti/')->assertOk()->getContent();
        $this->assertStringContainsString('http://preview.example.test/category/poetry/', $first);
        \App\Models\Section::allLinks();
        \App\Models\Section::navLinks();
        \App\Models\Page::footerLinks();
        foreach (['sections.menu.v2', 'sections.all', 'sections.nav', 'pages.footer'] as $key) {
            $this->assertTrue(\Illuminate\Support\Facades\Cache::has($key), $key.' is cached');
            $this->assertStringNotContainsString('example.test', json_encode(\Illuminate\Support\Facades\Cache::get($key)), $key.' keeps no host');
            $this->assertStringNotContainsString('http', json_encode(\Illuminate\Support\Facades\Cache::get($key)), $key.' keeps paths only');
        }

        // the next request, under the site's own host, shows its own host in every menu link
        $second = $this->get('http://localhost/megh-brishti/')->assertOk()->getContent();
        $this->assertStringNotContainsString('preview.example.test', $second);
        $this->assertStringContainsString('href="http://localhost/category/poetry/"', $second);
        $this->assertSame('http://localhost/category/poetry/', \App\Models\Section::menu()['top'][0][1]);
        $this->assertSame('http://localhost/category/poetry/', \App\Models\Section::allLinks()[0][1]);

        // the helper: a path (or an address cached before the change) comes back on this request's host, with its slash
        $this->assertSame('/a/b/?x=1#top', \App\Support\Url::path('https://other.test/a/b/?x=1#top'));
        $this->assertSame('http://localhost/a/b/', \App\Support\Url::here('https://other.test/a/b/'));
        $this->assertSame('http://localhost/a/b/', \App\Support\Url::here('/a/b'));

        // a writer's story and a magazine line under a game: the same rule
        $story = \App\Support\WriterHome::story($post->authors->first());
        $this->assertSame($post->url(), $story['events'][0]['url']);
        $this->assertStringNotContainsString('http', json_encode(\Illuminate\Support\Facades\Cache::get(\App\Support\WriterHome::key($post->authors->first()->id))));
    }

    public function test_d482_only_the_headline_font_is_preloaded_and_english_pages_fetch_no_bengali_font(): void
    {
        $this->makePost(['slug' => 'megh-brishti']);
        $preloads = fn (string $html) => (preg_match_all('#<link rel="preload" href="[^"]*/fonts/([^"]+)" as="font"#', $html, $m) ? $m[1] : []);

        $this->assertSame(['anek-bangla-bengali.woff2'], $preloads($this->get('/megh-brishti/')->assertOk()->getContent()));
        $english = $this->get('/free-printables/')->assertOk()->getContent();
        $this->assertSame(['anek-bangla-latin.woff2'], $preloads($english));
        $this->assertStringContainsString('<html lang="en">', $english);
        // the layout's fixed marks stay as they are
        $this->assertStringContainsString('<body class="', $english);
        $this->assertStringContainsString('<main id="main">', $english);
    }

    public function test_d482_menus_and_breadcrumbs_link_the_indexed_calendar_and_holiday_pages(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-24 10:00:00');   // from 1 November the calendar opens on next year
        $this->assertSame(2027, \App\Support\Printables::calendarYear());
        $this->assertSame(url('/printable-calendar-2027').'/', \App\Support\Printables::link('printable-calendar'));
        $this->assertSame(url('/federal-holidays-2027').'/', \App\Support\Printables::link('federal-holidays'));

        // which page is the original has not changed (D393)
        $this->get('/printable-calendar/')->assertOk()->assertSee('<link rel="canonical" href="'.url('/printable-calendar-2027').'/">', false);
        $this->get('/federal-holidays/')->assertRedirect(url('/federal-holidays-2027').'/');

        foreach (['/free-printables/', '/january-2027-calendar/', '/federal-holidays-2026/', '/printable-calendar-2026/', '/daily-routine-chart-for-kids/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('href="'.url('/printable-calendar').'/"', $html, $path.' links the year page, not /printable-calendar/');
            $this->assertStringNotContainsString('href="'.url('/federal-holidays').'/"', $html, $path.' links the year page, not the redirect');
        }
        $crumbs = collect($this->ld($this->get('/january-2027-calendar/')->getContent()))->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
        $this->assertSame(url('/printable-calendar-2027').'/', $crumbs[2]['item']);
        $crumbs = collect($this->ld($this->get('/federal-holidays-2026/')->getContent()))->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
        $this->assertSame(url('/federal-holidays-2027').'/', $crumbs[2]['item']);
        // this year's page is not named twice in its own trail
        $crumbs = collect($this->ld($this->get('/printable-calendar-2027/')->getContent()))->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
        $this->assertSame(1, collect($crumbs)->where('item', url('/printable-calendar-2027').'/')->count());
    }

    public function test_d482_titles_stay_within_sixty_characters_where_the_words_allow(): void
    {
        $t = fn (string $title, string $lang = 'bn', bool $usa = false, bool $one = false) => (new \App\Seo\Seo(title: $title, lang: $lang, usa: $usa, oneLanguage: $one))->fullTitle();

        // English: the site's name in English; left off when the whole would pass 60
        $this->assertSame('Bingo Card Generator | Hatpakha', $t('Bingo Card Generator', usa: true));
        $this->assertSame('Where the Mind is Without Fear: Summary & Meaning | Hatpakha', $t('Where the Mind is Without Fear: Summary & Meaning', 'en'), 'exactly 60 still fits');
        $this->assertSame('On the Seashore of Endless Worlds: Summary & Meaning', $t('On the Seashore of Endless Worlds: Summary & Meaning', 'en'));
        $this->assertSame('Light, My Light: Meaning | Hatpakha', $t('Light, My Light: Meaning', 'en'), 'an English page never carries the Bengali name');
        $this->assertSame('September 2027 Calendar Printable with Holidays (Free PDF)', $t('September 2027 Calendar Printable with Holidays (Free PDF)', usa: true));
        // still over 60 without the name: a closing ": Free Printable" goes, and the name comes back when it fits
        $this->assertSame('Republic Day & Independence Day Coloring Pages | Hatpakha', $t('Republic Day & Independence Day Coloring Pages: Free Printable', usa: true));
        // a page that added the name itself is measured the same way
        $this->assertSame('English to Bengali Date Converter: Bangladesh, West Bengal', $t('English to Bengali Date Converter: Bangladesh, West Bengal | Hatpakha', 'en'));
        $this->assertSame('GPA Calculator | Hatpakha', $t('GPA Calculator | Hatpakha', 'en'));
        $this->assertSame('Write for Hatpakha', $t('Write for Hatpakha', 'en'));

        // Bengali: the name stays; a tool page titled in both languages keeps its Bengali part when over 60
        $this->assertSame('লেখার ডাক | হাতপাখা', $t('লেখার ডাক'));
        $this->assertSame('বাংলা টুলস · Bangla Tools | হাতপাখা', $t('বাংলা টুলস · Bangla Tools', one: true), 'a short title keeps both languages');
        $this->assertSame('বিজয় থেকে ইউনিকোড কনভার্টার | হাতপাখা', $t('বিজয় থেকে ইউনিকোড কনভার্টার · Bijoy to Unicode Converter', one: true));
        $this->assertSame('এ-কার, ও-কার · বাংলা শিখি ৮ | হাতপাখা', $t('এ-কার, ও-কার · Vowel signs: e-kar, o-kar, oi-kar, ou-kar · বাংলা শিখি ৮', one: true));
        // a page that puts the English words first on purpose (calendar, festival, holiday pages) is left as written
        $this->assertSame('Bengali Calendar 2026-27 · বাংলা ক্যালেন্ডার ১৪৩৩: মাস ও পার্বণ | হাতপাখা', $t('Bengali Calendar 2026-27 · বাংলা ক্যালেন্ডার ১৪৩৩: মাস ও পার্বণ'));
        $this->assertSame('হাতপাখা আড্ডা', $t('হাতপাখা আড্ডা'));

        // on the pages themselves: the h1 and the share title are not touched
        $html = $this->get('/bijoy-converter/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<title>(.*?)</title>#', $html, $m));
        $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode($m[1])));
        $this->assertStringContainsString('Bijoy to Unicode', $html, 'the English name is still on the page');
        $this->assertStringContainsString('hreflang="en"', $html, 'its English page carries the English title');
        // a tool page with no English twin keeps both languages, or the English words would be in no title
        $this->get('/land-measurement-converter/acre-to-decimal/')->assertOk()->assertSee('Acre to Decimal (Shotok) Converter | হাতপাখা</title>', false);
        $html = $this->get('/letter-a-tracing-worksheet/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<title>(.*?)</title>#', $html, $m));
        $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode($m[1])));
    }

    public function test_d482_a_description_ends_on_a_whole_sentence_or_clause_never_a_dangling_word(): void
    {
        $cut = fn (string $text) => \App\Seo\Seo::cut($text, 155);

        $this->assertSame('Short text stays.', $cut('Short text stays.'));
        // the old cut ended "…Sunday or Monday start. No"
        $long = 'Free printable September 2027 calendar: one page with room to write in every day, US federal holidays marked. Letter or A4, Sunday or Monday start. No sign-up.';
        $this->assertSame('Free printable September 2027 calendar: one page with room to write in every day, US federal holidays marked. Letter or A4, Sunday or Monday start.', $cut($long));
        // no sentence end in the second half: the last clause
        $this->assertSame('"My Song Has Put Off Her Adornments", Gitanjali poem 7 by Rabindranath Tagore: full text, summary, line-by-line meaning, themes',
            $cut('"My Song Has Put Off Her Adornments", Gitanjali poem 7 by Rabindranath Tagore: full text, summary, line-by-line meaning, themes, literary devices and questions and answers.'));
        // no clause either: whole words, and no connective left hanging
        $out = $cut(str_repeat('word ', 28).'and the for of to another few words here that run on past the limit');
        $this->assertLessThanOrEqual(155, mb_strlen($out));
        $this->assertSame(0, preg_match('/\b(and|the|for|of|to)$/', $out), $out);
        // Bengali: the দাঁড়ি ends a sentence
        $bn = str_repeat('হাতপাখায় রোজ নতুন লেখা পড়ুন। ', 6).'আরও অনেক কিছু আছে যা এখানে ধরে না';
        $this->assertStringEndsWith('পড়ুন।', $cut($bn));
        $this->assertLessThanOrEqual(155, mb_strlen($cut($bn)));

        // the pages the audit named now fit whole
        foreach (['/january-2027-calendar/', '/september-2027-calendar/', '/tagore/gitanjali/', '/tagore/gitanjali/my-song-has-put-off-her-adornments/', '/janun/learn-bengali/english/', '/janun/learn-bengali/alphabet-chart/', '/janun/learn-bengali/phrases/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, preg_match('#<meta name="description" content="([^"]*)">#', $html, $m), $path);
            $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($m[1])), $path);
            $this->assertMatchesRegularExpression('/[.)]$/', html_entity_decode($m[1]), $path.' ends on a full stop');
        }
    }

    public function test_d482_the_home_page_is_in_the_pages_sitemap(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-24 10:00:00');
        $this->makePost(['slug' => 'megh-brishti', 'published_at' => '2026-12-20 06:00:00']);

        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<url>\s*<loc>'.preg_quote(url('/').'/', '#').'</loc>\s*<lastmod>([^<]+)</lastmod>#', $xml, $m), 'the home page, dated by the newest piece');
        $this->assertStringStartsWith('2026-12-20', $m[1]);
    }

    public function test_d482_hubs_name_their_pages_and_game_pages_say_what_they_are(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-24 10:00:00');
        $this->makePost(['slug' => 'megh-brishti', 'title' => 'মেঘ বৃষ্টি']);
        $list = function (string $path): array {
            $nodes = $this->ld($this->get($path)->assertOk()->getContent());
            $found = collect($nodes)->map(fn ($n) => ($n['@type'] ?? '') === 'ItemList' ? $n : ($n['mainEntity'] ?? null))->filter(fn ($n) => ($n['@type'] ?? '') === 'ItemList')->first();
            $this->assertNotNull($found, $path.' has an ItemList');
            foreach ($found['itemListElement'] as $i => $item) {
                $this->assertSame($i + 1, $item['position']);
                $this->assertStringEndsWith('/', $item['url']);
                $this->assertNotSame('', $item['name']);
            }

            return $found['itemListElement'];
        };

        $this->assertCount(26, $list('/alphabet-tracing-worksheets/'));
        $this->assertSame(url('/letter-a-tracing-worksheet').'/', $list('/alphabet-tracing-worksheets/')[0]['url']);
        $this->assertCount(10, $list('/number-tracing-worksheets/'));
        $months = $list('/printable-calendar-2027/');
        $this->assertCount(12, $months);
        $this->assertSame(url('/january-2027-calendar').'/', $months[0]['url']);
        $this->assertCount(count(\App\Support\Dorkhasto::slugs()), $list('/bangla-application-letter/'));
        foreach (['land-measurement-converter', 'bangla-invitation-card', 'gpa-calculator'] as $tool) {
            $this->assertCount(count(\App\Support\ToolLandings::pages($tool)), $list('/'.$tool.'/'));
        }
        $this->assertCount(count(\App\Support\Gitanjali::POEMS), $list('/tagore/gitanjali/'));
        $this->assertCount(count(\App\Support\BengaliWords::TOPICS), $list('/janun/learn-bengali/words/'));
        $this->assertSame(url('/megh-brishti').'/', $list('/category/poetry/')[0]['url']);
        $this->assertSame(url('/archive/2026').'/', $list('/archive/')[0]['url']);
        $this->assertContains(url('/janun/bangla-calendar/1433').'/', array_column($list('/janun/bangla-calendar/'), 'url'));
        $games = array_column($list('/khela/aaj/'), 'url');
        $this->assertSame(url('/khela').'/', $games[0]);
        $this->assertContains(url('/khela/shobdojobdo').'/', $games);
        // a page of one letter kind lists nothing; an English tool page neither
        $this->assertNotContains('ItemList', $this->ldTypes('/letter-a-tracing-worksheet/'));

        // the games: where the page sits, and that it is a free game (as /first-lines/ says)
        foreach (['/khela/', '/khela/dhadha/', '/khela/shobdojobdo/', '/khela/shobdojobdo/sohoj/', '/khela/quiz/', '/khela/lorai/'] as $path) {
            $nodes = collect($this->ld($this->get($path)->assertOk()->getContent()));
            $app = $nodes->firstWhere('@type', 'WebApplication');
            $this->assertSame('GameApplication', $app['applicationCategory'] ?? null, $path);
            $this->assertSame('0', $app['offers']['price']);
            $this->assertSame(url($path), rtrim($app['url'], '/'), $path);
            $crumbs = $nodes->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
            $this->assertSame(url('/khela/aaj').'/', $crumbs[1]['item'], $path);
            $this->assertSame($app['url'], end($crumbs)['item'], $path);
        }
        foreach (['/khela/aaj/', '/khela/board/', '/khela/purono/', '/khela/dol/', '/kolom/', '/app/', '/adda/niyom/'] as $path) {
            $this->assertContains('BreadcrumbList', $this->ldTypes($path), $path);
        }
        $this->assertNotContains('WebApplication', $this->ldTypes('/khela/board/'), 'a leaderboard is not a game');
    }

    public function test_d482_no_internal_link_goes_to_a_missing_page_or_through_a_redirect(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-24 10:00:00');

        $rules = $this->get('/adda/niyom/')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/contact-us').'/"', $rules);
        $this->assertStringNotContainsString('href="'.url('/contact').'/"', $rules);

        // the full pack's address redirects without a subscriber's key: no link carries it (the script adds the key)
        foreach (['/alphabet-tracing-worksheets/', '/letter-a-tracing-worksheet/', '/number-1-worksheet/', '/attendance-sheet-printable/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(0, preg_match('#href="[^"]*/printables/pack/#', $html), $path);
            $this->assertStringContainsString('data-pl-url="'.url('/printables/pack'), $html, $path.' still tells the script where the pack is');
            $this->assertStringContainsString('data-pl-open', $html);
        }
        $this->get('/printables/pack/alphabet-tracing-worksheets/')->assertRedirect(url('/alphabet-tracing-worksheets').'/#pack');   // the old address still answers

        // /festivals/ exists only while a festival page is live
        $this->get('/festivals/')->assertNotFound();
        $this->assertStringNotContainsString('href="'.url('/festivals').'/"', $this->get('/janun/learn-bengali/english/')->assertOk()->getContent());

        // worksheet PDF addresses are redirects to print pages: their links say nofollow
        $html = $this->get('/janun/learn-bengali/worksheets/')->assertOk()->getContent();
        $this->assertGreaterThan(0, preg_match_all('#<a href="[^"]*/janun/learn-bengali/pdf/[^"]*"([^>]*)>#', $html, $m));
        foreach ($m[1] as $rest) {
            $this->assertStringContainsString('rel="nofollow"', $rest);
        }
    }

    public function test_d482_no_menu_heading_comes_before_the_h1(): void
    {
        $this->makePost(['slug' => 'megh-brishti']);
        \App\Models\Section::where('slug', 'poetry')->update(['in_top_bar' => true, 'nav_group' => 'literature']);

        foreach (['/', '/megh-brishti/', '/free-printables/', '/khela/aaj/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('#<h1\b#', $html), $path.' has one h1');
            $this->assertSame(0, preg_match('#<h[2-6]\b#', substr($html, 0, strpos($html, '<h1'))), $path.': no heading before the h1');
            // the menu panels keep their names for screen readers; D484: an English page has no Bengali menu at all
            if ($path === '/free-printables/') {
                $this->assertStringNotContainsString('dnav-porun-h', $html);

                continue;
            }
            $this->assertStringContainsString('aria-labelledby="dnav-porun-h"', $html);
            $this->assertMatchesRegularExpression('#<p id="dnav-porun-h" class="sr-only">#', $html);
        }
    }

    public function test_d482_english_pages_carry_the_english_name_and_locale(): void
    {
        $head = function (string $path): array {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#', $html, $t);
            preg_match('#og:locale" content="([^"]*)"#', $html, $l);

            return [html_entity_decode($t[1]), $l[1], $html];
        };

        foreach (['/tagore/gitanjali/', '/tagore/gitanjali/light-my-light/', '/janun/learn-bengali/words/', '/janun/learn-bengali/flashcards/', '/your-name-in-bengali/', '/bijoy-converter/en/', '/free-printables/'] as $path) {
            [$title, $locale] = $head($path);
            $this->assertStringNotContainsString('হাতপাখা', $title, $path);
            $this->assertSame('en_US', $locale, $path);
        }
        $this->assertSame('Tagore Poems in English: Gitanjali Summaries & Meanings', $head('/tagore/gitanjali/')[0]);
        $this->assertSame('Bengali Alphabet Flashcards: Printable PDF | Hatpakha', $head('/janun/learn-bengali/flashcards/')[0]);
        // pages for readers in India stay en_IN; Bengali pages bn_IN
        $this->assertSame('en_IN', $head('/author-profile/')[1]);
        $this->assertSame('en_IN', $head('/republic-day-drawing/')[1]);
        $this->assertSame('bn_IN', $head('/bijoy-converter/')[1]);
    }

    public function test_d482_articles_name_a_picture_and_pairs_name_a_default_page(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-24 10:00:00');
        // a piece without a large cover: the section's share card, the page's own og:image
        $this->makePost(['slug' => 'megh-brishti', 'format' => 'story', 'body_html' => '<p>'.str_repeat('মেঘ করেছে আকাশ জুড়ে। ', 40).'</p>']);
        $html = $this->get('/megh-brishti/')->assertOk()->getContent();
        $work = collect($this->ld($html))->first(fn ($n) => in_array($n['@type'], ['Article', 'CreativeWork'], true));
        preg_match('#og:image" content="([^"]*)"#', $html, $og);
        $this->assertSame($og[1], $work['image']);
        // a reference page: its share card
        $page = \App\Models\JanunPage::create(['key' => 'chhondo-test', 'section' => 'sahityo', 'kind' => 'guide', 'slug' => 'chhondo-test', 'title' => 'ছন্দ কাকে বলে',
            'status' => 'published', 'publish_at' => '2026-12-01 10:00:00', 'body' => ['intro' => 'ক', 'sections' => []]]);
        $this->assertSame(asset('images/og/card-janun.jpg'), \App\Seo\JsonLd::janunPage($page)[0]['image']);

        // twitter mirrors on every page
        $this->assertStringContainsString('<meta name="twitter:title" content="', $html);
        $this->assertStringContainsString('<meta name="twitter:description" content="', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="'.$og[1].'">', $html);
        $this->assertStringNotContainsString('hreflang', $html, 'a page with no twin has no hreflang at all');

        // a pair: both pages name the Bengali page as x-default
        $bn = url('/lekhoker-pata').'/';
        foreach (['/lekhoker-pata/', '/author-profile/'] as $path) {
            $pair = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="'.$bn.'">', $pair, $path);
            $this->assertStringContainsString('hreflang="bn" href="'.$bn.'"', $pair);
            $this->assertStringContainsString('hreflang="en" href="'.url('/author-profile').'/"', $pair);
        }
    }

    public function test_d482_short_titles_say_more_and_the_missing_page_speaks_the_address_language(): void
    {
        $this->get('/lekhar-dak/')->assertOk()->assertSee('<title>লেখার ডাক: হাতপাখায় এখন কী লেখা চাই</title>', false);
        $page = new \App\Models\Page(['title' => 'শর্তাবলি']);
        $this->assertSame('শর্তাবলি: হাতপাখা বাংলা সাহিত্য পত্রিকা', $page->metaTitle());
        $this->assertSame('নিজের শিরোনাম', (new \App\Models\Page(['title' => 'শর্তাবলি', 'seo_title' => 'নিজের শিরোনাম']))->metaTitle(), 'the editor\'s own title is kept');
        $this->assertSame('বাংলা বর্ণমালা: স্বরবর্ণ ও ব্যঞ্জনবর্ণ', (new \App\Models\Page(['title' => 'বাংলা বর্ণমালা: স্বরবর্ণ ও ব্যঞ্জনবর্ণ']))->metaTitle());

        $en = $this->get('/coloring-pages/no-such-set/')->assertNotFound()->getContent();
        $this->assertStringContainsString('<html lang="en">', $en);
        $this->assertStringContainsString('This page could not be found.', $en);
        $this->assertStringContainsString('noindex', $en);
        $bn = $this->get('/emon-kono-pata-nei/')->assertNotFound()->getContent();
        $this->assertStringContainsString('<html lang="bn">', $bn);
        $this->assertStringContainsString('এই পাতাটি খুঁজে পাওয়া গেল না।', $bn);
    }
}
