<?php

namespace Tests\Feature;

use App\Models\ColoringPage;
use App\Models\Setting;
use App\Support\ColoringPages;
use App\Support\IndexNow;
use App\Support\KidsPreviews;
use App\Support\PageSearch;
use App\Support\PinterestPrintables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Owner, 2026-12-22: "on any kind of search people should find us". The children's printables and the coloring pages
 * are found by the site's own search box, have a picture of their sheet in the image sitemap, are sent to Bing through
 * IndexNow like the other pages, and wait in the one-a-day Pinterest queue. The coloring pictures here are four rows
 * of the test's own with pictures in a folder of its own, so nothing depends on which art files exist.
 */
class KidsFindabilityTest extends TestCase
{
    use RefreshDatabase;

    private string $art;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 11:40:00', 'America/New_York'));
        ColoringPages::$dir = 'media/coloring-find-test';
        ColoringPages::$shareDir = 'images/coloring-find-test';
        ColoringPages::$art = $this->art = sys_get_temp_dir().'/hp-find-art-'.getmypid().'-'.mt_rand();
        mkdir($this->art, 0777, true);
        mkdir(public_path(ColoringPages::$shareDir), 0777, true);
        // four dinosaurs (a listed category needs four) drawn by "the image model", so the art folder is not asked
        foreach (['Stegosaurus' => 'a stegosaurus with plates along its back', 'Triceratops' => 'a triceratops with three horns', 'Dinosaur Egg' => 'a cracked egg with a baby dinosaur', 'Brachiosaurus' => 'a long-necked dinosaur eating leaves'] as $name => $subject) {
            $slug = \Illuminate\Support\Str::slug($name).'-coloring-page';
            ColoringPage::create(['slug' => $slug, 'title' => $name.' Coloring Page', 'category' => 'dinosaurs', 'subject' => $subject, 'age_band' => '4-6',
                'status' => 'approved', 'source' => 'ai', 'image_path' => ColoringPages::$dir.'/'.$slug.'.png', 'approved_at' => now()]);
            $im = imagecreatetruecolor(100, 150);
            imagejpeg($im, public_path(ColoringPages::$shareDir.'/'.$slug.'-pin.jpg'));
        }
        \App\Support\KidsHub::reset();   // the catalogue is kept for the process: build it again with this test's pictures
        PageSearch::forget();
    }

    protected function tearDown(): void
    {
        \App\Support\KidsHub::reset();
        foreach ([public_path('images/coloring-find-test'), public_path('media/coloring-find-test'), $this->art] as $dir) {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
        ColoringPages::$dir = 'media/coloring';
        ColoringPages::$shareDir = 'images/coloring';
        ColoringPages::$art = null;
        PageSearch::forget();
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** What the search box shows first for what a parent types: address of the first result, and its name in English. */
    public function test_the_search_box_finds_the_childrens_pages_first(): void
    {
        $first = [
            'coloring' => '/coloring-pages/', 'tracing' => '/tracing-worksheets/', 'multiplication' => '/multiplication-chart/', 'reward chart' => '/reward-chart-printable/',
            'lkg' => '/lkg-worksheets/', 'kids' => '/kids/', 'dinosaur coloring' => '/coloring-pages/dinosaurs/', 'letter a' => '/letter-a-tracing-worksheet/',
            'Multiplication Chart' => '/multiplication-chart/', 'potty' => '/potty-training-chart-printable/', 'dot to dot' => '/dot-to-dot-printables/', 'stegosaurus' => '/coloring-pages/dinosaurs/stegosaurus-coloring-page/',
        ];
        foreach ($first as $q => $path) {
            $found = PageSearch::find($q);
            $this->assertNotEmpty($found, $q);
            $this->assertSame($path, parse_url($found[0]['url'], PHP_URL_PATH), '"'.$q.'" should lead to '.$path.' first');
            $this->assertStringEndsWith('/', $found[0]['url']);
            $this->assertTrue($found[0]['en'], $q);
            $this->assertDoesNotMatchRegularExpression('/\p{Bengali}/u', $found[0]['title'], $q.': an English page keeps its English name');
        }
        $this->assertSame('/letter-b-tracing-worksheet/', parse_url(PageSearch::find('letter b')[0]['url'], PHP_URL_PATH), 'A single letter is a whole word, not any word with that letter');
        $this->assertContains('/coloring-pages/dinosaurs/dinosaur-egg-coloring-page/', array_map(fn ($r) => parse_url($r['url'], PHP_URL_PATH), PageSearch::find('dinosaur coloring')), 'A picture is found by its set');
        $this->assertSame([], PageSearch::find('zzqqxx'));
        $this->assertSame([], PageSearch::find('a'), 'One letter is not a search');
        $this->assertLessThanOrEqual(PageSearch::SHOWN, count(PageSearch::find('worksheets')));
        foreach (PageSearch::index() as $row) {   // D18: only plain values are cached
            $this->assertSame([], array_filter($row, fn ($v) => ! is_scalar($v)));
        }
        $this->assertSame('/bijoy-converter/', parse_url(PageSearch::find('বিজয়')[0]['url'], PHP_URL_PATH), 'The Bengali tools are found too, in Bengali');
        // UX review 2026-12-22: a reader who searches the English pages in Bengali finds them
        foreach (['ছোটদের' => '/kids/', 'বাচ্চা' => '/kids/', 'রং করা' => '/coloring-pages/', 'রঙ' => '/coloring-pages/', 'কালারিং' => '/coloring-pages/', 'বিঙ্গো' => '/bingo-card-generator/',
            'ছাপার পাতা' => '/free-printables/', 'প্রিন্ট' => '/kids/', 'অক্ষর লেখা' => '/tracing-worksheets/', 'হাতের লেখা' => '/tracing-worksheets/'] as $q => $path) {
            $this->assertContains($path, array_map(fn ($r) => parse_url($r['url'], PHP_URL_PATH), PageSearch::find($q)), '"'.$q.'" should find '.$path);
        }
        $this->assertSame('/kids/', parse_url(PageSearch::find('ছোটদের')[0]['url'], PHP_URL_PATH));
        $this->assertSame('search.pages.v6', PageSearch::CACHE, 'new words need a new key, or the old list is served for ten minutes');
    }

    public function test_the_results_page_shows_them_in_english_under_both_menus(): void
    {
        $bn = $this->get('/search/?q=multiplication')->assertOk();
        $bn->assertSee('data-search-pages', false)->assertSee('Multiplication chart')->assertSee('href="'.\App\Support\Url::to('/multiplication-chart').'"', false);
        $bn->assertSee('পাতা, খেলা ও টুল');
        $bn->assertDontSee('দিয়ে কিছু পাওয়া গেল না', false);   // pages were found: no "nothing found" box
        $this->assertStringContainsString('noindex', (string) $bn->headers->get('X-Robots-Tag').$bn->getContent());

        // a signed-in reader who chose the English menu (D169): the heading is English, the results are the same
        $reader = \App\Models\User::factory()->create(['site_locale' => 'en']);
        $en = $this->actingAs($reader)->get('/search/?q=dinosaur+coloring')->assertOk();
        $en->assertSee('Pages, games and tools')->assertSee('Dinosaur Coloring Pages')->assertSee('Stegosaurus Coloring Page');
        $this->assertMatchesRegularExpression('~<li\s+lang="en"\s*><a href="[^"]*/coloring-pages/dinosaurs/"~', $en->getContent());

        $this->get('/search/?q=zzqqxx')->assertOk()->assertDontSee('data-search-pages', false);
        $this->get('/search/?q=coloring&page=2')->assertOk()->assertDontSee('data-search-pages', false);   // only on the first page of results
    }

    public function test_each_printable_has_its_pictures_and_the_sitemap_lists_the_sheet(): void
    {
        $pages = KidsPreviews::catalogue();
        $this->assertGreaterThan(80, count($pages));
        foreach ($pages as $slug => $p) {
            $share = public_path('images/og/kids-'.$slug.'.jpg');
            $this->assertFileExists($share, $slug.': run node scripts/make-kids-previews.cjs');
            $this->assertSame([1200, 630], array_slice(getimagesize($share), 0, 2), $slug);
            $this->assertLessThan(120 * 1024, filesize($share), $slug);
            $this->assertNotNull(KidsPreviews::share($slug));
            if ($p['family'] === 'hub') {
                $this->assertNull(KidsPreviews::image($slug), 'A hub has no sheet of its own');

                continue;
            }
            $sheet = public_path('images/kids/'.$slug.'.jpg');
            $this->assertFileExists($sheet, $slug.': run node scripts/make-kids-previews.cjs');
            $this->assertContains(array_slice(getimagesize($sheet), 0, 2), [[1000, 1294], [1294, 1000]], $slug);
            $this->assertLessThan(120 * 1024, filesize($sheet), $slug);
            $this->assertSame(asset('images/kids/'.$slug.'.jpg'), KidsPreviews::image($slug));
            $this->assertSame(array_slice(getimagesize($sheet), 0, 2), KidsPreviews::size($slug));
        }
        $this->assertNull(KidsPreviews::image('no-such-sheet'));
        $this->assertNull(KidsPreviews::image('../og/card-english'));
        $this->assertNull(KidsPreviews::share('no-such-sheet'));

        // the page's link picture is the picture of its own sheet; the shared partial shows the sheet to image search
        foreach (['multiplication-chart', 'letter-a-tracing-worksheet', 'reward-chart-printable', 'dot-to-dot-printables', 'kids', 'lkg-worksheets'] as $slug) {
            $this->get('/'.$slug.'/')->assertOk()->assertSee('<meta property="og:image" content="'.asset('images/og/kids-'.$slug.'.jpg').'">', false);
        }
        // a page with one kind of sheet shows one picture (D527: with several kinds, all of them, SheetPicturesTest)
        $figure = view('partials.kids-preview', ['slug' => 'chore-chart-printable', 'name' => 'Chore Chart'])->render();
        $this->assertStringContainsString('src="'.asset('images/kids/chore-chart-printable.jpg').'" alt="Preview of the Chore Chart printable sheet" width="1000" height="1294" loading="lazy"', $figure);
        $this->assertSame('', trim(view('partials.kids-preview', ['slug' => 'no-such-sheet', 'name' => 'x'])->render()));

        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (['multiplication-chart', 'letter-a-tracing-worksheet', 'reward-chart-printable', 'dot-to-dot-printables', 'report-card-remarks'] as $slug) {
            $this->assertMatchesRegularExpression('~<url><loc>'.preg_quote(\App\Support\Url::to('/'.$slug), '~').'</loc>\s*<image:image><image:loc>'.preg_quote(asset('images/kids/'.$slug.'.jpg'), '~').'</image:loc></image:image>(?:<image:image><image:loc>[^<]+</image:loc></image:image>)*</url>~', $xml, $slug);
            $this->assertSame(1, substr_count($xml, '<loc>'.\App\Support\Url::to('/'.$slug).'</loc>'), $slug.' is listed once');
        }
        $this->assertStringContainsString('<url><loc>'.\App\Support\Url::to('/kids').'</loc> </url>', $xml, 'A hub is listed without a picture');
        $this->assertSame([['loc' => 'https://x.test/no-such-sheet/', 'lastmod' => null, 'image' => null, 'images' => []]], KidsPreviews::sitemap(['https://x.test/no-such-sheet/']));
        // a coloring picture is listed with its pin picture (the test's own four)
        $this->assertStringContainsString('<image:loc>'.asset('images/coloring-find-test/stegosaurus-coloring-page-pin.jpg').'</image:loc>', $xml);
    }

    /** A description shown in search results ends on a whole sentence, never cut in the middle ("… Print or"). */
    public function test_coloring_descriptions_end_on_a_whole_sentence(): void
    {
        $long = 'Free printable Tiger coloring page: a tiger walking through tall grass with bold stripes, a butterfly above its nose and tufts of grass in front.';
        $this->assertSame($long, ColoringPages::describe([$long, 'Black-and-white outline, ages 6 to 8.', 'Print or download.']), 'What does not fit is left out whole');
        $this->assertSame('Free printable Sun coloring page: a smiling sun. Black-and-white outline, ages 2 to 4. Print or download.',
            ColoringPages::describe(['Free printable Sun coloring page: a smiling sun.', 'Black-and-white outline, ages 2 to 4.', 'Print or download.']));
        $tooLong = ColoringPages::describe([str_repeat('a red kite, ', 20).'and a spool.', 'Print or download.']);
        $this->assertLessThanOrEqual(155, mb_strlen($tooLong));
        $this->assertStringEndsWith('a red kite.', $tooLong);
        foreach (['/coloring-pages/dinosaurs/', '/coloring-pages/dinosaurs/stegosaurus-coloring-page/'] as $path) {
            preg_match('/<meta name="description" content="([^"]*)"/', $this->get($path)->assertOk()->getContent(), $m);
            $text = html_entity_decode($m[1], ENT_QUOTES);
            $this->assertLessThanOrEqual(155, mb_strlen($text), $path);
            $this->assertMatchesRegularExpression('/^Free printable .*[.]$/', $text, $path);
        }
    }

    /** D419: what comes with a release is sent to Bing once, the day after, with the rest of sitemap-pages.xml. */
    public function test_the_new_addresses_are_sent_through_indexnow(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);
        config(['app.url' => 'https://hatpakha.com', 'services.indexnow.test' => true]);
        \Illuminate\Support\Facades\URL::forceRootUrl('https://hatpakha.com');
        \Illuminate\Support\Facades\URL::forceScheme('https');
        try {
            $this->assertGreaterThan(80, IndexNow::pages());
            $sent = collect(Http::recorded())->flatMap(fn ($pair) => $pair[0]['urlList'])->all();
            foreach (['/kids/', '/lkg-worksheets/', '/tracing-worksheets/', '/alphabet-tracing-worksheets/', '/letter-l-tracing-worksheet/', '/number-7-worksheet/', '/multiplication-chart/', '/tables-2-to-20/',
                '/reward-chart-printable/', '/potty-training-chart-printable/', '/report-card-remarks/', '/dot-to-dot-printables/', '/republic-day-drawing/',
                '/coloring-pages/', '/coloring-pages/dinosaurs/', '/coloring-pages/dinosaurs/stegosaurus-coloring-page/'] as $path) {
                $this->assertContains('https://hatpakha.com'.$path, $sent, $path);
            }
            $this->assertSame(count($sent), count(array_unique($sent)), 'no address twice');
            foreach (Http::recorded() as [$request]) {
                $this->assertLessThanOrEqual(100, count($request['urlList']));
                $this->assertSame('hatpakha.com', $request['host']);
            }
            $calls = count(Http::recorded());
            $this->assertSame(0, IndexNow::pages(), 'not sent twice');
            $this->assertCount($calls, Http::recorded());

            // a picture approved later is a new address: only that one goes out the next day
            ColoringPage::create(['slug' => 'raptor-coloring-page', 'title' => 'Raptor Coloring Page', 'category' => 'dinosaurs', 'subject' => 'a small fast dinosaur', 'age_band' => '4-6',
                'status' => 'approved', 'source' => 'ai', 'image_path' => ColoringPages::$dir.'/raptor-coloring-page.png', 'approved_at' => now()->addDay()]);
            $again = IndexNow::pages();
            $last = collect(Http::recorded())->last()[0]['urlList'];
            $this->assertContains('https://hatpakha.com/coloring-pages/dinosaurs/raptor-coloring-page/', $last);
            $this->assertNotContains('https://hatpakha.com/multiplication-chart/', $last);
            $this->assertLessThanOrEqual(3, $again, 'the new picture, and its set and the hub whose date moved');
        } finally {
            \Illuminate\Support\Facades\URL::forceRootUrl(null);
            \Illuminate\Support\Facades\URL::forceScheme(null);
        }
    }

    /** D394: still one pin a day; the children's pages and the coloring pictures wait in the same queue. */
    public function test_the_new_pages_and_coloring_pictures_join_the_pin_queue(): void
    {
        $pages = PinterestPrintables::pages();
        foreach (['alphabet-tracing-worksheets', 'multiplication-chart', 'reward-chart-printable', 'dot-to-dot-printables', 'republic-day-drawing', 'report-card-remarks', 'kids', 'preschool-worksheets'] as $key) {
            $this->assertArrayHasKey($key, $pages);
            $this->assertNotNull(PinterestPrintables::picture($key), $key);
        }
        $this->assertArrayNotHasKey('letter-a-tracing-worksheet', $pages, 'Single letters are not pinned: 26 near-alike pins would crowd the queue');
        $this->assertArrayNotHasKey('bangla-bornomala-worksheet', $pages, 'The board is English');
        $this->assertSame('Multiplication Chart (Free Printable)', $pages['multiplication-chart'][0]);
        $this->assertSame('Reward Chart Printable', $pages['reward-chart-printable'][0]);
        $this->assertSame(array_keys($pages), array_keys(array_slice(PinterestPrintables::all(), 0, count($pages), true)), 'The printables keep their order, ahead of the coloring pictures');

        $coloring = PinterestPrintables::coloring();
        $key = 'coloring-pages/dinosaurs/stegosaurus-coloring-page';
        $this->assertCount(4, $coloring);
        $this->assertSame('Stegosaurus Coloring Page: Free Printable', $coloring[$key][0]);
        $this->assertStringContainsString('a stegosaurus with plates along its back', $coloring[$key][1]);
        $this->assertLessThanOrEqual(450, mb_strlen($coloring[$key][1]));
        $this->assertSame(asset('images/coloring-find-test/stegosaurus-coloring-page-pin.jpg'), PinterestPrintables::picture($key));
        $this->assertNull(PinterestPrintables::picture('coloring-pages/dinosaurs/../../og/card'));
        $this->assertSame(200, $this->get('/'.$key.'/')->status(), 'The pin leads to a real page');

        // December: the reward chart (in season from December) comes before the tracing set (back to school) and before a dinosaur (no season)
        $done = array_fill_keys(array_keys(PinterestPrintables::all()), '2026-12-01');
        unset($done['reward-chart-printable'], $done['alphabet-tracing-worksheets'], $done[$key]);
        Setting::put(PinterestPrintables::LOG, (string) json_encode($done));
        $this->assertSame('reward-chart-printable', PinterestPrintables::next());
        Setting::put(PinterestPrintables::LOG, (string) json_encode($done + ['reward-chart-printable' => '2026-12-22']));
        $this->assertSame('alphabet-tracing-worksheets', PinterestPrintables::next(), 'Then what was never pinned, in the list\'s order');
        Setting::put(PinterestPrintables::LOG, (string) json_encode($done + ['reward-chart-printable' => '2026-12-22', 'alphabet-tracing-worksheets' => '2026-12-23']));
        $this->assertSame($key, PinterestPrintables::next(), 'Then the coloring picture');
        // a seasonal set is pinned from two months before its months (Valentine's Day: January and February, so from November)
        $this->assertContains(12, $this->seasonOf('valentines-day'));
        $this->assertNotContains(6, $this->seasonOf('valentines-day'));

        // the pin itself: its own picture, the picture's own address with the campaign words, to the same board
        config(['services.buffer.key' => 'buf-key', 'services.buffer.pinterest_channel' => null, 'services.buffer.pinterest_board' => 'free-printable', 'mail.off_live' => 'allow']);
        Http::fake(function ($request) {
            $q = (string) ($request['query'] ?? '');

            return match (true) {
                str_contains($q, 'account') && ! str_contains($q, 'channels') => Http::response(['data' => ['account' => ['organizations' => [['id' => 'org-1']]]]]),
                str_contains($q, 'createPost') => Http::response(['data' => ['createPost' => ['post' => ['id' => 'pin-1']]]]),
                str_contains($q, 'boards') => Http::response(['data' => ['channel' => ['metadata' => ['boards' => [['serviceId' => 'b-free', 'name' => 'free-printable', 'url' => 'https://www.pinterest.com/hatpakha/free-printable/']]]]]]),
                default => Http::response(['data' => ['channels' => [['id' => 'ch-pin', 'service' => 'pinterest', 'name' => 'hatpakha', 'isLocked' => false, 'isDisconnected' => false]]]]),
            };
        });
        $this->assertSame($key, PinterestPrintables::autoPost());
        $link = \App\Support\Url::to('/'.$key).'?utm_source=pinterest&utm_medium=social&utm_campaign=printables&utm_content='.rawurlencode($key);
        Http::assertSent(fn ($r) => str_contains((string) $r['query'], 'createPost')
            && $r['variables']['input']['metadata']['pinterest'] === ['title' => 'Stegosaurus Coloring Page: Free Printable', 'url' => $link, 'boardServiceId' => 'b-free']
            && $r['variables']['input']['assets'][0]['image']['url'] === asset('images/coloring-find-test/stegosaurus-coloring-page-pin.jpg'));
        $this->assertSame(1, collect(Http::recorded())->filter(fn ($pair) => str_contains((string) $pair[0]['query'], 'createPost'))->count(), 'One pin, not more');
        $this->assertSame('2026-12-22', PinterestPrintables::log()[$key]);
    }

    /** The months a coloring category's pictures are pinned first, read from a row of that category. */
    private function seasonOf(string $category): array
    {
        foreach (['Heart', 'Rose', 'Card', 'Balloon'] as $name) {
            ColoringPage::firstOrCreate(['slug' => 'find-'.strtolower($name).'-coloring-page'], ['title' => $name.' Coloring Page', 'category' => $category, 'subject' => 'a '.strtolower($name), 'age_band' => '4-6',
                'status' => 'approved', 'source' => 'ai', 'image_path' => ColoringPages::$dir.'/x.png', 'approved_at' => now()]);
        }

        return PinterestPrintables::coloring()['coloring-pages/'.$category.'/find-heart-coloring-page'][2];
    }
}
