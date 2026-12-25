<?php

namespace Tests\Feature;

use App\Models\ColoringPage;
use App\Models\Section;
use App\Seo\JsonLd;
use App\Support\ColoringPages;
use App\Support\KidsDoor;
use App\Support\KidsHub;
use App\Support\KidsLearning;
use App\Support\PinterestPrintables;
use App\Support\PrintablesList;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D488, the kids' door (App\Support\KidsDoor): a parent or a teacher who lands on an English printable, coloring or
 * kids page from a search stays on the English side (logo, breadcrumb), is told once that the sheets are free to use
 * and by whom they are made (one line, linked to /about-these-printables/), finds the sheets by age, skill, season and
 * for a classroom, and a Bengali reader of ছোটদের হাতপাখা finds five doors on top. Structured data comes from
 * App\Seo\JsonLd alone, and nothing here says a sheet follows a standard.
 */
class KidsDoorTest extends TestCase
{
    use RefreshDatabase;

    private const SHEETS = ['/count-and-clip-cards/', '/alphabet-tracing-worksheets/', '/daycare-daily-report-template/', '/reward-chart-printable/', '/printable-mazes/', '/dot-to-dot-printables/', '/valentines-day-activities/'];

    private string $art;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'America/New_York'));
        Cache::flush();
        ColoringPages::$dir = 'media/coloring-test';
        ColoringPages::$shareDir = 'images/coloring-test';
        ColoringPages::$art = $this->art = sys_get_temp_dir().'/hp-kidsdoor-art-'.getmypid().'-'.mt_rand();
        mkdir($this->art, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach ([public_path('media/coloring-test'), public_path('images/coloring-test'), $this->art] as $dir) {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
        ColoringPages::$dir = 'media/coloring';
        ColoringPages::$shareDir = 'images/coloring';
        ColoringPages::$art = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** The nodes of a page's structured data. */
    private function graph(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m), 'one block of structured data');
        $data = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);

        return $data['@graph'] ?? [$data];
    }

    private function node(string $html, string $type): ?array
    {
        return collect($this->graph($html))->first(fn ($n) => ($n['@type'] ?? null) === $type);
    }

    /** The address of a link as a test can open it: no host, no part after "#". */
    private function path(string $href): string
    {
        return (string) parse_url(explode('#', $href)[0], PHP_URL_PATH);
    }

    /** One coloring picture of our own kind, loaded as the site loads them. */
    private function coloringPage(): ColoringPage
    {
        $plan = ColoringPages::plan();
        $row = $plan[0];
        // enough pictures for the category to be listed (ColoringPages::MIN): a thin category is kept from search
        foreach (array_slice(array_values(array_filter($plan, fn ($r) => $r['category'] === $row['category'])), 0, ColoringPages::MIN) as $r) {
            file_put_contents($this->art.'/'.$r['slug'].'.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>'.e($r['title']).'</title>'
                .'<g fill="none" stroke="#000" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"><circle cx="425" cy="520" r="260"/><path d="M300 620 Q425 720 550 620"/>'
                .'<circle cx="340" cy="450" r="14" fill="#000"/><rect x="120" y="900" width="610" height="90" fill="#fff"/></g></svg>');
        }
        ColoringPages::sync();

        return ColoringPage::approved()->where('slug', $row['slug'])->firstOrFail();
    }

    // ---------- 1. the logo and the first crumb stay on the English side ----------

    public function test_the_logo_and_the_first_crumb_of_a_kids_page_lead_to_the_english_side(): void
    {
        $english = url('/english').'/';
        $hub = url('/free-printables').'/';
        foreach ([...self::SHEETS, '/kids/', '/preschool-worksheets/', '/coloring-pages/', '/printable-activities/', KidsDoor::TERMS.'/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            // every logo link (phone, desktop, the bar that slides in) leads to the printables, never to the Bengali home
            $this->assertGreaterThan(0, preg_match_all('#<a href="([^"]+)"[^>]*data-logo#', $html, $m), $path);
            $this->assertSame([$hub], array_values(array_unique($m[1])), $path.': the logo');
            // the first crumb, on the page and in the structured data
            $crumbs = $this->node($html, 'BreadcrumbList');
            $this->assertNotNull($crumbs, $path);
            $this->assertSame(['Hatpakha', $english], [$crumbs['itemListElement'][0]['name'], $crumbs['itemListElement'][0]['item']], $path);
            $this->assertStringContainsString('<a href="'.$english.'"', $html, $path);
        }
        // the Bengali pages are as they were: the logo leads home
        $home = $this->get('/')->assertOk()->getContent();
        preg_match_all('#<a href="([^"]+)"[^>]*data-logo#', $home, $m);
        $this->assertSame([url('/').'/'], array_values(array_unique($m[1])));
        // an English page that is not a printable: the English home
        preg_match_all('#<a href="([^"]+)"[^>]*data-logo#', $this->get('/explore/')->assertOk()->getContent(), $m);
        $this->assertSame([$english], array_values(array_unique($m[1])));
    }

    // ---------- 2. the one line, and the page it links to ----------

    public function test_every_kids_page_says_once_that_the_sheets_are_free_and_links_to_the_terms(): void
    {
        $this->assertSame('Free for home, classroom and daycare use. No sign-up. Ads never print on the sheet. Made by Hatpakha, publishing since 2012.', KidsDoor::TRUST);
        $terms = url(KidsDoor::TERMS).'/';
        foreach ([...self::SHEETS, '/kids/', '/preschool-worksheets/', '/coloring-pages/', '/printable-activities/', '/free-printables/', '/valentines-bingo/', $this->path($this->coloringPage()->url())] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-kd-trust'), $path);
            $this->assertStringContainsString(e(KidsDoor::TRUST).' <a href="'.$terms.'">About these printables</a>', $html, $path);
            $this->assertLessThan(strpos($html, 'data-kd-trust'), strpos($html, '<h1'), $path.': under the heading');
        }
        // not on a calculator, a game or a Bengali page: the line is about sheets for children
        foreach (['/high-school-gpa-calculator/', '/first-lines/', '/english/', '/'] as $path) {
            $this->assertStringNotContainsString('data-kd-trust', $this->get($path)->assertOk()->getContent(), $path);
        }
    }

    public function test_the_terms_page_is_plain_true_and_open_to_search(): void
    {
        $this->get(KidsDoor::TERMS)->assertStatus(301)->assertRedirect(url(KidsDoor::TERMS).'/');
        $html = $this->get(KidsDoor::TERMS.'/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow, max-image-preview:large">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url(KidsDoor::TERMS).'/"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        foreach (['You may', 'Please do not', 'home, in a classroom, a daycare or preschool', 'Do not sell', 'never on the printed sheet', 'The e-mail list is optional', 'not a claim that a sheet follows any curriculum or standard'] as $words) {
            $this->assertStringContainsString($words, $html, $words);
        }
        // no law named, no promise of compliance, no standard claimed
        $text = strip_tags($html);
        foreach (['COPPA', 'GDPR', 'FERPA', 'compliant', 'Common Core', 'certified', 'guarantee'] as $never) {
            $this->assertStringNotContainsStringIgnoringCase($never, $text, $never);
        }
        $this->assertStringNotContainsString('data-kd-trust', $html, 'The page does not link to itself with the line');
        $this->assertStringNotContainsString('adsbygoogle', $html);
        $this->assertNotNull($this->node($html, 'FAQPage'));
        // its questions are on the page as text
        foreach ($this->node($html, 'FAQPage')['mainEntity'] as $q) {
            $this->assertStringContainsString(e($q['name']), $html);
        }
        // every link on it opens
        $own = substr($html, strpos($html, 'data-kd-terms'));
        preg_match_all('#href="('.preg_quote(url('/'), '#').'[^"]*)"#', substr($own, 0, strpos($own, '</main>')), $m);
        $this->assertGreaterThan(4, count($m[1]));
        foreach (array_unique($m[1]) as $href) {
            if (! preg_match('#/(privacy-policy|contact-us)/$#', $href)) {   // the site's own written pages (LegalPagesTest), not in a test's empty database
                $this->get($this->path($href))->assertOk();
            }
        }
        // it is in the sitemap, and no piece can take its address
        $this->assertStringContainsString('<loc>'.url(KidsDoor::TERMS).'/</loc>', $this->get('/sitemap-pages.xml')->assertOk()->getContent());
        $this->assertStringContainsString("trim(\\App\\Support\\KidsDoor::TERMS, '/')", file_get_contents(app_path('Models/Post.php')));
    }

    // ---------- 3. the box before a print ----------

    public function test_the_box_before_a_print_offers_both_ways_at_the_same_weight(): void
    {
        $w = PrintablesList::gateWords('en');
        $this->assertSame('E-mail me new sheets, and print', $w['go']['print']);
        $this->assertSame('No thanks, just print', $w['skip']['print']);
        $this->assertStringStartsWith('Optional: the page prints either way.', $w['p']);
        $html = $this->get('/count-and-clip-cards/')->assertOk()->getContent();
        $this->assertStringContainsString('data-pl-gate-skip>No thanks, just print</button>', $html);
        $this->assertStringNotContainsString('Sign up and print', $html);
        // the two buttons: the same size and weight, one red and one navy, both with white words
        $css = file_get_contents(resource_path('css/tools/printables-list.css'));
        $this->assertSame(1, preg_match('#\.pl-gate-skip\s*\{([^}]*)\}#', $css, $m));
        $this->assertStringContainsString('background: var(--color-navy)', $m[1]);
        $this->assertStringContainsString('color: #fff', $m[1]);
        $this->assertStringContainsString('font: 800 1.0625rem', $m[1]);
    }

    // ---------- 4. the footer of a kids page ----------

    public function test_the_footer_of_a_kids_page_leads_to_kids_pages(): void
    {
        $html = $this->get('/count-and-clip-cards/')->assertOk()->getContent();
        $foot = substr($html, strpos($html, '<footer'));
        $top = substr($foot, 0, 2500);   // the band above the columns
        $this->assertStringContainsString('>Everything for kids</a>', $top);
        $this->assertStringContainsString('>Coloring pages</a>', $top);
        $this->assertStringNotContainsString('First Lines', $top);
        $this->assertStringContainsString('<a href="'.url(KidsDoor::TERMS).'/"', $foot);
        $this->assertStringNotContainsString('Gitanjali in English', substr($html, 0, strpos($html, '<footer')), 'No link to a poetry book in the words under a kids sheet');
        // a printable that is not for children keeps the game
        $other = $this->get('/high-school-gpa-calculator/')->assertOk()->getContent();
        $this->assertStringContainsString("Today's First Lines", substr($other, strpos($other, '<footer')));
    }

    // ---------- 5. the six doors on a kids page ----------

    public function test_on_a_kids_page_the_doors_start_with_kids_and_play_is_not_a_childrens_game(): void
    {
        $names = fn (string $html, string $from, string $to) => (function () use ($html, $from, $to) {
            $part = substr($html, strpos($html, $from));
            $part = substr($part, 0, strpos($part, $to) ?: null);
            preg_match_all('#>(Kids|Make &amp; print|Read|Write|Learn Bengali|Play|Word games &amp; puzzles)<#', $part, $m);

            return array_values(array_unique($m[1]));
        })();
        $rows = KidsDoor::doors(\App\Support\Doors::list('en'));   // outside a kids page: unchanged
        $this->assertSame(array_column(\App\Support\Doors::list('en'), 'key'), array_column($rows, 'key'));
        $kids = $this->get('/count-and-clip-cards/')->assertOk()->getContent();
        $band = $names($kids, 'data-doors-band', '</aside>');
        $this->assertSame(['Kids', 'Make &amp; print'], array_slice($band, 0, 2));
        $this->assertSame('Word games &amp; puzzles', end($band));
        $this->assertNotContains('Play', $band);
        // another English page keeps the usual order and name
        $band = $names($this->get('/english/')->assertOk()->getContent(), 'data-doors-band', '</aside>');
        $this->assertContains('Play', $band);
        $this->assertNotContains('Word games &amp; puzzles', $band);
        // the page keeps its own bar: the printables menu, not the six doors
        $this->assertSame(1, substr_count($kids, 'data-en-nav>'));
    }

    // ---------- 6. ছোটদের হাতপাখা ----------

    public function test_the_bengali_kids_section_opens_with_five_doors_that_all_open(): void
    {
        Section::firstOrCreate(['slug' => 'chhotoder'], ['name_bn' => 'ছোটদের হাতপাখা', 'name_en' => 'Kids']);
        $html = $this->get('/category/chhotoder/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-kids-door'));
        $nav = substr($html, strpos($html, 'data-kids-door'));
        $nav = substr($nav, 0, strpos($nav, '</nav>'));
        preg_match_all('#<a href="([^"]+)"[^>]*data-kids-tile="(\w+)"#', $nav, $m);
        $this->assertSame(['book', 'letters', 'trace', 'color', 'sheet'], $m[2]);
        foreach (['গল্প ও ছড়া', 'বাংলা শিখি', 'বর্ণমালা লেখার পাতা', 'রং করার ছবি', 'ছাপার পাতা'] as $name) {
            $this->assertStringContainsString($name, $nav);
        }
        foreach ($m[1] as $i => $href) {
            $this->assertStringEndsWith('/', explode('#', $href)[0], $href);
            $this->get($this->path($href))->assertOk();
        }
        $this->assertStringContainsString('#lekha', $m[1][0]);
        $this->assertStringContainsString('id="lekha"', $html, 'The first door leads to the list on this page');
        // the address is the old one, and a filtered list has no doors above it
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/category/chhotoder').'/"', $html);
        $this->assertStringNotContainsString('data-kids-door', $this->get('/category/chhotoder/?age=3-5')->assertOk()->getContent());
        // no other section has them
        Section::firstOrCreate(['slug' => 'kobita'], ['name_bn' => 'কবিতা', 'name_en' => 'Poetry']);
        $this->assertStringNotContainsString('data-kids-door', $this->get('/category/kobita/')->assertOk()->getContent());
    }

    // ---------- 8. /kids/: by skill, for teachers, by season ----------

    public function test_the_kids_page_can_be_browsed_by_skill_for_a_classroom_and_by_season(): void
    {
        $html = $this->get('/kids/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-kd-ways'));
        $ways = substr($html, strpos($html, 'data-kd-ways'));
        $ways = substr($ways, 0, strpos($ways, '</section>'));
        foreach (['skill', 'daycare', 'season'] as $way) {
            $this->assertSame(1, substr_count($ways, 'data-kd-way="'.$way.'"'), $way);
        }
        $this->assertLessThan(strpos($html, 'data-kd-ways'), strpos($html, 'id="ages"'), 'By age and grade stays first');
        foreach (['Letters and handwriting', 'Numbers and maths', 'Daycare daily report', 'Daycare sign-in sheet', 'Incident report form', 'All teacher printables', 'Valentine&#039;s Day', '100th day of school', 'Read Across America', 'St. Patrick&#039;s Day', 'Easter'] as $words) {
            $this->assertStringContainsString($words, $ways, $words);
        }
        // every link opens, and a link to a part of a page finds that part there
        preg_match_all('#href="([^"]+)"#', $ways, $m);
        $this->assertGreaterThan(60, count($m[1]));
        $seen = [];
        foreach (array_unique($m[1]) as $href) {
            [$page, $part] = array_pad(explode('#', $href, 2), 2, null);
            $seen[$page] ??= $this->get($this->path($page))->assertOk()->getContent();
            $this->assertStringEndsWith('/', $page, $href);
            if ($part !== null && ! str_starts_with($part, 'skill=')) {
                $this->assertStringContainsString('id="'.$part.'"', $seen[$page], $href);
            }
        }
        // a skill link is a filter of the list on this page, not a page of its own
        $this->assertStringContainsString('href="'.KidsHub::url().'#skill=letters"', $ways);
    }

    public function test_the_seasons_start_with_the_one_that_comes_next_and_list_only_what_opens(): void
    {
        $rows = KidsDoor::seasons(CarbonImmutable::parse('2026-12-22', 'America/New_York'));
        $this->assertSame(['Christmas', 'Winter', '100th day of school', "Valentine's Day", 'Read Across America', "St. Patrick's Day", 'Easter'], array_slice(array_column($rows, 'name'), 0, 7));
        $this->assertCount(count(KidsDoor::SEASONS), $rows);
        $this->assertSame("Valentine's Day", KidsDoor::seasons(CarbonImmutable::parse('2027-02-01', 'America/New_York'))[0]['name']);
        $this->assertSame('Christmas', array_column(KidsDoor::seasons(CarbonImmutable::parse('2026-12-26', 'America/New_York')), 'name')[count($rows) - 1], 'A day that has passed goes to the end');
        foreach ($rows as $row) {
            $this->assertGreaterThanOrEqual(2, count($row['links']), $row['name']);
        }
    }

    // ---------- 9 and 10. the facts strip and the structured data ----------

    public function test_a_sheet_shows_its_facts_and_says_the_same_in_its_structured_data(): void
    {
        $html = $this->get('/count-and-clip-cards/')->assertOk()->getContent();
        $facts = substr($html, strpos($html, 'data-kd-facts'));
        $facts = preg_replace('/\s+/', ' ', strip_tags(str_replace(['</dt>', '</dd>'], ' ', substr($facts, 0, strpos($facts, '</dl>')))));
        $item = collect(KidsHub::catalogue())->firstWhere('key', 'count-and-clip-cards');
        $this->assertStringContainsString('Ages '.$item['from'].'–'.$item['to'], $facts);
        $this->assertStringContainsString('Grade '.KidsDoor::levels($item['from'], $item['to'], 'us'), $facts);
        $this->assertStringContainsString('Paper US Letter or A4', $facts);
        $this->assertLessThan(strpos($html, 'data-kd-trust'), strpos($html, 'data-kd-facts'));
        // an Indian page says Class, a form says who it is for, and nothing claims a standard
        $this->assertSame('Preschool to Kindergarten', KidsDoor::levels(3, 5, 'us'));
        $this->assertSame('Nursery to UKG', KidsDoor::levels(3, 5, 'in'));
        $this->assertSame('Toddler', KidsDoor::levels(2, 2, 'us'));
        foreach (self::SHEETS as $path) {
            $page = $this->get($path)->assertOk()->getContent();
            foreach (['Common Core', 'CCSS', 'NCERT aligned', 'standards-aligned', 'aligned to'] as $never) {
                $this->assertStringNotContainsStringIgnoringCase($never, $page, $path.' '.$never);
            }
            $n = $this->node($page, 'LearningResource');
            $this->assertNotNull($n, $path);
            $this->assertSame(url(rtrim($path, '/')).'/', $n['url'], $path);
            $this->assertTrue($n['isAccessibleForFree'], $path);
            $this->assertSame(url(KidsDoor::TERMS).'/', $n['license'], $path);
            $this->assertNotEmpty($n['name'], $path);
            $this->assertNotEmpty($n['learningResourceType'], $path);
            $this->assertSame(1, collect($this->graph($page))->where('@type', 'LearningResource')->count(), $path.': one, not two');
            // what the page shows and what the data says are the same
            if (isset($n['typicalAgeRange'])) {
                $this->assertMatchesRegularExpression('/^\d+-\d+$/', $n['typicalAgeRange'], $path);
                $this->assertStringContainsString('<dt>Ages</dt><dd>'.str_replace('-', '–', $n['typicalAgeRange']).'</dd>', $page, $path);
            }
            if (isset($n['educationalLevel'])) {
                $this->assertStringContainsString(e(is_array($n['educationalLevel']) ? $n['educationalLevel'][0] : $n['educationalLevel']), $page, $path);
            }
            // the page's own words and questions are in the HTML the server sends
            $faq = $this->node($page, 'FAQPage');
            if ($faq) {
                $this->assertStringContainsString(e($faq['mainEntity'][0]['name']), $page, $path);
            }
            $this->assertStringContainsString('max-image-preview:large', $page, $path);
        }
        // a form for adults: who it is for, and no child's age
        $form = $this->get('/daycare-daily-report-template/')->getContent();
        $this->assertArrayNotHasKey('typicalAgeRange', $this->node($form, 'LearningResource'));
        // a coloring picture
        $p = $this->coloringPage();
        $n = $this->node($this->get($this->path($p->url()))->assertOk()->getContent(), 'LearningResource');
        $this->assertSame(['Coloring page', true, url(KidsDoor::TERMS).'/'], [$n['learningResourceType'], $n['isAccessibleForFree'], $n['license']]);
        // a page the catalogue has no ages for gets the line, and no made-up facts
        $bingo = $this->get('/valentines-bingo/')->getContent();
        $this->assertNull($this->node($bingo, 'LearningResource'));
        $this->assertStringNotContainsString('data-kd-facts', $bingo);
    }

    public function test_structured_data_is_built_in_one_place_and_the_hubs_carry_a_list(): void
    {
        // JsonLd::printable leaves out what is not known
        $n = JsonLd::printable('A sheet', 'https://example.test/a/', null, ['type' => 'Worksheet']);
        $this->assertSame(['@type', '@id', 'name', 'url', 'learningResourceType', 'inLanguage', 'isAccessibleForFree', 'isFamilyFriendly', 'author', 'publisher'],
            array_values(array_intersect(['@type', '@id', 'name', 'url', 'learningResourceType', 'inLanguage', 'isAccessibleForFree', 'isFamilyFriendly', 'author', 'publisher'], array_keys($n))));
        foreach (['typicalAgeRange', 'educationalLevel', 'teaches', 'license', 'image', 'description'] as $key) {
            $this->assertArrayNotHasKey($key, $n, $key);
        }
        $n = JsonLd::printable('A sheet', 'https://example.test/a/', 'What it is.', ['type' => 'Worksheet', 'ages' => [3, 6], 'levels' => ['Preschool', 'Kindergarten'], 'license' => 'https://example.test/t/']);
        $this->assertSame(['3-6', ['Preschool', 'Kindergarten'], 'https://example.test/t/', 'What it is.'], [$n['typicalAgeRange'], $n['educationalLevel'], $n['license'], $n['description']]);
        // the node is written nowhere else
        foreach ([...glob(app_path('Http/Controllers/*.php')), ...glob(app_path('Support/*.php')), ...glob(resource_path('views/**/*.blade.php'))] as $file) {
            if (str_contains($code = file_get_contents($file), 'KidsDoor::mark(') || str_ends_with($file, 'KidsDoor.php')) {   // every page of the kids door, and the door itself
                $this->assertStringNotContainsString("'@type' => 'LearningResource'", $code, $file);
            }
        }
        // the hubs: a list of what they hold
        foreach (['/kids/', '/preschool-worksheets/', '/printable-activities/', '/free-printables/'] as $path) {
            $data = json_encode($this->graph($this->get($path)->assertOk()->getContent()));   // the list may sit inside the CollectionPage
            $this->assertSame(1, substr_count($data, '"@type":"ItemList"'), $path);
            $this->assertGreaterThan(3, substr_count($data, '"@type":"ListItem"'), $path);
        }
    }

    public function test_the_sitemap_and_the_pages_name_a_picture_where_one_is_made(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $entry = function (string $path) use ($xml) {
            $at = strpos($xml, '<loc>'.url($path).'/</loc>');
            $this->assertNotFalse($at, $path);

            return substr($xml, $at, strpos($xml, '</url>', $at) - $at);
        };
        // an activity pack and a bingo page: their own tall picture, when the file is there
        foreach (['/valentines-day-activities', '/valentines-bingo'] as $path) {
            $pin = PinterestPrintables::picture(trim($path, '/'));
            if ($pin === null) {
                $this->assertStringNotContainsString('<image:loc>', $entry($path), $path);

                continue;
            }
            $this->assertStringContainsString('<image:loc>'.$pin.'</image:loc>', $entry($path), $path);
            $this->assertFileExists(public_path(ltrim((string) parse_url($pin, PHP_URL_PATH), '/')), $path);
        }
        // every picture named in the sitemap for this site is a file that exists
        preg_match_all('#<image:loc>'.preg_quote(url('/'), '#').'/(images/(?:pins|kids)/[^<]+)</image:loc>#', $xml, $m);
        $this->assertGreaterThan(20, count($m[1]));
        foreach (array_unique($m[1]) as $file) {
            $this->assertFileExists(public_path($file));
        }
        // Pinterest is told which picture to save, on a page that shows its preview and has a tall one
        $html = $this->get('/count-and-clip-cards/')->getContent();
        $pin = PinterestPrintables::picture('count-and-clip-cards');
        $this->assertSame($pin !== null && str_contains($html, 'data-kids-preview') ? 1 : 0, substr_count($html, 'data-pin-media="'.$pin.'"'));
        $page = $this->get('/alphabet-tracing-worksheets/')->getContent();
        if (str_contains($page, 'data-kids-preview') && ($pin = PinterestPrintables::picture('alphabet-tracing-worksheets'))) {
            $this->assertStringContainsString('data-pin-media="'.$pin.'"', $page);
        }
    }

    // ---------- 11. AI search ----------

    public function test_llms_txt_lists_the_kids_pages_with_links_that_open_and_robots_is_as_the_owner_decided(): void
    {
        $txt = $this->get('/llms.txt')->assertOk()->getContent();
        foreach (['## Printables for kids, by age and grade', '## Printables for kids, by kind', '## For teachers, daycare and preschool', '## Printables by season and holiday', '## Using the printables'] as $h) {
            $this->assertSame(1, substr_count($txt, $h), $h);
        }
        $kids = substr($txt, strpos($txt, '## Printables for kids, by age and grade'));
        $kids = substr($kids, 0, strpos($kids, "\n## ", strpos($kids, '## Using the printables') + 5) ?: null);
        preg_match_all('#\]\(([^)]+)\)#', $kids, $m);
        $this->assertGreaterThan(40, count($m[1]));
        foreach (array_unique($m[1]) as $href) {
            $this->assertStringEndsWith('/', $href);
            $this->get($this->path($href))->assertOk();
        }
        $this->assertStringContainsString('](' .url(KidsDoor::TERMS).'/)', $txt);
        $this->assertStringContainsString('Incident report form', $txt);
        $this->assertStringContainsString("Valentine's Day", $txt);
        // D126 stands: search and answers yes, training no. Nothing is loosened here.
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('ai-train=no', $robots);
        $this->assertStringContainsString('search=yes', $robots);
        $this->assertStringContainsString('ai-input=yes', $robots);
        foreach (['GPTBot', 'ClaudeBot', 'Google-Extended', 'CCBot'] as $bot) {
            $this->assertMatchesRegularExpression('/User-agent: '.preg_quote($bot, '/').'\R(?:User-agent: .*\R)*Disallow: \/\R/', $robots, $bot.' (training) stays out');
        }
        foreach (['OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Claude-SearchBot', 'Claude-User'] as $bot) {
            $this->assertDoesNotMatchRegularExpression('/User-agent: '.preg_quote($bot, '/').'\R(?:User-agent: .*\R)*Disallow: \/\R/', $robots, $bot.' (search and answers) is not shut out');
        }
    }

    // ---------- 12 and 13. the new sheets ----------

    public function test_the_counting_cards_come_with_one_picture_for_a_season(): void
    {
        $html = $this->get('/count-and-clip-cards/')->assertOk()->getContent();
        $this->assertStringContainsString('data-ln-k="picture"', $html);
        foreach (['apple', 'heart', 'shamrock', 'egg', 'pumpkin', 'snowflake', 'leaf'] as $pic) {
            $this->assertStringContainsString('<option value="'.$pic.'"', $html, $pic);
            $this->assertStringContainsString('id="'.$pic.'-count-and-clip-cards"', $html, $pic);
            $this->assertStringContainsString('data-ln-set="kind=count10&amp;picture='.$pic.'"', $html, $pic);
            $this->assertArrayHasKey($pic, \App\Support\ActivityPacks::SHAPES, $pic.': a shape the site draws');
        }
        $js = file_get_contents(resource_path('js/tools/kids-play-sheets.js'));
        $this->assertSame(1, preg_match('#const CLIP_PICS = \{([^}]+)\}#', $js, $m));
        preg_match_all('#(\w+): \'#', $m[1], $names);
        $this->assertSame(['apple', 'heart', 'shamrock', 'egg', 'pumpkin', 'snowflake', 'leaf'], $names[1], 'The page offers what the drawing knows');
        // a visitor who arrives at a named part finds the tool set to it
        $this->assertStringContainsString("document.getElementById(location.hash.slice(1))?.querySelector('[data-ln-set]')", file_get_contents(resource_path('js/tools/learn-page.js')));
    }

    public function test_the_incident_report_opens_as_a_form_and_prints_alone(): void
    {
        $slug = 'daycare-incident-report-form';
        $this->assertSame('incident', KidsLearning::FORMS[$slug]);
        $this->get('/'.$slug)->assertStatus(301);
        $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('Daycare Incident Report Form', $html);
        $this->assertSame(1, substr_count($html, 'data-kd-trust'));
        $this->assertStringContainsString('<loc>'.url('/'.$slug).'/</loc>', $this->get('/sitemap-pages.xml')->getContent());
        // it describes a layout and claims nothing about rules
        $text = strip_tags($html);
        $this->assertStringContainsString('We cannot say.', $text);
        foreach (['OSHA', 'state-approved', 'licensing compliant', 'legally required', 'HIPAA'] as $never) {
            $this->assertStringNotContainsStringIgnoringCase($never, $text, $never);
        }
        // nothing about a child is typed into the page: the only boxes are the center, the room and the two lists
        preg_match_all('#data-ln-k="(\w+)"#', $html, $m);
        $this->assertSame(['org', 'room', 'kinds', 'care'], array_values(array_unique($m[1])));
        // drawn by the forms script, and in the teachers' pack
        $js = file_get_contents(resource_path('js/tools/learn-forms.js'));
        $this->assertStringContainsString('function incident(st, ctx)', $js);
        $this->assertMatchesRegularExpression('/export const BUILDERS = \{[^}]*\bincident\b/', $js);
        $this->assertContains($slug, array_column(KidsLearning::FORMS_PACK_SHEETS, 0));
        // the sheet prints alone: the print copy is the only thing on the paper (the menu, the ads and the footer are hidden)
        $tools = file_get_contents(resource_path('js/tools.js'));
        $this->assertStringContainsString('html.hp-printing body > *:not([data-print-copy]) { display: none !important;', $tools);
        $this->assertStringContainsString("el('footer', 'pkp-credit', 'hatpakha.com')", $js, 'The only line at the foot of the sheet is the site name');
    }
}
