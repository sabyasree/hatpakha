<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Author;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D369 (owner, 2026-12-02, after a UX review): the phone bar, its three sheets, the reading toolbar and the app's back. */
class NavigationRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function bar(string $html): string
    {
        return substr($html, strpos($html, 'data-bottom-nav'), 8000);
    }

    /** D487: the labels follow the doors (হোম → আজ, খেলা → খেলুন); the tabs, the centre and the addresses are as they were. */
    public function test_the_phone_bar_is_today_read_write_play_more(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $bar = $this->bar($html);
        $order = array_map(fn ($l) => strpos($bar, '<span>'.$l.'</span>') ?: strpos($bar, '>'.$l.'</span>'), ['আজ', 'পড়ুন', 'লিখুন', 'খেলুন', 'আরও']);
        $this->assertSame($order, array_values(array_filter($order)), 'every tab is there');
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order, 'আজ · পড়ুন · লিখুন · খেলুন · আরও');
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/').'/', '~').'"[^>]*aria-current="page"[^>]*>(?:(?!</a>).)*<span>আজ</span>~s', $bar, 'আজ is the home page, marked on it');
        $this->assertStringNotContainsString('>কবিতা</span>', $bar, 'কবিতা and গল্প became পড়ুন');
        // the centre is still a real link to the form (works without JavaScript) that opens the লিখুন sheet
        $this->assertStringContainsString('href="'.url('/submit').'/" data-tab-centre data-sheet-open="likhun"', $html);
        $this->assertStringContainsString('href="'.url('/khela/aaj').'/"', $bar);
        foreach (['porun-sheet', 'likhun-sheet', 'more-sheet'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
        $porun = substr($html, strpos($html, 'id="porun-sheet"'), 6000);
        foreach (['/category/short-stories/', '/category/poetry/', '/dharabahik/'] as $p) {
            $this->assertStringContainsString($p, $porun);
        }
    }

    public function test_the_write_sheet_puts_a_returning_writers_draft_first(): void
    {
        $guest = $this->get('/')->getContent();
        $sheet = substr($guest, strpos($guest, 'id="likhun-sheet"'), 6000);
        $this->assertStringContainsString('পাঠাতে একটি বিনামূল্যের অ্যাকাউন্ট লাগে', $sheet, 'the account is mentioned once, under the button');
        $this->assertStringContainsString('সাইন ইন ছাড়াই', $sheet, 'পাঠকের কলম needs no account');
        $this->assertStringNotContainsString('আপনার অসমাপ্ত লেখা', $sheet);

        $writer = User::factory()->create(['role' => Role::Writer, 'name' => 'রিনা বসু']);
        $author = Author::create(['slug' => 'rina', 'display_name' => 'রিনা বসু', 'user_id' => $writer->id]);
        $draft = $this->makePost(['slug' => 'khosra', 'title' => 'বিকেলের খসড়া', 'status' => 'draft', 'published_at' => null], $author);
        $html = $this->actingAs($writer)->get('/')->getContent();
        $sheet = substr($html, strpos($html, 'id="likhun-sheet"'), 8000);
        $this->assertStringContainsString('আপনার অসমাপ্ত লেখা', $sheet);
        $this->assertStringContainsString('বিকেলের খসড়া', $sheet);
        $this->assertStringContainsString(url('/submit/'.$draft->id).'/', $sheet);
        $this->assertStringContainsString('নতুন লেখা শুরু করুন', $sheet);
        $this->assertLessThan(strpos($sheet, 'নতুন লেখা শুরু করুন'), strpos($sheet, 'আপনার অসমাপ্ত লেখা'), 'the draft comes first');
        $this->assertStringContainsString('আমার জমা দেওয়া লেখা', $sheet);
    }

    public function test_my_hatpakha_sits_under_the_writing_cards_when_signed_in_and_last_for_guests(): void
    {
        $guest = $this->get('/')->getContent();
        $more = substr($guest, strpos($guest, 'id="more-sheet"'));
        $this->assertGreaterThan(strpos($more, 'পড়ুন ও খুঁজুন'), strpos($more, 'আমার হাতপাখা'), 'guest: near the end');
        $this->assertStringContainsString('প্রিয় লেখা সেভ করুন', $more);

        $reader = User::factory()->create(['role' => Role::Reader, 'name' => 'মিতা সেন']);
        $html = $this->actingAs($reader)->get('/')->getContent();
        $more = substr($html, strpos($html, 'id="more-sheet"'));
        $this->assertLessThan(strpos($more, 'পড়ুন ও খুঁজুন'), strpos($more, 'আমার হাতপাখা'), 'signed in: right under the writing cards');
        $this->assertStringContainsString('নমস্কার, মিতা', $more);
        $this->assertStringContainsString('/account/reading/#saved', $more);
        $this->assertStringContainsString('/account/reading/#history', $more);
        $this->assertStringContainsString('হাতপাখা ঘুরে দেখুন', $more);   // D492
        $this->assertStringContainsString('হাতপাখা আড্ডা', $more);   // D453
        $this->assertStringContainsString('লেখা পাঠানোর নিয়ম', $more);
    }

    public function test_a_piece_has_a_way_back_and_a_reading_toolbar_and_the_app_header_a_back_button(): void
    {
        $post = $this->makePost(['slug' => 'nodi', 'reading_minutes' => 4]);
        $html = $this->get('/nodi/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~data-back data-parent-url="'.preg_quote($post->section->url(), '~').'"~', $html, 'back goes up to the section when the reader came from elsewhere');
        $this->assertStringContainsString('<span data-back-label>কবিতা</span>', $html);
        $toolbar = substr($html, strpos($html, 'data-read-bar inert'), 6000);
        foreach (['ফিরুন', 'অক্ষর', 'মতামত', 'পরে পড়ব', 'শেয়ার'] as $label) {
            $this->assertStringContainsString($label, $toolbar);
        }
        $this->assertMatchesRegularExpression('~data-minutes="[0-9]+"~', $toolbar, 'the toolbar shows minutes left');
        $this->assertStringContainsString('data-app-back hidden', $html, 'the installed app gets a back button (shown by the script only there)');
        $this->assertStringContainsString('data-app-share hidden', $html);

        // a draft's preview is not a reading page: no toolbar
        $this->get('/')->assertDontSee('data-read-bar', false);
    }
}
