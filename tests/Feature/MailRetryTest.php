<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Author;
use App\Models\SentLetter;
use App\Models\User;
use App\Notifications\TemplateMail;
use App\Support\MailRetry;
use App\Support\PieceLive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * D427 (owner sent the site errors of 14 December, the day 25 pieces went live: "451 4.4.2 Timeout waiting for data
 * from client"): a letter that fails is tried again, and a writer who missed the "your piece is live" letter gets it.
 */
class MailRetryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:05', 'Asia/Kolkata'));
        config(['mail.off_live' => 'allow', 'mail.default' => 'smtp']);
    }

    public function test_a_letter_that_fails_once_is_sent_on_the_second_try_and_twice_is_reported_not_thrown(): void
    {
        $calls = 0;
        $this->assertTrue(MailRetry::send(function () use (&$calls) {
            if (++$calls === 1) {
                throw new \RuntimeException('451 4.4.2 Timeout waiting for data from client.');
            }
        }));
        $this->assertSame(2, $calls);
        $this->assertFalse(MailRetry::send(fn () => throw new \RuntimeException('still down')));
    }

    public function test_a_writer_whose_live_letter_was_lost_gets_it_once_and_the_others_get_nothing_more(): void
    {
        if (! \App\Support\BulkMail::real()) {
            $this->markTestSkipped('real mail cannot be switched on in this test run');
        }
        Notification::fake();
        [$got, $missed] = [User::factory()->create(['role' => Role::Writer]), User::factory()->create(['role' => Role::Writer])];
        $posts = [];
        foreach ([$got, $missed] as $i => $u) {
            $author = Author::create(['slug' => 'w'.$i, 'display_name' => 'লেখক '.$i, 'user_id' => $u->id]);
            $posts[] = $this->makePost(['slug' => 'p'.$i, 'status' => 'published', 'published_at' => now()->subMinutes(5), 'writer_live_told_at' => now()->subMinutes(4)], $author);
        }
        foreach ($posts as $p) {
            \App\Models\AuditLog::record('post.writer_told_live', $p);
        }
        SentLetter::create(['kind' => 'piece_live', 'to_email' => $got->email, 'user_id' => $got->id, 'post_id' => $posts[0]->id, 'subject' => 's', 'html' => 'h', 'sent_at' => now()]);

        $this->assertSame(1, PieceLive::send());
        Notification::assertSentTo($missed, TemplateMail::class, fn ($n) => $n->key === 'piece_live');
        Notification::assertNotSentTo($got, TemplateMail::class);
        $this->assertSame(0, PieceLive::send(), 'once only');
    }
}
