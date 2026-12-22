<?php

namespace Tests\Feature;

use App\Http\Controllers\EnglishHomeController;
use App\Models\Author;
use App\Models\Post;
use App\Models\Section;
use App\Support\EnglishHome;
use App\Support\EnglishMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The English home page /english/ and the three kinds of English writing (owner, 2026-12-22: "Build the English home
 * page with poems, stories, essays… I am planning to put more sections for English"): App\Support\EnglishHome.
 */
class EnglishHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-05 10:00:00');
        Section::updateOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'is_active' => true, 'nav_group' => 'other', 'sort' => 100, 'format' => 'prose']);
        cache()->flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function part(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match($pattern, $html, $m), $pattern);

        return $m[0];
    }

    /** A published English piece in a section, on a written-out day. */
    private function piece(string $section, string $slug, string $title, string $day, array $more = []): Post
    {
        $writer = Author::firstOrCreate(['slug' => 'asha-sen'], ['display_name' => 'Asha Sen']);

        return $this->makePost(array_merge(['slug' => $slug, 'title' => $title, 'language' => 'en', 'format' => $section === 'english-poems' ? 'poem' : 'prose',
            'body_html' => '<p>The first line of '.$title.'.</p><p>The second line.</p>', 'published_at' => $day.' 09:00:00',
            'section_id' => Section::where('slug', $section)->value('id')], $more), $writer);
    }

    public function test_the_three_kinds_exist_and_one_place_names_the_english_sections_and_their_home(): void
    {
        foreach (['english-poems' => ['English poems', 'Poems', 'poem'], 'english-stories' => ['English stories', 'Stories', 'prose'], 'english-essays' => ['English essays', 'Essays', 'prose']] as $slug => [$name, $en, $format]) {
            $s = Section::where('slug', $slug)->first();
            $this->assertNotNull($s, $slug.' is made by the migration');
            $this->assertSame([$name, $en, $format, true], [$s->name_bn, $s->name_en, $s->format, $s->is_active]);
            $this->assertTrue(EnglishMenu::isEnglishSection($slug));
            $this->assertArrayHasKey($slug, EnglishHome::KINDS);
            $this->assertArrayHasKey($slug, Section::SEARCH);
            $this->assertLessThanOrEqual(155, mb_strlen(Section::SEARCH[$slug][1]));
            $this->assertSame(0, preg_match('/\d/', str_replace(['2012', '2321-3035'], '', Section::SEARCH[$slug][1])), 'no counts in a description');
        }
        $this->assertSame(['english', 'english-poems', 'english-stories', 'english-essays'], EnglishMenu::ENGLISH_SECTIONS);
        $this->assertSame('/english', EnglishMenu::ENGLISH_HOME);
        $this->assertSame(url('/english').'/', EnglishMenu::englishHome());
        $this->assertSame(url('/english').'/', EnglishHome::url());
        $this->assertSame(['english-poems', 'english-stories', 'english-essays'], EnglishHome::kindSlugs());

        // running the migration again changes nothing and loses nothing
        $before = Section::orderBy('id')->get(['id', 'slug', 'name_bn'])->toArray();
        (require database_path('migrations/2026_12_22_000400_english_sections.php'))->up();
        $this->assertSame($before, Section::orderBy('id')->get(['id', 'slug', 'name_bn'])->toArray());
    }

    public function test_english_is_reserved_from_pieces_and_the_address_has_its_slash(): void
    {
        $this->get('/english')->assertStatus(301)->assertRedirect(url('/english').'/');
        $this->get('/english/')->assertOk();
        $p = $this->makePost(['slug' => 'english']);
        $this->assertNotSame('english', $p->fresh()->slug, 'a piece can never take the home page\'s address');
    }

    public function test_with_no_english_piece_the_page_opens_in_english_draws_no_empty_block_and_stays_out_of_google(): void
    {
        $html = $this->get('/english/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en"', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $main = $this->part($html, '/<main id="main">.*?<\/main>/s');
        $this->assertStringContainsString('Hatpakha in English</h1>', $main);
        $this->assertStringContainsString('ISSN 2321-3035', $main);
        foreach (['latest', 'english-poems', 'english-stories', 'english-essays'] as $block) {
            $this->assertStringNotContainsString('data-en-block="'.$block.'"', $main);
        }
        $this->assertStringNotContainsString('data-en-all', $main);
        $this->assertStringNotContainsString('data-en-piece', $main);
        $this->assertStringContainsString('data-en-block="empty"', $main);
        $this->assertStringContainsString('Let the first piece in English be yours.', $main);
        $this->assertStringNotContainsString('hp-ad', $main, 'no ads on a page with no piece');
        // not in the sitemap, and neither are the empty sections
        $xml = $this->get('/sitemap-sections.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('<loc>'.url('/english').'/</loc>', $xml);
        $this->assertStringNotContainsString('/category/english', $xml);
        // an empty kind has a page (D96) that stays out of Google
        $this->get('/category/english-poems/')->assertOk()->assertSee('<meta name="robots" content="noindex, follow"', false)->assertSee('Let the first piece in English be yours.');
    }

    public function test_the_page_shows_the_newest_pieces_and_a_block_only_for_a_kind_that_has_pieces(): void
    {
        $this->piece('english', 'an-old-essay', 'An Old Essay', '2026-03-02');
        $this->piece('english-poems', 'river-song', 'River Song', '2026-12-20', ['excerpt' => 'A song the river keeps.']);
        $this->piece('english-poems', 'winter-light', 'Winter Light', '2026-11-11');
        $this->piece('english-stories', 'the-ferry', 'The Ferry', '2026-12-01');
        $this->piece('english-poems', 'set-aside', 'Set Aside By The Audit', '2026-12-25', ['noindex' => true]);
        $this->piece('english-poems', 'tomorrow', 'Not Out Yet', '2027-01-06');
        $this->makePost(['slug' => 'bangla-kobita', 'title' => 'বাংলা কবিতা', 'published_at' => '2026-12-30 09:00:00']);

        $html = $this->get('/english/')->assertOk()->getContent();
        $main = $this->part($html, '/<main id="main">.*?<\/main>/s');

        // the English look: language, menu strip with its own item lit, English footer, no Bengali chrome words in the body
        $this->assertStringContainsString('<html lang="en"', $html);
        $strip = $this->part($html, '/<nav aria-label="Hatpakha in English"[^>]*data-en-nav>.*?<\/nav>/s');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/english').'/', '~').'" class="en-nav-item" data-en-nav-item\s+aria-current="page"\s*>Hatpakha in English</a>~', $strip);
        $this->assertStringContainsString('Bingo and party', $html, 'the English footer');
        $this->assertSame(1, substr_count($html, '<main id="main">'));

        // Latest: newest first, across every English section; never a Bengali piece, one set aside, or one not out yet
        $latest = $this->part($main, '/data-en-block="latest".*?<\/section>/s');
        $at = fn (string $slug) => strpos($latest, url('/'.$slug).'/');
        $this->assertNotFalse($at('river-song'));
        $this->assertTrue($at('river-song') < $at('the-ferry') && $at('the-ferry') < $at('winter-light') && $at('winter-light') < $at('an-old-essay'));
        foreach (['set-aside', 'tomorrow', 'bangla-kobita'] as $slug) {
            $this->assertStringNotContainsString(url('/'.$slug).'/', $main);
        }
        // title, writer, kind, date in English, and the opening line (the excerpt when there is one)
        foreach (['River Song', 'Asha Sen · Poems · 20 December 2026', 'A song the river keeps.', 'Asha Sen · Stories · 1 December 2026', 'The first line of The Ferry.', 'Asha Sen · 2 March 2026'] as $words) {
            $this->assertStringContainsString($words, $latest);
        }
        $this->assertSame(0, preg_match('/[০-৯]/u', $main), 'Latin digits on an English page');

        // blocks: Poems and Stories have pieces, Essays has none and is not drawn
        $poems = $this->part($main, '/<section id="english-poems".*?<\/section>/s');
        $this->assertStringContainsString('>Poems</h2>', $poems);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/category/english-poems').'/', '~').'"[^>]*>All poems →</a>~', $poems);
        $this->assertStringContainsString(url('/river-song').'/', $poems);
        $this->assertStringNotContainsString(url('/the-ferry').'/', $poems);
        $stories = $this->part($main, '/<section id="english-stories".*?<\/section>/s');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/category/english-stories').'/', '~').'"[^>]*>All stories →</a>~', $stories);
        $this->assertStringNotContainsString('id="english-essays"', $main);
        $this->assertStringNotContainsString('href="#english-essays"', $main);
        $this->assertStringContainsString('href="#english-poems"', $main);

        // the ways on: all English writing, the other English pages, writing, the Bengali magazine
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/category/english').'/', '~').'"[^>]*data-en-all>All English writing →</a>~', $main);
        $also = $this->part($main, '/data-en-block="also".*?<\/section>/s');
        foreach (['Gitanjali' => '/tagore/gitanjali', 'Classic poems and stories' => '/classic-poems-and-stories', 'Learn Bengali' => '/janun/learn-bengali/english',
            'Your name in Bengali' => '/your-name-in-bengali', 'Free printables' => '/free-printables'] as $name => $path) {
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url($path).'/', '~').'"[^>]*>\s*<b[^>]*>'.preg_quote($name, '~').' →</b>~', $also);
            $this->get($path.'/')->assertOk();
        }
        $this->assertStringNotContainsString('href="'.url('/english').'/"', $also, 'the page does not list itself');
        $write = $this->part($main, '/data-en-block="write".*?<\/section>/s');
        $this->assertStringContainsString('Write for Hatpakha', $write);
        $this->assertStringContainsString('href="'.url('/submit').'/"', $write);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/').'/', '~').'" lang="bn"[^>]*>বাংলা পত্রিকা~u', $main);
        // every public link in the body has its trailing slash
        preg_match_all('~href="('.preg_quote(url('/'), '~').'[^"#?]*)"~', $main, $links);
        foreach ($links[1] as $href) {
            $this->assertStringEndsWith('/', $href);
        }
    }

    public function test_a_block_shows_at_most_six_pieces_and_latest_six(): void
    {
        foreach (range(1, 8) as $n) {
            $this->piece('english-essays', 'essay-'.$n, 'Essay Number '.$n, '2026-10-'.sprintf('%02d', $n));
        }
        $main = $this->part($this->get('/english/')->assertOk()->getContent(), '/<main id="main">.*?<\/main>/s');
        $latest = $this->part($main, '/data-en-block="latest".*?<\/section>/s');
        $this->assertSame(EnglishHome::LATEST, substr_count($latest, 'data-en-piece'));
        $this->assertStringContainsString(url('/essay-8').'/', $latest);
        $this->assertStringNotContainsString(url('/essay-2').'/', $latest);
        $essays = $this->part($main, '/<section id="english-essays".*?<\/section>/s');
        // the block is drawn twice in the page (a list for phones, cards for wider screens), each with six
        $this->assertSame(2 * EnglishHome::PER_KIND, substr_count($essays, 'data-en-piece'));
        $this->assertStringNotContainsString(url('/essay-2').'/', $essays);
    }

    public function test_the_head_is_unique_and_the_structured_data_lists_the_pieces(): void
    {
        $this->piece('english-poems', 'river-song', 'River Song', '2026-12-20');
        $html = $this->get('/english/')->assertOk()->getContent();

        $this->assertLessThanOrEqual(60, mb_strlen(EnglishHomeController::TITLE.' | হাতপাখা'));
        $this->assertLessThanOrEqual(155, mb_strlen(EnglishHomeController::DESCRIPTION));
        $this->assertStringContainsString('<title>'.EnglishHomeController::TITLE.' | হাতপাখা</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/english').'/"', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow', $html);
        $this->assertStringContainsString('<meta property="og:url" content="'.url('/english').'/"', $html);
        $this->assertStringContainsString('<meta property="og:title"', $html);
        $this->assertStringNotContainsString('hreflang', $this->part($html, '/<head>.*?<\/head>/s'), 'no other-language twin is claimed');
        $this->assertNotSame(Section::SEARCH['english'][0], EnglishHomeController::TITLE);

        $this->assertSame(1, preg_match('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $html, $m));
        $graph = collect(json_decode($m[1], true)['@graph']);
        $crumbs = $graph->firstWhere('@type', 'BreadcrumbList');
        $this->assertSame(['Hatpakha', 'Hatpakha in English'], array_column($crumbs['itemListElement'], 'name'));
        $page = $graph->firstWhere('@type', 'CollectionPage');
        $this->assertSame('en', $page['inLanguage']);
        $this->assertSame(url('/english').'/', $page['url']);
        $this->assertSame('ItemList', $page['mainEntity']['@type']);
        $this->assertSame([['@type' => 'ListItem', 'position' => 1, 'url' => url('/river-song').'/', 'name' => 'River Song']], $page['mainEntity']['itemListElement']);
    }

    public function test_the_kinds_look_english_and_sit_under_the_one_english_entry_of_the_bengali_menus(): void
    {
        $this->piece('english-poems', 'river-song', 'River Song', '2026-12-20');
        cache()->flush();

        // a kind's page: English look, its own title and description, breadcrumbs through the English home
        $html = $this->get('/category/english-poems/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en"', $html);
        $this->assertStringContainsString('<title>English poems | হাতপাখা</title>', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow', $html);
        $this->assertStringContainsString('River Song', $html);
        $strip = $this->part($html, '/<nav aria-label="Hatpakha in English"[^>]*data-en-nav>.*?<\/nav>/s');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/english').'/', '~').'" class="en-nav-item" data-en-nav-item\s+aria-current="true"\s*>Hatpakha in English</a>~', $strip);
        $main = $this->part($html, '/<main id="main">.*?<\/main>/s');
        $this->assertSame(0, preg_match('/\p{Bengali}/u', str_replace('হাতপাখা', '', strip_tags($main))), 'no Bengali words or digits in an English section\'s body, but the magazine\'s name on a cover card');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/english').'/', '~').'"[^>]*>Hatpakha in English</a>~', $main);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/category/english').'/', '~').'"[^>]*>All English writing</a>~', $main);
        $this->assertSame(1, preg_match('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $html, $m));
        $crumbs = collect(json_decode($m[1], true)['@graph'])->firstWhere('@type', 'BreadcrumbList');
        $this->assertSame(['Hatpakha', 'Hatpakha in English', 'All English writing', 'English poems'], array_column($crumbs['itemListElement'], 'name'));

        // the Bengali menus: one English entry, never the kinds
        $menu = Section::menu();
        $names = collect($menu['groups'])->flatMap(fn ($g) => array_column($g['links'], 0))->merge(array_column($menu['top'], 0));
        $this->assertTrue($names->contains('English'));
        foreach (['English poems', 'English stories', 'English essays'] as $name) {
            $this->assertFalse($names->contains($name), $name.' is not an item of the Bengali menu');
            $this->assertNotContains($name, array_column(Section::allLinks(), 0));
            $this->assertNotContains($name, Section::searchChoices());
        }
        $this->assertSame(1, collect(Section::allLinks())->where(0, 'English')->count(), 'the one English entry is listed although its pieces are filed under a kind');
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('/category/english-poems/', $home);
        $this->assertStringNotContainsString('/category/english-poems/', $this->get('/archive/')->assertOk()->getContent());
        // the guest's "English pages" link on a Bengali page leads to the English home
        $this->assertGreaterThanOrEqual(2, preg_match_all('~<a href="'.preg_quote(url('/english').'/', '~').'" lang="en" data-lang-link[^>]*>\s*<svg.*?</svg>\s*English pages\s*</a>~s', $home));
    }

    public function test_all_english_writing_lists_a_piece_filed_under_a_kind_and_the_sitemap_names_the_pages_with_pieces(): void
    {
        $this->piece('english-poems', 'river-song', 'River Song', '2026-12-20');
        cache()->flush();

        $html = $this->get('/category/english/')->assertOk()->getContent();
        $main = $this->part($html, '/<main id="main">.*?<\/main>/s');
        $this->assertStringContainsString('All English writing</h1>', $main);
        $this->assertStringContainsString(url('/river-song').'/', $main);
        $this->assertStringContainsString('20 December 2026', $main);
        $this->assertStringContainsString('<meta name="robots" content="index, follow', $html, 'it has a piece to list, so it is indexed');
        $kinds = $this->part($main, '/<nav aria-label="Kinds of writing"[^>]*data-en-kinds>.*?<\/nav>/s');
        $this->assertStringContainsString(url('/category/english-poems').'/', $kinds);
        $this->assertStringNotContainsString(url('/category/english-stories').'/', $kinds, 'an empty kind is not named');

        $xml = $this->get('/sitemap-sections.xml')->assertOk()->getContent();
        foreach (['/english', '/category/english', '/category/english-poems'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'/</loc>', $xml);
        }
        foreach (['/category/english-stories/', '/category/english-essays/'] as $path) {
            $this->assertStringNotContainsString($path, $xml);
        }
        // search narrowed to "English" finds a piece filed under a kind
        $this->get('/search/?q=River&section=english')->assertOk()->assertSee('River Song');
    }

    public function test_a_writer_and_the_desk_can_choose_the_kinds(): void
    {
        $slugs = \App\Http\Controllers\SubmissionController::sections()->pluck('name_bn', 'slug');
        foreach (['english-poems' => 'English poems', 'english-stories' => 'English stories', 'english-essays' => 'English essays'] as $slug => $name) {
            $this->assertSame($name, $slugs[$slug]);
        }
        $form = $this->actingAs(\App\Models\User::factory()->create(['email_verified_at' => '2026-12-01 10:00:00']))->get('/submit/')->assertOk()->getContent();
        foreach (['English poems', 'English stories', 'English essays'] as $name) {
            $this->assertMatchesRegularExpression('~<span class="[^"]*">'.$name.'</span>~', $form);
        }
    }
}
