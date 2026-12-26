<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Post;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D485: the plain faults found by the check of the whole live site after the release of 2026-12-24. */
class LiveCheckFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-23 06:00:00', 'UTC'));   // a Wednesday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        \App\Support\Bn::$latin = false;
        parent::tearDown();
    }

    private function englishPiece(array $attrs = []): Post
    {
        $section = Section::firstOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'format' => 'essay']);

        return $this->makePost(array_merge([
            'slug' => 'a-fan-in-summer', 'title' => 'A Fan in Summer', 'language' => 'en', 'format' => 'essay', 'section_id' => $section->id,
            'body_html' => str_repeat('<p>The hand fan moved slowly in the long afternoon, and nobody spoke for a while.</p>', 40),
            'published_at' => Carbon::parse('2026-12-02 05:00:00', 'UTC'),
        ], $attrs), Author::firstOrCreate(['slug' => 'en-writer'], ['display_name' => 'Ella Writer']));
    }

    private function main(string $html): string
    {
        $a = strpos($html, '<main');
        $b = strpos($html, '</main>');

        return preg_replace('~<script\b.*?</script>~s', '', substr($html, $a, $b - $a));
    }

    // 1. the Bengali cards
    public function test_an_english_page_carries_no_bengali_card_and_no_card_covers_a_print_bar(): void
    {
        $this->englishPiece();
        foreach (['/kids/', '/free-printables/', '/cootie-catcher-template/', '/a-fan-in-summer/', '/kids/no-such-page/'] as $path) {
            $html = $this->get($path)->getContent();
            $this->assertStringContainsString('<html lang="en"', $html, $path);
            foreach (['data-welcome', 'data-install hidden', 'data-push-ask', 'data-later', 'হাতপাখায় স্বাগত', 'হোম স্ক্রিনে'] as $card) {
                $this->assertStringNotContainsString($card, $html, $path.' carries '.$card);
            }
        }
        $bn = $this->get('/')->assertOk()->getContent();   // a Bengali page keeps them
        $this->assertStringContainsString('data-welcome', $bn);
        $this->assertStringContainsString('data-install hidden', $bn);
        $this->assertStringContainsString('data-later', $bn);

        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("const hpNoCards = () => hpEn || !!document.querySelector('.tl-actions, .cl-show .cl-actions');", $js);
        foreach (["if (!card || hpNoCards() ||", "const box = document.querySelector('[data-install]');\n    if (!box || hpNoCards() ||", "const box = document.querySelector('[data-push-ask]');\n    if (!box || hpNoCards() ||", "if (!bar || hpNoCards() ||"] as $guard) {
            $this->assertStringContainsString($guard, $js);
        }
    }

    // 2. an English piece reads English
    public function test_an_english_piece_has_an_english_page_around_it(): void
    {
        $this->englishPiece();
        $this->englishPiece(['slug' => 'second-piece', 'title' => 'Second Piece']);
        $html = $this->get('/a-fan-in-summer/')->assertOk()->getContent();
        $main = $this->main($html);
        foreach (['min read', '2 December 2026', 'How did it feel to read?', 'It moved me', 'Send comment', 'Next piece', 'PDF / Print', 'Copy link', 'Text size', 'Everything by Ella Writer →', 'The end', '>Hatpakha</a>'] as $en) {
            $this->assertStringContainsString($en, $main, $en);
        }
        // the only Bengali letters left in the page's own part are the magazine's name on the title card
        preg_match_all('/[^<>"]*\p{Bengali}[^<>"]*/u', $main, $m);
        $this->assertSame([], array_values(array_diff(array_unique(array_map('trim', $m[0])), ['হাতপাখা'])));
        // the phone's reading bar too
        $this->assertStringContainsString('<span>Back</span>', $html);
        $this->assertStringNotContainsString('ফিরুন', $html);
        // every key the page asks for has its English
        $en = json_decode(file_get_contents(base_path('lang/en.json')), true);
        foreach (['পড়ে কেমন লাগল?', 'পরের লেখা', ':n মিনিট পড়া', 'PDF / ছাপুন', 'মন ছুঁয়ে গেল', ':n জনের মন ছুঁয়েছে', 'কোথায় ছুঁয়ে গেল?', 'লিংক কপি', 'ফিরুন', 'অক্ষর'] as $key) {
            $this->assertArrayHasKey($key, $en, $key);
        }

        // a Bengali piece is as it was
        $this->makePost(['slug' => 'bangla-kobita', 'published_at' => Carbon::parse('2026-12-02 05:00:00', 'UTC')]);
        $bn = $this->get('/bangla-kobita/')->assertOk()->getContent();
        foreach (['মিনিট পড়া', '২ ডিসেম্বর ২০২৬', 'পড়ে কেমন লাগল?', 'মন ছুঁয়ে গেল', 'মতামত পাঠান', 'PDF / ছাপুন', 'লিংক কপি', '<span>ফিরুন</span>', 'প্রথম পাতার "পাঠকের চিঠি"-তে দেখাবেন না', 'data-said=":n জনের মন ছুঁয়েছে"'] as $text) {
            $this->assertStringContainsString($text, $bn, $text);
        }
        $this->assertStringNotContainsString('How did it feel', $bn);
        $this->assertFalse(\App\Support\Bn::$latin, 'the next request starts Bengali again');
    }

    public function test_the_english_section_and_an_english_search_read_english_and_page_links_keep_the_slash(): void
    {
        for ($i = 0; $i < 26; $i++) {
            $this->englishPiece(['slug' => 'fan-'.$i, 'title' => 'Fan note '.$i]);
        }
        $html = $this->get('/category/english/')->assertOk()->getContent();
        $main = $this->main($html);
        $this->assertStringContainsString('href="'.url('/category/english').'/?page=2" rel="next"', $main);
        $this->assertStringContainsString('Next →', $main);
        $this->assertStringContainsString('Page 1 / 2', $main);
        $this->assertStringNotContainsString('পরের পাতা', $main);
        $this->assertStringContainsString('2 December 2026', $main);
        $this->get('/category/english?page=2')->assertStatus(301)->assertRedirect(url('/category/english').'/?page=2');
        $this->assertStringContainsString('href="'.url('/category/english').'/?page=1" rel="prev"', $this->get('/category/english/?page=2')->assertOk()->getContent());

        // a Bengali list: the same rule, Bengali words
        for ($i = 0; $i < 26; $i++) {
            $this->makePost(['slug' => 'kobita-'.$i]);
        }
        $bn = $this->get('/category/poetry/')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/category/poetry').'/?page=2" rel="next"', $bn);
        $this->assertStringContainsString('পরের পাতা →', $bn);

        // English search: English dates and the spelling note in English
        $s = $this->main($this->get('/search/?q=fan&en=1')->assertOk()->getContent());
        $this->assertStringContainsString('2 December 2026', $s);
        $this->assertStringNotContainsString('ডিসেম্বর', $s);
        $this->assertStringContainsString('/search/?q=fan&amp;en=1&amp;page=2', $s);
        $this->assertStringNotContainsString('বানান একটু আলাদা', file_get_contents(resource_path('views/search.blade.php')) === '' ? '' : $s);
    }

    // 3. one stepper rule
    public function test_the_number_stepper_has_one_rule_of_its_own(): void
    {
        $css = file_get_contents(resource_path('css/tools.css'));
        $this->assertSame(1, preg_match_all('/^\s*\.tl-step \{/m', $css), 'one .tl-step rule: a second one with flex-wrap broke the − and + buttons');
        $this->assertStringContainsString('.tl-seq { display: flex; flex-wrap: wrap;', $css);
        foreach (['trace/show', 'learn-sheets/show', 'chart/show'] as $view) {
            $v = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            $this->assertStringContainsString('<p class="tl-seq">', $v, $view);
            $this->assertStringNotContainsString('<p class="tl-step">', $v, $view);
        }
        $this->assertStringContainsString('<div class="tl-step">', file_get_contents(resource_path('views/components/tool/stepper.blade.php')));
        // 8: a choice of two lines makes the segmented control taller; the phone's "Show N printables" stays in sight
        $this->assertMatchesRegularExpression('/\.tl-seg label \{[^}]*min-height: 44px;[^}]*padding: 5px 6px;/', $css);
        $this->assertMatchesRegularExpression('/\.lf-done \{ position: sticky; bottom: 12px;/', file_get_contents(resource_path('css/tools/cards.css')));
    }

    // 4. পাঠকের কলম: one schedule everywhere
    public function test_every_page_gives_the_same_true_deadline_and_result_day_for_pathoker_kolom(): void
    {
        // Friday 25 December 2026, 9pm in India
        $p = \App\Models\ReaderPrompt::create(['slug' => 'w9-test', 'kind' => 'letter', 'title' => 'ছোটবেলার বন্ধুকে', 'ask' => 'একটা না-পাঠানো চিঠি', 'status' => 'open',
            'opens_at' => '2026-12-21 00:40:00', 'closes_at' => '2026-12-25 15:30:00']);
        $this->assertSame('২৫ ডিসেম্বর ২০২৬, রাত ৯টা', $p->deadlineLabel());
        $this->assertSame('২৫ ডিসেম্বর ২০২৬, সন্ধ্যা ৬টা ৩০', (clone $p)->forceFill(['closes_at' => '2026-12-25 13:00:00'])->deadlineLabel());
        $this->assertNull((clone $p)->forceFill(['closes_at' => null])->deadlineLabel());

        foreach (['/', '/kolom/', '/lekhar-dak/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('২৫ ডিসেম্বর ২০২৬, রাত ৯টা', $html, $path);
            $this->assertStringNotContainsString('সন্ধ্যা ৬টা', $html, $path);
            $this->assertStringNotContainsString('রবিবার ছাপা', $html, $path);
        }
        $this->get('/')->assertSee('সেরা দশটি শনিবার সকালে ছাপা হবে');
        $this->get('/kolom/')->assertSee('শনিবার সকালে সেরা দশটি লেখা এখানে');
        $this->assertSame('শনিবার সকালে', \App\Support\Kolom::RESULT_WHEN);
        // the schedule the words are read from
        $cron = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString("Kolom::pickWeek())->name('reader entries picked')->weeklyOn(5, '21:00')->timezone('Asia/Kolkata')", $cron);
        $this->assertStringContainsString("Kolom::autoPublish())->name('reader picks published')->weeklyOn(6, '08:00')->timezone('Asia/Kolkata')", $cron);
        foreach (['home', 'lekhar-dak', 'partials/kolom-invite', 'partials/kolom-mine', 'adda/open'] as $view) {
            $v = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            $this->assertStringNotContainsString('সন্ধ্যা ৬টা', $v, $view);
            $this->assertStringNotContainsString('শনিবার সকালে', $v, $view.' reads the day from Kolom::RESULT_WHEN');
        }
    }

    // 5. the e-mail box on the four Bengali tools
    public function test_the_bengali_tools_for_everyone_ask_in_words_that_fit_them(): void
    {
        foreach (['bangla-invitation-card', 'bangla-application-letter', 'bangla-calendar-pdf', 'bangla-handwriting-sheet'] as $slug) {
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString('data-pl-gate', $html, $slug);
            $this->assertSame(1, substr_count($html, \App\Support\PrintablesList::FOR_ALL['p']), $slug.': the card');
            $this->assertSame(1, substr_count($html, \App\Support\PrintablesList::FOR_ALL['gate']), $slug.': the box (D511: the address is needed, and its line says so)');
            $this->assertSame(2, substr_count($html, 'শুধু প্রাপ্তবয়স্কদের জন্য (১৮+)'), $slug);
            foreach (['অভিভাবক', 'শিক্ষক', 'রং করার ছবি', 'pl-role'] as $wrong) {
                $this->assertStringNotContainsString($wrong, substr($html, strpos($html, 'class="pl-join-wrap"')), $slug.': '.$wrong);
            }
            $this->assertStringContainsString(\App\Support\PrintablesList::consent('bn', 'gate'), $html, $slug.': the consent sentence stays');
            $this->assertStringNotContainsString('না, শুধু ছাপব', $html, $slug);   // D511: no way past the box
        }
        // a Bengali page for children keeps the parents-and-teachers words
        $kids = $this->get('/bangla-bornomala-worksheet/')->assertOk()->getContent();
        $this->assertStringContainsString('অভিভাবক ও শিক্ষকদের জন্য (১৮+)', $kids);
        $this->assertStringNotContainsString('শুধু প্রাপ্তবয়স্কদের জন্য', $kids);
    }

    // 6. the children's FAQ says what is true
    public function test_the_kids_faq_is_true_about_the_email_box_and_matches_its_data(): void
    {
        $html = $this->get('/kids/')->assertOk()->getContent();
        // D511: the address is needed before a print, and the answer says so
        $answer = 'We ask for your e-mail address the first time you print, and when you ask for a whole pack at once, because its link is sent there.';
        $this->assertStringContainsString($answer, $html);
        $this->assertStringNotContainsString('no e-mail address and no limit', $html);
        $this->assertStringNotContainsString('you can skip it', $html);
        preg_match_all('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $html, $m);
        $faq = collect($m[1])->map(fn ($j) => json_decode($j, true))->flatMap(fn ($d) => $d['@graph'] ?? [$d])->firstWhere('@type', 'FAQPage');
        $this->assertNotNull($faq);
        $first = collect($faq['mainEntity'])->firstWhere('name', 'Is everything here free?');
        $this->assertStringContainsString($answer, $first['acceptedAnswer']['text']);
        $this->assertStringContainsString(e($first['acceptedAnswer']['text']), $html, 'the data says what the page shows');
        foreach (['kids/toddler-activities-printable.php', 'learn/multiplication-chart.php', 'learn/kindergarten-math-worksheets.php'] as $f) {
            $this->assertDoesNotMatchRegularExpression('/no e-mail address|no e-mail form|you can skip it/', file_get_contents(resource_path($f)), $f);
            $this->assertStringContainsString('we ask for your e-mail address the first time you print', file_get_contents(resource_path($f)), $f);
        }
    }

    // 7. the find box with no match
    public function test_the_nothing_matches_card_sits_right_under_the_count(): void
    {
        foreach (['/kids/', '/free-printables/', '/coloring-pages/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $empty = strpos($html, 'data-tl-filter-empty');
            $this->assertNotFalse($empty, $path);
            $this->assertGreaterThan(strpos($html, 'data-tl-filter-note'), $empty, $path);
            $this->assertSame(1, substr_count($html, 'data-tl-filter-empty'), $path);
            $firstList = min(array_filter([strpos($html, 'data-tl-group'), strpos($html, 'data-lf-shelf'), strpos($html, 'data-tl-item')], fn ($x) => $x !== false));
            $this->assertLessThan($firstList, $empty, $path.': before the lists');
        }
    }

    public function test_the_find_box_forgives_a_simple_misspelling(): void
    {
        $node = (new \Symfony\Component\Process\ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new \Symfony\Component\Process\Process([$node, base_path('tests/js/find-words.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
        $this->assertStringContainsString("if (!words.every((w) => holds(hay, w))) return false;", file_get_contents(resource_path('js/tools/list-filter.js')));
    }

    // 8. the games card: D487 moved it out of the rail beside the month's cover into "আজ হাতপাখায়", so it has room
    // at every width and its letter tiles are never dropped
    public function test_the_home_games_card_is_a_today_card_with_or_without_an_issue(): void
    {
        $this->makePost(['slug' => 'ekta-kobita']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-game-tiles', $html);
        $this->assertSame(1, substr_count($html, 'data-today-card="games"'));
        $issue = \App\Models\Issue::create(['slug' => '2026-12', 'title' => 'পৌষ সংখ্যা', 'kind' => 'monthly', 'status' => 'published', 'published_at' => '2026-12-20 03:00:00']);
        \App\Models\Post::where('slug', 'ekta-kobita')->update(['issue_id' => $issue->id]);
        \Illuminate\Support\Facades\Cache::flush();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-game-tiles', $html);
        $this->assertSame(1, substr_count($html, 'data-today-card="games"'));
    }

    // 9. a guest is not sent into the middle of a gated serial
    public function test_home_cards_lead_a_guest_to_the_serial_and_a_member_to_the_episode(): void
    {
        $serial = \App\Models\Serial::create(['title' => 'নদীর ওপারে', 'slug' => 'nodir-opare', 'status' => 'active', 'day' => 6]);
        foreach (range(1, 5) as $n) {
            $this->makePost(['slug' => 'nodir-opare-'.$n, 'title' => 'নদীর ওপারে: পর্ব '.$n, 'format' => 'prose', 'serial_id' => $serial->id, 'episode_no' => $n,
                'published_at' => Carbon::parse('2026-12-18 03:00:00', 'UTC')->addDays($n), 'body_html' => str_repeat('<p>নদীর ওপারে আলো জ্বলে উঠল, মাঝি গান ধরল।</p>', 12)]);
        }
        $block = function (string $html) {
            $a = strpos($html, 'data-home="serials"');
            $this->assertNotFalse($a);

            return substr($html, $a, strpos($html, '</section>', $a) - $a);
        };
        $guest = $this->get('/')->assertOk()->getContent();
        $g = $block($guest);
        $this->assertMatchesRegularExpression('~href="'.preg_quote($serial->url(), '~').'"\s+data-from-start~', $g);
        $this->assertStringContainsString('প্রথম পর্ব থেকে পড়ুন · ৫টি পর্ব বেরিয়েছে', $g);
        $this->assertStringNotContainsString('/nodir-opare-5/', $guest, 'no home link sends a guest to the gated episode');
        $today = substr($guest, $t = strpos($guest, 'data-home="today"'), strpos($guest, '</section>', $t) - $t);
        $this->assertSame(1, substr_count($today, 'data-from-start'), 'two gated episodes of one serial make one card');

        \Illuminate\Support\Facades\Cache::flush();
        $member = $block($this->actingAs(\App\Models\User::factory()->create())->get('/')->assertOk()->getContent());
        $this->assertStringContainsString('/nodir-opare-5/', $member);
        $this->assertStringNotContainsString('data-from-start', $member);
        $this->assertStringNotContainsString('প্রথম পর্ব থেকে পড়ুন', $member);

        // the wall itself is as it was: a guest still gets the sign-in box on episode 5, and episode 3 is open
        auth()->logout();
        $this->assertTrue(\App\Support\SerialGate::inRange(\App\Models\Post::where('slug', 'nodir-opare-5')->first()));
        $this->assertFalse(\App\Support\SerialGate::inRange(\App\Models\Post::where('slug', 'nodir-opare-3')->first()));
    }

    public function test_a_serial_still_in_its_free_episodes_keeps_the_link_to_the_episode(): void
    {
        $serial = \App\Models\Serial::create(['title' => 'ছোট গলি', 'slug' => 'chhoto-goli', 'status' => 'active', 'day' => 6]);
        foreach (range(1, 2) as $n) {
            $this->makePost(['slug' => 'chhoto-goli-'.$n, 'title' => 'ছোট গলি: পর্ব '.$n, 'format' => 'prose', 'serial_id' => $serial->id, 'episode_no' => $n,
                'published_at' => Carbon::parse('2026-12-18 03:00:00', 'UTC')->addDays($n)]);
        }
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('/chhoto-goli-2/', $html);
        $this->assertStringNotContainsString('data-from-start', $html);
    }

    // 10. search offers the other places of the site
    public function test_search_offers_the_games_the_calendar_gitanjali_and_a_genre_page(): void
    {
        $serial = \App\Models\Serial::create(['title' => 'পোড়ো বাড়ি', 'slug' => 'poro-bari', 'status' => 'active', 'day' => 6, 'genre' => 'ভূতের গল্প']);
        $this->makePost(['slug' => 'poro-bari-1', 'title' => 'পোড়ো বাড়ি: পর্ব ১', 'format' => 'prose', 'serial_id' => $serial->id, 'episode_no' => 1]);
        \App\Support\Genres::forget();
        \App\Support\PageSearch::forget();
        $paths = fn (string $q) => array_map(fn ($r) => (string) parse_url($r['url'], PHP_URL_PATH), \App\Support\PageSearch::find($q));

        $this->assertSame(['/khela/dhadha/', '/khela/aaj/'], array_slice($paths('ধাঁধা'), 0, 2));
        $this->assertSame('/janun/bangla-calendar/', $paths('ক্যালেন্ডার')[0]);
        $this->assertContains('/bangla-calendar-pdf/', $paths('ক্যালেন্ডার'));
        $this->assertContains('/tagore/gitanjali/', $paths('tagore poem'));
        $this->assertContains('/khela/aaj/', $paths('খেলা'));
        $this->assertContains('/dharabahik/', $paths('ধারাবাহিক'));
        if (\App\Support\Genres::links() !== []) {
            $this->assertSame(\App\Support\Genres::url('bhuter-golpo'), \App\Support\PageSearch::find('ভূতের গল্প')[0]['url']);
        }
        $calender = $paths('calender');
        $this->assertNotEmpty(array_filter($calender, fn ($p) => str_starts_with($p, '/printable-calendar')), 'the misspelling finds the printable calendar');

        // every destination opens
        foreach (\App\Support\PageSearch::DESTINATIONS as [$name, $line, $path, $words, $en]) {
            if ($path === '/english') {
                continue;   // listed only once there is English writing
            }
            $this->get($path.'/')->assertOk();
        }
        $this->assertNotContains('/english/', $paths('english poems'), 'the English home page is offered only when it has something');

        // on the search page, in both languages
        $this->get('/search/?q='.rawurlencode('ধাঁধা'))->assertOk()->assertSee('আজকের ধাঁধা')->assertSee('পাতা, খেলা ও টুল')->assertSee(url('/khela/dhadha').'/', false);
        $en = $this->get('/search/?q=calender&en=1')->assertOk()->getContent();
        $this->assertLessThan(strpos($en, 'বাংলা ক্যালেন্ডার'), strpos($en, 'Printable calendar'), 'an English search lists the English page first');
        $this->get('/search/?q=tagore+poem&en=1')->assertOk()->assertSee("Tagore's Gitanjali in English");
    }

    // 11. readers' letters
    public function test_readers_letters_are_by_readers_one_each_and_never_the_desks_own(): void
    {
        $writer = \App\Models\User::factory()->create(['name' => 'লেখক নিজে']);
        $author = Author::create(['slug' => 'nije', 'display_name' => 'লেখক নিজে', 'user_id' => $writer->id]);
        $post = $this->makePost(['slug' => 'chithi-kobita'], $author);
        $editor = \App\Models\User::factory()->create(['role' => \App\Enums\Role::Editor, 'name' => 'সম্পাদক মশাই']);
        $reader = \App\Models\User::factory()->create(['name' => 'তপন রায়']);
        $c = function (string $name, string $body, array $more = []) use ($post) {
            static $n = 0;

            return \App\Models\Comment::forceCreate(array_merge(['post_id' => $post->id, 'author_name' => $name, 'body' => $body, 'status' => 'approved',
                'created_at' => Carbon::parse('2026-12-20 05:00:00', 'UTC')->addMinutes(++$n)], $more));
        };
        $first = $c('রিনা দাস', 'কবিতাটি পড়ে ছোটবেলার বাড়ির কথা মনে পড়ে গেল, খুব ভালো লাগল পড়ে।');
        $again = $c('রিনা  দাস', 'কবিতাটি পড়ে আমার ছোটবেলার বাড়ির কথা খুব মনে পড়ল, ভালো লাগল আজ।');
        $desk = $c('হাতপাখা ডেস্ক', 'আপনার ভালো লেগেছে জেনে আমাদেরও খুব ভালো লাগল, আবার আসবেন কিন্তু।');
        $staff = $c('সম্পাদক মশাই', 'অনেক ধন্যবাদ আপনাকে, এমন করে পড়লে লেখকের খুব ভালো লাগে জানবেন।', ['user_id' => $editor->id]);
        $own = $c('লেখক নিজে', 'আপনাদের ভালো লেগেছে জেনে আমার লেখা সার্থক মনে হচ্ছে, অনেক ধন্যবাদ।', ['user_id' => $writer->id]);
        $reply = $c('সুমন পাল', 'রিনাদি ঠিক বলেছেন, আমারও ঠিক ওই বাড়ির কথাই মনে পড়ছিল পড়তে পড়তে।', ['parent_id' => $first->id]);
        $member = $c('তপন রায়', 'শেষ দুটো লাইন অনেকক্ষণ মনের মধ্যে ঘুরল, এমন লেখা আরও চাই আমরা।', ['user_id' => $reader->id]);
        $memberAgain = $c('তপন', 'আবার পড়লাম আজ সকালে, দ্বিতীয়বার পড়ে আরও বেশি ভালো লাগল লেখাটা।', ['user_id' => $reader->id]);
        $shy = $c('মিতা সেন', 'মায়ের কথা মনে পড়ে চোখে জল এল, এই লেখাটা আমি রেখে দিলাম নিজের কাছে।', ['feature_opt_out' => true]);

        $ids = \App\Support\HomeLetters::pick();
        // the newest of each reader; no reply, no desk, no editor, no writer of the piece, nobody who opted out
        $this->assertSame([$memberAgain->id, $again->id], $ids);
        foreach ([$first, $desk, $staff, $own, $reply, $member, $shy] as $not) {
            $this->assertNotContains($not->id, $ids);
        }
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('আবার পড়লাম আজ সকালে', $html);
        $this->assertStringNotContainsString('আবার আসবেন কিন্তু', $html);
        $this->assertSame(1, substr_count($html, '— রিনা'), 'one letter a reader');
    }

    // 12. the 404 pages
    public function test_the_404_pages_offer_the_right_places(): void
    {
        $kids = $this->get('/kids/no-such-page/')->assertNotFound()->getContent();
        $this->assertStringContainsString('<html lang="en"', $kids);
        $this->assertStringNotContainsString('en-mag', $kids, 'not the English-reading strip');
        $this->assertStringContainsString('data-en-nav', $kids);
        foreach ([\App\Support\Printables::url(), \App\Support\KidsHub::url(), \App\Support\ColoringPages::url()] as $href) {
            $this->assertStringContainsString('href="'.$href.'"', $this->main($kids));
        }
        $this->assertStringContainsString('name="en" value="1"', $kids);
        $this->assertStringContainsString('en-mag', $this->get('/tagore/no-such-poem/')->assertNotFound()->getContent(), 'Gitanjali keeps the small magazine menu');

        $bn = $this->main($this->get('/emon-kono-pata-nei/')->assertNotFound()->getContent());
        foreach (['/khela/aaj' => 'আজকের খেলা', '/tools' => 'বাংলা টুলস', '/search' => 'খুঁজুন', '/hatpakhay-ki-ache' => 'হাতপাখায় কী আছে'] as $path => $label) {
            $this->assertStringContainsString('href="'.url($path).'/"', $bn, $path);
            $this->assertStringContainsString('>'.$label.'</a>', $bn);
            $this->get($path.'/')->assertOk();
        }
    }
}
