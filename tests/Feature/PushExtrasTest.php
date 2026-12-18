<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\PushAnnouncement;
use App\Models\PushSubscription;
use App\Models\Serial;
use App\Models\User;
use App\Support\PushNotifier;
use App\Support\WebPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D440: a picture and two buttons on a notice, an announcement at a set time or to one group, and asking in the browser. */
class PushExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 10:00:00');
        [$pub, $priv] = WebPush::newKeys();
        config(['services.webpush.public_key' => $pub, 'services.webpush.private_key' => $priv]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sub(array $topics, ?int $user = null): PushSubscription
    {
        [$pub] = WebPush::newKeys();
        $e = 'https://fcm.googleapis.com/fcm/send/'.uniqid();

        return PushSubscription::create(['user_id' => $user, 'endpoint' => $e, 'endpoint_hash' => PushSubscription::hashOf($e), 'p256dh' => $pub,
            'auth' => WebPush::b64e(random_bytes(16)), 'topics' => $topics]);
    }

    public function test_a_piece_notice_carries_its_wide_picture_and_the_later_button_and_a_narrow_picture_is_left_out(): void
    {
        $wide = $this->makePost(['featured_image_path' => 'media/2026/12/megh.jpg', 'featured_image_width' => 1200]);
        $narrow = $this->makePost(['featured_image_path' => 'media/2026/12/choto.jpg', 'featured_image_width' => 300]);
        $this->assertSame(['later' => true, 'image' => asset('media/2026/12/megh.jpg')], PushNotifier::extras($wide));
        $this->assertSame(['later' => true], PushNotifier::extras($narrow));
        $this->assertSame([], PushNotifier::extras(null));
    }

    public function test_only_an_address_of_one_of_our_pieces_counts_as_a_piece(): void
    {
        $post = $this->makePost(['slug' => 'megher-chithi']);
        $this->assertSame($post->id, PushNotifier::postAt($post->url())?->id);
        $this->assertNull(PushNotifier::postAt(url('/janun/bangla-calendar').'/'));
        $this->assertNull(PushNotifier::postAt('https://evil.example/megher-chithi/'));
        $this->assertNull(PushNotifier::postAt(null));
    }

    public function test_the_groups_an_announcement_can_go_to(): void
    {
        $user = User::factory()->create();
        $this->sub(['daily']);
        $this->sub(['daily', 'serial:3']);
        $this->sub(['serial:12']);
        $this->sub(['account', 'games'], $user->id);
        $this->sub(['author:1']);
        $count = fn (string $g) => PushNotifier::audience($g)->count();
        $this->assertSame([5, 2, 2, 1, 1, 0], [$count('all'), $count('daily'), $count('serials'), $count('games'), $count('account'), $count('made-up')]);
        $this->assertSame(array_keys(PushNotifier::AUDIENCES), ['all', 'daily', 'serials', 'games', 'account']);
    }

    public function test_an_announcement_with_a_time_waits_for_it_and_can_be_stopped_before(): void
    {
        $this->asLiveSite();
        Http::fake(['*' => Http::response('', 201)]);
        $this->sub(['daily']);
        $this->sub(['serial:3']);
        $post = $this->makePost(['slug' => 'megher-chithi', 'featured_image_path' => 'media/2026/12/megh.jpg', 'featured_image_width' => 1200]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Pages\PushNotices::class)
            ->callAction('announce', ['title' => 'আজ রাতে', 'body' => 'নতুন গল্প', 'url' => $post->url(), 'audience' => 'serials', 'send_at' => '2026-12-20 20:00:00'])
            ->assertHasNoActionErrors();
        $a = PushAnnouncement::sole();
        $this->assertSame([1, 'serials', asset('media/2026/12/megh.jpg')], [$a->recipients, $a->audience, $a->image]);
        $this->assertNotNull($a->send_at);

        $this->assertSame(0, PushNotifier::announceBatch());
        Http::assertNothingSent();
        $this->assertSame('queued', $a->fresh()->status);

        Carbon::setTestNow($a->send_at->copy()->addMinute());
        $this->assertSame(1, PushNotifier::announceBatch(), 'Only the serial readers');
        $this->assertSame('sent', $a->fresh()->status);

        $b = PushAnnouncement::create(['title' => 'ক', 'body' => 'খ', 'url' => url('/').'/', 'audience' => 'all', 'send_at' => now()->addHour()]);
        \Livewire\Livewire::test(\App\Filament\Pages\PushNotices::class)->call('cancelAnnouncement', $b->id);
        Carbon::setTestNow(now()->addHours(2));
        $this->assertSame(0, PushNotifier::announceBatch());
        $this->assertSame('cancelled', $b->fresh()->status);
    }

    public function test_the_worker_shows_the_picture_and_the_two_buttons_and_keeps_a_piece_for_later(): void
    {
        $sw = $this->get('/sw.js')->assertOk()->getContent();
        foreach (["action: 'read'", "action: 'later'", 'পরে পড়ব', 'hp-later-v1', 'own(data.image)'] as $needle) {
            $this->assertStringContainsString($needle, $sw);
        }
    }

    public function test_an_episode_of_a_running_serial_says_which_serial_the_box_may_offer_and_other_pieces_do_not(): void
    {
        $serial = Serial::create(['slug' => 'kuasha', 'title' => 'কুয়াশার শহর', 'status' => 'active', 'day' => 6, 'genre' => 'রহস্য', 'logline' => 'এক শহর।']);
        $ep = $this->makePost(['slug' => 'kuasha-1', 'serial_id' => $serial->id, 'episode_no' => 1, 'format' => 'prose']);
        $piece = $this->makePost(['slug' => 'ekla-kobita']);
        $this->get($ep->url())->assertOk()->assertSee('data-push-serial="'.$serial->id.'"', false)->assertSee('data-push-ask-h', false)->assertSee('data-later', false);
        $this->get($piece->url())->assertOk()->assertDontSee('data-push-serial=', false);
    }
}
