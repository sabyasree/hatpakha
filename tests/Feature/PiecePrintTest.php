<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D362: a piece as an A4 sheet to save as PDF: logo, ISSN, the piece, the writer's card with a QR to their page, the piece's address and QR. */
class PiecePrintTest extends TestCase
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

    public function test_the_sheet_carries_everything_the_owner_asked_for(): void
    {
        $a = Author::create(['slug' => 'rupa', 'display_name' => 'রূপা সেন', 'bio' => 'কলকাতার কবি। দশ বছর লিখছেন।', 'user_id' => User::factory()->create()->id]);
        $post = $this->makePost(['slug' => 'nodi', 'title' => 'নদীর গান', 'body_html' => '<p>প্রথম লাইন</p><p>দ্বিতীয় লাইন</p><script>x</script>'], $a);
        $res = $this->get('/print/nodi/')->assertOk();
        $html = $res->getContent();
        $this->assertSame('noindex', $res->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('<link rel="canonical" href="'.$post->url().'">', $html);
        $this->assertStringContainsString('images/logo-wordmark.png', $html, 'Logo');
        $this->assertStringContainsString('ISSN 2321-3035', $html);
        $this->assertStringContainsString('নদীর গান', $html);
        $this->assertStringContainsString('দ্বিতীয় লাইন', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html, 'Only the clean text');
        $this->assertStringContainsString('রূপা সেন', $html);
        $this->assertStringContainsString('কলকাতার কবি।', $html, 'The first sentence of the bio');
        $this->assertStringNotContainsString('দশ বছর লিখছেন', $html);
        $this->assertStringContainsString('লেখকের পাতার QR কোড', $html);
        $this->assertStringContainsString('এই লেখার QR কোড', $html);
        $this->assertSame(2, substr_count($html, '<svg'), 'Two QR codes');
        $this->assertStringContainsString('/@rupa', $html, 'The writer page address');
        $this->assertStringContainsString('size: A4', $html);
        $this->assertStringContainsString('counter(page, bengali)', $html, 'Page numbers in Bengali on every page');
    }

    public function test_only_live_pieces_and_the_piece_page_links_to_it(): void
    {
        $this->makePost(['slug' => 'khasra', 'status' => 'draft']);
        $this->get('/print/khasra/')->assertNotFound();
        $this->get('/print/nei/')->assertNotFound();
        $this->makePost(['slug' => 'nodi']);
        $this->get('/nodi/')->assertOk()->assertSee('PDF হিসেবে রাখুন বা ছাপুন')->assertSee('/print/nodi/', false);
    }

    public function test_a_bengali_address_reads_as_letters(): void
    {
        $this->makePost(['slug' => 'আরোগ্যলাভ', 'title' => 'আরোগ্যলাভ']);
        $html = $this->get('/print/'.rawurlencode('আরোগ্যলাভ').'/')->assertOk()->getContent();
        $this->assertStringContainsString('/আরোগ্যলাভ</span>', $html);
        $this->assertStringNotContainsString('%E0%A6', strip_tags($html));
    }
}
