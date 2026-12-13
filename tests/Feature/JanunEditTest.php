<?php

namespace Tests\Feature;

use App\Ai\JanunDesk;
use App\Enums\Role;
use App\Filament\Pages\JanunBoard;
use App\Filament\Pages\JanunEdit;
use App\Models\JanunPage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** D421 (owner: "I can't edit these posts"): a written জেনে রাখুন page is edited in /desk. */
class JanunEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 06:00:00');
        $this->actingAs(User::factory()->create(['role' => Role::Admin, 'name' => 'সম্পাদক']));
        Filament::setCurrentPanel(Filament::getPanel('desk'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function mantraPage(): JanunPage
    {
        return JanunPage::create(['key' => 'saraswati-test', 'section' => 'puja', 'kind' => 'guide', 'slug' => 'saraswati-test', 'title' => 'সরস্বতী পুজোর মন্ত্র ও নিয়ম',
            'status' => 'held', 'check' => ['taken_down' => '2026-11-30T10:00:00+05:30'], 'body' => [
                'description' => 'সরস্বতী পুজোর নিয়ম।', 'intro' => 'বসন্ত পঞ্চমীতে সরস্বতী পুজো হয়।', 'facts' => [['label' => 'তিথি', 'value' => 'শ্রীপঞ্চমী']],
                'sections' => [['heading' => 'পুজোর নিয়ম', 'paragraphs' => ['প্রথম অনুচ্ছেদ।', 'দ্বিতীয় অনুচ্ছেদ।'], 'steps' => [], 'mantras' => []]],
                'faq' => [], 'sources' => ['পুরোহিত দর্পণ'],
            ]]);
    }

    public function test_the_owner_adds_a_mantra_to_a_held_page_and_publishes_it_and_the_desk_stops_rewriting_it(): void
    {
        $p = $this->mantraPage();
        $this->assertFalse(JanunBoard::canApprove($p), 'No mantra: no publish button on the board');
        Livewire::test(JanunBoard::class)->assertSee('সম্পাদনা করুন');

        Livewire::test(JanunEdit::class, ['id' => $p->id])
            ->assertSet('data.body.sections.0.heading', 'পুজোর নিয়ম')->assertSet('data.body.sections.0.paragraphs.1', 'দ্বিতীয় অনুচ্ছেদ।')
            ->call('moveItem', 'body.sections.0.paragraphs', 1, -1)
            ->call('addItem', 'body.sections.0.mantras')
            ->set('data.body.sections.0.mantras.0.name', 'পুষ্পাঞ্জলি মন্ত্র')
            ->set('data.body.sections.0.mantras.0.text', "ওঁ সরস্বতৈ নমো নিত্যং <b>ভদ্রকাল্যৈ</b> নমো নমঃ।\r\nদ্বিতীয় লাইন")
            ->call('addItem', 'body.faq')   // an empty question is dropped on save
            ->call('publish');

        $p->refresh();
        $this->assertSame('published', $p->status);
        $this->assertSame(['দ্বিতীয় অনুচ্ছেদ।', 'প্রথম অনুচ্ছেদ।'], $p->body['sections'][0]['paragraphs']);
        $this->assertSame("ওঁ সরস্বতৈ নমো নিত্যং ভদ্রকাল্যৈ নমো নমঃ।\nদ্বিতীয় লাইন", $p->body['sections'][0]['mantras'][0]['text'], 'Plain text only');
        $this->assertSame([], $p->body['faq']);
        $this->assertSame('সম্পাদক', $p->check['edited']['by']);
        $this->get($p->url().'/')->assertOk()->assertSee('পুষ্পাঞ্জলি মন্ত্র')->assertSee('দ্বিতীয় লাইন');

        // a page the owner edited is never rewritten by the desk's mantra search
        $body = $p->body;
        $body['sections'][0]['mantras'] = [];
        $p->forceFill(['status' => 'held', 'body' => $body])->save();
        $this->assertSame(0, JanunDesk::mantraCount($p->fresh()->body));
        $this->assertFalse(JanunDesk::retryMantras(CarbonImmutable::parse('2026-12-20 10:00', 'Asia/Kolkata')));
        $this->assertStringContainsString('ডেস্ক আর মন্ত্র খুঁজবে না', JanunBoard::reason($p->fresh()));
    }

    public function test_a_published_page_is_changed_in_place_and_an_unwritten_page_cannot_be_edited(): void
    {
        $p = $this->mantraPage();
        $p->forceFill(['status' => 'published', 'publish_at' => '2026-12-01 04:30:00', 'body' => array_replace_recursive($p->body, ['sections' => [0 => ['mantras' => [['name' => 'প্রণাম', 'text' => 'মন্ত্র', 'roman' => '', 'meaning' => '', 'english' => '']]]]])])->save();
        Livewire::test(JanunEdit::class, ['id' => $p->id])
            ->set('data.title', 'সরস্বতী পুজোর মন্ত্র, পুষ্পাঞ্জলি ও নিয়ম')
            ->set('data.body.description', 'নতুন বিবরণ, গুগলের জন্য।')
            ->call('removeItem', 'body.facts', 0)
            ->call('save');
        $p->refresh();
        $this->assertSame(['published', 'সরস্বতী পুজোর মন্ত্র, পুষ্পাঞ্জলি ও নিয়ম', 'নতুন বিবরণ, গুগলের জন্য।', []], [$p->status, $p->title, $p->seo_description, $p->body['facts']]);
        $this->assertSame('saraswati-test', $p->slug, 'The address never changes');

        $planned = JanunPage::create(['key' => 'rochona-sit', 'section' => 'pathshala', 'kind' => 'study', 'slug' => 'rochona-sit', 'title' => 'রচনা: শীতকাল', 'status' => 'planned']);
        Livewire::test(JanunEdit::class, ['id' => $planned->id])->assertSee('এই পাতাটি এখনও লেখা হয়নি')->call('save');
        $this->assertSame('planned', $planned->fresh()->status);

        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(JanunEdit::class, ['id' => $p->id])->assertForbidden();
    }

    /** D424 (owner: "I need to see the difference… if I feel one is correct, I can choose"). */
    public function test_the_owner_compares_the_sources_wording_and_chooses_one(): void
    {
        $p = $this->mantraPage();
        $body = $p->body;
        $body['sections'][0]['unchecked'] = [
            ['name' => 'পুষ্পাঞ্জলি মন্ত্র', 'text' => "ওঁ ভদ্রকাল্যৈ নমো নিত্যং\nসরস্বত্যৈ নমো নমঃ।", 'roman' => '', 'meaning' => 'প্রণাম', 'english' => ''],
            ['name' => 'প্রণাম মন্ত্র', 'text' => 'ওঁ সরস্বতি মহাভাগে', 'roman' => '', 'meaning' => 'হে দেবী', 'english' => ''],
        ];
        $p->forceFill(['body' => $body])->save();

        // nothing fetched yet: the owner asks, the desk's next run fetches; the page's own text never changes
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        \App\Ai\JanunDesk::$resolve = fn ($host) => ['93.184.216.34'];
        \Illuminate\Support\Facades\Http::fake([
            'https://a.org/*' => \Illuminate\Support\Facades\Http::response('<p>ওঁ ভদ্রকাল্যৈ নমো নিত্যং, সরস্বত্যৈ নমো নমঃ। বেদ-বেদাঙ্গ</p>'),
            'https://b.in/*' => \Illuminate\Support\Facades\Http::response('<p>অন্য লেখা</p>'),
            '*' => \Illuminate\Support\Facades\Http::response('', 404),
        ]);
        \App\Ai\Claude::$fake = fn ($purpose, $user) => str_contains($user, 'পুষ্পাঞ্জলি')
            ? ['exact_matches' => [['url' => 'https://a.org/x', 'text' => "ওঁ ভদ্রকাল্যৈ নমো নিত্যং\nসরস্বত্যৈ নমো নমঃ। বেদ-বেদাঙ্গ"], ['url' => 'https://b.in/y', 'text' => "ওঁ ভদ্রকাল্যৈ নমো নিত্যং\nসরস্বত্যৈ নমো নমো নমঃ।"]], 'different' => 'একটি সাইটে নমো একবার বেশি']
            : (str_contains($user, '<mantra') ? ['exact_matches' => []] : null);
        $page = Livewire::test(JanunEdit::class, ['id' => $p->id])->assertSee('মিলিয়ে দেখে বেছে নিন')->assertSee('ওয়েবসাইটের লেখা খুঁজে আনুন')->call('askCompare');
        $page->assertSee('ওয়েবসাইটে খোঁজা চলছে');
        \App\Ai\JanunDesk::run(CarbonImmutable::parse('2026-12-14 12:00', 'Asia/Kolkata'));
        $p->refresh();
        $this->assertSame('held', $p->status);
        $this->assertCount(2, $p->body['sections'][0]['unchecked'], 'The page itself is not changed by the search');
        $v = collect($p->check['mantras'])->firstWhere('name', 'পুষ্পাঞ্জলি মন্ত্র')['versions'];
        $this->assertSame([['a.org', true, true], ['b.in', true, false]], array_map(fn ($x) => [$x['site'], $x['opened'], $x['carries']], $v));
        \App\Ai\Claude::$fake = null;

        // the differences are marked: b.in has one নমো more, a.org two more words
        $marks = JanunEdit::diff("ওঁ ভদ্রকাল্যৈ নমো নিত্যং\nসরস্বত্যৈ নমো নমঃ।", $v[1]['text']);
        $this->assertSame(['নমো'], array_column(array_filter($marks, fn ($m) => $m[1]), 0));
        Livewire::test(JanunEdit::class, ['id' => $p->id])
            ->assertSee('a.org')->assertSee('অক্ষরে অক্ষরে পেয়েছে')->assertSee('হুবহু পাওয়া যায়নি')->assertSee('<mark class="hp-c-mark">বেদ-বেদাঙ্গ</mark>', false)
            ->call('chooseMantra', 0, 0, 0)    // a.org's wording for the first
            ->call('dropMantra', 0, 0)         // the second is left out
            ->call('publish');
        $p->refresh();
        $this->assertSame('published', $p->status, 'One chosen mantra is enough to publish');
        $m = $p->body['sections'][0]['mantras'][0];
        $this->assertSame("ওঁ ভদ্রকাল্যৈ নমো নিত্যং\nসরস্বত্যৈ নমো নমঃ। বেদ-বেদাঙ্গ", $m['text']);
        $this->assertSame(['a.org'], $m['checked_on']);
        $this->assertSame('https://a.org/x', $m['chosen']['from']);
        $this->assertCount(1, $p->body['sections'][0]['mantras'], 'The mantra left out is not published');
        $this->assertStringNotContainsString('পুষ্পাঞ্জলি মন্ত্র', JanunBoard::reason($p));
        \App\Ai\JanunDesk::$resolve = null;
    }
}
