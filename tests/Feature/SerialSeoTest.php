<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Serial;
use App\Support\SerialSeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * D436 (owner, 2026-12-16: "make sure all serials, episodes have high SEO, so people can find those in search"):
 * every episode has its own title and description, the serial's page is marked as a series with its episodes, the
 * list of serials as a list, and all of them are in the sitemap (docs/SEO.md §2, §3).
 */
class SerialSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: Serial, 1: array<int, Post>} */
    private function serial(): array
    {
        Carbon::setTestNow('2026-12-20 10:00:00');
        $s = Serial::create(['title' => 'কুয়াশার শহর', 'slug' => 'kuasha', 'status' => 'active', 'day' => 6, 'genre' => 'রহস্য', 'logline' => 'এক শহর, যেখানে কুয়াশা নামলে মানুষ হারিয়ে যায়।']);
        $eps = [];
        foreach ([1 => 'কুয়াশা নামে', 2 => 'চিঠি', 3 => 'পুরনো বাড়ি', 4 => 'ট্রেন'] as $n => $t) {
            $eps[$n] = $this->makePost(['slug' => 'kuasha-'.$n, 'title' => 'কুয়াশার শহর (পর্ব '.$n.'): '.$t, 'serial_id' => $s->id, 'episode_no' => $n,
                'published_at' => '2026-12-0'.$n.' 03:30:00', 'format' => 'prose', 'excerpt' => $s->logline,   // desk episodes copy the logline
                'body_html' => '<p>'.$t.' দিয়ে এই পর্বের শুরু। স্টেশনের ঘড়িতে তখন রাত বারোটা।</p><p>দ্বিতীয় অনুচ্ছেদ।</p><p>তৃতীয়।</p><p>চতুর্থ অনুচ্ছেদে লুকোনো কথা।</p>']);
        }

        return [$s, $eps];
    }

    private function graph(string $html): array
    {
        return json_decode(str($html)->betweenFirst('<script type="application/ld+json"', '</script>')->after('>')->value(), true, 512, JSON_THROW_ON_ERROR)['@graph'];
    }

    public function test_every_episode_has_its_own_title_and_description(): void
    {
        [$s, $eps] = $this->serial();
        $titles = $descriptions = [];
        foreach ($eps as $n => $p) {
            $html = $this->get($p->url())->assertOk()->getContent();
            preg_match('~<title>(.*?)</title>~u', $html, $t);
            preg_match('~<meta name="description" content="(.*?)">~u', $html, $d);
            $titles[] = html_entity_decode($t[1]);
            $descriptions[] = $desc = html_entity_decode($d[1]);
            $this->assertLessThanOrEqual(60, mb_strlen(end($titles)), end($titles));
            $this->assertLessThanOrEqual(155, mb_strlen($desc));
            $this->assertStringStartsWith('কুয়াশার শহর, পর্ব '.\App\Support\Bn::num((string) $n).': ', $desc);
            $this->assertStringNotContainsString('কুয়াশা নামলে মানুষ হারিয়ে যায়', $desc, 'not the serial\'s logline again');
            $this->assertStringContainsString('<link rel="canonical" href="'.$p->url().'">', $html);
        }
        $this->assertSame('কুয়াশার শহর পর্ব ৪: ট্রেন | রহস্য ধারাবাহিক গল্প | হাতপাখা', $titles[3]);
        $this->assertStringContainsString('ট্রেন দিয়ে এই পর্বের শুরু। স্টেশনের ঘড়িতে তখন রাত বারোটা।', $descriptions[3]);
        $this->assertStringNotContainsString('লুকোনো কথা', $descriptions[3], 'only from the opening every visitor gets');
        $this->assertCount(4, array_unique($titles));
        $this->assertCount(4, array_unique($descriptions));
    }

    public function test_an_episodes_own_words_and_an_editors_title_are_kept(): void
    {
        [$s, $eps] = $this->serial();
        $eps[2]->forceFill(['excerpt' => 'দরজার নিচে একটা হলুদ খাম, তাতে কারও নাম লেখা নেই।'])->save();
        $this->assertSame('কুয়াশার শহর, পর্ব ২: দরজার নিচে একটা হলুদ খাম, তাতে কারও নাম লেখা নেই।', $eps[2]->fresh()->metaDescription());
        $eps[3]->forceFill(['seo_title' => 'পুরনো বাড়ির রহস্য', 'seo_description' => 'সম্পাদকের নিজের লেখা বর্ণনা, যা এই পর্বের পাতায় সার্চে দেখা যাবে।'])->save();
        $this->assertStringStartsWith('পুরনো বাড়ির রহস্য', $eps[3]->fresh()->load('authors')->searchTitle());
        $this->assertStringContainsString('সম্পাদকের নিজের লেখা বর্ণনা', $eps[3]->fresh()->metaDescription());
    }

    public function test_a_long_title_drops_its_ending_step_by_step_and_a_bare_one_is_not_doubled(): void
    {
        [$s, $eps] = $this->serial();
        $eps[1]->forceFill(['title' => 'কুয়াশার শহর (পর্ব ১): যে রাতে স্টেশনের সব আলো নিভে গিয়েছিল'])->saveQuietly();
        $this->assertSame('কুয়াশার শহর পর্ব ১: যে রাতে স্টেশনের সব আলো নিভে গিয়েছিল', SerialSeo::episodeTitle($eps[1]->fresh()));
        // a writer's episode named only by the serial and its number
        $eps[2]->forceFill(['title' => 'কুয়াশার শহর পর্ব ২'])->saveQuietly();
        $this->assertSame('কুয়াশার শহর পর্ব ২ | রহস্য ধারাবাহিক গল্প', SerialSeo::episodeTitle($eps[2]->fresh()));
        $this->assertSame('রহস্য ধারাবাহিক গল্প', SerialSeo::kind($s));
        $this->assertSame('ভূতের ধারাবাহিক গল্প', SerialSeo::kind(new Serial(['genre' => 'ভূতের গল্প'])));
        $this->assertSame('ধারাবাহিক গল্প', SerialSeo::kind(new Serial(['genre' => null])));
    }

    public function test_an_episode_is_marked_as_part_of_its_series_with_breadcrumbs_under_the_serial(): void
    {
        [$s, $eps] = $this->serial();
        $html = $this->get($eps[2]->url())->assertOk()->getContent();
        $graph = collect($this->graph($html));
        $work = $graph->firstWhere('@id', $eps[2]->url().'#work');
        $this->assertSame('Article', $work['@type']);
        $this->assertSame(2, $work['position']);
        $this->assertSame('রহস্য', $work['genre']);
        $this->assertSame(['CreativeWorkSeries', $s->url().'#series', 'কুয়াশার শহর'], [$work['isPartOf'][0]['@type'], $work['isPartOf'][0]['@id'], $work['isPartOf'][0]['name']]);
        $this->assertNotEmpty($work['description']);
        $crumbs = $graph->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
        $this->assertSame(['হাতপাখা', 'ধারাবাহিক', 'কুয়াশার শহর', 'পর্ব ২'], array_column($crumbs, 'name'));
        $this->assertSame([url('/').'/', url('/dharabahik').'/', $s->url(), $eps[2]->url()], array_column($crumbs, 'item'));
        // links a reader and a crawler can follow: the serial, the first, the one before and after
        foreach ([$s->url(), $eps[1]->url(), $eps[3]->url(), url('/dharabahik').'/'] as $href) {
            $this->assertStringContainsString('href="'.$href.'"', $html);
        }
    }

    public function test_an_episode_ends_with_other_serials(): void
    {
        [$s, $eps] = $this->serial();
        $this->get($eps[1]->url())->assertDontSee('data-more-serials', false);   // no other serial yet
        $other = Serial::create(['title' => 'লাল কাচ', 'slug' => 'lal-kach', 'status' => 'finished', 'day' => 6, 'genre' => 'অলৌকিক']);
        $this->makePost(['slug' => 'lal-kach-1', 'title' => 'লাল কাচ (পর্ব ১): আয়না', 'serial_id' => $other->id, 'episode_no' => 1, 'published_at' => '2026-11-01 03:30:00', 'format' => 'prose']);
        Serial::create(['title' => 'এখনও শুরু হয়নি', 'slug' => 'na', 'status' => 'proposed', 'day' => 6]);
        $this->get($eps[1]->url())->assertSee('আরও ধারাবাহিক')->assertSee('href="'.$other->url().'"', false)->assertSee('অলৌকিক ধারাবাহিক গল্প')
            ->assertDontSee('এখনও শুরু হয়নি')->assertDontSee('href="'.$s->url().'" class="flex min-h-14 items-center justify-between', false);
    }

    public function test_the_serials_page_is_a_series_with_its_episodes(): void
    {
        [$s, $eps] = $this->serial();
        $page = $this->get($s->url())->assertOk();
        $html = $page->getContent();
        $this->assertStringContainsString('<title>কুয়াশার শহর: রহস্য ধারাবাহিক গল্প, সব পর্ব | হাতপাখা</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.$s->url().'">', $html);
        preg_match('~<meta name="description" content="(.*?)">~u', $html, $d);
        $this->assertStringContainsString('৪টি পর্ব', html_entity_decode($d[1]));
        $this->assertGreaterThanOrEqual(90, mb_strlen(html_entity_decode($d[1])));
        // one heading that says what the page is, the logline, the count, the way in and the newest episode
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<h1[^>]*>কুয়াশার শহর<span[^>]*>রহস্য ধারাবাহিক গল্প</span></h1>~u', $html);
        $page->assertSee($s->logline)->assertSee('৪টি পর্ব বেরিয়েছে')->assertSee('পর্ব ১ থেকে পড়া শুরু করুন')->assertSee('data-newest-episode', false)->assertSee('নতুন পর্ব · ');
        $this->assertStringContainsString('href="'.$eps[4]->url().'" class="flex min-h-14 items-center justify-between gap-3 rounded-xl', $html);

        $series = collect($this->graph($html))->firstWhere('@type', 'CreativeWorkSeries');
        $this->assertSame($s->url().'#series', $series['@id']);
        $this->assertSame(['কুয়াশার শহর', 'রহস্য', 'bn', $s->url(), '2026-12-01'], [$series['name'], $series['genre'], $series['inLanguage'], $series['url'], $series['startDate']]);
        $this->assertSame($s->logline, $series['description']);
        $this->assertSame('Organization', $series['publisher']['@type']);
        $this->assertSame('Test Writer', $series['author'][0]['name']);
        $this->assertSame([1, 2, 3, 4], array_column($series['hasPart'], 'position'));
        $this->assertSame(array_map(fn ($p) => $p->url(), array_values($eps)), array_column($series['hasPart'], 'url'));
        $this->assertSame($eps[1]->url().'#work', $series['hasPart'][0]['@id'], 'the same node the episode\'s own page describes');
        $this->assertArrayNotHasKey('endDate', $series);
        $this->assertSame(['হাতপাখা', 'ধারাবাহিক', 'কুয়াশার শহর'], array_column(collect($this->graph($html))->firstWhere('@type', 'BreadcrumbList')['itemListElement'], 'name'));
    }

    public function test_the_list_of_serials_is_an_item_list_and_everything_is_in_the_sitemap(): void
    {
        [$s, $eps] = $this->serial();
        $html = $this->get('/dharabahik/')->assertOk()->getContent();
        $list = collect($this->graph($html))->firstWhere('@type', 'ItemList');
        $this->assertSame(1, $list['numberOfItems']);
        $this->assertSame(['@type' => 'ListItem', 'position' => 1, 'url' => $s->url(), 'name' => 'কুয়াশার শহর'], $list['itemListElement'][0]);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/dharabahik').'/">', $html);

        $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.$s->url().'</loc><lastmod>2026-12-04', false);
        $this->get('/sitemap-sections.xml')->assertOk()->assertSee('<loc>'.url('/dharabahik').'/</loc><lastmod>2026-12-04', false);
        $posts = $this->get('/sitemap-posts-1.xml')->assertOk();
        foreach ($eps as $p) {
            $posts->assertSee('<loc>'.$p->url().'</loc><lastmod>', false);
        }
    }
}
