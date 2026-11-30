<?php

namespace Tests\Feature;

use App\Support\ReadMark;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** D351: a piece shows "জনপ্রিয় · ৫০০+ বার পড়া" only from 500 reads, never the exact number. */
class ReadMarkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_steps_round_down_and_stay_quiet_below_500(): void
    {
        $this->assertNull(ReadMark::step(0));
        $this->assertNull(ReadMark::step(499));
        $this->assertSame(500, ReadMark::step(500));
        $this->assertSame(500, ReadMark::step(999));
        $this->assertSame(1000, ReadMark::step(1999));
        $this->assertSame(5000, ReadMark::step(7321));
        $this->assertSame(100000, ReadMark::step(250000));
    }

    public function test_a_piece_with_few_reads_shows_nothing(): void
    {
        $post = $this->makePost(['slug' => 'kom-pora']);
        DB::table('post_views')->insert(['post_id' => $post->id, 'day' => '2026-11-20', 'views' => 38]);

        $this->get($post->url())->assertOk()->assertDontSee('data-read-mark', false)->assertDontSee('বার পড়া');
    }

    public function test_a_read_piece_shows_the_rounded_mark_not_the_exact_count(): void
    {
        $post = $this->makePost(['slug' => 'beshi-pora']);
        DB::table('post_views')->insert([
            ['post_id' => $post->id, 'day' => '2026-11-20', 'views' => 700],
            ['post_id' => $post->id, 'day' => '2026-11-21', 'views' => 534],
        ]);

        $this->get($post->url())->assertOk()->assertSee('data-read-mark', false)
            ->assertSee('জনপ্রিয় · ১,০০০+ বার পড়া')->assertDontSee('১,২৩৪');
    }
}
