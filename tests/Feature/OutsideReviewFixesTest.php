<?php

namespace Tests\Feature;

use App\Ai\Honours;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/** 2026-12-02: the real problems an outside review of the live site found (old AMP and FAQ addresses, a comment sent twice, counts in an award). */
class OutsideReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_amp_and_faq_addresses_lead_to_the_page(): void
    {
        $this->get('/amp/')->assertStatus(301)->assertRedirect(\App\Support\Url::to('/'));
        $this->get('/faq/')->assertStatus(301)->assertRedirect(\App\Support\Url::to('/faqs'));
        $this->get('/author/rupa/amp/')->assertStatus(301)->assertRedirect(\App\Support\Url::to('/author/rupa'));
        $this->get('/category/poetry/amp/')->assertStatus(301)->assertRedirect(\App\Support\Url::to('/category/poetry'));
    }

    public function test_a_comment_sent_twice_is_kept_once_and_shown_once(): void
    {
        \Illuminate\Support\Facades\RateLimiter::clear('comment');
        $this->withoutMiddleware(\App\Http\Middleware\PerRouteThrottle::class);
        $post = $this->makePost(['slug' => 'fire-asa']);
        $form = fn (string $body) => ['name' => 'শুভদীপ', 'body' => $body, 'started' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp)];
        $this->post("/comment/{$post->id}", $form('অপূর্ব সৃজন। নান্দনিক উপস্থাপন।'));
        $this->post("/comment/{$post->id}", $form("অপূর্ব সৃজন।  নান্দনিক উপস্থাপন"))->assertSessionHas('comment_status', 'এই মন্তব্যটি আগেই পৌঁছেছে, তাই আবার যোগ করা হলো না।');
        $this->assertSame(1, Comment::count());
        $this->post("/comment/{$post->id}", $form('আরেকটি আলাদা কথা।'));
        $this->assertSame(2, Comment::count(), 'different words are a new comment');

        // two copies that already exist (sent before this check) are shown once on the home page
        $long = 'অপূর্ব সৃজন। নান্দনিক উপস্থাপন। একরাশ মুগ্ধতা রেখে গেলাম, আবার আসব পড়তে।';
        foreach ([1, 2] as $i) {
            Comment::create(['post_id' => $post->id, 'author_name' => 'SHUBHADIP SAHA', 'body' => $long, 'status' => 'approved']);
        }
        cache()->flush();
        $this->assertSame(1, substr_count($this->get('/')->getContent(), 'একরাশ মুগ্ধতা রেখে গেলাম'));
    }

    public function test_the_writer_of_the_month_praise_never_counts_readers(): void
    {
        $praise = 'গৌতম ভট্টাচার্য্যের "তিন দেশের গল্প" এক বড় ক্যানভাসের কথা বলে: সত্তরজনের বেশি পড়েছেন, চারজন পছন্দ জানিয়েছেন। তাঁর ভাষা সংযত, দৃষ্টি তীক্ষ্ণ। আমরা তাঁকে ধন্যবাদ জানাই।';
        $this->assertSame('তাঁর ভাষা সংযত, দৃষ্টি তীক্ষ্ণ। আমরা তাঁকে ধন্যবাদ জানাই।', Honours::withoutCounts($praise));
        $this->assertSame('শুধু সংখ্যা: ৭০ জন পড়েছেন।', Honours::withoutCounts('শুধু সংখ্যা: ৭০ জন পড়েছেন।'), 'never an empty praise');
    }
}
