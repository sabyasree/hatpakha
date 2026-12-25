<?php

namespace Tests\Feature;

use App\Support\EnglishMenu;
use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The English side's own chrome (owner, 2026-12-22: "the footer is not matching with the normal one… the top menu is not
 * looking good"): the menu under the header (App\Support\EnglishMenu, printables/partials/bar) and the English footer
 * (printables/partials/footer), which is built like the main footer.
 */
class EnglishChromeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-05 10:00:00');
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

    /** Every on-site address in a piece of markup, without the part after "#". */
    private function paths(string $html): array
    {
        preg_match_all('/<a\s[^>]*href="([^"]+)"/', $html, $m);
        $root = rtrim(url('/'), '/');

        return array_values(array_unique(array_map(fn ($h) => (string) preg_replace('/#.*$/', '', substr($h, strlen($root))),
            array_filter($m[1], fn ($h) => str_starts_with($h, $root)))));
    }

    public function test_the_bar_has_at_most_seven_top_items_and_each_menu_is_a_button(): void
    {
        $bar = EnglishMenu::bar();
        $this->assertLessThanOrEqual(EnglishMenu::BAR_MAX, count($bar));
        $this->assertSame(7, EnglishMenu::BAR_MAX);
        $this->assertArrayHasKey('kids', $bar, 'the place for the children\'s landing page');

        $html = $this->get('/free-printables/')->assertOk()->getContent();
        $nav = $this->part($html, '/<nav aria-label="Free printables".*?<\/nav>/s');
        $row = $this->part($nav, '/<ul class="en-nav-items".*?<\/ul>/s');
        $this->assertSame(count($bar), substr_count($row, '<li>'));
        $this->assertLessThanOrEqual(7, substr_count($row, '<li>'));
        $this->assertStringNotContainsString('<nav', substr($nav, 4), 'no menu inside the menu');

        foreach ($bar as $key => $item) {
            if (empty($item['links'])) {
                $this->assertMatchesRegularExpression('/<a href="'.preg_quote($item['href'], '/').'"[^>]*>'.preg_quote($item['label'], '/').'<\/a>/', $row, $key);

                continue;
            }
            // a disclosure button that names its menu, closed at first; and a plain link for a browser without JavaScript
            $this->assertMatchesRegularExpression('/<button type="button"[^>]*data-en-nav-trigger aria-expanded="false" aria-controls="en-nav-'.$key.'"/', $row, $key);
            $this->assertMatchesRegularExpression('/<a href="'.preg_quote($item['href'], '/').'" class="en-nav-item en-nav-nojs"/', $row, $key);
            $panel = $this->part($nav, '/<div id="en-nav-'.$key.'" class="en-nav-panel" data-en-nav-panel hidden>.*?<\/div>/s');
            $this->assertSame(count($item['links']), substr_count($panel, '<a href='), $key);
            // D484: Kids is one panel in three named groups (by age, by kind, make your own); a plain menu stays small
            $this->assertLessThanOrEqual(empty($item['groups']) ? 12 : 18, count($item['links']), $key.': a small menu');
        }
        // the hub is where the reader is; nothing in the markup runs a script by itself (docs/SECURITY.md)
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>All printables<\/a>/', $row);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $nav);
        $this->assertStringNotContainsString('<script', $nav);
    }

    public function test_every_link_in_the_bar_and_the_footer_opens(): void
    {
        // the English section and the written pages are rows in the database on the live site (the test database starts without them)
        \App\Models\Section::firstOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'format' => 'prose']);
        foreach (['contact-us', 'privacy-policy', 'terms-conditions'] as $page) {
            \App\Models\Page::firstOrCreate(['slug' => $page], ['title' => $page, 'status' => 'published', 'body_html' => '<p>x</p>']);
        }
        $html = $this->get('/free-printables/')->assertOk()->getContent();
        $nav = $this->part($html, '/<nav aria-label="Free printables".*?<\/nav>/s');
        $foot = $this->part($html, '/<footer lang="en".*?<\/footer>/s');
        $paths = array_values(array_unique([...$this->paths($nav), ...$this->paths($foot)]));
        $this->assertGreaterThan(30, count($paths));
        foreach ($paths as $path) {
            $this->assertStringEndsWith('/', $path, 'a trailing slash on every public address');
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
        // a link to a place on the hub leads to a group that is there
        preg_match_all('/href="[^"#]*\/free-printables\/#([a-z0-9-]+)"/', $nav, $m);
        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $id) {
            $this->assertStringContainsString(' id="'.$id.'"', $html, $id);
        }
    }

    public function test_the_bar_marks_where_the_reader_is(): void
    {
        foreach (['/raffle-ticket-generator/' => 'bingo', '/printable-calendar-2027/' => 'calendars', '/january-2027-calendar/' => 'calendars', '/federal-holidays-2027/' => 'calendars',
            '/college-gpa-calculator/' => 'school', '/the-raven-analysis/' => 'school', '/name-tracing-worksheet/' => 'kids', '/winter-activities/' => 'kids', '/christmas-bingo/' => 'bingo'] as $path => $key) {
            $html = $this->get($path)->assertOk()->getContent();
            $nav = $this->part($html, '/<nav aria-label="Free printables".*?<\/nav>/s');
            $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="en-nav-'.$key.'"[^>]*aria-current="true"/', $nav, $path);
            $this->assertSame(1, preg_match_all('/<button[^>]*aria-current=/', $nav), $path.': one item is lit');
        }
    }

    public function test_the_english_footer_is_built_like_the_main_footer(): void
    {
        $main = $this->get('/')->assertOk()->getContent();
        $en = $this->get('/free-printables/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($en, '<footer'), 'one footer');
        $foot = $this->part($en, '/<footer lang="en".*?<\/footer>/s');

        // the same legal line and trademark note as the main footer (its year and name are in Bengali there)
        $this->assertStringContainsString('© ২০১২–২০২৭ হাতপাখা | Hatpakha™ | Operated by Sabyasachi Mondal', $main);
        $this->assertStringContainsString('© 2012–2027 Hatpakha™ | Operated by Sabyasachi Mondal', $foot);
        $note = '<span data-tm>The Hatpakha logo is a trademark of Sabyasachi Mondal.</span>';
        $this->assertStringContainsString('data-tm>The Hatpakha logo is a trademark of Sabyasachi Mondal.</span>', $main);
        $this->assertStringContainsString($note, $foot);

        // the same build: five groups that fold on a phone, each a <details> sent open with its heading in the <summary>
        $groups = EnglishMenu::footer();
        $this->assertCount(5, $groups);
        $this->assertSame(5, substr_count($foot, '<details data-en-foot-sec open'));
        $this->assertSame(substr_count($main, '<details data-foot-sec open'), substr_count($foot, '<details data-en-foot-sec open'));
        foreach ($groups as $head => $links) {
            $this->assertStringContainsString('<h2 class="font-display text-xl font-extrabold text-sky">'.e($head).'</h2>', $foot);
            // the Kids column names each family of the children's section (UX review 2026-12-22), so it may be longer
            $this->assertLessThanOrEqual($head === 'Kids and classroom' ? EnglishMenu::KIDS_FOOT_MAX : 7, count($links), $head.': a short list');
        }
        // the same classes on the outer box, the columns and a link, so the two cannot drift apart unseen
        foreach (['mt-16 bg-navy text-paper', 'mt-8 grid border-t border-white/20', 'font-hand text-5xl leading-none text-sky', 'flex min-h-11 items-center hover:text-sky'] as $classes) {
            $this->assertStringContainsString($classes, $main, $classes);
            $this->assertStringContainsString($classes, $foot, $classes);
        }
        // every link once; privacy and terms in the bottom line; a way back to the Bengali site
        preg_match_all('/<a\s[^>]*href="([^"]+)"/', $foot, $m);
        $own = array_filter($m[1], fn ($h) => str_starts_with($h, url('/')));
        $hub = Printables::url();
        $this->assertSame([], array_values(array_diff(array_keys(array_filter(array_count_values($own), fn ($n) => $n > 1)), [$hub, Printables::url('first-lines'), \App\Support\KidsHub::url(), \App\Support\ColoringPages::url()])), 'no link twice (the buttons at the top aside; D488: on a kids page they are the kids page and the coloring pages)');
        $this->assertStringContainsString('href="'.url('/privacy-policy').'/"', $foot);
        $this->assertStringContainsString('href="'.url('/terms-conditions').'/"', $foot);
        $this->assertStringContainsString('<a href="'.url('/').'/" lang="bn"', $foot);
        // not the Bengali magazine's own offers
        $this->assertStringNotContainsString('newsletter', $foot);
        $this->assertStringNotContainsString('data-app-badges', $foot);
        $this->assertStringNotContainsString('<script', $foot);
    }

    public function test_the_hub_is_easy_to_scan(): void
    {
        $html = $this->get('/free-printables/')->assertOk()->getContent();
        // a filter box, a fixed "popular now" shelf of tools that exist, and a tight list for the long groups
        $this->assertStringContainsString('data-tl-filter', $html);
        $shelf = $this->part($html, '/<section class="tl-group" aria-labelledby="popular-h" data-lf-shelf>.*?<\/section>/s');
        $this->assertStringContainsString('>Popular now</h2>', $shelf);
        $this->assertSame(8, substr_count($shelf, '<li class="pc"'));
        $this->assertSame(0, substr_count($shelf, 'data-tl-item'), 'repeats of cards further down: not counted by the find box');
        $this->assertDoesNotMatchRegularExpression('/\d[\d,]*\s*(views|downloads|prints|people|users)/i', $shelf, 'no counts');
        $this->assertSame(5, substr_count($html, '<ul class="lf-names">'), 'D484: the four bingo groups and the rest of the kids pages are lists of names that fold');
        // a themed bingo page without a drawing of its own shows a bingo card, not a blank sheet
        $draw = fn (string $slug) => \Illuminate\Support\Facades\Blade::render('<x-tool.picture :slug="$slug" />', ['slug' => $slug]);
        $this->assertSame($draw('no-such-tool'), $draw('another-missing-tool'), 'the plain sheet');
        $this->assertNotSame($draw('no-such-tool'), $draw('kindness-bingo'));
        $this->assertSame($draw('kindness-bingo'), $draw('kindness-bingo'), 'the same card every time');
    }

    public function test_the_english_magazine_pages_carry_the_english_menu_footer_and_labels(): void
    {
        \App\Models\Section::firstOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'format' => 'prose']);
        $strip = \App\Support\EnglishMenu::magazine();
        $this->assertLessThanOrEqual(EnglishMenu::BAR_MAX, count($strip));
        foreach (['/category/english/' => 'english', '/tagore/gitanjali/' => 'gitanjali', '/tagore/gitanjali/where-the-mind-is-without-fear/' => 'gitanjali',
            '/janun/learn-bengali/english/' => 'learn', '/your-name-in-bengali/' => 'name', '/bijoy-converter/en/' => 'tools', '/gpa-calculator/en/' => 'tools'] as $path => $key) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<footer'), $path);
            $this->assertStringContainsString('<footer lang="en"', $html, $path);
            $this->assertStringContainsString('© 2012–2027 Hatpakha™ | Operated by Sabyasachi Mondal', $html, $path);
            // one English menu under the header, the page's own item lit; never the Bengali tools' strip
            $this->assertSame(1, substr_count($html, 'data-en-nav>'), $path);
            $nav = $this->part($html, '/<nav aria-label="Hatpakha in English".*?<\/nav>/s');
            $this->assertMatchesRegularExpression('/(data-en-nav-item|aria-controls="en-mag-'.$key.'")[^>]*aria-current="(page|true)"[^>]*>'.preg_quote($strip[$key]['label'], '/').'/', $nav, $path);
            $this->assertStringNotContainsString('aria-label="বাংলা টুলস"', $html, $path);
            // the header's labels are in English, and the page's main tag is as every page's
            $this->assertStringContainsString('>Send writing</a>', $html, $path);
            $this->assertStringNotContainsString('>লেখা পাঠান</a>', $html, $path);
            $this->assertStringContainsString('<main id="main">', $html, $path);
        }
        // every link of the small menu opens; the tools' menu lists every tool that has an English page
        $html = $this->get('/tagore/gitanjali/')->getContent();
        $nav = $this->part($html, '/<nav aria-label="Hatpakha in English".*?<\/nav>/s');
        foreach ($this->paths($nav) as $path) {
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
        foreach (\App\Support\ToolsEnglish::SLUGS as $slug) {
            $this->assertStringContainsString('href="'.url('/'.$slug.'/en').'/"', $nav, $slug);
        }
        // a tool's two pages still point at each other (hreflang and the visible link)
        $en = $this->get('/bijoy-converter/en/')->getContent();
        $this->assertStringContainsString('hreflang="bn" href="'.url('/bijoy-converter').'/"', $en);
        $this->assertStringContainsString('href="'.url('/bijoy-converter').'/"', $this->part($en, '/<main id="main">.*<\/main>/s'));
        $bn = $this->get('/bijoy-converter/')->getContent();
        $this->assertStringContainsString('hreflang="en" href="'.url('/bijoy-converter/en').'/"', $bn);
        // the printables keep their own menu, and only that one
        $hub = $this->get('/free-printables/')->getContent();
        $this->assertSame(1, substr_count($hub, 'data-en-nav>'));
        $this->assertStringNotContainsString('aria-label="Hatpakha in English"', $hub);
    }

    public function test_the_sign_in_page_follows_the_persons_own_choice_not_the_page(): void
    {
        $html = $this->get('/login/')->assertOk()->getContent();
        $this->assertStringNotContainsString('<footer lang="en"', $html);
        $this->assertStringNotContainsString('data-en-nav', $html);
    }

    public function test_a_bengali_page_has_none_of_it(): void
    {
        foreach (['/', '/tools/', '/bijoy-converter/', '/khela/aaj/', '/adda/'] as $path) {
            $bn = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('data-en-nav', $bn, $path);
            $this->assertStringNotContainsString('data-en-foot-sec', $bn, $path);
            $this->assertStringNotContainsString('<footer lang="en"', $bn, $path);
            $this->assertStringContainsString('>লেখা পাঠান</a>', $bn, $path);
        }
        $this->assertStringContainsString('aria-label="বাংলা টুলস"', $this->get('/bijoy-converter/')->getContent());
    }

    public function test_the_childrens_section_is_joined_into_the_menu_the_footer_and_the_hub(): void
    {
        cache()->flush();
        $this->assertSame('/kids', EnglishMenu::KIDS_HOME);
        $bar = EnglishMenu::bar();
        $kids = $bar['kids']['links'];
        $this->assertSame('Everything for kids', $kids[0][0]);
        $this->assertSame(url('/kids').'/', $kids[0][1]);
        $this->assertSame(url('/kids').'/', $bar['kids']['href'], 'without JavaScript the Kids item leads to the section');
        $this->assertGreaterThanOrEqual(8, count($kids));
        $this->assertLessThanOrEqual(18, count($kids), 'D484: one panel in three named groups');
        $this->assertSame(['By age', 'By kind', 'Make your own'], array_values(array_filter(array_column($bar['kids']['groups'], 0))));
        foreach (['Coloring pages', 'Tracing worksheets', 'Preschool', 'Kindergarten', 'Math worksheets', 'Reward charts', 'Dot to dot'] as $name) {   // D484: ages, kinds, makers
            $this->assertContains($name, array_column($kids, 0));
        }
        foreach ($kids as [$name, $href]) {
            $this->get($href)->assertOk();   // every Kids link opens
        }
        $this->assertContains('Teacher printables', array_column($bar['school']['links'], 0), 'teachers find their forms under School');

        $foot = EnglishMenu::footer()['Kids and classroom'];
        $this->assertSame('Everything for kids', $foot[0][0]);
        $this->assertLessThanOrEqual(EnglishMenu::KIDS_FOOT_MAX, count($foot), 'the column stays short');
        foreach (['Coloring pages', 'Tracing worksheets', 'Math worksheets', 'Reward charts', 'Activity packs', 'Preschool worksheets'] as $name) {
            $this->assertContains($name, array_column($foot, 0), 'the footer names the families of the children\'s section');
        }
        $this->assertNotContains('Activity packs', array_column(EnglishMenu::footer()['Printables'], 0), 'the packs are listed once, under Kids');
        foreach ($foot as [$name, $href]) {
            $this->get($href)->assertOk();
        }

        // a page that does not open is never linked
        $this->assertFalse(EnglishMenu::live('/no-such-kids-page'));
        $this->assertTrue(EnglishMenu::live('/coloring-pages'));

        // a page of each new family lights Kids; the teachers' forms light School
        foreach (['/kids/' => 'kids', '/preschool-worksheets/' => 'kids', '/alphabet-tracing-worksheets/' => 'kids', '/letter-a-tracing-worksheet/' => 'kids', '/reward-chart-printable/' => 'kids',
            '/dot-to-dot-printables/' => 'kids', '/republic-day-drawing/' => 'kids', '/addition-worksheets/' => 'kids', '/printable-mazes/' => 'kids',
            '/attendance-sheet-printable/' => 'school', '/teacher-printables/' => 'school'] as $path => $key) {
            $html = $this->get($path)->assertOk()->getContent();
            $nav = $this->part($html, '/<nav aria-label="Free printables".*?<\/nav>/s');
            $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="en-nav-'.$key.'"[^>]*aria-current="true"/', $nav, $path);
            $this->assertSame(1, preg_match_all('/<button[^>]*aria-current="true"/', $nav), $path.': one item is lit');
            $this->assertStringContainsString('<footer lang="en"', $html, $path);
        }

        // D484: Coloring is an item of its own in the bar (it was three taps deep), lit on its own pages
        $nav = $this->part($this->get('/coloring-pages/')->assertOk()->getContent(), '/<nav aria-label="Free printables".*?<\/nav>/s');
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(url('/coloring-pages').'/', '/').'"[^>]*aria-current="page"[^>]*>Coloring<\/a>/', $nav);
        $this->assertSame(0, preg_match_all('/<button[^>]*aria-current="true"/', $nav));

        // the hub: the way into the section, its hubs and the main page of each family, all found by the filter
        $hub = $this->get('/free-printables/')->assertOk()->getContent();
        $group = $this->part($hub, '/<section class="tl-group" id="g-kids".*?<\/section>/s');
        $this->assertStringContainsString('<small>Worksheets, tracing, coloring and charts</small>', $group);
        $this->assertMatchesRegularExpression('/<p class="en-kids-lead" data-tl-item[^>]*><a href="'.preg_quote(url('/kids').'/', '/').'"><b>Everything for kids:<\/b> by age, skill and activity/', $group);
        foreach (\App\Support\KidsHub::liveHubs() as $slug) {
            $this->assertStringContainsString('<a href="'.\App\Support\KidsHub::url($slug).'">'.\App\Support\KidsHub::HUBS[$slug][1].'</a>', $group);
        }
        $this->assertNotEmpty(\App\Support\KidsHub::liveHubs());
        // D484: the main families are picture cards; every other kids page is in the group by name (the find box reads the same index as /kids/)
        foreach (['coloring-pages', 'alphabet-tracing-worksheets', 'dot-to-dot-printables', 'reward-chart-printable', 'multiplication-chart'] as $slug) {
            $this->assertStringContainsString('<a href="'.url('/'.$slug).'/"', $group, $slug);
        }
        $this->assertLessThanOrEqual(12, substr_count($group, '<li class="pc"'), 'a dozen cards at most; the rest are names');
        foreach ($this->paths($group) as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_the_bengali_menu_leads_to_the_english_kids_printables_and_the_english_section_reads_english(): void
    {
        \App\Models\Section::updateOrCreate(['slug' => \App\Models\Section::KIDS], ['name_bn' => 'ছোটদের পাতা', 'name_en' => 'Kids', 'is_active' => true, 'nav_group' => 'kids', 'sort' => 5]);
        \App\Models\Section::updateOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'is_active' => true, 'nav_group' => 'more', 'sort' => 9]);
        cache()->flush();

        $links = collect(\App\Models\Section::menu()['groups'])->firstWhere('label', 'ছোটদের')['links'];
        $this->assertSame(['বর্ণমালা', \App\Support\Url::to('/bornomala'), 'bn'], $links[1]);
        $this->assertSame(['ছোটদের ছাপার পাতা (ইংরেজিতে)', url('/kids').'/', 'bn'], $links[2]);
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(url('/kids').'/', '/').'"\s+class="[^"]*">ছোটদের ছাপার পাতা \(ইংরেজিতে\)</u', $this->get('/')->assertOk()->getContent());

        // the English section's own words are English; another section keeps its Bengali
        $html = $this->get('/category/english/')->assertOk()->getContent();
        $main = $this->part($html, '/<main id="main">.*?<\/main>/s');
        $this->assertSame(0, preg_match('/\p{Bengali}/u', strip_tags($main)), 'no Bengali words in the English section\'s body');
        $this->assertStringContainsString('Let the first piece in English be yours.', $main);
        $this->assertStringContainsString('Meanwhile, read these in English', $main);
        $this->get('/category/'.\App\Models\Section::KIDS.'/')->assertOk()->assertSee('নতুন বিভাগ')->assertSee('এই বিভাগে প্রথম লেখাটি আপনার হোক।')->assertDontSee('Let the first piece in English be yours.');
    }
}
