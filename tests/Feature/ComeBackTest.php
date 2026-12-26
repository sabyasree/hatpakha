<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\HandoverPage;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Section;
use App\Models\Serial;
use App\Models\User;
use App\Notifications\NewEpisode;
use App\Notifications\TemplateMail;
use App\Support\ComeBack;
use App\Support\FollowNotifier;
use App\Support\Handover;
use App\Support\HealthReport;
use App\Support\Invites;
use App\Support\MyYear;
use App\Support\SerialMail;
use App\Support\Thanks;
use App\Support\Visits;
use App\Support\WallOfHonour;
use App\Support\WriterPromise;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Part D of the redesign (owner: "make writers and readers feel special… returning user ratio is less… do whatever is
 * required"): the end of a piece, "since your last visit", the promise to writers, the wall of honour, my year and my
 * week, the one-tap thanks, invite credit, the desk's count of returning readers, and the four notes that go by
 * themselves only after the owner switches them on. The clock is fixed: Friday 25 December 2026, 10:00 in India.
 */
class ComeBackTest extends TestCase
{
    use RefreshDatabase;

    private User $writer;

    private Author $author;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00', 'Asia/Kolkata'));
        config(['mail.off_live' => 'allow', 'mail.default' => 'smtp']);
        $this->writer = User::factory()->create(['name' => 'Meghla', 'email' => 'meghla@example.com', 'email_verified_at' => '2026-11-01 10:00:00', 'created_at' => '2026-11-01 10:00:00']);
        $this->author = Author::create(['slug' => 'meghla', 'display_name' => 'Meghla', 'display_name_bn' => 'মেঘলা দাস', 'user_id' => $this->writer->id]);
        $this->post = $this->makePost(['slug' => 'brishtir-din', 'title' => 'বৃষ্টির দিন', 'published_at' => '2026-12-20 03:00:00'], $this->author);
    }

    private function reader(array $attrs = []): User
    {
        return User::factory()->create($attrs + ['email_verified_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00']);
    }

    // ---- 1 · where a piece ends ----

    public function test_an_episode_ends_with_the_next_episode_and_one_box(): void
    {
        $serial = Serial::create(['title' => 'লাল কাচ', 'slug' => 'lal-kach', 'status' => 'active', 'day' => 6]);
        $one = $this->makePost(['slug' => 'lal-1', 'title' => 'ভাঙা জানালা', 'serial_id' => $serial->id, 'episode_no' => 1, 'published_at' => '2026-12-18 03:00:00']);
        $two = $this->makePost(['slug' => 'lal-2', 'title' => 'দ্বিতীয় রাত', 'serial_id' => $serial->id, 'episode_no' => 2, 'published_at' => '2026-12-19 03:00:00']);
        $this->makePost(['slug' => 'ajker', 'title' => 'আজ সকালের কবিতা', 'published_at' => '2026-12-25 03:00:00']);
        cache()->flush();

        $html = $this->get($one->url())->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote($two->url(), '/').'" data-piece-next="episode"/', $html);
        $this->assertStringContainsString('পরের পর্ব', $html);
        $this->assertSame(1, substr_count($html, 'data-piece-end'), 'one box, not three');
        $this->assertSame(0, substr_count($html, '<aside class="xl xl-more'), 'the separate cross-link boxes are gone');
        preg_match('/<aside class="xl xl-piece.*?<\/aside>/s', $html, $box);
        $this->assertStringContainsString('আজ হাতপাখায়', $box[0]);
        $this->assertStringContainsString('আজ সকালের কবিতা', $box[0], 'today\'s piece');
        $this->assertStringContainsString('print:hidden', $box[0]);

        // the last episode out has no "next" row, and a guest gets no "where you stopped"
        $last = $this->get($two->url())->assertOk()->getContent();
        $this->assertStringNotContainsString('data-piece-next', $last);
    }

    public function test_a_signed_in_reader_is_offered_the_piece_they_left_unfinished(): void
    {
        $other = $this->makePost(['slug' => 'adha-pora', 'title' => 'আধখানা পড়া গল্প']);
        $reader = $this->reader();
        DB::table('reading_history')->insert(['user_id' => $reader->id, 'post_id' => $other->id, 'progress' => 40, 'read_at' => now()->subDay()]);

        $html = $this->actingAs($reader)->get($this->post->url())->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote($other->url(), '/').'" data-piece-next="continue"/', $html);
        $this->assertStringContainsString('যেখানে থেমেছিলেন', $html);
        $this->assertStringContainsString('৪০% পড়া হয়েছে', $html);

        // never the piece being read, and nothing for a reader who switched their history off
        $this->assertStringNotContainsString('data-piece-next', $this->get($other->url())->assertOk()->getContent());
        $reader->forceFill(['reading_history' => false])->save();
        $this->assertStringNotContainsString('data-piece-next', $this->get($this->post->url())->assertOk()->getContent());
    }

    public function test_the_childrens_line_is_one_line_on_a_piece_a_kids_piece_and_a_kids_writers_page(): void
    {
        $kidsSection = Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের হাতপাখা', 'format' => 'poem', 'is_active' => true]);
        $kids = $this->makePost(['slug' => 'chhora', 'title' => 'ছড়া', 'section_id' => $kidsSection->id], $this->author);
        cache()->flush();
        $hub = url('/category/'.Section::KIDS).'/';

        $html = $this->get($this->post->url())->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-kids-line'));
        $this->assertStringContainsString('বাড়িতে ছোটরা আছে?', $html);
        $this->assertStringContainsString('ছড়া, বাংলা শেখা আর ছাপার পাতা: ছোটদের হাতপাখা', $html);
        preg_match('/<aside class="xl xl-piece.*?<\/aside>/s', $html, $box);
        $this->assertSame(1, substr_count($box[0], 'href="'.$hub.'"'), 'the children\'s door is linked once in the box');

        $kidsHtml = $this->get($kids->url())->assertOk()->getContent();
        $this->assertStringContainsString('ছোটদের জন্য আরও:', $kidsHtml);
        $this->assertStringNotContainsString('data-piece-end', $kidsHtml, 'a children\'s piece stays short (D101): a line, no box');
        $this->assertStringNotContainsString('data-thanks', $kidsHtml);

        $this->assertStringContainsString('ছোটদের জন্য আরও:', $this->get($this->author->url())->assertOk()->getContent());
        $this->get($hub)->assertOk();
    }

    // ---- 2 · since your last visit ----

    public function test_visits_are_noted_for_signed_in_readers_only_and_a_new_visit_starts_after_three_hours(): void
    {
        $this->get('/aaj/')->assertOk();
        $this->assertSame(0, DB::table('visit_days')->count(), 'a guest leaves nothing');

        $reader = $this->reader();
        $this->actingAs($reader)->get('/aaj/')->assertOk();
        $this->assertSame(1, DB::table('visit_days')->where(['user_id' => $reader->id, 'day' => '2026-12-25'])->count());
        $this->assertNull($reader->fresh()->seen_before_at, 'a first visit has no visit before it');

        Carbon::setTestNow(now()->addMinutes(30));
        $this->get('/aaj/')->assertOk();
        $this->assertNull($reader->fresh()->seen_before_at, 'the same visit goes on');

        Carbon::setTestNow(now()->addHours(5));
        $this->get('/aaj/')->assertOk();
        $this->assertSame('2026-12-25 10:30', $reader->fresh()->seen_before_at->timezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertSame(1, DB::table('visit_days')->where('user_id', $reader->id)->count(), 'one row a day');
    }

    public function test_the_strip_shows_what_is_new_since_the_last_visit_on_aaj_and_the_library_never_on_the_home_page(): void
    {
        $reader = $this->reader(['seen_at' => '2026-12-22 04:30:00', 'seen_before_at' => '2026-12-21 04:30:00']);
        DB::table('follows')->insert(['user_id' => $reader->id, 'author_id' => $this->author->id, 'created_at' => '2026-12-10 00:00:00']);
        $old = $this->makePost(['slug' => 'purono', 'title' => 'আগের সপ্তাহের লেখা', 'published_at' => '2026-12-15 03:00:00'], $this->author);
        $new = $this->makePost(['slug' => 'notun', 'title' => 'নতুন সকালের গান', 'published_at' => '2026-12-24 03:00:00'], $this->author);
        $mine = Comment::create(['post_id' => $this->post->id, 'user_id' => $reader->id, 'author_name' => 'পাঠক', 'body' => 'ভালো লাগল', 'status' => 'approved']);
        Comment::create(['post_id' => $this->post->id, 'user_id' => $this->writer->id, 'author_name' => 'মেঘলা দাস', 'body' => 'ধন্যবাদ', 'status' => 'approved', 'parent_id' => $mine->id]);

        foreach (['/aaj/', '/account/reading/'] as $path) {
            $html = $this->actingAs($reader)->get($path)->assertOk()->getContent();
            preg_match('/<section[^>]*data-since-last.*?<\/section>/s', $html, $strip);
            $this->assertNotEmpty($strip, $path);
            $this->assertStringContainsString('আপনি শেষ আসার পর', $strip[0]);
            $this->assertStringContainsString('শেষ এসেছিলেন ৩ দিন আগে', $strip[0], 'the visit before this one ended on the 22nd');
            $this->assertStringContainsString('নতুন সকালের গান', $strip[0]);
            $this->assertStringNotContainsString('আগের সপ্তাহের লেখা', $strip[0], 'out before the last visit');
            $this->assertStringContainsString('আপনার মতামতে উত্তর', $strip[0]);
        }
        $this->assertStringNotContainsString('data-since-last', $this->get('/')->assertOk()->getContent(), 'D288: the home page is the same for everyone');

        // nothing new: no strip; a guest: no strip
        $quiet = $this->reader(['seen_at' => '2026-12-22 04:30:00', 'seen_before_at' => '2026-12-21 04:30:00']);
        $this->assertStringNotContainsString('data-since-last', $this->actingAs($quiet)->get('/aaj/')->assertOk()->getContent());
        auth()->logout();
        $this->assertStringNotContainsString('data-since-last', $this->get('/aaj/')->assertOk()->getContent());
    }

    // ---- 3 · the promise to writers ----

    public function test_the_promise_page_states_what_is_true_and_is_linked_from_the_rules_and_the_write_door(): void
    {
        $html = $this->get('/protisruti/')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/protisruti').'/"', $html);
        $this->assertStringContainsString('index, follow', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        foreach (['উত্তর পাবেন', 'কারণ জানাই', 'লেখা আপনারই থাকে', 'কোনো খরচ নেই', 'আপনার শব্দ বদলাই না', 'আবার পাঠাতে পারেন', 'প্রকাশের দিন খবর পাবেন'] as $head) {
            $this->assertStringContainsString($head, $html);
        }
        $this->assertStringContainsString(\App\Support\Review::REPLY_TEXT, $html, 'the same reply time as everywhere else');
        $this->assertStringNotContainsString('data-reply-time', $html, 'no average is shown without five decisions to count');
        $this->assertStringContainsString('FAQPage', $html);
        $this->assertStringContainsString(url('/protisruti').'/', $this->get('/sitemap-pages.xml')->assertOk()->getContent());
        $this->get('/protisruti')->assertRedirect();   // trailing slash

        // with real decisions the computed figure appears
        foreach (range(1, 5) as $i) {
            $p = $this->makePost(['slug' => 'd'.$i, 'status' => 'published']);
            $p->forceFill(['submitted_by' => $this->writer->id, 'submitted_at' => now()->subDays(20), 'reviewed_at' => now()->subDays(8)])->saveQuietly();
        }
        \App\Support\WriterJourney::forget();
        $this->assertStringContainsString('লেখকেরা গড়ে ১২ দিনে উত্তর পেয়েছেন', $this->get('/protisruti/')->assertOk()->getContent());

        // linked from the লিখুন door (header panel) on every page
        $this->assertStringContainsString('href="'.WriterPromise::url().'"', $this->get($this->post->url())->getContent());
        $this->assertSame('protisruti-2', $this->makePost(['slug' => 'protisruti'])->slug, 'the address cannot be taken by a piece');
    }

    // ---- 4 · the wall of honour ----

    public function test_the_wall_lists_real_milestones_by_name_without_counts_or_ranks(): void
    {
        $this->post->forceFill(['published_at' => '2026-10-01 03:00:00'])->saveQuietly();   // nobody has a mark yet
        cache()->flush();
        $this->assertStringContainsString('এখনও কোনো নাম ওঠেনি', $html = $this->get('/lekhok/somman/')->assertOk()->getContent());
        $this->assertStringContainsString('noindex', $html, 'an empty wall is not for search');
        $this->assertStringNotContainsString('/lekhok/somman/', $this->get('/sitemap-pages.xml')->getContent());

        $this->post->forceFill(['published_at' => '2026-12-20 03:00:00'])->saveQuietly();
        $many = Author::create(['slug' => 'onek', 'display_name' => 'Onek', 'display_name_bn' => 'অনেক লেখা']);
        foreach (range(1, 26) as $i) {
            $this->makePost(['slug' => 'o'.$i, 'published_at' => '2026-10-01 03:00:00'], $many);
        }
        $ten = Author::create(['slug' => 'dosh', 'display_name' => 'Dosh', 'display_name_bn' => 'আদ্যা দশ']);
        foreach (range(1, 10) as $i) {
            $this->makePost(['slug' => 't'.$i, 'published_at' => '2026-10-01 03:00:00'], $ten);
        }
        $oldHand = Author::create(['slug' => 'puro', 'display_name' => 'Puro', 'display_name_bn' => 'পুরনো বন্ধু']);
        $this->makePost(['slug' => 'p2014', 'published_at' => '2014-05-01 03:00:00'], $oldHand);
        $this->makePost(['slug' => 'p2026', 'published_at' => '2026-06-01 03:00:00'], $oldHand);
        $gone = Author::create(['slug' => 'gone', 'display_name' => 'Gone', 'display_name_bn' => 'চলে যাওয়া']);
        $this->makePost(['slug' => 'g2013', 'published_at' => '2013-05-01 03:00:00'], $gone);
        $hiddenUser = $this->reader(['board_hidden' => true]);
        $hidden = Author::create(['slug' => 'lukono', 'display_name' => 'Lukono', 'display_name_bn' => 'লুকোনো নাম', 'user_id' => $hiddenUser->id]);
        foreach (range(1, 10) as $i) {
            $this->makePost(['slug' => 'h'.$i, 'published_at' => '2026-10-01 03:00:00'], $hidden);
        }
        $desk = Author::create(['slug' => 'desk', 'display_name' => 'Desk', 'display_name_bn' => 'হাতপাখা ডেস্ক', 'is_desk' => true]);
        foreach (range(1, 12) as $i) {
            $this->makePost(['slug' => 'k'.$i, 'published_at' => '2026-10-01 03:00:00'], $desk);
        }
        cache()->flush();

        $groups = collect(WallOfHonour::groups())->keyBy('key');
        $names = fn (string $k) => array_column($groups[$k]['writers'] ?? [], 'name');
        $this->assertSame(['অনেক লেখা'], $names('pieces_25'));
        $this->assertSame(['আদ্যা দশ'], $names('pieces_10'), 'each writer once, at their highest mark; the hidden and the desk are left out');
        $this->assertSame(['পুরনো বন্ধু'], $names('years_10'), 'ten years and still writing; one who stopped in 2013 is not listed');
        $this->assertSame(['মেঘলা দাস'], $names('new'), 'a first piece five days ago');

        $html = $this->get('/lekhok/somman/')->assertOk()->getContent();
        $this->assertStringContainsString('index, follow', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/lekhok/somman').'/"', $html);
        foreach (['অনেক লেখা', 'আদ্যা দশ', 'পুরনো বন্ধু', 'মেঘলা দাস'] as $n) {
            $this->assertStringContainsString($n, $html);
        }
        $this->assertStringNotContainsString('লুকোনো নাম', $html);
        $this->assertStringNotContainsString('হাতপাখা ডেস্ক</span>', $html);
        $this->assertStringNotContainsString('২৬টি', $html, 'no count beside a name');
        $this->assertStringContainsString('/lekhok/somman/', $this->get('/sitemap-pages.xml')->getContent());
        $this->assertStringContainsString('data-wall-link', $this->get('/lekhok/')->assertOk()->getContent());
    }

    // ---- 5, 6 · my year and my week ----

    public function test_my_year_is_private_counted_and_kind_to_a_quiet_year(): void
    {
        $this->get('/account/bochhor/')->assertRedirect();   // guests are sent to sign in
        $quiet = $this->reader();
        $html = $this->actingAs($quiet)->get('/account/bochhor/')->assertOk()->getContent();
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringContainsString('এ বছরের খাতা এখনও প্রায় সাদা', $html);
        $this->assertStringContainsString('আপনি হাতপাখায় আছেন', $html);
        $this->assertStringContainsString('data-my-card', $html, 'a card even in a quiet year');
        $this->assertStringNotContainsString('০টি', $html, 'never a row of zeros');

        // a writer and reader with a real year
        DB::table('post_views')->insert([['post_id' => $this->post->id, 'day' => '2026-12-21', 'views' => 40, 'search' => 0, 'social' => 0, 'internal' => 0],
            ['post_id' => $this->post->id, 'day' => '2025-12-21', 'views' => 900, 'search' => 0, 'social' => 0, 'internal' => 0]]);
        DB::table('follows')->insert(['user_id' => $quiet->id, 'author_id' => $this->author->id, 'created_at' => '2026-12-10 00:00:00']);
        $other = $this->makePost(['slug' => 'onyo', 'title' => 'অন্যের লেখা']);
        DB::table('reading_history')->insert(['user_id' => $this->writer->id, 'post_id' => $other->id, 'progress' => 100, 'read_at' => '2026-12-12 05:00:00']);
        foreach (['2026-12-10', '2026-12-11', '2026-12-12'] as $d) {
            DB::table('reading_days')->insert(['user_id' => $this->writer->id, 'day' => $d]);
        }
        $y = MyYear::year($this->writer, 2026);
        $this->assertContains(['লেখা প্রকাশিত হয়েছে', '১টি'], $y['writer']);
        $this->assertContains(['আপনার লেখা পড়া হয়েছে', '৪০ বার'], $y['writer'], 'only this year\'s reads');
        $this->assertContains(['নতুন অনুসরণকারী', '১ জন'], $y['writer']);
        $this->assertContains(['শেষ পর্যন্ত পড়েছেন', '১টি'], $y['reader']);
        $this->assertContains(['সবচেয়ে লম্বা টানা পড়া', 'টানা ৩ দিন'], $y['reader']);
        $this->assertSame('বৃষ্টির দিন', $y['best']->title);
        $page = $this->actingAs($this->writer)->get('/account/bochhor/')->assertOk()->getContent();
        $this->assertStringContainsString('আমার ২০২৬ হাতপাখায়', $page);
        $this->assertStringContainsString('৪০ বার', $page);
        $this->assertStringContainsString('hp-my-card.js', $page);
        $this->assertStringContainsString(Invites::url($this->writer), html_entity_decode($page), 'the share words carry the person\'s own invite link');
    }

    public function test_my_week_is_a_card_with_this_weeks_counts(): void
    {
        $reader = $this->reader();
        $html = $this->actingAs($reader)->get('/account/soptaho/')->assertOk()->getContent();
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringContainsString('এ সপ্তাহটা চুপচাপ গেছে', $html);
        $this->assertStringContainsString('data-my-card', $html);

        DB::table('reading_history')->insert(['user_id' => $reader->id, 'post_id' => $this->post->id, 'progress' => 100, 'read_at' => now()->subDays(2)]);
        DB::table('reading_days')->insert([['user_id' => $reader->id, 'day' => '2026-12-24'], ['user_id' => $reader->id, 'day' => '2026-12-25']]);
        $w = MyYear::week($reader);
        $this->assertContains(['লেখা পড়েছি', '১টি'], $w['facts']);
        $this->assertContains(['টানা পড়ছি', '২ দিন'], $w['facts']);
        $this->assertStringContainsString('লেখা পড়েছি: ১টি', $this->get('/account/soptaho/')->assertOk()->getContent());
        $this->assertStringContainsString('/account/soptaho/', $this->get('/account/profile/')->assertOk()->getContent(), 'the invite box leads to the card');
    }

    // ---- 7 · one-tap thanks ----

    public function test_a_reader_thanks_the_writer_with_one_of_four_fixed_choices(): void
    {
        $html = $this->get($this->post->url())->assertOk()->getContent();
        preg_match('/<section id="thanks".*?<\/section>/s', $html, $row);
        $this->assertSame(4, substr_count($row[0], '<form method="POST"'));
        $this->assertSame(4, substr_count($row[0], 'name="_token"'), 'every form carries the token');
        $this->assertStringNotContainsString('<textarea', $row[0]);
        $this->assertStringNotContainsString('type="text"', $row[0], 'no free text');

        $reader = $this->reader();
        $this->actingAs($reader)->post('/dhonyobad/'.$this->post->id, ['kind' => 'more'])->assertRedirect($this->post->url().'#thanks');
        $this->assertSame('more', Thanks::mine($reader, $this->post));
        $this->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'thanks'])->assertOk()->assertJson(['on' => true, 'kind' => 'thanks']);
        $this->assertSame(1, DB::table('post_thanks')->count(), 'one a reader a piece: the second tap changes it');
        $this->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'thanks'])->assertOk()->assertJson(['on' => false]);
        $this->assertSame(0, DB::table('post_thanks')->count(), 'the same tap again takes it back');
        $this->postJson('/dhonyobad/'.$this->post->id, ['kind' => '<b>anything</b>'])->assertOk()->assertJson(['on' => false]);
        $this->assertSame(0, DB::table('post_thanks')->count(), 'only the four fixed kinds are kept');
        $this->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'again'])->assertOk();

        // the writer cannot thank themselves and does not see the row; they see the count on their home, never who
        $this->actingAs($this->writer)->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'thanks'])->assertForbidden();
        $this->assertStringNotContainsString('id="thanks"', $this->get($this->post->url())->getContent());
        foreach (['/account/', '/account/stats/'] as $path) {
            $home = $this->get($path)->assertOk()->getContent();
            preg_match('/<div[^>]*data-thanks-got.*?<\/div>/s', $home, $got);
            $this->assertStringContainsString('১ জন আবার পড়বেন বলেছেন', $got[0], $path);
            $this->assertStringNotContainsString($reader->name, $got[0]);
        }
    }

    public function test_guests_thank_once_a_phone_with_a_cap_and_never_without_the_form_token(): void
    {
        $r = $this->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'thanks'])->assertOk()->assertJson(['on' => true, 'guest' => true]);
        $cookie = $r->getCookie('hp_dev');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $cookie->getValue());
        $row = DB::table('post_thanks')->first();
        $this->assertNull($row->user_id);
        $this->assertNotSame($cookie->getValue(), $row->device, 'only a hash of the phone\'s id is kept');
        $this->withCredentials()->withCookie('hp_dev', $cookie->getValue())->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'share'])->assertOk();
        $this->assertSame(1, DB::table('post_thanks')->count());

        // a network gives at most GUEST_PER_NET a piece a day
        $net = hash('sha256', 'hp-net|127.0.0.1|2026-12-25');
        foreach (range(1, Thanks::GUEST_PER_NET) as $i) {
            DB::table('post_thanks')->insert(['post_id' => $this->post->id, 'device' => hash('sha256', 'x'.$i), 'net' => $net, 'kind' => 'thanks', 'created_at' => now()]);
        }
        $this->withCredentials()->withCookie('hp_dev', str_repeat('ab', 16))->postJson('/dhonyobad/'.$this->post->id, ['kind' => 'thanks'])->assertStatus(429);

        // not for a piece with no writer to see it, not for an unpublished piece
        $this->postJson('/dhonyobad/'.$this->makePost(['slug' => 'no-account'])->id, ['kind' => 'thanks'])->assertNotFound();
        $this->postJson('/dhonyobad/'.$this->makePost(['slug' => 'draft', 'status' => 'draft'], $this->author)->id, ['kind' => 'thanks'])->assertNotFound();

        // the route sits behind the form token and a throttle
        $route = app('router')->getRoutes()->getByName('thanks');
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertNotEmpty(array_filter($route->gatherMiddleware(), fn ($m) => is_string($m) && str_starts_with($m, 'throttle:')));
        $this->assertNotContains('dhonyobad/*', (array) (new \ReflectionClass(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class))->getStaticPropertyValue('neverVerify', []));
    }

    // ---- 8 · invite credit ----

    public function test_a_reader_who_joins_after_a_writers_share_link_counts_for_that_writer(): void
    {
        $this->writer->refresh();
        Invites::code($this->writer);
        $r = $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) Chrome/130 Mobile')->get('/l/'.$this->post->id.'/w/')->assertRedirect();
        $this->assertSame(Invites::code($this->writer), $r->getCookie(Invites::COOKIE)->getValue());
        $new = $this->reader();
        Invites::claim($new, request()->duplicate(cookies: [Invites::COOKIE => Invites::code($this->writer)]));
        $this->assertSame($this->writer->id, $new->fresh()->invited_by);
        $this->assertSame(1, Invites::joined($this->writer));

        $home = $this->actingAs($this->writer)->get('/account/')->assertOk()->getContent();
        preg_match('/<p[^>]*data-invite-credit.*?<\/p>/s', $home, $credit);
        $this->assertStringContainsString('১', $credit[0]);
        $this->assertStringContainsString('সদস্য হয়েছেন', $credit[0]);
        $this->assertStringNotContainsString($new->name, $home, 'how many, never who');

        // an invite cookie already there is never replaced, and a signed-in reader gets none
        $other = $this->reader();
        $kept = $this->actingAs($other)->get('/l/'.$this->post->id.'/w/')->assertRedirect();
        $this->assertNull($kept->getCookie(Invites::COOKIE));
    }

    // ---- 9 · the desk's count ----

    public function test_the_health_report_counts_readers_who_come_back(): void
    {
        // twelve members joined 18 days ago; four came again in their second week (the fourth is the steady reader below)
        $ids = [];
        foreach (range(1, 12) as $i) {
            $ids[] = $this->reader(['created_at' => '2026-12-07 06:00:00'])->id;
        }
        DB::table('visit_days')->insert(['user_id' => $ids[0], 'day' => '2026-12-15']);          // day 9
        DB::table('reading_days')->insert(['user_id' => $ids[1], 'day' => '2026-12-20']);        // day 14
        DB::table('game_scores')->insert(['user_id' => $ids[2], 'game' => 'word', 'day' => '2026-12-14', 'points' => 10, 'seconds' => 60, 'created_at' => now()]);   // day 8
        DB::table('visit_days')->insert(['user_id' => $ids[3], 'day' => '2026-12-08']);          // day 2: not a return in week two
        DB::table('visit_days')->insert(['user_id' => $ids[4], 'day' => '2026-12-22']);          // day 16: after week two
        // three joined 31 days ago: too few for a percentage
        $few = [$this->reader(['created_at' => '2026-11-24 06:00:00'])->id, $this->reader(['created_at' => '2026-11-24 06:00:00'])->id, $this->reader(['created_at' => '2026-11-24 06:00:00'])->id];
        DB::table('visit_days')->insert(['user_id' => $few[0], 'day' => '2026-12-16']);          // day 23
        // reading runs alive today
        foreach (['2026-12-24', '2026-12-25'] as $d) {
            DB::table('reading_days')->insert(['user_id' => $ids[5], 'day' => $d]);
        }
        foreach (range(0, 7) as $ago) {
            DB::table('reading_days')->insert(['user_id' => $ids[6], 'day' => now('Asia/Kolkata')->subDays($ago + 1)->toDateString()]);
        }
        DB::table('reading_days')->insert(['user_id' => $ids[7], 'day' => '2026-12-22']);        // a run that ended

        $r = HealthReport::build('week', 0)['returning'];
        $this->assertSame(['joined' => 12, 'back' => 4, 'pct' => 33], $r['week2']);
        $this->assertSame(['joined' => 3, 'back' => 1, 'pct' => null], $r['week4']);
        $this->assertSame(2, $r['run2']);
        $this->assertSame(1, $r['run7']);

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        Livewire::test(\App\Filament\Pages\HealthReport::class)->assertOk()->assertSee('পাঠক কি ফিরে আসছেন?')->assertSee('৪ / ১২')->assertSee('৩৩%')->assertSee('দশ জনের কম, তাই শতাংশ নয়');
    }

    // ---- 10–13 · the notes behind the owner's switches ----

    public function test_every_note_is_off_until_the_owner_switches_it_on_and_no_old_switch_changed(): void
    {
        foreach (array_keys(Handover::NOTES) as $note) {
            $this->assertFalse(Handover::sends($note), $note.' is off by default');
        }
        foreach (array_keys(Handover::JOBS) as $job) {
            $this->assertTrue(Handover::on($job), $job.': the existing jobs keep their default');
        }
        $this->assertSame(['reads', 'welcome', 'guest_follow', 'followers', 'arcade_daily', 'arcade_weekly'], array_keys(Handover::NOTES));

        // nothing is even started while the switches are off
        $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_starts_with((string) $e->description, 'come-back notes'));
        $this->assertCount(2, $events);
        $events->each(fn ($e) => $this->assertFalse($e->filtersPass(app()), $e->description));

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        Livewire::test(HandoverPage::class)->assertOk()->assertSee('পাঠক ও লেখককে নিজে থেকে যাওয়া খবর')->assertSee('নতুন সদস্যকে স্বাগত চিঠি')
            ->call('toggleNote', 'welcome');
        $this->assertTrue(Handover::sends('welcome'));
        $this->assertNotNull(Handover::noteSince('welcome'));
        $this->assertFalse(Handover::sends('reads'), 'each switch is its own');
        $this->assertTrue($events->first(fn ($e) => str_contains($e->description, 'reads, welcome'))->filtersPass(app()));
        Livewire::test(HandoverPage::class)->call('toggleNote', 'welcome');
        $this->assertFalse(Handover::sends('welcome'));

        // an editor cannot reach the switches
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(HandoverPage::canAccess());
    }

    public function test_reading_milestones_tell_the_writer_once_and_never_the_backlog(): void
    {
        Notification::fake();
        $old = $this->makePost(['slug' => 'purono-priyo', 'title' => 'পুরনো প্রিয় লেখা'], $this->author);
        DB::table('post_views')->insert([['post_id' => $old->id, 'day' => '2026-11-01', 'views' => 700, 'search' => 0, 'social' => 0, 'internal' => 0],
            ['post_id' => $this->post->id, 'day' => '2026-12-21', 'views' => 90, 'search' => 0, 'social' => 0, 'internal' => 0]]);

        $this->assertSame(0, ComeBack::reads(), 'off: nothing');
        $this->assertSame(0, DB::table('come_back_notes')->count(), 'off: nothing is even recorded');
        Notification::assertNothingSent();

        Handover::setNote('reads', true);
        $this->assertSame(0, ComeBack::reads(), 'the first run only notes what was passed before the switch');
        Notification::assertNothingSent();

        DB::table('post_views')->insert(['post_id' => $this->post->id, 'day' => '2026-12-25', 'views' => 15, 'search' => 0, 'social' => 0, 'internal' => 0]);
        $this->assertSame(1, ComeBack::reads());
        Notification::assertSentToTimes($this->writer, TemplateMail::class, 1);
        Notification::assertSentTo($this->writer, TemplateMail::class, function (TemplateMail $m) {
            $mail = $m->toMail($this->writer);

            return $m->key === 'reads_mark' && $mail->subject === '“বৃষ্টির দিন” ১০০ বার পড়া হয়েছে' && str_contains(implode(' ', $mail->outroLines), '/newsletter/unsubscribe/k/'.$this->writer->id);
        });
        $this->assertSame(0, ComeBack::reads(), 'once a piece and mark');
        Notification::assertSentToTimes($this->writer, TemplateMail::class, 1);

        // the writer sees the line on their home
        $home = $this->actingAs($this->writer)->get('/account/')->assertOk()->getContent();
        $this->assertStringContainsString('data-read-mark', $home);
        $this->assertStringContainsString('১০০ বার পড়া হয়েছে', $home);
        $this->assertStringNotContainsString('পুরনো প্রিয় লেখা”</b> ৫০০', $home, 'never the backlog');

        // not to a writer who switched letters off
        $this->writer->forceFill(['mail_opt_out' => true])->save();
        DB::table('post_views')->insert(['post_id' => $this->post->id, 'day' => '2026-12-24', 'views' => 500, 'search' => 0, 'social' => 0, 'internal' => 0]);
        $this->assertSame(0, ComeBack::reads());
        Notification::assertSentToTimes($this->writer, TemplateMail::class, 1);
    }

    public function test_welcome_letters_go_only_to_people_who_joined_after_the_switch_three_in_a_week(): void
    {
        Notification::fake();
        $before = $this->reader(['created_at' => '2026-12-24 06:00:00', 'email_verified_at' => '2026-12-24 06:10:00']);
        $this->assertSame(0, ComeBack::welcome(), 'off: nothing');

        Handover::setNote('welcome', true);
        Carbon::setTestNow(now()->addHour());
        $new = $this->reader(['created_at' => now(), 'email_verified_at' => now()]);
        $unverified = User::factory()->create(['created_at' => now(), 'email_verified_at' => null]);
        $optedOut = $this->reader(['created_at' => now(), 'email_verified_at' => now(), 'mail_opt_out' => true]);

        config(['mail.postal_address' => '12 Example Road, Kolkata 700001']);
        $this->assertSame(1, ComeBack::welcome());
        Notification::assertSentTo($new, TemplateMail::class, fn (TemplateMail $m) => $m->key === 'welcome_1' && str_contains($m->url, '/aaj/')
            && str_contains($m->values['{বন্ধের_লিংক}'], '/newsletter/unsubscribe/k/'.$new->id) && str_ends_with($m->values['{বন্ধের_লিংক}'], '12 Example Road, Kolkata 700001'));
        config(['mail.postal_address' => null]);
        $this->assertStringNotContainsString('হাতপাখা ·', ComeBack::stopLine($new), 'no address set: no address line');
        Notification::assertNotSentTo($before, TemplateMail::class);
        Notification::assertNotSentTo($unverified, TemplateMail::class);
        Notification::assertNotSentTo($optedOut, TemplateMail::class);
        $this->assertSame(0, ComeBack::welcome(), 'not twice');

        Carbon::setTestNow(now()->addDays(3)->addHour());
        $this->assertSame(1, ComeBack::welcome());
        Notification::assertSentTo($new, TemplateMail::class, fn (TemplateMail $m) => $m->key === 'welcome_2');
        Carbon::setTestNow(now()->addDays(4));
        $this->assertSame(1, ComeBack::welcome());
        Notification::assertSentTo($new, TemplateMail::class, fn (TemplateMail $m) => $m->key === 'welcome_3' && str_contains($m->url, '/protisruti/'));
        Carbon::setTestNow(now()->addDays(3));
        $this->assertSame(0, ComeBack::welcome(), 'three and no more');
        Notification::assertSentToTimes($new, TemplateMail::class, 3);

        // the mail app's own "unsubscribe" button gets the same link
        $msg = new \Symfony\Component\Mime\Email;
        foreach ((new TemplateMail('welcome_1', ['{বন্ধের_লিংক}' => ComeBack::stopLine($new)], 'https://hatpakha.com/aaj/'))->toMail($new)->callbacks as $cb) {
            $cb($msg);
        }
        $this->assertSame('<'.ComeBack::stopUrl($new).'>', $msg->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
        $this->assertSame('List-Unsubscribe=One-Click', $msg->getHeaders()->get('List-Unsubscribe-Post')->getBodyAsString());

        // the one-click stop: signed, works by GET and by a mail app's POST, and stops the rest
        $stop = ComeBack::stopUrl($new);
        $this->post($stop)->assertOk();
        $this->assertTrue($new->fresh()->mail_opt_out);
        $this->get('/newsletter/unsubscribe/k/'.$before->id.'/')->assertForbidden();   // no signature
        $this->assertFalse($before->fresh()->mail_opt_out);
    }

    public function test_the_followers_digest_is_weekly_only_with_new_followers_and_only_when_on(): void
    {
        Notification::fake();
        $a = $this->reader();
        $b = $this->reader();
        DB::table('follows')->insert(['user_id' => $a->id, 'author_id' => $this->author->id, 'created_at' => now()->subDays(20)]);
        Handover::setNote('followers', false);
        $this->assertSame(0, ComeBack::followers());
        Notification::assertNothingSent();

        Handover::setNote('followers', true);
        $this->assertSame(0, ComeBack::followers(), 'nobody new since the switch: no letter');
        Carbon::setTestNow(now()->addDays(2));
        DB::table('follows')->insert(['user_id' => $b->id, 'author_id' => $this->author->id, 'created_at' => now()->subHours(3)]);
        $this->assertSame(1, ComeBack::followers());
        Notification::assertSentTo($this->writer, TemplateMail::class, function (TemplateMail $m) {
            return $m->key === 'new_followers' && $m->values['{সংখ্যা}'] === '১' && $m->values['{মোট}'] === '২';
        });
        $this->assertSame(0, ComeBack::followers(), 'once a week');
    }

    public function test_a_guest_follows_a_serial_by_email_only_when_the_switch_is_on_and_only_after_confirming(): void
    {
        Notification::fake();
        $serial = Serial::create(['title' => 'লাল কাচ', 'slug' => 'lal-kach', 'status' => 'active', 'day' => 6]);
        $one = $this->makePost(['slug' => 'lal-1', 'title' => 'ভাঙা জানালা', 'serial_id' => $serial->id, 'episode_no' => 1, 'published_at' => '2026-12-18 03:00:00']);

        // off: no form, the address refuses, confirmed addresses hear nothing
        $this->assertStringNotContainsString('data-serial-mail', $this->get($one->url())->assertOk()->getContent());
        $this->post('/dharabahik/'.$serial->id.'/mail', ['email' => 'pathok@example.com'])->assertNotFound();
        DB::table('serial_mail_follows')->insert(['serial_id' => $serial->id, 'email' => 'age@example.com', 'confirmed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame(0, SerialMail::tell($one));
        Notification::assertNothingSent();

        Handover::setNote('guest_follow', true);
        $this->assertStringContainsString('data-serial-mail', $this->get($one->url())->assertOk()->getContent(), 'the form is at the end of the newest episode');
        $this->from($one->url())->post('/dharabahik/'.$serial->id.'/mail', ['email' => 'not-an-address'])->assertSessionHasErrorsIn('serialMail', 'email');
        $this->from($one->url())->post('/dharabahik/'.$serial->id.'/mail', ['email' => 'Pathok@Example.com', 'website' => 'spam'])->assertSessionHas('serial_mail');
        $this->assertSame(0, DB::table('serial_mail_follows')->where('email', 'pathok@example.com')->count(), 'the spam trap');
        $this->from($one->url())->post('/dharabahik/'.$serial->id.'/mail', ['email' => 'Pathok@Example.com'])->assertSessionHas('serial_mail');
        $row = DB::table('serial_mail_follows')->where('email', 'pathok@example.com')->first();
        $this->assertNull($row->confirmed_at);
        Notification::assertSentOnDemandTimes(TemplateMail::class, 1);
        $this->from($one->url())->post('/dharabahik/'.$serial->id.'/mail', ['email' => 'pathok@example.com'])->assertSessionHas('serial_mail');
        Notification::assertSentOnDemandTimes(TemplateMail::class, 1);   // one confirmation letter a day, same answer

        // an unconfirmed address hears nothing of a new episode; the already confirmed one does
        $two = $this->makePost(['slug' => 'lal-2', 'title' => 'দ্বিতীয় রাত', 'serial_id' => $serial->id, 'episode_no' => 2, 'published_at' => now()->subMinutes(5)]);
        $this->assertSame(1, SerialMail::tell($two->load('serial')));
        Notification::assertSentOnDemand(NewEpisode::class, fn ($n, $channels, AnonymousNotifiable $to) => $to->routes['mail'] === 'age@example.com' && str_contains($n->unfollowUrl, '/newsletter/unsubscribe/d/'));

        // confirming needs the signed link
        $this->get('/newsletter/confirm/d/'.$row->id)->assertForbidden();
        $this->get(URL::temporarySignedRoute('serial.mail.confirm', now()->addDays(7), ['follow' => $row->id]))->assertOk()->assertSee('ঠিকানা নিশ্চিত হয়েছে');
        $this->assertNotNull(DB::table('serial_mail_follows')->where('id', $row->id)->value('confirmed_at'));
        $this->assertSame(2, SerialMail::tell($two));

        // one click stops it (a mail app's POST carries no form token: the signature is the proof)
        $this->post(URL::signedRoute('serial.mail.stop', ['follow' => $row->id]))->assertOk();
        $this->assertSame(0, DB::table('serial_mail_follows')->where('id', $row->id)->count());

        // and the follow notifier reaches these addresses when a new episode goes live
        $this->assertSame(1, FollowNotifier::run());
    }

    public function test_the_new_mail_templates_are_in_the_desk_and_say_why_they_came(): void
    {
        foreach (['reads_mark', 'new_followers', 'welcome_1', 'welcome_2', 'welcome_3', 'serial_mail_confirm'] as $key) {
            $this->assertArrayHasKey($key, \App\Support\MailTemplates::all());
            $this->assertArrayHasKey($key, \App\Support\MailTemplates::REASONS, $key);
            $html = \App\Support\MailTemplates::preview($key);
            $this->assertDoesNotMatchRegularExpression('/\{[\x{0980}-\x{09FF}_]+\}/u', $html, $key);
        }
        foreach (['reads_mark', 'new_followers', 'welcome_1', 'welcome_2', 'welcome_3'] as $key) {
            $this->assertStringContainsString('{বন্ধের_লিংক}', \App\Support\MailTemplates::all()[$key][6], $key.' carries the one-click stop');
        }
    }
}
