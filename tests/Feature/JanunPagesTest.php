<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Ai\JanunDesk;
use App\Models\JanunPage;
use App\Support\JanunPlan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D301: the "জেনে রাখুন" pages: written, checked and scheduled by the desk; readers see only what is live. */
class JanunPagesTest extends TestCase
{
    use RefreshDatabase;

    private array $mantraSites = [];

    private array $problems = [];

    private int $factSearches = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-26 09:00:00');   // a Thursday
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k', 'ai.openai.key' => null]);
        JanunDesk::$resolve = fn ($host) => $host === 'inside.test' ? ['10.0.0.5'] : ['93.184.216.34'];
        // a.org and b.in really have the mantra (one with dandas, spacing and the one-character য়); c.net does not
        Http::fake([
            'https://a.org/*' => Http::response('<html><body><p>ওঁ সরস্বতী, মহাভাগে।</p></body></html>'),
            'https://www.b.in/*' => Http::response('<div>ওঁ সরস্বতী মহাভাগে ॥</div>'),
            'https://c.net/*' => Http::response('<p>অন্য কোনো মন্ত্র</p>'),
            'https://inside.test/*' => Http::response('<p>ওঁ সরস্বতী মহাভাগে</p>'),
            // D392: a page that has moved (http → https, a missing slash) is followed
            'https://d.org/old' => Http::response('', 301, ['Location' => '/new/']),
            'https://d.org/new/' => Http::response('<p>ওঁ সরস্বতী মহাভাগে</p>'),
            '*' => Http::response('', 404),
        ]);
        Claude::$fake = function ($purpose, $user) {
            if ($purpose === 'janun') {
                return str_contains($user, 'প্রবাদ') && ! str_contains($user, 'মন্ত্র') ? $this->listBody(45) : $this->guideBody();
            }
            if ($purpose === 'factcheck') {
                return str_contains($user, '<mantra')
                    ? ['exact_matches' => array_map(fn ($s) => ['url' => 'https://'.$s.'/x', 'site' => $s], array_shift($this->mantraSites) ?? [])]
                    : (str_contains($user, '<festival') || str_contains($user, '<year>') || str_contains($user, '<list>') ? ['events' => [], 'sources' => []] : ['problems' => (++$this->factSearches && true) ? $this->problems : []]);
            }

            return null;
        };
    }

    protected function tearDown(): void
    {
        Claude::$fake = null;
        JanunDesk::$resolve = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function listBody(int $n): array
    {
        $words = ['অ', 'আ', 'ক', 'খ', 'গ'];

        return ['description' => 'বাংলা প্রবাদ অর্থসহ।', 'sources' => ['বাংলা একাডেমি'], 'faq' => [['q' => 'প্রবাদ কী?', 'a' => 'লোকমুখে চলা কথা।']],
            'intro' => 'প্রবাদের তালিকা।',
            'entries' => array_map(fn ($i) => ['term' => $words[$i % 5].'প্রবাদ'.$i, 'meaning' => 'অর্থ'.$i, 'example' => 'উদাহরণ'.$i], range(1, $n))];
    }

    private function guideBody(): array
    {
        return ['description' => 'পুজোর নিয়ম।', 'sources' => ['পুরোহিত দর্পণ'], 'faq' => [], 'intro' => 'সরস্বতী পুজোর কথা।',
            'facts' => [['label' => 'তিথি', 'value' => 'মাঘ মাসের শুক্লা পঞ্চমী']],
            'sections' => [
                ['heading' => 'পুজোর নিয়ম', 'paragraphs' => ['ভোরে স্নান করে পুজো।'], 'steps' => ['ফুল সাজান'], 'mantras' => [
                    ['name' => 'প্রণাম মন্ত্র', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'roman' => 'Om Saraswati Mahabhage', 'meaning' => 'হে দেবী', 'english' => 'O great goddess Saraswati.'],
                    ['name' => 'অচেনা মন্ত্র', 'text' => 'ভুল মন্ত্র', 'meaning' => 'জানা নেই'],
                ]],
                ['heading' => 'পুষ্পাঞ্জলি', 'paragraphs' => ['অঞ্জলি দেওয়া হয়।'], 'steps' => [], 'mantras' => []],
            ]];
    }

    private function live(string $key, array $body, string $kind = 'list'): JanunPage
    {
        JanunDesk::seed();
        $p = JanunPage::where('key', $key)->firstOrFail();
        $p->forceFill(['body' => $body, 'status' => 'published', 'publish_at' => now()->subDay(), 'checked_at' => now()->subDay(), 'seo_description' => 'বর্ণনা'])->save();

        return $p;
    }

    public function test_the_plan_is_complete_and_valid(): void
    {
        $this->assertGreaterThanOrEqual(22, count(JanunPlan::PAGES));
        $slugs = [];
        foreach (JanunPlan::PAGES as $key => [$section, $kind, $slug, $title, $seo, $brief]) {
            $this->assertArrayHasKey($section, JanunPlan::SECTIONS, $key);
            $this->assertContains($kind, ['list', 'guide', 'study', 'poem'], $key);
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $slug, $key);
            $this->assertNotContains($section.'/'.$slug, $slugs, $key);
            $slugs[] = $section.'/'.$slug;
            $this->assertNotSame('', trim($title.$seo.$brief));
            $this->assertDoesNotMatchRegularExpression('/[0-9]/', $title, $key.': Bengali digits on the page');
        }
    }

    public function test_nothing_is_public_until_published(): void
    {
        JanunDesk::seed();
        $this->get('/janun/')->assertOk()->assertDontSee('বাংলা প্রবাদ-প্রবচন ও তার অর্থ');   // D303: the hub holds the calendar from the start
        $this->get('/janun/bhasha/probad/')->assertNotFound();
        JanunPage::where('key', 'probad')->update(['status' => 'scheduled', 'publish_at' => now()->addDay(), 'body' => json_encode($this->listBody(45))]);
        $this->get('/janun/bhasha/probad/')->assertNotFound();
        $this->assertStringNotContainsString('/janun/bhasha/', $this->get('/sitemap-pages.xml')->getContent());
    }

    public function test_drafting_checking_and_scheduling(): void
    {
        JanunDesk::seed();   // D383: seasonal pages go first in November; set them aside so this test follows probad
        JanunPage::whereIn('key', array_keys(JanunPlan::DUE))->orWhere('section', 'sahityo')->update(['tries' => 3]);   // D407: the writing guides lead the plan
        JanunDesk::run(CarbonImmutable::now('Asia/Kolkata'));
        $p = JanunPage::where('key', 'probad')->first();
        $this->assertSame('drafted', $p->status);
        $this->assertCount(45, $p->body['entries']);
        $this->assertSame(1, JanunPage::where('status', 'drafted')->count(), 'one draft at a time');

        $this->problems = [['claim' => 'অপ্রবাদ5 — অর্থ5', 'why' => 'wrong']];
        JanunDesk::run(CarbonImmutable::now('Asia/Kolkata'));
        $p->refresh();
        $this->assertSame('scheduled', $p->status);
        $this->assertCount(44, $p->body['entries'], 'the wrong entry is taken out');
        $this->assertSame(2, $this->factSearches, 'all 45 entries are checked, 25 to a search');
        // Thursday 26 Nov → Friday 27 Nov, 10am India
        $this->assertSame('2026-11-27 10:00', $p->publish_at->timezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->get('/janun/bhasha/probad/')->assertNotFound();

        Carbon::setTestNow('2026-11-27 05:00:00');   // 10:30 India
        JanunDesk::publishDue();
        $this->assertSame('published', $p->fresh()->status);
        $this->get('/janun/bhasha/probad/')->assertOk()->assertSee('অপ্রবাদ10');
    }

    public function test_slots_are_spread_three_a_week(): void
    {
        JanunDesk::seed();
        $now = CarbonImmutable::parse('2026-11-26 14:30', 'Asia/Kolkata');
        $days = [];
        foreach (['probad', 'saraswati-mantra', 'bhabsomprosaron-niyom', 'bagdhara'] as $k) {
            $at = JanunDesk::nextSlot($now);
            JanunPage::where('key', $k)->update(['status' => 'scheduled', 'publish_at' => $at]);
            $days[] = $at->timezone('Asia/Kolkata')->format('D d H:i');
        }
        $this->assertSame(['Fri 27 10:00', 'Mon 30 10:00', 'Wed 02 10:00', 'Fri 04 10:00'], $days);
    }

    public function test_a_mantra_needs_one_well_known_page_that_really_carries_it(): void   // D392 (was two pages)
    {
        JanunDesk::seed();
        $p = JanunPage::where('key', 'saraswati-mantra')->first();
        JanunDesk::draft($p);
        // the first mantra: the model names four pages, two really have it; the second: a page without it and a private address
        $this->mantraSites = [['a.org', 'www.b.in', 'hatpakha.com', 'c.net'], ['c.net', 'inside.test']];
        JanunDesk::check($p->fresh(), CarbonImmutable::now('Asia/Kolkata'));
        $p->refresh();
        $this->assertSame('scheduled', $p->status);
        $mantras = $p->body['sections'][0]['mantras'];
        $this->assertCount(1, $mantras);
        $this->assertSame('প্রণাম মন্ত্র', $mantras[0]['name']);
        $this->assertSame(['a.org', 'b.in'], $mantras[0]['checked_on']);
        $this->assertSame([], $p->check['mantras'][1]['sites'], 'the model\'s claim is not enough; a private address is never opened');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'inside.test') || str_contains($r->url(), 'hatpakha'));
        $this->assertFalse($p->check['mantras'][1]['kept']);
    }

    public function test_one_widely_read_page_is_enough_and_a_moved_page_is_followed(): void   // D392
    {
        $p = $this->mantraPage([['name' => 'প্রণাম মন্ত্র', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'roman' => 'Om', 'meaning' => 'হে দেবী', 'english' => 'O goddess.']]);
        Claude::$fake = fn ($purpose, $user) => str_contains($user, '<mantra') ? ['exact_matches' => [['url' => 'https://d.org/old']]] : ['problems' => []];
        JanunDesk::check($p, CarbonImmutable::now('Asia/Kolkata'));
        $p->refresh();
        $this->assertSame('scheduled', $p->status);
        $this->assertSame(['d.org'], $p->body['sections'][0]['mantras'][0]['checked_on']);
    }

    /** 2026-12-01: the Saraswati page went out with every mantra taken out and "নিচে দেওয়া হলো" left on it. */
    private function mantraPage(array $mantras): JanunPage
    {
        JanunDesk::seed();
        $p = JanunPage::where('key', 'saraswati-mantra')->first();
        $b = $this->guideBody();
        $b['sections'][0]['mantras'] = $mantras;
        $p->forceFill(['body' => $b, 'status' => 'drafted'])->save();

        return $p;
    }

    public function test_the_spelling_the_sources_print_is_used_when_ours_is_a_letter_off(): void
    {
        $p = $this->mantraPage([['name' => 'প্রণাম মন্ত্র', 'text' => 'ওঁ সরস্বতি মহাভাগে', 'roman' => 'Om', 'meaning' => 'হে দেবী', 'english' => 'O goddess.']]);
        Claude::$fake = fn ($purpose, $user) => str_contains($user, '<mantra')
            ? ['exact_matches' => [['url' => 'https://a.org/x', 'text' => 'ওঁ সরস্বতী মহাভাগে'], ['url' => 'https://www.b.in/y', 'text' => 'ওঁ সরস্বতী মহাভাগে']]]
            : ['problems' => []];
        JanunDesk::check($p, CarbonImmutable::now('Asia/Kolkata'));
        $p->refresh();
        $this->assertSame('scheduled', $p->status);
        $m = $p->body['sections'][0]['mantras'][0];
        $this->assertSame('ওঁ সরস্বতী মহাভাগে', $m['text'], 'the wording two independent pages really print');
        $this->assertSame(['a.org', 'b.in'], $m['checked_on']);
        $this->assertTrue($p->check['mantras'][0]['as_sources']);
    }

    public function test_a_mantra_page_without_a_checked_mantra_is_held_and_tried_again_weekly(): void
    {
        $p = $this->mantraPage([['name' => 'প্রণাম মন্ত্র', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'roman' => 'Om', 'meaning' => 'হে দেবী', 'english' => 'O goddess.']]);
        $found = false;
        Claude::$fake = function ($purpose, $user) use (&$found) {
            if (str_contains($user, '<mantra')) {
                return ['exact_matches' => $found ? [['url' => 'https://a.org/x'], ['url' => 'https://www.b.in/y']] : [['url' => 'https://c.net/z']]];
            }

            return ['problems' => []];
        };
        JanunDesk::check($p, CarbonImmutable::now('Asia/Kolkata'));
        $p->refresh();
        $this->assertSame('held', $p->status, 'the title promises a mantra; the other sections alone are not enough');
        $this->assertSame([], $p->body['sections'][0]['mantras']);
        $this->assertCount(1, $p->body['sections'][0]['unchecked'], 'kept aside (never shown) to be searched again');

        $found = true;
        $now = CarbonImmutable::parse('2026-11-26 15:00', 'Asia/Kolkata');
        $this->assertTrue(JanunDesk::retryMantras($now));
        $p->refresh();
        $this->assertSame('scheduled', $p->status);
        $this->assertSame(['a.org', 'b.in'], $p->body['sections'][0]['mantras'][0]['checked_on']);
        $this->assertArrayNotHasKey('unchecked', $p->body['sections'][0]);
    }

    public function test_a_live_page_without_its_mantra_is_taken_off_and_waits_for_the_owner(): void
    {
        $b = $this->guideBody();
        $b['sections'][0]['heading'] = 'পুষ্পাঞ্জলি মন্ত্র';
        $b['sections'][0]['mantras'] = [];   // checked before failed mantras were kept: nothing to show the owner yet
        $p = $this->live('saraswati-mantra', $b, 'guide');
        $this->get($p->url())->assertOk();

        // owner: "Without mantra page should not publish."
        $this->assertSame(1, JanunDesk::holdMantraless());
        $this->assertSame('held', $p->fresh()->status);
        $this->get($p->url())->assertRedirect(\App\Support\Url::to('/janun/puja'));
        $this->get('/janun/bhasha/no-such-page/')->assertNotFound();

        // the desk writes the mantras again; only one page has it: it waits for the owner, never shown to readers
        $drafts = 0;
        Claude::$fake = function ($purpose, $user) use (&$drafts) {
            if ($purpose === 'janun') {
                $drafts++;
                $this->assertStringContainsString('<heading>পুষ্পাঞ্জলি মন্ত্র</heading>', $user);
                $this->assertStringNotContainsString('<heading>পুষ্পাঞ্জলি</heading>', $user, 'only the sections about a mantra');

                return ['sections' => [['heading' => 'পুষ্পাঞ্জলি মন্ত্র', 'mantras' => [['name' => 'পুষ্পাঞ্জলি', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'roman' => 'Om', 'meaning' => 'হে দেবী', 'english' => 'O goddess.']]]]];
            }

            return ['exact_matches' => [['url' => 'https://c.net/z']], 'different' => 'একটি সাইটে অন্য পাঠ'];
        };
        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\Role::Admin]);
        $this->assertFalse(\App\Filament\Pages\JanunBoard::canApprove($p->fresh()), 'nothing to read yet');
        $now = CarbonImmutable::parse('2026-11-26 15:00', 'Asia/Kolkata');
        $this->assertFalse(JanunDesk::retryMantras($now));
        $this->assertFalse(JanunDesk::retryMantras($now->addHour()), 'once a day');
        $this->assertSame(1, $drafts);
        $p->refresh();
        $this->assertSame('held', $p->status);
        $this->assertCount(1, $p->body['sections'][0]['unchecked']);
        $this->get($p->url())->assertRedirect();

        // the owner reads the draft in /desk …
        $this->get(route('janun.preview', $p).'/')->assertRedirect();   // signed out: the sign-in page
        $this->actingAs(\App\Models\User::factory()->create(['role' => \App\Enums\Role::Editor]))->get(route('janun.preview', $p).'/')->assertForbidden();
        $this->actingAs($admin)->get(route('janun.preview', $p).'/')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('noindex', false)
            ->assertSee('যাচাইয়ে টেকেনি')->assertSee('ওঁ সরস্বতী মহাভাগে')->assertSee('খোলা গেছে c.net, কিন্তু অক্ষরে অক্ষরে মেলেনি', false)->assertSee('একটি সাইটে অন্য পাঠ');
        \Livewire\Livewire::test(\App\Filament\Pages\JanunBoard::class)->assertSee('খসড়া দেখুন')->assertSee('প্রকাশ করুন')
            // … and clicks
            ->call('approve', $p->id);
        $p->refresh();
        $this->assertSame('published', $p->status);
        $this->assertSame($admin->name, $p->body['sections'][0]['mantras'][0]['approved_by']);
        $this->get($p->url())->assertOk()->assertSee('ওঁ সরস্বতী মহাভাগে')->assertDontSee('যাচাইয়ে টেকেনি');
    }

    public function test_a_page_taken_off_comes_back_by_itself_once_its_mantra_passes(): void
    {
        $b = $this->guideBody();
        $b['sections'][0]['heading'] = 'প্রণাম মন্ত্র';
        $b['sections'][0]['mantras'] = [];
        $b['sections'][0]['unchecked'] = [['name' => 'প্রণাম', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'meaning' => 'হে দেবী']];
        $p = $this->live('saraswati-mantra', $b, 'guide');
        JanunDesk::holdMantraless();
        Claude::$fake = fn ($purpose, $user) => ['exact_matches' => [['url' => 'https://a.org/x'], ['url' => 'https://www.b.in/y']]];
        $this->assertTrue(JanunDesk::retryMantras(CarbonImmutable::parse('2026-11-26 15:00', 'Asia/Kolkata')));
        $this->assertSame('published', $p->fresh()->status, 'all good: no click needed');
        $this->get($p->url())->assertOk()->assertSee('ওঁ সরস্বতী মহাভাগে');
    }

    public function test_mantra_retries_wait_a_week_and_stop_after_four(): void
    {
        $b = $this->guideBody();
        $b['sections'][0]['heading'] = 'প্রণাম মন্ত্র';
        $b['sections'][0]['mantras'] = [];
        $b['sections'][0]['unchecked'] = [['name' => 'প্রণাম', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'meaning' => 'হে দেবী']];
        $p = $this->live('saraswati-mantra', $b, 'guide');
        JanunDesk::holdMantraless();
        $searches = 0;
        Claude::$fake = function ($purpose, $user) use (&$searches) {
            $searches++;

            return ['exact_matches' => [['url' => 'https://c.net/z']]];
        };
        $day = CarbonImmutable::parse('2026-11-26 15:00', 'Asia/Kolkata');
        $this->assertFalse(JanunDesk::retryMantras($day));
        $this->assertFalse(JanunDesk::retryMantras($day->addDays(3)));
        $this->assertSame(1, $searches, 'not again within the week');
        foreach ([7, 14, 21, 28, 35] as $d) {
            JanunDesk::retryMantras($day->addDays($d));
        }
        $this->assertSame(4, $searches, 'four tries in all');
        $this->assertSame(4, $p->fresh()->check['mantra_retry']['n']);
        $this->assertSame('held', $p->fresh()->status, 'never published without its mantra; it waits for the owner');
    }

    public function test_a_thin_page_is_held_not_published(): void
    {
        JanunDesk::seed();
        $p = JanunPage::where('key', 'probad')->first();
        $p->forceFill(['body' => $this->listBody(30), 'status' => 'drafted'])->save();
        JanunDesk::check($p, CarbonImmutable::now('Asia/Kolkata'));
        $this->assertSame('held', $p->fresh()->status);
        $this->assertNull($p->fresh()->publish_at);
    }

    public function test_nothing_happens_when_the_switch_is_off(): void
    {
        config(['ai.enabled' => false]);
        JanunDesk::run();
        $this->assertSame(0, JanunPage::where('status', '!=', 'planned')->count());
    }

    public function test_a_live_list_page(): void
    {
        $p = $this->live('probad', $this->listBody(45));
        $html = $this->get('/janun/bhasha/probad/')->assertOk()
            ->assertSee('অপ্রবাদ5')->assertSee('উদাহরণ5')->assertSee('খুঁজুন')->assertSee('৪৫টি')->assertSee('হাতপাখা ডেস্ক')
            ->assertSee('প্রবাদ কী?')->assertSee('<link rel="canonical" href="'.$p->url().'"', false)->getContent();
        $this->assertStringContainsString('"DefinedTermSet"', $html);
        $this->assertStringContainsString('"BreadcrumbList"', $html);
        $this->assertMatchesRegularExpression('/<script nonce="[^"]+">\s*\(\(\) =>/', $html, 'the search script carries the CSP nonce');
        $this->get('/janun/')->assertOk()->assertSee($p->title);
        $this->get('/janun/bhasha/')->assertOk()->assertSee($p->title);
        $this->get('/janun/puja/')->assertNotFound();
        $this->get('/janun/bhasha/probad')->assertRedirect($p->url());
        $sitemap = $this->get('/sitemap-pages.xml')->getContent();
        $this->assertStringContainsString($p->url(), $sitemap);
        $this->assertStringContainsString(\App\Support\Url::to('/janun/bhasha'), $sitemap);
        $this->assertStringNotContainsString(\App\Support\Url::to('/janun/puja'), $sitemap);
    }

    public function test_a_live_guide_page_keeps_ads_away_from_mantras(): void
    {
        config(['ads.enabled' => true]);
        $this->live('saraswati-mantra', $this->guideBody());
        $html = $this->get('/janun/puja/saraswati-puja-mantra/')->assertOk()
            ->assertSee('মাঘ মাসের শুক্লা পঞ্চমী')->assertSee('ওঁ সরস্বতী মহাভাগে')->assertSee('ফুল সাজান')->assertSee('Om Saraswati Mahabhage')->assertSee('O great goddess Saraswati.')->getContent();
        $this->assertStringContainsString('lang="sa"', $html);
        // no ad block inside a mantra box
        $this->assertDoesNotMatchRegularExpression('/bg-peach-light p-4">(?:(?!<\/div>\s*<\/div>).)*ad-slot/s', $html);
    }

    public function test_dates_links_and_related_pages(): void
    {
        $p = $this->live('probad', $this->listBody(45));
        $p->forceFill(['checked_at' => now()->subDays(3), 'publish_at' => now()->subDay()])->save();
        $html = $this->get('/janun/bhasha/probad/')->assertOk()->getContent();
        $this->assertStringContainsString('"dateModified":"'.$p->publish_at->toIso8601String().'"', str_replace('\\/', '/', $html), 'never before datePublished');
        $b = $this->live('bagdhara', $this->listBody(45));
        $this->live('ki-kii', $this->guideBody());
        $sib = $this->get('/janun/bhasha/probad/')->viewData('siblings');
        $this->assertSame('bagdhara', $sib->first()->key, 'a page on the same subject comes first');
        // the rest of the site links in once something is live
        cache()->forget('janun:any');
        $this->get('/')->assertSee('href="'.\App\Support\Url::to('/janun').'"', false);
        $this->assertStringContainsString('জেনে রাখুন', $this->get('/llms.txt')->getContent());
    }

    public function test_the_hub_is_linked_from_the_start_because_it_holds_the_calendar(): void
    {
        JanunDesk::seed();
        cache()->forget('janun:any');
        $this->get('/janun/')->assertOk();
        $this->get('/')->assertSee('href="'.\App\Support\Url::to('/janun').'"', false)->assertSee('href="'.\App\Support\BanglaDate::url().'"', false);
        $this->get('/janun/bhasha/')->assertNotFound();   // a part with no live page still does not exist
    }

    public function test_descriptions_are_cut_between_words(): void
    {
        $long = str_repeat('বাংলা প্রবাদের অর্থ ', 20);
        $c = JanunPlan::clip($long);
        $this->assertLessThanOrEqual(155, mb_strlen($c));
        $this->assertStringEndsWith('…', $c);
        $this->assertMatchesRegularExpression('/(বাংলা|প্রবাদের|অর্থ)…$/u', $c);
        foreach (JanunPlan::SECTIONS as [$name, $kicker, $intro]) {
            $this->assertLessThanOrEqual(155, mb_strlen($intro), $name);
        }
        $this->assertSame(JanunDesk::letters('ওঁ সরস্বতী, মহাভাগে।'), JanunDesk::letters("ওঁ সরস্বতী\nমহাভাগে ॥"));
        $this->assertSame(JanunDesk::letters("\u{09DF}"), JanunDesk::letters("\u{09AF}\u{09BC}"));
    }

    public function test_seasonal_pages_are_written_before_their_searches(): void   // D383
    {
        $dec = JanunPlan::order(Carbon::parse('2026-12-05'));
        $this->assertSame('rochona-shit', $dec[0], 'winter essay, due 10 January, comes first in early December');
        $this->assertLessThan(array_search('probad', $dec, true), array_search('ekushey', $dec, true));
        $this->assertSame(array_keys(JanunPlan::PAGES), JanunPlan::order(Carbon::parse('2026-06-01')), 'out of season: the plan order');
        $this->assertCount(count(JanunPlan::PAGES), $dec);
        foreach (array_keys(JanunPlan::DUE) as $key) {
            $this->assertArrayHasKey($key, JanunPlan::PAGES, $key);
        }
    }

    public function test_writing_guides_and_literary_terms_are_planned(): void   // D407
    {
        $this->assertSame('lekha-pathano', JanunPlan::order(Carbon::parse('2026-06-01'))[0], 'out of season: the guide for new writers first');
        $dec = JanunPlan::order(Carbon::parse('2026-12-11'));
        $this->assertLessThan(array_search('lekha-pathano', $dec, true), array_search('chhondo', $dec, true), 'metre comes before the exams');
        foreach (['chhondo', 'olonkar', 'chhotogolpo-ki', 'kobita-lekha', 'golpo-lekha', 'charyapad', 'little-mag'] as $key) {
            $this->assertSame('sahityo', JanunPlan::PAGES[$key][0]);
            $this->assertLessThanOrEqual(60, mb_strlen(JanunPlan::PAGES[$key][4]), $key);
        }
        $this->assertStringContainsString('never quote a line', JanunPlan::PAGES['chhondo'][5], 'examples are our own');
        $this->assertContains('sorobritto', JanunPlan::related('chhondo'));
        $this->assertArrayNotHasKey('kobita-ki', JanunPlan::PAGES, 'the piece /কবিতা-কী/ already ranks for it');
        JanunPage::create(['key' => 'gone-from-plan', 'section' => 'sahityo', 'kind' => 'guide', 'slug' => 'gone', 'title' => 't', 'seo_title' => 't']);
        JanunDesk::seed();
        $this->get('/janun/sahityo/')->assertNotFound();   // nothing live yet
        JanunPage::where('key', '!=', 'gone-from-plan')->update(['tries' => 3]);
        JanunDesk::run(CarbonImmutable::now('Asia/Kolkata'));
        $this->assertSame('planned', JanunPage::where('key', 'gone-from-plan')->value('status'), 'a page taken out of the plan is never written');
        JanunPage::where('key', 'chhondo')->update(['status' => 'published', 'publish_at' => now()->subHour(), 'body' => json_encode(['intro' => 'ছন্দ', 'facts' => [], 'sections' => [['heading' => 'ক', 'paragraphs' => ['খ']]], 'description' => 'd', 'sources' => [], 'faq' => []])]);
        cache()->flush();
        $this->get('/janun/sahityo/')->assertOk()->assertSee('সাহিত্যের পাঠ')->assertSee('ছন্দ কাকে বলে: প্রকার ও উদাহরণ');
    }
}
