<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Page;
use App\Models\ReaderPrompt;
use App\Models\Section;
use App\Models\Setting;
use App\Seo\Seo;
use App\Support\Bn;
use App\Support\CrossLinks;
use App\Support\Doors;
use App\Support\DoorsMenu;
use App\Support\HomeToday;
use App\Support\KidsDoor;
use App\Support\KidsHub;
use App\Support\Morning;
use App\Support\WallOfHonour;
use App\Support\WriterPromise;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * D490: what four reviews of the platform build (D487 to D489) found, each fault held by a test: technical SEO,
 * SEO content, the English and kids side, the Bengali side.
 */
class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 06:30:00');   // a Wednesday, noon in India
        Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের হাতপাখা', 'format' => 'prose', 'is_active' => true]);
        Page::create(['slug' => 'submissions', 'title' => 'লেখা পাঠানোর নিয়ম', 'body_html' => '<p>একবারে একটি লেখা পাঠান।</p>']);
        cache()->flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function meta(string $html): string
    {
        $this->assertSame(1, preg_match('/<meta name="description" content="([^"]*)"/', $html, $m));

        return html_entity_decode($m[1]);
    }

    /** @return list<string> */
    private function hrefs(string $html): array
    {
        preg_match_all('/<a [^>]*href="([^"]+)"/', $html, $m);

        return array_values(array_unique(array_map('html_entity_decode', $m[1])));
    }

    // ---- technical SEO ----

    public function test_a_description_cut_at_any_bengali_letter_stays_whole(): void
    {
        // PHP's rtrim takes its list byte by byte: "।", "·" and the dashes share bytes with these letters
        foreach (['ত', 'থ', 'ী', 'ও', 'ষ', 'ঔ', '।'] as $i => $end) {
            $this->assertSame('নদ'.$end, Bn::rtrim('নদ'.$end.' ,—·', ' ,:;·—–-'), $end);
            $this->assertSame('নদ'.($end === '।' ? '' : $end), Bn::rtrim('নদ'.$end.' /,', ' /,।'), $end);

            // a clause cut, and a word cut, of a text whose last kept letter is this one
            $long = str_repeat('পাহাড়ের গায়ে মেঘ জমে ', 6).'বড় ন'.$end.', '.str_repeat('তারপর আরও কথা ', 8);
            $cut = Seo::cut($long, 155);
            $this->assertTrue(mb_check_encoding($cut, 'UTF-8'), 'cut after '.$end);
            $this->assertNotSame('', $cut);

            // a piece with no description of its own: the first 154 letters of its text end in this letter
            $body = mb_substr(str_repeat('নদীর ধারে একটি গ্রাম ছিল ', 8), 0, 153).$end.' '.str_repeat('তারপর আরও অনেক কথা ', 6);
            $this->assertSame($end, mb_substr($body, 153, 1));
            $post = $this->makePost(['slug' => 'kata-'.$i, 'title' => 'কাটা লেখা', 'body_html' => '<p>'.$body.'</p>', 'excerpt' => null, 'seo_description' => null]);
            $own = $post->metaDescription();
            $this->assertTrue(mb_check_encoding($own, 'UTF-8'), 'the piece ending in '.$end);
            $this->assertStringNotContainsString("\u{FFFD}", $own);
            $html = $this->get($post->url())->assertOk()->getContent();
            $shown = $this->meta($html);
            $this->assertNotSame('', $shown, 'an empty description for a text cut at '.$end);
            $this->assertTrue(mb_check_encoding($shown, 'UTF-8'));
            $this->assertStringContainsString('নদীর ধারে', $shown);
        }
        $this->assertSame('পর্ব ৩', Bn::trim(' · পর্ব ৩ ·', ' ·'));
        $this->assertSame('বিশেষ', Bn::trim('· বিশেষ', '· '), 'ষ ends in the byte "·" ends in');
        $this->assertSame('কথা', Bn::ltrim('-• কথা', '-•*· '));
    }

    public function test_no_trim_in_the_code_is_given_letters_outside_ascii(): void
    {
        $bad = [];
        $dirs = [app_path(), resource_path('views')];
        foreach ($dirs as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->getExtension() !== 'php' || $file->getFilename() === 'Bn.php') {
                    continue;
                }
                foreach (file($file->getPathname()) as $n => $line) {
                    // a native trim (not Bn::trim, not a method) whose last argument is a quoted list with a letter outside ASCII
                    if (preg_match('/(?<![:>\w])[lr]?trim\((?:[^()]|\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))*,\s*([\'"])(?:(?!\1).)*[^\x00-\x7F](?:(?!\1).)*\1\s*\)/', $line)) {
                        $bad[] = str_replace(base_path().'/', '', $file->getPathname()).':'.($n + 1);
                    }
                }
            }
        }
        $this->assertSame([], $bad, 'use App\Support\Bn::trim/rtrim/ltrim: PHP trims byte by byte and breaks Bengali letters');
    }

    public function test_the_write_doors_live_item_opens_the_form_without_a_redirect(): void
    {
        ReaderPrompt::create(['slug' => 'w9-abcd', 'kind' => 'letter', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'চিঠি', 'max_chars' => 600, 'status' => 'open', 'opens_at' => '2026-12-21 03:00:00', 'closes_at' => '2026-12-26 12:30:00']);
        cache()->flush();
        $item = DoorsMenu::liveItem('write');
        $this->assertSame(url('/kolom').'/', $item['url']);
        $this->assertSame('ছোটবেলার বন্ধুকে', $item['title']);
        $this->get($item['url'])->assertOk();
        $this->assertStringContainsString('<a href="'.url('/kolom').'/" data-door-live="write"', $this->get('/')->assertOk()->getContent());
    }

    public function test_the_home_page_links_the_puja_times_only_when_that_page_exists(): void
    {
        $this->makePost(['slug' => 'ek']);
        $this->assertFalse(\App\Support\FestivalPlan::pageLive());
        $this->get('/janun/puja/pujor-somoy/')->assertNotFound();
        cache()->flush();
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('/janun/puja/pujor-somoy', $home);
        $this->assertStringNotContainsString('data-home="puja-times"', $home);
        $this->assertStringNotContainsString('/janun/puja/pujor-somoy', $this->get('/poribar/')->assertOk()->getContent());
    }

    public function test_the_first_today_card_picture_is_asked_for_first(): void
    {
        $card = file_get_contents(resource_path('views/partials/home-today.blade.php'));
        $this->assertSame(1, preg_match('/data-today-card="piece".*?<img .*?<\/picture>/s', $card, $m));
        $this->assertStringContainsString('fetchpriority="high"', $m[0]);
        $this->assertStringNotContainsString('loading="lazy"', $m[0]);
    }

    public function test_the_promise_page_asks_real_questions(): void
    {
        foreach (WriterPromise::points() as [$short, $answer, $question]) {
            $this->assertStringEndsWith('?', $question);
            $this->assertNotSame('', $answer);
        }
        $html = $this->get('/protisruti/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/\{[^<]*"@type":"FAQPage".*?<\/script>/s', $html, $m));
        preg_match_all('/"@type":"Question","name":"([^"]+)"/', $m[0], $names);
        $this->assertCount(7, $names[1]);
        foreach ($names[1] as $name) {
            $name = json_decode('"'.$name.'"');
            $this->assertStringEndsWith('?', $name);
            $this->assertStringContainsString('>'.$name.'</h2>', $html, 'the question is on the page as its heading');
        }
    }

    // ---- SEO content: the doors keep their word ----

    public function test_the_english_write_door_opens_a_page_in_english(): void
    {
        $write = collect(Doors::list('en'))->firstWhere('key', 'write');
        $this->assertSame(url('/author-profile').'/', $write['url']);
        $page = $this->get($write['url'])->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en"', $page);
        $this->assertStringContainsString('How to get yours: four steps', $page);
        // from there the Bengali rules page is one link away, and the link says what language it opens
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/submissions').'/', '~').'" hreflang="bn"[^>]*>The rules for sending writing \(page in Bengali\)~', $page);

        // every English list of the doors: a link to a page written in Bengali says so
        $bengaliOnly = [url('/submissions').'/', url('/submit').'/', url('/khela/aaj').'/'];
        foreach (DoorsMenu::english() as $door) {
            foreach ($door['links'] as [$name, $href]) {
                if (in_array($href, $bengaliOnly, true)) {
                    $this->assertMatchesRegularExpression('/in Bengali\)$/', $name, $href);
                }
            }
        }
        foreach (['/english/', '/explore/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('href="'.url('/author-profile').'/"', $html, $path);
        }
        $this->assertStringNotContainsString('>How to send your writing<', $this->get('/explore/')->getContent());
    }

    public function test_each_hub_links_what_its_doors_line_names(): void
    {
        // লিখুন ও আড্ডা: "লেখা পাঠান, পাঠকের কলম, আড্ডা" → the rules page (a page from the database)
        $rules = $this->get('/submissions/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<nav [^>]*data-door-row="write".*?<\/nav>/s', $rules, $m));
        foreach (['/kolom', '/adda', WallOfHonour::PATH, '/lekhoker-pata'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'/"', $m[0], $path);
            $this->get($path.'/')->assertOk();
        }
        $this->assertStringContainsString('href="'.url('/submit').'/"', $rules);
        $this->assertStringContainsString('href="'.url('/protisruti').'/"', $rules);

        // জানুন ও শিখুন: "বাংলা শিখি, বর্ণমালা, পঞ্জিকা, উৎসব" → /janun/
        $janun = $this->get('/janun/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<nav [^>]*data-door-row="learn".*?<\/nav>/s', $janun, $m));
        foreach (['/janun/learn-bengali', '/bornomala', '/janun/bangla-calendar'] as $path) {
            $this->assertStringContainsString('href="'.url($path), $m[0], $path);
        }
        foreach ($this->hrefs($m[0]) as $href) {
            $this->assertStringEndsWith('/', $href);
            $this->assertSame(200, $this->get($href)->getStatusCode(), $href);
        }
        $about = $this->meta($janun);
        $this->assertStringContainsString('বাংলা ক্যালেন্ডার', $about);
        $this->assertStringContainsString('বাংলা শিখি', $about);
        $this->assertStringEndsWith('রচনা।', $about, 'not cut');
        $this->assertStringContainsString('<title>জেনে রাখুন: বাংলা ক্যালেন্ডার, বাংলা শিখি, প্রবাদ, পুজোর মন্ত্র', $janun);

        // Play, in English: "A daily book puzzle; Bengali word games" → First Lines
        $play = $this->get('/first-lines/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/khela/aaj').'/', '~').'" hreflang="bn">[^<]*\(in Bengali\)~', $play);

        // Learn Bengali, in English: the line names only what the hub always links
        $learn = collect(Doors::list('en'))->firstWhere('key', 'learn');
        $this->assertSame('Lessons, the alphabet, numbers, phrases', $learn['line']);
        $hub = $this->get($learn['url'])->assertOk()->getContent();
        foreach (['/janun/learn-bengali/alphabet-chart', '/janun/learn-bengali/numbers', '/janun/learn-bengali/phrases'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'/"', $hub, $path);
        }
    }

    public function test_llms_txt_describes_the_six_doors_and_every_link_opens(): void
    {
        $this->makePost(['slug' => 'ek', 'title' => 'একটি কবিতা']);
        cache()->flush();
        $txt = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('## What is on Hatpakha (six doors)', $txt);
        $en = array_column(Doors::list('en'), null, 'key');
        foreach (Doors::list('bn') as $d) {
            $this->assertStringContainsString('- ['.$d['name'].']('.$d['url'].'): '.$d['line'].' · in English: ['.$en[$d['key']]['name'].']('.$en[$d['key']]['url'].'): '.$en[$d['key']]['line'], $txt);
        }
        foreach (['/explore', '/hatpakhay-ki-ache', '/protisruti', '/khela/aaj', '/janun/learn-bengali', '/janun/learn-bengali/english', '/kolom', '/adda', '/first-lines', '/author-profile'] as $path) {
            $this->assertStringContainsString('('.url($path).'/)', $txt, $path);
        }
        $this->assertStringContainsString('daily Bengali word games', $txt);
        $this->assertStringContainsString('every public page', $txt);
        foreach (['US grades', 'Indian classes', 'every published piece', 'also bingo', ', i spy'] as $old) {
            $this->assertStringNotContainsString($old, $txt, $old);
        }
        $this->assertMatchesRegularExpression('/ages 2 to 3 \(USA\)/', $txt);
        $this->assertMatchesRegularExpression('/\[Christmas activity pack\]\([^)]+\): also Christmas bingo, Christmas I spy, tree dot marker page/', $txt);

        preg_match_all('/\]\((https?:[^)\s]+)\)/', $txt, $m);
        $links = array_values(array_unique($m[1]));
        $this->assertGreaterThan(40, count($links));
        foreach ($links as $link) {
            $path = preg_replace('~#.*$~', '', $link);
            $this->assertSame(200, $this->get($path)->getStatusCode(), $link.' does not open');
        }
    }

    public function test_the_childrens_section_has_a_whole_description(): void
    {
        $kids = Section::where('slug', Section::KIDS)->first();
        $kids->forceFill(['about' => 'ছড়া, গল্প আর বর্ণমালা, শুনে শুনে পড়ার জন্য। বড়রা ছোটদের সঙ্গে বসে পড়ুন। (Bengali rhymes and stories with audio, for children learning to read, and for the grown-ups who read with them at home, every day)'])->save();
        $this->assertGreaterThan(155, mb_strlen($kids->about));
        $written = Section::SEARCH[Section::KIDS][1];
        $this->assertLessThanOrEqual(155, mb_strlen($written));
        $this->assertSame($written, $kids->searchDescription(), 'the description written for search, not the introduction cut short');
        $this->makePost(['slug' => 'chhora', 'section_id' => $kids->id]);
        cache()->flush();
        $about = $this->meta($this->get('/category/'.Section::KIDS.'/')->assertOk()->getContent());
        $this->assertSame($written, $about);
        $this->assertStringEndsWith('with audio.', $about);

        // the other sections keep their own words
        $poetry = Section::firstOrCreate(['slug' => 'poetry'], ['name_bn' => 'কবিতা', 'format' => 'poem']);
        $poetry->forceFill(['about' => 'কবিতার পাতা।'])->save();
        $this->assertSame('কবিতার পাতা।', $poetry->searchDescription());
    }

    public function test_the_explore_and_home_descriptions_are_not_cut(): void
    {
        $about = $this->meta($this->get('/explore/')->assertOk()->getContent());
        $this->assertStringEndsWith('free printables and pages for kids.', $about);
        $this->makePost(['slug' => 'ek']);
        cache()->flush();
        $home = $this->meta($this->get('/')->assertOk()->getContent());
        $this->assertStringContainsString('অক্ষর সাজাও', $home);
        $this->assertStringEndsWith('An online Bengali literary magazine.', $home);
    }

    // ---- the English and kids side ----

    public function test_a_kids_page_says_what_a_teacher_came_for_and_has_no_bengali_only_row(): void
    {
        $kidsLine = 'Hatpakha: free printables for home, classroom and daycare, from an online Bengali literary magazine published since 2012.';
        $general = 'Hatpakha: read, write, play and learn Bengali. Free to read and free to publish, since 2012.';
        foreach (['/kids/', '/coloring-pages/animals/', '/christmas-activities/', '/alphabet-tracing-worksheets/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('<p class="hp-band-line">'.$kidsLine.'</p>', $html, $path);
            $this->assertStringNotContainsString('learn Bengali. Free to read', $html, $path);
            $this->assertStringNotContainsString('More for kids and parents', $html, $path);
            // no box on a children's page that is not about a Bengali festival: nothing in it would be about the page
            $this->assertStringNotContainsString('data-cross-links', $html, $path);
        }
        $this->assertStringContainsString('<p class="hp-band-line">'.$general.'</p>', $this->get('/explore/')->getContent());

        foreach ([['kids', null], ['coloring', 'animals'], ['pack', 'christmas-activities']] as [$kind, $slug]) {
            $this->assertSame([], CrossLinks::forEnglish($kind, $slug));
        }
        // a Bengali festival's coloring set: "Also on Hatpakha", pages in English only, no book puzzle for grown-ups
        $box = CrossLinks::forEnglish('coloring', 'durga-puja');
        $this->assertCount(1, $box);
        $this->assertSame('Also on Hatpakha', $box[0]['title']);
        $this->assertGreaterThanOrEqual(2, count($box[0]['links']));
        foreach ($box[0]['links'] as $link) {
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $link['label'].$link['door']);
            $this->assertStringNotContainsString('first-lines', $link['url']);
            $this->assertNull($link['lang']);
            $page = $this->get($link['url'])->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en"', $page, $link['url'].' is a page in English');
        }
        $this->assertContains(url('/bengali-alphabet-worksheets').'/', array_column($box[0]['links'], 'url'));

        // a printable for everyone keeps its box; the book puzzle is not filed under the door's plain name there
        $bingo = $this->get('/christmas-bingo/')->assertOk()->getContent();
        $this->assertStringContainsString('>More for you on Hatpakha</h2>', $bingo);
        $this->assertStringContainsString('<span class="xl-door">For grown-ups</span>', $bingo);
        preg_match('/<aside [^>]*data-cross-links="more-en".*?<\/aside>/s', $bingo, $m);
        $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $m[0], 'no Bengali-only words in the box of an English page');
    }

    public function test_us_spelling_on_us_pages_and_on_paper(): void
    {
        $this->assertSame('Numbers and math', KidsHub::SKILLS['numbers']);
        $kids = $this->get('/kids/')->assertOk()->getContent();
        $this->assertStringContainsString('Numbers and math', $kids);
        $this->assertStringNotContainsString('Numbers and maths', $kids);
        $form = $this->get('/daycare-incident-report-form/')->assertOk()->getContent();
        $this->assertStringContainsString('Behavior', $form);
        $this->assertDoesNotMatchRegularExpression('/behaviour/i', $form);
        $this->assertDoesNotMatchRegularExpression('/\'Behaviour\'\]\), \'Other/', file_get_contents(resource_path('js/tools/learn-forms.js')));
        $terms = $this->get(KidsDoor::TERMS.'/')->assertOk()->getContent();
        $this->assertStringContainsString('a math sheet', $terms);
        $this->assertStringNotContainsString('maths', $terms);
        $this->assertStringNotContainsString('Maths sheets', $this->get('/free-printables/')->assertOk()->getContent());
        // the pages written for India keep the word used there
        $this->assertStringContainsString('Maths', $this->get('/lkg-worksheets/')->assertOk()->getContent());
    }

    public function test_two_language_links_stay_one_piece_of_text_on_a_phone(): void
    {
        // an inline-flex link lays a text and a <span> beside it out as two columns: both parts sit in one <span>
        $explore = $this->get('/explore/')->assertOk()->getContent();
        $this->assertStringContainsString('><span>বাংলা পত্রিকা <span lang="en">· the Bengali magazine</span></span></a>', $explore);
        $this->assertStringContainsString('><span>হাতপাখায় কী কী আছে <span lang="en">· this page in Bengali</span></span></a>', $explore);
        $kids = $this->get('/kids/')->assertOk()->getContent();
        if (str_contains($kids, 'id="bn-kids"')) {
            $this->assertSame(1, preg_match('/<h2 class="kd-h2" id="bn-kids">.*?<\/ul>/s', $kids, $m));
            $this->assertMatchesRegularExpression('~<a href="[^"]+"><span><span lang="bn">[^<]+</span>: [^<]+</span></a>~u', $m[0]);
            $this->assertDoesNotMatchRegularExpression('~<a href="[^"]+"><span lang="bn">~', $m[0]);
        }
    }

    public function test_a_season_link_carries_the_seasons_name(): void
    {
        $rows = collect(KidsDoor::seasons(CarbonImmutable::parse('2026-12-22', 'America/New_York')))->keyBy('name');
        $full = array_column($rows['Christmas']['links'], 2);
        $this->assertSame(['Christmas activity pack', 'Christmas bingo', 'Christmas I spy', 'Tree dot marker page'], $full);
        $kids = $this->get('/kids/')->assertOk()->getContent();
        $this->assertStringContainsString('>Christmas bingo</a>', $kids);
        $this->assertStringContainsString('>Valentine&#039;s Day activity pack</a>', $kids);
        $this->assertDoesNotMatchRegularExpression('~<li><a href="[^"]+">(Activity pack|Bingo|I spy)</a></li>~', $kids);
    }

    // ---- the Bengali side ----

    public function test_one_piece_is_called_todays_on_the_home_page_and_it_is_the_one_on_aaj(): void
    {
        $older = $this->makePost(['slug' => 'nodir-dhare', 'title' => 'নদীর ধারে এক বিকেল', 'published_at' => '2026-12-20 03:00:00']);
        $this->makePost(['slug' => 'khichuri', 'title' => 'খিচুড়ি', 'published_at' => '2026-12-23 03:00:00']);
        Setting::put('home.pick', json_encode(['post_id' => $older->id]));
        cache()->flush();

        $this->assertSame($older->id, Morning::piece()->id);
        $card = HomeToday::piece(collect([$older]));
        $this->assertSame($older->id, $card['post']->id, 'the card shows the piece of the day, not the newest one');
        $this->assertFalse($card['today']);
        $this->assertSame('আজ পড়ুন', $card['label'], 'a piece from three days ago is not called today\'s');

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<a [^>]*data-today-card="piece".*?<\/a>/s', $home, $m));
        $this->assertStringContainsString('নদীর ধারে এক বিকেল', $m[0]);
        $this->assertStringNotContainsString('খিচুড়ি', $m[0]);
        $this->assertStringContainsString('নদীর ধারে এক বিকেল', $this->get('/aaj/')->assertOk()->getContent());
        // the list under it is "নতুন লেখা"; its link to the last five days stays
        $this->assertMatchesRegularExpression('~<h2 id="today-h"[^>]*>নতুন লেখা</h2>~u', $home);
        $this->assertStringContainsString('সব নতুন লেখা →', $home);
        $this->assertSame(0, preg_match_all('~<h2[^>]*>\s*আজকের লেখা\s*</h2>~u', $home), 'no heading calls another piece today\'s');

        // the piece of the day came out today: now the card may say so
        Setting::put('home.pick', json_encode(['post_id' => \App\Models\Post::where('slug', 'khichuri')->value('id')]));
        cache()->flush();
        $card = HomeToday::piece(collect());
        $this->assertTrue($card['today']);
        $this->assertSame('আজকের লেখা', $card['label']);
    }

    public function test_the_kolom_card_names_the_closing_day_alone(): void
    {
        ReaderPrompt::create(['slug' => 'w9-abcd', 'kind' => 'six', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'ছয় শব্দে লিখুন', 'status' => 'open', 'opens_at' => '2026-12-21 03:00:00', 'closes_at' => '2026-12-28 15:30:00']);
        $card = HomeToday::kolom();
        $this->assertSame('শেষ ২৮ ডিসেম্বর', $card['pillShort']);
        $this->assertSame('শেষ ২৮ ডিসেম্বর ২০২৬, রাত ৯টা', $card['pill'], 'the one deadline every page gives (D485)');
        $this->makePost(['slug' => 'ek']);
        cache()->flush();
        $this->assertStringContainsString('<span class="pf-pill"><span class="max-sm:hidden">শেষ ২৮ ডিসেম্বর ২০২৬, রাত ৯টা</span><span class="sm:hidden">শেষ ২৮ ডিসেম্বর</span></span>', $this->get('/')->assertOk()->getContent());
    }

    public function test_the_share_card_keeps_its_words_clear_of_the_fan(): void
    {
        $js = file_get_contents(public_path('js/hp-my-card.js'));
        $this->assertStringContainsString('roomAt', $js);
        $this->assertStringNotContainsString('W - 2 * px - 200', $js, 'one fixed width for every line let the lower lines run over the fan');
        $this->assertSame(1, preg_match('/FAN = \{ r: (\d+), cx: W \+ (\d+), cy: H \+ (\d+) \}, GAP = (\d+)/', $js, $m));
        [$r, $cx, $cy, $gap] = [(int) $m[1], 1080 + (int) $m[2], 1080 + (int) $m[3], (int) $m[4]];
        // the same sum the script does: every line of the card (five rows, the foot, the address) ends before the fan
        foreach ([426, 522, 618, 714, 810, 940, 1004] as $y) {
            $dy = $cy - ($y + 20);
            $edge = $dy < $r ? $cx - sqrt($r * $r - $dy * $dy) : 1080 - 80 + $gap;
            $room = min(1080 - 160, $edge - $gap - 80);
            $this->assertGreaterThan(300, $room, 'room for words at '.$y);
            // the right end of the widest line allowed is left of the fan at the line's top, middle and bottom
            foreach ([$y - 54, $y, $y + 20] as $at) {
                $d = $cy - $at;
                $fanLeft = $d < $r ? $cx - sqrt($r * $r - $d * $d) : INF;
                $this->assertLessThan($fanLeft, 80 + $room, 'the line at '.$y.' against the fan at '.$at);
            }
        }
        $this->assertStringContainsString('hp-my-card.js\') }}?v=2', file_get_contents(resource_path('views/partials/my-card.blade.php')));
    }

    public function test_the_wall_leaves_out_bylines_nobody_has_claimed(): void
    {
        $classic = Author::create(['slug' => 'sukumar-ray', 'display_name' => 'সুকুমার রায়', 'is_guest' => true]);
        $user = \App\Models\User::factory()->create();
        $claimed = Author::create(['slug' => 'rina', 'display_name' => 'Rina', 'display_name_bn' => 'রিনা দাস', 'is_guest' => true, 'user_id' => $user->id]);
        $own = Author::create(['slug' => 'mita', 'display_name' => 'Mita', 'display_name_bn' => 'মিতা সেন']);
        foreach ([$classic, $claimed, $own] as $n => $author) {
            foreach (range(1, 10) as $i) {
                $this->makePost(['slug' => 'w'.$n.'-'.$i, 'published_at' => '2026-10-01 03:00:00'], $author);
            }
        }
        cache()->flush();
        $names = array_column(collect(WallOfHonour::groups())->firstWhere('key', 'pieces_10')['writers'], 'name');
        sort($names);
        $this->assertSame(['মিতা সেন', 'রিনা দাস'], $names);
        $this->assertStringNotContainsString('সুকুমার রায়', $this->get('/lekhok/somman/')->assertOk()->getContent());
    }

    public function test_my_week_and_my_year_are_linked_from_the_library(): void
    {
        $user = \App\Models\User::factory()->create();
        $html = $this->actingAs($user)->get('/account/reading/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<p [^>]*data-my-cards>.*?<\/p>/s', $html, $m));
        $this->assertStringContainsString('href="'.url('/account/soptaho').'/"', $m[0]);
        $this->assertStringContainsString('href="'.url('/account/bochhor').'/"', $m[0]);
        $this->actingAs($user)->get('/account/soptaho/')->assertOk();
        $this->actingAs($user)->get('/account/bochhor/')->assertOk();
    }
}
