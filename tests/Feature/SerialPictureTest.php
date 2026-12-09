<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Serial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** A writer's serial has no cover of its own: it shows its episode's picture (owner, 2026-12-09). */
class SerialPictureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_writers_serial_shows_its_newest_episode_picture_and_no_stray_dot(): void
    {
        $dhara = Section::firstOrCreate(['slug' => 'dharabahik'], ['name_bn' => 'ধারাবাহিক', 'format' => 'prose']);
        $s = Serial::create(['title' => 'কালো খাম', 'status' => 'active', 'slug' => 'kalo-kham', 'day' => 6]);   // no genre, no cover
        $old = 'media/covers/2026/11/aaaaaaaaaaaaaaaaaaaaaaaa.jpg';
        $new = 'media/covers/2026/12/bbbbbbbbbbbbbbbbbbbbbbbb.jpg';
        $this->makePost(['slug' => 'kalo-kham-1', 'title' => 'কালো খাম (পর্ব ১)', 'serial_id' => $s->id, 'episode_no' => 1, 'section_id' => $dhara->id,
            'published_at' => Carbon::parse('2026-12-01 09:00:00'), 'featured_image_path' => $old, 'featured_image_width' => 1200, 'featured_image_height' => 800]);
        $this->makePost(['slug' => 'kalo-kham-2', 'title' => 'কালো খাম (পর্ব ২)', 'serial_id' => $s->id, 'episode_no' => 2, 'section_id' => $dhara->id,
            'published_at' => Carbon::parse('2026-12-08 09:00:00'), 'featured_image_path' => $new, 'featured_image_width' => 1200, 'featured_image_height' => 800]);
        $this->makePost(['slug' => 'kalo-kham-3', 'title' => 'কালো খাম (পর্ব ৩)', 'serial_id' => $s->id, 'episode_no' => 3, 'section_id' => $dhara->id,
            'published_at' => Carbon::parse('2026-12-08 10:00:00'), 'featured_image_path' => 'media/covers/2026/12/tiny.jpg', 'featured_image_width' => 300, 'featured_image_height' => 200]);

        $this->assertSame($new, $s->picture()['path'], 'The newest episode with a sharp picture (a small one is skipped)');
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString($new, $home);
        $this->assertStringNotContainsString('· প্রতি শনিবার', $home, 'No dot before the day when the serial has no type');
        $this->assertStringContainsString($new, $this->get('/dharabahik/')->assertOk()->getContent());
        $this->get('/dharabahik/kalo-kham/')->assertOk()->assertSee($new, false)->assertSee('og:image', false);

        $s->forceFill(['cover_path' => 'media/covers/2026/12/cccccccccccccccccccccccc.jpg', 'cover_width' => 1200, 'cover_height' => 800])->save();
        $this->assertSame('media/covers/2026/12/cccccccccccccccccccccccc.jpg', $s->fresh()->picture()['path'], 'The serial\'s own cover comes first');
    }
}
