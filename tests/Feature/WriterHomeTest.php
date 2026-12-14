<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\WriterExtras;
use App\Models\Author;
use App\Models\AuthorBook;
use App\Models\AuthorElsewhere;
use App\Models\Certificate;
use App\Models\User;
use App\Support\Studio;
use App\Support\Url;
use App\Support\WriterHome;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** লেখকের ঘর (D337): the writer's own page, its settings, the short address, the card and the editor's light check. */
class WriterHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function writer(string $name = 'মনোরমা চক্রবর্তী'): array
    {
        $user = User::factory()->create(['name' => 'Manorama Chakraborty', 'role' => Role::Writer, 'email_verified_at' => now()]);
        $author = Author::create(['slug' => 'manorama', 'display_name' => 'Manorama Chakraborty', 'display_name_bn' => $name, 'user_id' => $user->id, 'city' => 'ঢাকা']);

        return [$user, $author];
    }

    private function poem(Author $author, array $attrs = [])
    {
        $p = $this->makePost(array_merge(['title' => 'মায়ের উঠোন', 'body_html' => '<p>উঠোনে এখনও বিকেলের আলো,<br>ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।</p>', 'published_at' => '2014-11-02 06:00:00'], $attrs), $author);
        $author->forceFill(['published_count' => $author->posts()->published()->count()])->save();

        return $p;
    }

    public function test_the_line_must_be_word_for_word_in_the_writers_own_published_piece(): void
    {
        [$user, $author] = $this->writer();
        $own = $this->poem($author);
        $draft = $this->makePost(['status' => 'draft', 'published_at' => null, 'body_html' => '<p>খসড়ার লাইন</p>'], $author);
        $other = $this->makePost(['body_html' => '<p>অন্যের লাইন</p>']);
        $this->actingAs($user);

        $this->post('/account/home/', ['home_line_post_id' => $own->id, 'home_line' => 'এই লাইন লেখায় নেই'])->assertSessionHasErrors('home_line');
        $this->post('/account/home/', ['home_line_post_id' => $other->id, 'home_line' => 'অন্যের লাইন'])->assertSessionHasErrors('home_line');
        $this->post('/account/home/', ['home_line_post_id' => $draft->id, 'home_line' => 'খসড়ার লাইন'])->assertSessionHasErrors('home_line');
        $this->post('/account/home/', ['home_line_post_id' => $own->id, 'home_line' => '__own', 'home_line_own' => '<script>x</script>'])->assertSessionHasErrors('home_line');
        $this->assertNull($author->fresh()->home_line);

        $this->post('/account/home/', ['home_line_post_id' => $own->id, 'home_line' => 'ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।', 'home_look' => 'night', 'bangla_date' => 'bd'])->assertRedirect();
        $a = $author->fresh();
        $this->assertSame('ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।', $a->home_line);
        $this->assertSame([$own->id, 'night', 'bd'], [$a->home_line_post_id, $a->home_look, $a->bangla_date]);

        // the page saves one step at a time (owner: "very simple"): saving the line keeps the look, and the other way round
        $this->post('/account/home/', ['home_line_post_id' => $own->id, 'home_line' => 'ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।'])->assertRedirect('/account/profile/#ghor-line');
        $this->assertSame(['night', 'bd'], [$author->fresh()->home_look, $author->fresh()->bangla_date]);
        $this->post('/account/home/', ['home_look' => 'day', 'bangla_date' => 'none'])->assertRedirect('/account/profile/#ghor-look');
        $a = $author->fresh();
        $this->assertSame(['ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।', null, null], [$a->home_line, $a->home_look, $a->bangla_date]);

        // the lines to tap come only from the writer's own published pieces
        $this->getJson('/account/home/lines/'.$own->id.'/')->assertOk()->assertJsonPath('lines.1', 'ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।');
        $this->getJson('/account/home/lines/'.$other->id.'/')->assertNotFound();
        $this->getJson('/account/home/lines/'.$draft->id.'/')->assertNotFound();

        // "no line" takes it away
        $this->post('/account/home/', ['home_line' => '__none'])->assertRedirect();
        $this->assertNull($author->fresh()->home_line);
    }

    public function test_long_prose_offers_sentences(): void
    {
        [, $author] = $this->writer();
        $story = $this->poem($author, ['body_html' => '<p>'.str_repeat('একটা লম্বা বাক্য, যেটা চলতেই থাকে। ', 8).'শেষে একটা প্রশ্ন? আর একটা ডাক!</p>']);
        $lines = WriterHome::lines($story);
        $this->assertContains('শেষে একটা প্রশ্ন?', $lines);
        $this->assertContains('আর একটা ডাক!', $lines);
        $this->assertSame(['শেষে একটা প্রশ্ন?'], WriterHome::lines($story, 'প্রশ্ন'));
    }

    public function test_the_writer_page_is_their_home(): void
    {
        [$user, $author] = $this->writer();
        $first = $this->poem($author);
        foreach (range(2, 10) as $i) {
            $this->poem($author, ['title' => 'লেখা '.$i, 'published_at' => '2025-0'.min(9, $i).'-0'.min(9, $i).' 06:00:00']);
        }
        Certificate::create(['author_id' => $author->id, 'kind' => 'honour', 'title_snapshot' => 'মাসের লেখক · অক্টোবর ২০২৬', 'author_name_snapshot' => 'মনোরমা', 'issued_at' => '2026-10-01 10:00:00']);
        Certificate::create(['author_id' => $author->id, 'post_id' => $first->id, 'kind' => 'publication', 'title_snapshot' => 'মায়ের উঠোন', 'author_name_snapshot' => 'মনোরমা', 'issued_at' => '2014-11-03 10:00:00']);
        $first->forceFill(['readers_choice' => '2025-06'])->save();
        $author->forceFill(['home_line' => 'ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।', 'home_line_post_id' => $first->id, 'bangla_date' => 'bd', 'published_count' => 10])->save();
        $code = Certificate::where('kind', 'publication')->value('code');

        $html = $this->get('/author/manorama/')->assertOk()
            ->assertSee('ভাঙা জানলা দিয়েও')                                 // the line, as the cover
            ->assertSee('<h1 id="writer-name"', false)->assertSee('Manorama Chakraborty')
            ->assertDontSee('এই ঘর হাতপাখার')                                // owner, 2026-12-11: the sign-off is gone
            ->assertSee('href="#jibonpoth"', false)->assertSee('id="boi"', false)->assertSee('id="porichoy"', false)
            ->assertSee('যাত্রা শুরু')->assertSee('১৮ কার্তিক ১৪২১')               // first piece, with the Bangladesh date of the time (the 1987 rule, D377)
            ->assertSee('১০তম লেখা')->assertSee('হাতপাখায় ১০ বছর')->assertSee('মাসের লেখক · অক্টোবর ২০২৬')->assertSee('পাঠকের পছন্দ, জুন ২০২৫')
            ->assertSee('ISSN '.WriterHome::ISSN)->assertSee('যাচাই-পত্র '.$code)->assertSee('data-en="Manorama Chakraborty. “মায়ের উঠোন”', false)
            ->assertSee('হোয়াটসঅ্যাপে পাঠান')->assertSee('ফেসবুকে দিন')->assertSee('/@manorama/', false)
            ->assertDontSee('এই খবরটা শেয়ার করুন')                                // only the writer sees those
            ->getContent();
        $this->assertStringContainsString('<title>মনোরমা চক্রবর্তী (Manorama Chakraborty) — কবিতা', $html);
        $this->assertStringContainsString('"@type":"ProfilePage"', $html);
        $this->assertStringContainsString('"alternateName":"Manorama Chakraborty"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);

        $this->actingAs($user)->get('/author/manorama/')->assertSee('এই খবরটা শেয়ার করুন')->assertSee('ঘর সাজান');

        // page two is only the list
        $this->get('/author/manorama/?page=2')->assertNotFound();   // D347: past the last page is not a page
    }

    public function test_jibonpoth_follows_new_pieces(): void
    {
        [, $author] = $this->writer();
        $this->poem($author);
        $this->get('/author/manorama/')->assertDontSee('১০তম লেখা');
        foreach (range(2, 10) as $i) {
            $this->poem($author, ['title' => 'নতুন '.$i, 'published_at' => '2025-01-0'.min(9, $i).' 06:00:00']);
        }
        $this->get('/author/manorama/')->assertSee('১০তম লেখা');   // the cache was forgotten when the pieces went live
    }

    public function test_a_line_whose_piece_is_no_longer_out_is_not_shown(): void
    {
        [, $author] = $this->writer();
        $p = $this->poem($author);
        $author->forceFill(['home_line' => 'উঠোনে এখনও বিকেলের আলো,', 'home_line_post_id' => $p->id])->save();
        $this->get('/author/manorama/')->assertSee('উঠোনে এখনও বিকেলের আলো,');
        $p->forceFill(['status' => 'archived'])->save();
        $this->get('/author/manorama/')->assertDontSee('উঠোনে এখনও বিকেলের আলো,');
    }

    public function test_the_short_address_sends_readers_to_the_writer_page(): void
    {
        [, $author] = $this->writer();
        $this->poem($author);
        $this->get('/@manorama/')->assertStatus(301)->assertRedirect($author->url());
        $this->get('/@manorama')->assertStatus(301);   // the slash first, as for every public address
        $this->get('/@nobody/')->assertNotFound();
        $this->get('/@%2F%2Fevil.example/')->assertNotFound();
        $desk = Author::create(['slug' => 'desk', 'display_name' => 'হাতপাখা ডেস্ক', 'is_desk' => true, 'published_count' => 5]);
        $this->get('/@desk/')->assertNotFound();
        Author::create(['slug' => 'nothing-yet', 'display_name' => 'নতুন']);
        $this->get('/@nothing-yet/')->assertNotFound();
    }

    public function test_books_and_pieces_elsewhere_wait_for_the_editor_and_links_are_safe(): void
    {
        [$user, $author] = $this->writer();
        $this->poem($author);
        $this->actingAs($user);

        foreach (['javascript:alert(1)', 'http://shop.example/book', 'https://bit.ly/x', 'data:text/html,x'] as $bad) {
            $this->post('/account/books/', ['title' => 'বই', 'links' => [['label' => 'দোকান', 'url' => $bad]]])->assertSessionHasErrors('links');
        }
        $this->post('/account/books/', ['title' => 'বই', 'isbn' => '978-0-306-40615-8'])->assertSessionHasErrors('isbn');
        $this->post('/account/books/', ['title' => '<b>উঠোনের রোদ</b>', 'publisher' => 'নমুনা প্রকাশনী', 'year' => 2024, 'isbn' => '978-0-306-40615-7',
            'links' => [['label' => 'দোকান', 'url' => 'https://shop.example/book']]])->assertRedirect();
        $this->post('/account/elsewhere/', ['title' => 'বিকেলের ট্রেন', 'magazine' => 'একটি পত্রিকা', 'link' => 'https://magazine.example/x'])->assertRedirect();
        $book = AuthorBook::firstOrFail();
        $this->assertSame(['উঠোনের রোদ', 'pending', '9780306406157'], [$book->title, $book->status, $book->isbn]);

        auth()->logout();
        $this->get('/author/manorama/')->assertDontSee('উঠোনের রোদ')->assertDontSee('বিকেলের ট্রেন');

        $book->forceFill(['status' => 'approved'])->saveQuietly();
        AuthorElsewhere::query()->update(['status' => 'approved']);
        WriterHome::forget($author->id);
        $html = $this->get('/author/manorama/')->assertSee('উঠোনের রোদ')->assertSee('বিকেলের ট্রেন')
            ->assertSee('rel="nofollow noopener ugc sponsored"', false)->assertSee('"@type":"Book"', false)->getContent();
        $this->assertStringContainsString('"isbn":"9780306406157"', $html);

        // a change by the writer sends it back to wait; another writer cannot touch it
        $this->actingAs($user)->post('/account/books/'.$book->id.'/', ['title' => 'উঠোনের রোদ (নতুন সংস্করণ)'])->assertRedirect();
        $this->assertSame('pending', $book->fresh()->status);
        [$other] = [User::factory()->create(['role' => Role::Writer, 'email_verified_at' => now()])];
        Author::create(['slug' => 'other', 'display_name' => 'অন্য', 'user_id' => $other->id]);
        $this->actingAs($other)->post('/account/books/'.$book->id.'/delete/')->assertNotFound();
        $this->assertNotNull($book->fresh());
    }

    public function test_the_editor_does_the_light_check(): void
    {
        [, $author] = $this->writer();
        $book = AuthorBook::create(['author_id' => $author->id, 'title' => 'খেয়াঘাট']);
        $editor = User::factory()->create(['role' => Role::Editor]);
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        $this->assertSame(1, WriterExtras::waiting());
        Livewire::test(WriterExtras::class)->assertSee('খেয়াঘাট')->call('decide', 'book', $book->id, 'approved');
        $this->assertSame('approved', $book->fresh()->status);
        $this->assertSame(0, WriterExtras::waiting());

        $this->actingAs(User::factory()->create(['role' => Role::Writer]));
        $this->assertFalse(WriterExtras::canAccess());
    }

    public function test_the_visiting_card_and_the_settings_page(): void
    {
        [$user, $author] = $this->writer();
        $p = $this->poem($author);
        $author->forceFill(['home_line' => 'উঠোনে এখনও বিকেলের আলো,', 'home_line_post_id' => $p->id])->save();
        $card = $this->get('/lekhok-porichiti/manorama/card/')->assertOk()->assertSee('ডাকটিকিট · হাতপাখা')->assertSee('<svg', false)
            ->assertSee('উঠোনে এখনও বিকেলের আলো,')->assertSee('/@manorama/');
        $this->assertStringContainsString('noindex', $card->getContent());
        $this->get('/lekhok-porichiti/nobody/card/')->assertNotFound();

        $this->actingAs($user)->get('/account/profile/')->assertOk()->assertSee('লেখকের ঘর সাজান')->assertSee('id="boi"', false)
            ->assertSee('ভাঙা জানলা দিয়েও রোদ আসে, মা বলত।')->assertSee('data-ghor-draw', false);
    }

    public function test_text_boxes_have_limits_writers_can_see(): void
    {
        [$user, $author] = $this->writer();
        $p = $this->poem($author);
        $this->actingAs($user);
        $ok = ['name_bn' => 'মনোরমা চক্রবর্তী', 'name' => 'Manorama'];

        // নিজের কথা: 500 letters; more is refused with a plain message
        $this->post('/account/profile/', $ok + ['bio' => str_repeat('ক', 501)])->assertSessionHasErrors('bio');
        $this->post('/account/profile/', $ok + ['bio' => str_repeat('ক', 500)])->assertSessionHasNoErrors();
        // a longer bio saved before the limit (imported, or by the desk) is kept when the writer saves other things
        $long = str_repeat('পুরোনো পরিচয়। ', 60);
        $author->forceFill(['bio' => trim($long)])->save();
        $this->post('/account/profile/', $ok + ['bio' => $long])->assertSessionHasNoErrors();
        $this->assertSame(trim($long), $author->fresh()->bio);
        $this->get('/author/manorama/')->assertSee('আরও পড়ুন');
        $this->get('/account/profile/')->assertSee('maxlength="500"', false)->assertSee('৫০০ অক্ষরের মধ্যে');

        // the line on top: at most 200 letters, typed or tapped
        $this->post('/account/home/', ['home_line_post_id' => $p->id, 'home_line' => '__own', 'home_line_own' => str_repeat('ক', 201)])->assertSessionHasErrors('home_line_own');
        $this->assertTrue(collect(WriterHome::lines($p))->every(fn ($l) => mb_strlen($l) <= WriterHome::LINE_MAX));
    }

    public function test_each_writer_page_takes_its_look_from_their_writing_and_years(): void
    {
        // D340: the line is set by what the writer writes most; the marks are only what is true
        $this->assertSame(['verse', 'story', 'story', 'essay', 'essay', 'verse'], array_map(WriterHome::lineStyle(...), ['poetry', 'short-stories', 'anugolpo', 'literature', 'travel', null]));
        $this->assertSame([], WriterHome::marks(null, null));
        $this->assertSame([], WriterHome::marks('2026-06-01 08:00:00', null), 'A writer of five months gets no "০ বছর"');
        $this->assertSame(['হাতপাখায় ১৪ বছর', 'শুরুর দিনের লেখক'], WriterHome::marks('2012-08-15 08:00:00', null));
        $this->assertSame(['হাতপাখায় ১২ বছর', 'প্রথম লেখা ১৪২১ সনে'], WriterHome::marks('2014-11-02 06:00:00', 'bd'));

        [, $author] = $this->writer();
        $p = $this->poem($author);
        $author->forceFill(['home_line' => 'উঠোনে এখনও বিকেলের আলো,', 'home_line_post_id' => $p->id, 'bangla_date' => 'bd'])->save();
        $this->get('/author/manorama/')->assertOk()->assertSee('ghor-line-verse', false)->assertSee('হাতপাখায় ১২ বছর')->assertSee('প্রথম লেখা ১৪২১ সনে')
            ->assertDontSee('শুরুর দিনের লেখক');

        $story = \App\Models\Section::create(['slug' => 'short-stories', 'name_bn' => 'গল্প', 'format' => 'prose']);
        foreach (['এক', 'দুই'] as $i => $t) {
            $this->makePost(['title' => 'গল্প '.$t, 'slug' => 'golpo-'.$i, 'section_id' => $story->id, 'body_html' => '<p>সেদিন রাতে ট্রেনটা আর থামেনি।</p>', 'published_at' => '2020-01-0'.($i + 1).' 06:00:00'], $author);
        }
        \Illuminate\Support\Facades\Cache::flush();
        $this->get('/author/manorama/')->assertOk()->assertSee('ghor-line-story', false)->assertDontSee('ghor-line-verse', false);
    }

    public function test_a_scheduled_first_piece_counts_once_it_is_live(): void
    {
        // D344: the short address of a writer whose only piece was scheduled said "not found" once it was live
        [, $author] = $this->writer();
        $p = $this->makePost(['title' => 'জলোচ্ছ্বাসের আগে ও পরে', 'status' => 'scheduled', 'published_at' => now()->addHours(2)], $author);
        $author->refreshCount();
        $this->assertSame(0, $author->fresh()->published_count);
        $this->get('/@manorama/')->assertNotFound();

        Carbon::setTestNow(now()->addHours(2)->addMinutes(10));   // the time comes; nothing saves the piece
        $this->get('/@manorama/')->assertStatus(301)->assertHeader('Location', \App\Support\Url::to('/author/manorama'));
        $this->get('/lekhok-porichiti/manorama/card/')->assertOk();
        $this->assertSame(0, $author->fresh()->published_count);
        $this->assertSame(1, \App\Models\Author::recountJustLive());
        $this->assertSame(1, $author->fresh()->published_count);
    }

    public function test_the_studio_draws_a_link_preview_for_every_writer(): void
    {
        [, $author] = $this->writer();
        $p = $this->poem($author);
        // D429: a writer with no chosen line gets a card too: the name and what they write, no made-up quote
        $plain = array_values(array_filter(Studio::pending(), fn ($j) => $j['id'] === 'a'.$author->id));
        $this->assertSame('', $plain[0]['slides'][0]['quote']);
        $this->assertSame('হাতপাখার লেখক', $plain[0]['slides'][0]['label']);
        $this->assertStringContainsString('১টি লেখা', $plain[0]['slides'][0]['sub']);
        $this->get('/author/manorama/')->assertSee('images/og/card-default.jpg', false);   // until it is drawn
        $author->forceFill(['home_line' => 'উঠোনে এখনও বিকেলের আলো,', 'home_line_post_id' => $p->id])->save();
        $jobs = array_values(array_filter(Studio::pending(), fn ($j) => $j['id'] === 'a'.$author->id));
        $this->assertSame('og', $jobs[0]['format']);
        $this->assertSame('উঠোনে এখনও বিকেলের আলো,', $jobs[0]['slides'][0]['quote']);

        $dir = storage_path(Studio::INBOX.'/a'.$author->id);
        @mkdir($dir, 0775, true);
        $img = imagecreatetruecolor(1200, 630);
        imagejpeg($img, $dir.'/1.jpg');
        $this->assertSame(1, Studio::take());
        $path = $author->fresh()->home_og_path;
        $this->assertNotNull($path);
        $this->assertFileExists(public_path(ltrim($path, '/')));
        $this->assertSame([], array_filter(Studio::pending(), fn ($j) => $j['id'] === 'a'.$author->id), 'drawn once');
        $this->get('/author/manorama/')->assertSee($path, false);   // the link preview
        @unlink(public_path(ltrim($path, '/')));
    }

    public function test_writers_with_a_photo_are_drawn_before_those_without_a_card(): void
    {
        Carbon::setTestNow('2026-12-14 12:00:00');
        [, $old] = $this->writer();
        $this->poem($old);
        $old->forceFill(['avatar_path' => '/media/authors/2026/12/a.jpg', 'home_og_path' => '/media/cards/2026/12/old.jpg', 'home_og_for' => 'stale'])->save();
        for ($i = 1; $i <= 3; $i++) {
            $a = Author::create(['slug' => 'lekhok-'.$i, 'display_name' => 'Writer '.$i, 'display_name_bn' => 'লেখক '.$i]);
            $this->poem($a, ['title' => 'লেখা '.$i, 'slug' => 'lekha-'.$i]);
            $a->forceFill(['updated_at' => now()->addMinutes($i)])->saveQuietly();
        }
        $ids = array_column(array_filter(Studio::pending(), fn ($j) => str_starts_with((string) $j['id'], 'a')), 'id');
        $this->assertSame('a'.$old->id, $ids[0], 'the writer with a photo and an old card first');
        $this->assertCount(4, $ids);

        $old->forceFill(['home_og_for' => Studio::writerHash($old)])->saveQuietly();
        $this->assertNotContains('a'.$old->id, array_column(Studio::pending(), 'id'), 'a card that is up to date is not drawn again');
    }
}
