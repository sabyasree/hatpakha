<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Support\BufferPosts;
use App\Support\PinterestPrintables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D394: pins through Buffer: the English printables to the "free-printable" board, the pieces to another board. */
class PinterestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-06 11:40:00', 'America/New_York'));
        SocialPost::query()->delete();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function keys(bool $live = true): void
    {
        config(['services.buffer.key' => 'buf-key', 'services.buffer.pinterest_channel' => null, 'services.buffer.pinterest_board' => 'free-printable',
            'services.buffer.pinterest_pieces_board' => null, 'mail.off_live' => $live ? 'allow' : null]);
    }

    private function buffer(array $boards = [], array $post = ['post' => ['id' => 'pin-1']]): void
    {
        $boards = $boards ?: [
            ['serviceId' => 'b-free', 'name' => 'Free Printable', 'url' => 'https://www.pinterest.com/hatpakha/free-printable/'],
            ['serviceId' => 'b-poems', 'name' => 'Bengali Poems & Stories', 'url' => 'https://www.pinterest.com/hatpakha/bengali-poems-stories/'],
        ];
        Http::fake(function ($r) use ($boards, $post) {
            $q = (string) ($r['query'] ?? '');

            return match (true) {
                str_contains($q, 'organizations') => Http::response(['data' => ['account' => ['organizations' => [['id' => 'org1']]]]]),
                str_contains($q, 'channels(') => Http::response(['data' => ['channels' => [
                    ['id' => 'ch-x', 'service' => 'twitter', 'displayName' => '@Hatpakha'],
                    ['id' => 'ch-pin', 'service' => 'pinterest', 'displayName' => 'hatpakha'],
                ]]]),
                str_contains($q, 'channel(') => Http::response(['data' => ['channel' => ['metadata' => ['boards' => $boards]]]]),
                str_contains($q, 'createPost') => Http::response(['data' => ['createPost' => $post]]),
                default => Http::response([], 500),
            };
        });
    }

    public function test_every_printable_page_has_its_tall_picture(): void
    {
        foreach (array_keys(PinterestPrintables::pages()) as $key) {
            $file = public_path('images/pins/'.$key.'.jpg');
            $this->assertFileExists($file, $key);
            [$w, $h] = getimagesize($file);
            $this->assertSame([1000, 1500], [$w, $h], $key.' is 2:3, the shape Pinterest shows best');
        }
        $this->assertArrayHasKey('printable-calendar-2027', PinterestPrintables::pages(), 'In December the calendar pinned is next year\'s');
        foreach (PinterestPrintables::pages() as $key => [$title, $desc]) {
            $this->assertLessThanOrEqual(100, mb_strlen($title), $key);
            $this->assertLessThanOrEqual(450, mb_strlen($desc), $key);
            $this->assertSame(200, $this->get('/'.$key.'/')->status(), $key.': the pin leads to a real page');
        }
    }

    public function test_a_printable_goes_to_the_free_printable_board_with_picture_title_and_link(): void
    {
        $this->keys();
        $this->buffer();
        $this->assertSame('printable-calendar-2027', PinterestPrintables::next(), 'In season and never pinned comes first');

        $this->assertSame('printable-calendar-2027', PinterestPrintables::autoPost());
        $link = 'https://new.hatpakha.com/printable-calendar-2027/?utm_source=pinterest&utm_medium=social&utm_campaign=printables&utm_content=printable-calendar-2027';
        $link = str_replace('https://new.hatpakha.com', rtrim(config('app.url'), '/'), $link);
        Http::assertSent(fn ($r) => str_contains((string) $r['query'], 'createPost')
            && $r['variables']['input']['channelId'] === 'ch-pin'
            && $r['variables']['input']['metadata']['pinterest'] === ['title' => '2027 Printable Calendar with US Holidays', 'url' => $link, 'boardServiceId' => 'b-free']
            && $r['variables']['input']['assets'][0]['image']['url'] === asset('images/pins/printable-calendar-2027.jpg')
            && str_ends_with($r['variables']['input']['text'], "\n\n".$link));
        $this->assertSame(['printable-calendar-2027' => '2026-12-06'], PinterestPrintables::log());
        $this->assertTrue(AuditLog::where('action', 'marketing.pinterest')->exists());

        $this->assertSame('federal-holidays-2027', PinterestPrintables::next(), 'The next one in season');
        Carbon::setTestNow(Carbon::parse('2027-01-19 11:40:00', 'America/New_York'));
        $this->assertNotSame('printable-calendar-2027', PinterestPrintables::next(), 'Not again within 45 days');
        Carbon::setTestNow(Carbon::parse('2027-01-21 11:40:00', 'America/New_York'));
        Setting::put(PinterestPrintables::LOG, (string) json_encode(['printable-calendar-2027' => '2026-12-06']
            + array_fill_keys(array_keys(PinterestPrintables::pages()), '2026-12-10')));
        $this->assertSame('printable-calendar-2027', PinterestPrintables::next(), 'After 45 days it can go again, as a fresh pin');
    }

    public function test_only_from_the_live_site_with_the_switch_on_and_a_board_that_exists(): void
    {
        $this->keys(live: false);
        $this->buffer([['serviceId' => 'b-other', 'name' => 'Other', 'url' => 'https://www.pinterest.com/hatpakha/other/']]);
        $this->assertNull(PinterestPrintables::autoPost(), 'Staging never pins');
        $this->keys();
        PinterestPrintables::toggle();
        $this->assertNull(PinterestPrintables::autoPost(), 'Switched off in /desk');
        Http::assertNothingSent();
        PinterestPrintables::toggle();

        [$ok, $why] = PinterestPrintables::publish('word-search-maker');
        $this->assertFalse($ok);
        $this->assertSame('Pinterest-এ “free-printable” বোর্ড পাওয়া যায়নি', $why);
        Http::assertNotSent(fn ($r) => str_contains((string) $r['query'], 'createPost'));
        $this->assertSame([], PinterestPrintables::log());
    }

    public function test_a_piece_is_pinned_to_the_other_board_never_to_free_printable(): void
    {
        $this->keys();
        $this->buffer();
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান']);
        $s = SocialPost::create(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => ['facebook' => "নতুন কবিতা: নদীর গান\n\n".$post->url(), 'card_image' => '/images/pins/word-search-maker.jpg']]);

        $this->assertTrue(BufferPosts::auto('pinterest'), 'The owner asked for pins, so they start on');
        [$ok, $id] = BufferPosts::publish($s, 'pinterest');
        $this->assertTrue($ok, $id);
        Http::assertSent(fn ($r) => str_contains((string) $r['query'], 'createPost')
            && $r['variables']['input']['metadata']['pinterest']['boardServiceId'] === 'b-poems'
            && $r['variables']['input']['metadata']['pinterest']['title'] === 'নদীর গান'
            && str_contains($r['variables']['input']['metadata']['pinterest']['url'], 'utm_source=pinterest')
            && isset($r['variables']['input']['assets'][0]['image']['url']));
        $this->assertSame('pin-1', $s->fresh()->pin_post_id);
        $this->assertSame([false, 'আগেই Pinterest-এ পোস্ট হয়েছে'], BufferPosts::publish($s->fresh(), 'pinterest'));
    }

    public function test_a_piece_goes_to_the_bengali_poems_board_not_the_general_one(): void
    {
        $this->assertSame('bengali-poems-stories', config('services.buffer.pinterest_pieces_board'), 'The owner\'s board for pieces, by default');
        $this->keys();
        config(['services.buffer.pinterest_pieces_board' => 'bengali-poems-stories']);
        $this->buffer([
            ['serviceId' => 'b-hp', 'name' => 'Hatpakha', 'url' => 'https://in.pinterest.com/hatpakha/hatpakha/'],
            ['serviceId' => 'b-free', 'name' => 'Free Printable', 'url' => 'https://in.pinterest.com/hatpakha/free-printable/'],
            ['serviceId' => 'b-poems', 'name' => 'Bengali Poems & Stories', 'url' => 'https://in.pinterest.com/hatpakha/bengali-poems-stories/'],
        ]);
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান']);
        $s = SocialPost::create(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => ['facebook' => 'x', 'card_image' => '/images/pins/word-search-maker.jpg']]);
        $this->assertTrue(BufferPosts::publish($s, 'pinterest')[0]);
        Http::assertSent(fn ($r) => str_contains((string) $r['query'], 'createPost') && $r['variables']['input']['metadata']['pinterest']['boardServiceId'] === 'b-poems');
        Http::assertNotSent(fn ($r) => ($r['variables']['input']['metadata']['pinterest']['boardServiceId'] ?? null) === 'b-hp');
    }

    public function test_a_piece_waits_when_only_the_printables_board_exists_and_fails_without_a_picture(): void
    {
        $this->keys();
        $this->buffer([['serviceId' => 'b-free', 'name' => 'Free Printable', 'url' => 'https://www.pinterest.com/hatpakha/free-printable/']]);
        $post = $this->makePost(['slug' => 'nodi-'.uniqid(), 'title' => 'নদীর গান']);
        $s = SocialPost::create(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => ['facebook' => 'x', 'card_image' => '/images/pins/word-search-maker.jpg']]);
        $this->assertSame([false, 'লেখার পিনের জন্য Pinterest-এ আরেকটি বোর্ড বানান'], BufferPosts::publish($s, 'pinterest'));
        $this->assertNull($s->fresh()->pin_error, 'Not marked failed: it goes once the board is made');

        $bare = SocialPost::create(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান', 'texts' => ['facebook' => 'x']]);
        $this->assertSame([false, 'পিনের জন্য ছবি নেই'], BufferPosts::publish($bare, 'pinterest'));
        $this->assertSame('পিনের জন্য ছবি নেই', $bare->fresh()->pin_error);
    }

    public function test_the_profile_is_linked_from_the_footer_and_the_site_data(): void
    {
        config(['services.social.pinterest' => 'https://in.pinterest.com/hatpakha/']);
        $this->get('/')->assertOk()->assertSee('https://in.pinterest.com/hatpakha/', false)->assertSee('পিন্টারেস্টে');
    }
}
