<?php

namespace Tests\Feature;

use App\Models\Mood;
use App\Models\Post;
use App\Models\Section;
use App\Models\Serial;
use App\Support\Genres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** D435: genre pages (/premer-golpo/, /bhuter-golpo/…): real serials and stories only, indexed only with something to read. */
class GenrePagesTest extends TestCase
{
    use RefreshDatabase;

    private const GENRES = ['premer-golpo' => 'প্রেম', 'samajik-golpo' => 'সম্পর্ক', 'bhuter-golpo' => 'অলৌকিক', 'rahasya-golpo' => 'রহস্য', 'goyenda-golpo' => 'গোয়েন্দা'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function serial(string $slug, string $title, ?string $genre, string $status = 'active', int $episodes = 2, string $firstDay = '2026-12-01'): Serial
    {
        $s = Serial::create(['title' => $title, 'slug' => $slug, 'genre' => $genre, 'status' => $status, 'day' => 6, 'logline' => $title.' নিয়ে একটি গল্প।']);
        $section = Section::firstOrCreate(['slug' => 'dharabahik'], ['name_bn' => 'ধারাবাহিক', 'format' => 'prose']);
        for ($n = 1; $n <= $episodes; $n++) {
            $this->makePost(['slug' => $slug.'-'.$n, 'title' => $title.' (পর্ব '.$n.'): অধ্যায় '.$n, 'format' => 'prose', 'section_id' => $section->id,
                'serial_id' => $s->id, 'episode_no' => $n, 'published_at' => Carbon::parse($firstDay.' 09:00:00')->addDays($n - 1)]);
        }

        return $s;
    }

    private function meta(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match($pattern, $html, $m), $pattern);

        return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
    }

    public function test_each_genre_page_opens_with_one_heading_its_own_title_description_and_canonical(): void
    {
        $titles = $descriptions = [];
        foreach (array_keys(self::GENRES) as $slug) {
            $this->get('/'.$slug)->assertRedirect(url('/'.$slug).'/');   // trailing slash, always
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();

            $this->assertSame(1, preg_match_all('/<h1\b/', $html), $slug.': one h1');
            $this->assertStringContainsString(e(Genres::LIST[$slug]['h1']), $html);
            $this->assertSame(url('/'.$slug).'/', $this->meta($html, '/<link rel="canonical" href="([^"]+)"/'), $slug);

            $titles[] = $title = $this->meta($html, '/<title>(.*?)<\/title>/s');
            $descriptions[] = $description = $this->meta($html, '/<meta name="description" content="([^"]*)"/');
            $this->assertStringStartsWith(explode(' ', Genres::LIST[$slug]['name'])[0], $title, $slug.': the main phrase first');
            $this->assertLessThanOrEqual(60, mb_strlen($title), $slug.': title');
            $this->assertGreaterThanOrEqual(120, mb_strlen($description), $slug.': description');
            $this->assertLessThanOrEqual(155, mb_strlen($description), $slug.': description');
            $this->assertSame(Genres::LIST[$slug]['description'], $description, $slug.': the description is not cut');
        }
        $this->assertCount(5, array_unique($titles));
        $this->assertCount(5, array_unique($descriptions));
        $this->get('/hasir-golpo/')->assertNotFound();   // only the five
    }

    public function test_a_page_lists_live_serials_of_its_genre_only_running_ones_first(): void
    {
        $this->serial('purono-bari', 'পুরনো বাড়ি', 'অলৌকিক', 'finished', 3, '2026-12-10');
        $this->serial('shmashaner-alo', 'শ্মশানের আলো', 'অলৌকিক', 'active', 2, '2026-11-01');
        $this->serial('writers-horror', 'রাতের ডাক', 'হরর / ভৌতিক');   // a writer's own words for the genre
        $this->serial('chithi', 'না-পাঠানো চিঠি', 'প্রেম');
        $this->serial('proposed-ghost', 'প্রস্তাবের ভূত', 'অলৌকিক', 'proposed');
        $this->serial('dropped-ghost', 'বাদ পড়া ভূত', 'অলৌকিক', 'dropped');
        $this->serial('no-episode-ghost', 'পর্বহীন ভূত', 'অলৌকিক', 'active', 0);
        $this->serial('other-kind', 'মহাকাশের গল্প', 'কল্পবিজ্ঞান');   // fits no page

        $html = $this->get('/bhuter-golpo/')->assertOk()
            ->assertSee('পুরনো বাড়ি')->assertSee('শ্মশানের আলো')->assertSee('রাতের ডাক')
            ->assertSee(url('/dharabahik/purono-bari').'/', false)
            ->assertSee(url('/purono-bari-1').'/', false)->assertSee('প্রথম পর্ব থেকে পড়ুন')
            ->assertSee('সম্পূর্ণ · ৩টি পর্ব')->assertSee('প্রতি শনিবার · ২টি পর্ব')
            ->assertDontSee('না-পাঠানো চিঠি')->assertDontSee('প্রস্তাবের ভূত')->assertDontSee('বাদ পড়া ভূত')->assertDontSee('পর্বহীন ভূত')->assertDontSee('মহাকাশের গল্প')
            ->getContent();
        $list = substr($html, strpos($html, '<main'));   // D487: the header names the serial with the newest episode; the order is the page's own
        $this->assertLessThan(mb_strpos($list, 'পুরনো বাড়ি'), mb_strpos($list, 'শ্মশানের আলো'), 'A running serial comes before a finished one');
        $this->assertStringNotContainsString('noindex', $html);

        // the newest episodes of this genre's serials
        $strip = substr($html, strpos($html, 'data-genre-episodes'));
        $this->assertStringContainsString('পর্ব ৩: অধ্যায় 3', $strip);
        $this->assertStringContainsString('১২ ডিসেম্বর', $strip);

        $love = $this->get('/premer-golpo/')->assertOk()->assertSee('না-পাঠানো চিঠি')->getContent();
        // D487: the header's পড়ুন panel names the serial with the newest episode on every page; the page's own list is what is checked
        $this->assertStringNotContainsString('পুরনো বাড়ি', substr($love, strpos($love, '<main')));
        $this->assertNull(Genres::forSerial(Serial::where('slug', 'other-kind')->first()));
        $this->assertSame('bhuter-golpo', Genres::forSerial(Serial::where('slug', 'writers-horror')->first())['slug']);
        $this->assertSame('goyenda-golpo', Genres::forSerial(new Serial(['genre' => 'রহস্য ও গোয়েন্দা']))['slug'], 'The narrower kind wins');
    }

    public function test_an_empty_genre_is_polite_noindex_and_out_of_the_sitemap_until_it_has_a_serial(): void
    {
        $this->serial('chithi', 'না-পাঠানো চিঠি', 'প্রেম');
        $this->makePost(['slug' => 'ekti-kobita', 'published_at' => '2026-12-01 08:00:00']);   // the magazine has other pieces
        Cache::flush();

        $html = $this->get('/goyenda-golpo/')->assertOk()->assertSee('এই ধরনের গল্প এখনও এখানে ওঠেনি')
            ->assertSee(url('/premer-golpo').'/', false)->assertSee(url('/dharabahik').'/', false)->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringNotContainsString('data-genre-serials', $html);

        $map = $this->get('/sitemap-sections.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>'.url('/premer-golpo').'/</loc>', $map);
        $this->assertStringContainsString('2026-12-02', $map, 'lastmod: the newest episode');
        $this->assertStringNotContainsString('goyenda-golpo', $map);
        $this->assertSame([url('/premer-golpo').'/'], array_column(Genres::sitemapUrls(), 'loc'));

        $this->serial('pakrashi', 'পাকড়াশীর প্রুফ', 'গোয়েন্দা');
        Cache::flush();
        $html = $this->get('/goyenda-golpo/')->assertOk()->assertSee('পাকড়াশীর প্রুফ')->getContent();
        $this->assertStringContainsString('<meta name="robots" content="index, follow', $html);
        $this->get('/sitemap-sections.xml')->assertSee('<loc>'.url('/goyenda-golpo').'/</loc>', false);
    }

    public function test_single_stories_come_from_the_topic_or_a_story_with_the_mood_never_an_episode_or_a_poem(): void
    {
        $stories = Section::firstOrCreate(['slug' => 'short-stories'], ['name_bn' => 'গল্প', 'format' => 'prose']);
        $this->makePost(['slug' => 'topic-story', 'title' => 'পোড়ো বাড়ির রাত', 'section_id' => $stories->id, 'format' => 'prose', 'topics' => ['bhuter-golpo'], 'topics_by' => 'ai', 'published_at' => '2024-03-01 10:00:00']);
        $mood = Mood::firstOrCreate(['slug' => 'bhoy'], ['name_bn' => 'গা ছমছমে']);
        $this->makePost(['slug' => 'mood-story', 'title' => 'শ্মশানের ধারে', 'section_id' => $stories->id, 'format' => 'prose', 'published_at' => '2024-04-01 10:00:00'])->moods()->attach($mood->id);
        $this->makePost(['slug' => 'mood-poem', 'title' => 'ভয়ের কবিতা', 'published_at' => '2024-05-01 10:00:00'])->moods()->attach($mood->id);   // a poem
        $this->makePost(['slug' => 'hidden-story', 'title' => 'লুকোনো গল্প', 'section_id' => $stories->id, 'format' => 'prose', 'topics' => ['bhuter-golpo'], 'topics_by' => 'ai', 'noindex' => true]);
        $this->makePost(['slug' => 'love-story', 'title' => 'প্রথম দেখা', 'section_id' => $stories->id, 'format' => 'prose', 'topics' => ['premer-golpo'], 'topics_by' => 'ai']);

        $html = $this->get('/bhuter-golpo/')->assertOk()->assertSee('পোড়ো বাড়ির রাত')->assertSee('শ্মশানের ধারে')
            ->assertDontSee('ভয়ের কবিতা')->assertDontSee('লুকোনো গল্প')->assertDontSee('প্রথম দেখা')->getContent();
        $this->assertStringNotContainsString('noindex', $html, 'Stories alone are something to read');
        $this->assertStringNotContainsString('data-genre-serials', $html);

        $this->get('/samajik-golpo/')->assertOk()->assertDontSee('data-genre-stories', false)->assertSee('noindex', false);
    }

    public function test_the_structured_data_is_valid_and_holds_the_serials_the_crumbs_and_the_questions_shown(): void
    {
        $this->serial('shmashaner-alo', 'শ্মশানের আলো', 'অলৌকিক');
        $html = $this->get('/bhuter-golpo/')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m));
        $graph = collect(json_decode($m[1], true, 512, JSON_THROW_ON_ERROR)['@graph']);

        $page = $graph->firstWhere('@type', 'CollectionPage');
        $this->assertSame(url('/bhuter-golpo').'/', $page['url']);
        $this->assertSame('ItemList', $page['mainEntity']['@type']);
        $this->assertSame(1, $page['mainEntity']['numberOfItems']);
        $this->assertSame(['@type' => 'ListItem', 'position' => 1, 'url' => url('/dharabahik/shmashaner-alo').'/', 'name' => 'শ্মশানের আলো'], $page['mainEntity']['itemListElement'][0]);

        $this->assertSame(['হাতপাখা', 'ধারাবাহিক', 'ভূতের গল্প'], array_column($graph->firstWhere('@type', 'BreadcrumbList')['itemListElement'], 'name'));

        $faq = $graph->firstWhere('@type', 'FAQPage')['mainEntity'];
        $this->assertCount(count(Genres::faq('bhuter-golpo')), $faq);
        foreach ($faq as $q) {   // word for word what the page shows
            $this->assertStringContainsString(e($q['name']), $html);
            $this->assertStringContainsString(e($q['acceptedAnswer']['text']), $html);
        }
        $this->assertStringContainsString('প্রথম তিন পর্ব সবার জন্য খোলা', $faq[0]['acceptedAnswer']['text']);
        $this->assertSame(3, \App\Support\SerialGate::FREE, 'The first answer says three free episodes');
    }

    public function test_no_piece_can_take_a_genre_page_address(): void
    {
        $this->assertSame(array_keys(self::GENRES), Genres::reservedSlugs());
        $post = $this->makePost(['slug' => 'bhuter-golpo']);
        $this->assertSame('bhuter-golpo-2', $post->slug);
        $this->get('/bhuter-golpo/')->assertOk()->assertSee('data-genre-links', false)->assertSee(url('/bhuter-golpo-2').'/', false);   // the genre page, and the piece (offered to read) at its own address
    }

    public function test_the_serials_page_the_footer_and_a_serial_link_to_the_genres_that_have_something(): void
    {
        $this->serial('chithi', 'না-পাঠানো চিঠি', 'প্রেম');
        Cache::flush();
        $html = $this->get('/dharabahik/')->assertOk()->assertSee('ধরন বেছে নিন')->getContent();
        $this->assertStringContainsString('href="'.url('/premer-golpo').'/"', $html);
        $this->assertStringNotContainsString(url('/goyenda-golpo').'/', $html, 'A genre with nothing to read is not offered');

        foreach (array_diff_key(self::GENRES, ['premer-golpo' => 1]) as $slug => $genre) {
            $this->serial('s-'.$slug, 'গল্প '.$slug, $genre);
        }
        Cache::flush();
        $list = $this->get('/dharabahik/')->assertOk()->getContent();
        $chips = substr($list, strpos($list, 'data-genre-chips'), 3000);
        $about = $this->get('/hatpakhay-ki-ache/')->assertOk()->getContent();
        foreach (self::GENRES as $slug => $genre) {
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $chips, $slug.': on /dharabahik/');
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', substr($list, strpos($list, 'data-footer-genres')), $slug.': in the footer');
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', substr($list, strpos($list, 'data-more-genres'), 3000), $slug.': in the phone menu');
            $this->assertStringContainsString('href="'.url('/'.$slug).'/"', $about, $slug.': on হাতপাখায় কী আছে');
        }

        // a serial's page and its episodes: one small link to their genre page
        $this->get('/dharabahik/chithi/')->assertOk()->assertSee('আরও প্রেমের গল্প')->assertSee('href="'.url('/premer-golpo').'/" class="inline-flex min-h-11', false);
        $this->get('/chithi-1/')->assertOk()->assertSee('আরও প্রেমের গল্প');
        // the other genres on a genre page, never itself
        $page = $this->get('/premer-golpo/')->getContent();
        $links = substr($page, strpos($page, 'data-genre-links'), 3000);
        $this->assertStringContainsString(url('/bhuter-golpo').'/', $links);
        $this->assertStringNotContainsString(url('/premer-golpo').'/', $links);
    }
}
